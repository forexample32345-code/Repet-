<?php
/**
 * Авторизация пользователя (вход)
 * RepetPlus - система авторизации и регистрации
 */

require_once 'config.php';

// Если пользователь уже авторизован, перенаправляем в зависимости от роли
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin_panel.php');
    } else {
        header('Location: content_submit.php');
    }
    exit;
}

$errors = [];

// Обработка POST-запроса
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? ''); // Может быть username или email
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    // Валидация
    if (empty($login)) {
        $errors[] = "Введите логин (email или имя пользователя)";
    }
    
    if (empty($password)) {
        $errors[] = "Введите пароль";
    }
    
    // Если ошибок нет, пытаемся авторизовать
    if (empty($errors)) {
        try {
            $pdo = getDbConnection();
            
            // Ищем пользователя по username или email
            $stmt = $pdo->prepare(
                "SELECT id, username, email, password_hash, role, is_active 
                 FROM users 
                 WHERE username = ? OR email = ?"
            );
            $stmt->execute([$login, $login]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password_hash'])) {
                // Проверяем, активен ли аккаунт
                if (!$user['is_active']) {
                    $errors[] = "Аккаунт деактивирован. Обратитесь к администратору.";
                } else {
                    // Успешная авторизация - создаём сессию
                    session_regenerate_id(true); // Защита от фиксации сессии
                    
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['login_time'] = time();
                    
                    // Обновляем время последнего входа в БД
                    $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                    $stmt->execute([$user['id']]);
                    
                    // Логирование посещения
                    logVisit($pdo, $user['id']);
                    
                    // Перенаправление в зависимости от роли
                    if ($user['role'] === 'admin') {
                        header('Location: admin_panel.php');
                    } else {
                        header('Location: content_submit.php');
                    }
                    exit;
                }
            } else {
                $errors[] = "Неверный логин или пароль";
            }
        } catch (PDOException $e) {
            error_log("Ошибка авторизации: " . $e->getMessage());
            $errors[] = "Ошибка при входе. Попробуйте позже.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход - RepetPlus</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <header>
        <nav>
            <div class="logo">📚 RepetPlus</div>
            <ul class="nav-links">
                <li><a href="index.html">Главная</a></li>
                <li><a href="register.php">Регистрация</a></li>
            </ul>
        </nav>
    </header>

    <main class="container" style="max-width: 500px; margin: 40px auto;">
        <div class="card">
            <h2 style="text-align: center; margin-bottom: 24px;">Вход в систему</h2>
            
            <?php if (!empty($errors)): ?>
                <div class="status status--error" style="padding: 16px; border-radius: 8px; margin-bottom: 20px;">
                    <strong>Ошибка:</strong>
                    <ul style="margin: 8px 0 0 20px; padding: 0;">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="login.php" class="form">
                <div class="form-group" style="margin-bottom: 16px;">
                    <label for="login" class="form-label">Логин (email или имя)</label>
                    <input 
                        type="text" 
                        id="login" 
                        name="login" 
                        class="form-control" 
                        value="<?= e($_POST['login'] ?? '') ?>"
                        required
                    >
                </div>
                
                <div class="form-group" style="margin-bottom: 16px;">
                    <label for="password" class="form-label">Пароль</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        class="form-control" 
                        required
                    >
                </div>
                
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                        <input type="checkbox" name="remember" value="1">
                        Запомнить меня
                    </label>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">Войти</button>
            </form>
            
            <p style="text-align: center; margin-top: 20px;">
                Нет аккаунта? <a href="register.php">Зарегистрироваться</a>
            </p>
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
