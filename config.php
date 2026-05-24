<?php
/**
 * Конфигурационный файл для подключения к базе данных
 * RepetPlus - система авторизации и регистрации
 */

// Параметры подключения к MySQL
define('DB_HOST', 'mysql.web-prj.ru');
define('DB_NAME', 'имя_вашей_базы_данных'); // Заменить на имя БД (обычно совпадает с логином FTP)
define('DB_USER', 'логин_ftp');             // Логин от FTP/MySQL
define('DB_PASS', 'пароль_ftp');            // Пароль от FTP/MySQL
define('DB_CHARSET', 'utf8mb4');

// Настройки сессий
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Strict');

// Старт сессии
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Функция получения соединения с БД через PDO
function getDbConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // В продакшене не выводим детальную ошибку
            error_log("Ошибка подключения к БД: " . $e->getMessage());
            die("Ошибка подключения к базе данных");
        }
    }
    
    return $pdo;
}

// Функция записи посещения в базу
function logVisit($pdo, $userId = null) {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        $pageUrl = $_SERVER['REQUEST_URI'] ?? 'unknown';
        
        $stmt = $pdo->prepare("INSERT INTO visits (ip_address, user_agent, page_url, user_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$ip, $userAgent, $pageUrl, $userId]);
    } catch (PDOException $e) {
        error_log("Ошибка логирования посещения: " . $e->getMessage());
    }
}

// Функция проверки авторизации пользователя
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

// Функция проверки роли администратора
function isAdmin() {
    return isLoggedIn() && $_SESSION['user_role'] === 'admin';
}

// Функция перенаправления неавторизованных пользователей
function requireAuth() {
    if (!isLoggedIn()) {
        header('Location: login.html');
        exit;
    }
}

// Функция перенаправления не-администраторов
function requireAdmin() {
    if (!isAdmin()) {
        header('Location: login.html');
        exit;
    }
}

// Функция безопасного вывода данных (защита от XSS)
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

// Подключаем логирование посещения для каждой страницы
$pdo = getDbConnection();
logVisit($pdo, isLoggedIn() ? $_SESSION['user_id'] : null);
