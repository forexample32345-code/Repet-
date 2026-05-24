<?php
/**
 * Регистрация нового пользователя
 * RepetPlus - система авторизации и регистрации
 */

require_once 'config.php';

// Если пользователь уже авторизован, перенаправляем на главную
if (isLoggedIn()) {
    header('Location: index.html');
    exit;
}

$errors = [];
$success = false;

// Обработка POST-запроса
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $role = $_POST['role'] ?? 'user'; // По умолчанию 'user', admin выдаётся вручную
    
    // Валидация данных
    if (empty($username)) {
        $errors[] = "Введите имя пользователя";
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = "Имя должно быть от 3 до 50 символов";
    }
    
    if (empty($email)) {
        $errors[] = "Введите email";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Введите корректный email";
    }
    
    if (empty($password)) {
        $errors[] = "Введите пароль";
    } elseif (strlen($password) < 6) {
        $errors[] = "Пароль должен быть не менее 6 символов";
    }
    
    if ($password !== $password_confirm) {
        $errors[] = "Пароли не совпадают";
    }
    
    // Если ошибок нет, пытаемся зарегистрировать
    if (empty($errors)) {
        try {
            $pdo = getDbConnection();
            
            // Проверяем, существует ли уже пользователь с таким username или email
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            
            if ($stmt->fetch()) {
                $errors[] = "Пользователь с таким именем или email уже существует";
            } else {
                // Хешируем пароль
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                
                // Вставляем нового пользователя
                $stmt = $pdo->prepare(
                    "INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)"
                );
                $stmt->execute([$username, $email, $passwordHash, $role]);
                
                $success = true;
                
                // Перенаправляем на страницу входа через 2 секунды
                header('Refresh: 2; URL=login.html');
            }
        } catch (PDOException $e) {
            error_log("Ошибка регистрации: " . $e->getMessage());
            $errors[] = "Ошибка при регистрации. Попробуйте позже.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация - RepetPlus</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <header>
        <nav>
            <div class="logo">📚 RepetPlus</div>
            <ul class="nav-links">
                <li><a href="index.html">Главная</a></li>
                <li><a href="login.html">Вход</a></li>
            </ul>
        </nav>
    </header>

    <main class="container" style="max-width: 500px; margin: 40px auto;">
        <div class="card">
            <h2 style="text-align: center; margin-bottom: 24px;">Регистрация</h2>
            
            <?php if ($success): ?>
                <div class="status status--success" style="padding: 16px; border-radius: 8px; margin-bottom: 20px;">
                    <strong>Успешно!</strong> Вы зарегистрированы. Перенаправление на страницу входа...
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
            
            <form method="POST" action="register.php" class="form">
                <div class="form-group" style="margin-bottom: 16px;">
                    <label for="username" class="form-label">Имя пользователя</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        class="form-control" 
                        value="<?= e($_POST['username'] ?? '') ?>"
                        required
                        minlength="3"
                        maxlength="50"
                    >
                </div>
                
                <div class="form-group" style="margin-bottom: 16px;">
                    <label for="email" class="form-label">Email</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        class="form-control" 
                        value="<?= e($_POST['email'] ?? '') ?>"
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
                        minlength="6"
                    >
                </div>
                
                <div class="form-group" style="margin-bottom: 16px;">
                    <label for="password_confirm" class="form-label">Подтверждение пароля</label>
                    <input 
                        type="password" 
                        id="password_confirm" 
                        name="password_confirm" 
                        class="form-control" 
                        required
                    >
                </div>
                
                <div class="form-group" style="margin-bottom: 20px;">
                    <label class="form-label">Тип аккаунта</label>
                    <div style="display: flex; gap: 16px;">
                        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                            <input type="radio" name="role" value="user" checked>
                            Ученик
                        </label>
                        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; opacity: 0.6;" title="Роль администратора выдаётся вручную">
                            <input type="radio" name="role" value="admin" disabled>
                            Администратор*
                        </label>
                    </div>
                    <small style="color: var(--color-text-secondary); display: block; margin-top: 8px;">
                        * Роль администратора назначается вручную через phpMyAdmin
                    </small>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">Зарегистрироваться</button>
            </form>
            
            <p style="text-align: center; margin-top: 20px;">
                Уже есть аккаунт? <a href="login.html">Войти</a>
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
