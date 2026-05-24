<?php
/**
 * Панель администратора
 * Отображает список пользователей и статистику посещений
 * RepetPlus - система авторизации и регистрации
 */

require_once 'config.php';

// Требуем права администратора
requireAdmin();

$pdo = getDbConnection();

// Получаем статистику
$stats = [];

// Общее количество пользователей
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
$stats['total_users'] = $stmt->fetch()['count'];

// Количество активных пользователей за сегодня
$stmt = $pdo->query("
    SELECT COUNT(DISTINCT user_id) as count 
    FROM visits 
    WHERE DATE(visit_time) = CURDATE() AND user_id IS NOT NULL
");
$stats['active_today'] = $stmt->fetch()['count'];

// Общее количество посещений за сегодня
$stmt = $pdo->query("
    SELECT COUNT(*) as count 
    FROM visits 
    WHERE DATE(visit_time) = CURDATE()
");
$stats['visits_today'] = $stmt->fetch()['count'];

// Общее количество посещений за всё время
$stmt = $pdo->query("SELECT COUNT(*) as count FROM visits");
$stats['total_visits'] = $stmt->fetch()['count'];

// Посещения по страницам (топ-5)
$stmt = $pdo->query("
    SELECT page_url, COUNT(*) as count 
    FROM visits 
    GROUP BY page_url 
    ORDER BY count DESC 
    LIMIT 5
");
$topPages = $stmt->fetchAll();

// Получаем список всех пользователей
$stmt = $pdo->query("
    SELECT id, username, email, role, created_at, last_login, is_active 
    FROM users 
    ORDER BY created_at DESC
");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель администратора - RepetPlus</title>
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
            flex-wrap: wrap;
            gap: 16px;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 32px;
        }
        .stat-card {
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: var(--radius-base);
            padding: 20px;
            text-align: center;
        }
        .stat-value {
            font-size: 36px;
            font-weight: bold;
            color: var(--color-primary);
        }
        .stat-label {
            color: var(--color-text-secondary);
            font-size: 14px;
            margin-top: 8px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }
        .data-table th,
        .data-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid var(--color-border);
        }
        .data-table th {
            background: var(--color-secondary);
            font-weight: 600;
        }
        .data-table tr:hover {
            background: var(--color-secondary);
        }
        .role-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: var(--radius-full);
            font-size: 12px;
            font-weight: 600;
        }
        .role-admin {
            background: rgba(var(--color-teal-500-rgb), 0.15);
            color: var(--color-primary);
        }
        .role-user {
            background: var(--color-secondary);
            color: var(--color-text);
        }
        .status-active {
            color: var(--color-success);
        }
        .status-inactive {
            color: var(--color-error);
        }
        .section-title {
            margin-bottom: 16px;
            padding-bottom: 8px;
            border-bottom: 2px solid var(--color-primary);
        }
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="logo">📚 RepetPlus <span style="font-size: 14px; opacity: 0.7;">| Админ-панель</span></div>
            <ul class="nav-links">
                <li><a href="index.html">Главная</a></li>
                <li><a href="admin_panel.php">Панель</a></li>
                <li><a href="logout.php">Выход</a></li>
            </ul>
        </nav>
    </header>

    <main class="container" style="max-width: 1200px; margin: 40px auto;">
        <div class="admin-header">
            <h1>Панель администратора</h1>
            <div style="color: var(--color-text-secondary);">
                Авторизован как: <strong><?= e($_SESSION['username']) ?></strong>
            </div>
        </div>

        <!-- Статистика -->
        <h2 class="section-title">Статистика посещений</h2>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?= $stats['total_visits'] ?></div>
                <div class="stat-label">Всего посещений</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $stats['visits_today'] ?></div>
                <div class="stat-label">Посещений сегодня</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $stats['active_today'] ?></div>
                <div class="stat-label">Активных пользователей сегодня</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $stats['total_users'] ?></div>
                <div class="stat-label">Всего пользователей</div>
            </div>
        </div>

        <!-- Топ страниц -->
        <div class="card" style="margin-bottom: 32px;">
            <h3>Топ-5 посещаемых страниц</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Страница</th>
                        <th>Посещений</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topPages as $page): ?>
                        <tr>
                            <td><?= e($page['page_url']) ?></td>
                            <td><?= $page['count'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Список пользователей -->
        <h2 class="section-title">Зарегистрированные пользователи</h2>
        <div class="card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Имя</th>
                        <th>Email</th>
                        <th>Роль</th>
                        <th>Регистрация</th>
                        <th>Последний вход</th>
                        <th>Статус</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: var(--color-text-secondary);">
                                Пользователей пока нет
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?= $user['id'] ?></td>
                                <td><strong><?= e($user['username']) ?></strong></td>
                                <td><?= e($user['email']) ?></td>
                                <td>
                                    <span class="role-badge <?= $user['role'] === 'admin' ? 'role-admin' : 'role-user' ?>">
                                        <?= $user['role'] === 'admin' ? 'Администратор' : 'Ученик' ?>
                                    </span>
                                </td>
                                <td><?= date('d.m.Y H:i', strtotime($user['created_at'])) ?></td>
                                <td><?= $user['last_login'] ? date('d.m.Y H:i', strtotime($user['last_login'])) : '—' ?></td>
                                <td>
                                    <span class="<?= $user['is_active'] ? 'status-active' : 'status-inactive' ?>">
                                        <?= $user['is_active'] ? '✓ Активен' : '✗ Деактивирован' ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <footer>
        <div class="footer-content">
            <div class="footer-bottom">
                <p>&copy; 2025 RepetPlus. Все права защищены.</p>
            </div>
        </div>
    </footer>
</body>
</html>
