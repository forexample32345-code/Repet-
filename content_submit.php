<?php
/**
 * Страница отправки контента для учеников (Контрибьютор/Ученик)
 * Форма отправки текстового контента на email редактора
 * RepetPlus - система авторизации и регистрации
 */

require_once 'config.php';

// Требуем авторизацию (доступно всем авторизованным, кроме админов можно ограничить)
requireAuth();

$pdo = getDbConnection();
$success = false;
$errors = [];

// Обработка POST-запроса
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    // Валидация
    if (empty($subject)) {
        $errors[] = "Введите тему сообщения";
    } elseif (strlen($subject) > 200) {
        $errors[] = "Тема слишком длинная (максимум 200 символов)";
    }
    
    if (empty($message)) {
        $errors[] = "Введите текст сообщения";
    } elseif (strlen($message) < 10) {
        $errors[] = "Сообщение слишком короткое (минимум 10 символов)";
    }
    
    // Если ошибок нет, сохраняем в БД и "отправляем"
    if (empty($errors)) {
        try {
            // Сохраняем в базу данных
            $stmt = $pdo->prepare(
                "INSERT INTO content_submissions (user_id, subject, message, status) VALUES (?, ?, ?, 'pending')"
            );
            $stmt->execute([$_SESSION['user_id'], $subject, $message]);
            
            // Попытка отправки email (заглушка - может не работать без настроенного SMTP)
            $editorEmail = 'editor@repetplus.ru'; // Заглушка
            $userEmail = $_SESSION['username'] . '@example.com'; // Заглушка
            
            $emailSubject = "Новый контент от пользователя: " . $subject;
            $emailBody = "Пользователь {$_SESSION['username']} отправил новый контент:\n\n";
            $emailBody .= "Тема: {$subject}\n\n";
            $emailBody .= "Сообщение:\n{$message}\n\n";
            $emailBody .= "---\nЭто автоматическое сообщение из системы RepetPlus";
            
            // mail() может не работать на хостинге без настройки SMTP
            // Для демонстрации просто логируем попытку
            @mail($editorEmail, $emailSubject, $emailBody, "From: noreply@repetplus.ru");
            
            $success = true;
            
            // Очищаем форму после успешной отправки
            $_POST['subject'] = '';
            $_POST['message'] = '';
            
        } catch (PDOException $e) {
            error_log("Ошибка сохранения контента: " . $e->getMessage());
            $errors[] = "Ошибка при сохранении. Попробуйте позже.";
        }
    }
}

// Получаем историю отправок пользователя
$stmt = $pdo->prepare(
    "SELECT id, subject, message, status, created_at 
     FROM content_submissions 
     WHERE user_id = ? 
     ORDER BY created_at DESC 
     LIMIT 10"
);
$stmt->execute([$_SESSION['user_id']]);
$submissions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Отправка контента - RepetPlus</title>
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
            flex-wrap: wrap;
            gap: 16px;
        }
        .submission-history {
            margin-top: 32px;
        }
        .submission-card {
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: var(--radius-base);
            padding: 16px;
            margin-bottom: 12px;
        }
        .submission-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: var(--radius-full);
            font-size: 12px;
            font-weight: 600;
        }
        .status-pending {
            background: rgba(var(--color-warning-rgb), 0.15);
            color: var(--color-warning);
        }
        .status-reviewed {
            background: rgba(var(--color-success-rgb), 0.15);
            color: var(--color-success);
        }
        .status-rejected {
            background: rgba(var(--color-error-rgb), 0.15);
            color: var(--color-error);
        }
        .submission-date {
            color: var(--color-text-secondary);
            font-size: 12px;
        }
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="logo">📚 RepetPlus <span style="font-size: 14px; opacity: 0.7;">| Кабинет ученика</span></div>
            <ul class="nav-links">
                <li><a href="index.html">Главная</a></li>
                <li><a href="content_submit.php">Отправить</a></li>
                <li><a href="logout.php">Выход</a></li>
            </ul>
        </nav>
    </header>

    <main class="container" style="max-width: 800px; margin: 40px auto;">
        <div class="page-header">
            <h1>Отправка контента</h1>
            <div style="color: var(--color-text-secondary);">
                Авторизован как: <strong><?= e($_SESSION['username']) ?></strong>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="status status--success" style="padding: 16px; border-radius: 8px; margin-bottom: 20px;">
                <strong>Успешно!</strong> Ваш контент отправлен на проверку редактору.
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="status status--error" style="padding: 16px; border-radius: 8px; margin-bottom: 20px;">
                <strong>Ошибки:</strong>
                <ul style="margin: 8px 0 0 20px; padding: 0;">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Форма отправки -->
        <div class="card">
            <h2 style="margin-bottom: 20px;">Новая отправка</h2>
            <p style="color: var(--color-text-secondary); margin-bottom: 20px;">
                Отправьте ваш вопрос, домашнюю работу или материал на проверку редактору.
                Email для отправки: <code>editor@repetplus.ru</code> (настройка почтового сервера не требуется для демонстрации)
            </p>
            
            <form method="POST" action="content_submit.php" class="form">
                <div class="form-group" style="margin-bottom: 16px;">
                    <label for="subject" class="form-label">Тема</label>
                    <input 
                        type="text" 
                        id="subject" 
                        name="subject" 
                        class="form-control" 
                        value="<?= e($_POST['subject'] ?? '') ?>"
                        required
                        maxlength="200"
                        placeholder="Например: Домашняя работа по математике"
                    >
                </div>
                
                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="message" class="form-label">Сообщение</label>
                    <textarea 
                        id="message" 
                        name="message" 
                        class="form-control" 
                        rows="8"
                        required
                        minlength="10"
                        placeholder="Введите ваш текст здесь..."
                    ><?= e($_POST['message'] ?? '') ?></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    Отправить на проверку
                </button>
            </form>
        </div>

        <!-- История отправок -->
        <div class="submission-history">
            <h2 class="section-title" style="margin-bottom: 16px; padding-bottom: 8px; border-bottom: 2px solid var(--color-primary);">
                История отпрапок
            </h2>
            
            <?php if (empty($submissions)): ?>
                <p style="color: var(--color-text-secondary);">У вас пока нет отправок</p>
            <?php else: ?>
                <?php foreach ($submissions as $submission): ?>
                    <div class="submission-card">
                        <div class="submission-header">
                            <strong><?= e($submission['subject']) ?></strong>
                            <span class="status-badge status-<?= $submission['status'] ?>">
                                <?php
                                $statusLabels = [
                                    'pending' => 'На проверке',
                                    'reviewed' => 'Проверено',
                                    'rejected' => 'Отклонено'
                                ];
                                echo $statusLabels[$submission['status']] ?? $submission['status'];
                                ?>
                            </span>
                        </div>
                        <div class="submission-date">
                            <?= date('d.m.Y H:i', strtotime($submission['created_at'])) ?>
                        </div>
                        <p style="margin-top: 12px; color: var(--color-text-secondary);">
                            <?= e(mb_substr($submission['message'], 0, 150)) ?><?= strlen($submission['message']) > 150 ? '...' : '' ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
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
