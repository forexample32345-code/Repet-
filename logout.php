<?php
/**
 * Выход из системы (logout)
 * RepetPlus - система авторизации и регистрации
 */

require_once 'config.php';

// Очищаем все данные сессии
$_SESSION = [];

// Удаляем cookie сессии
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Уничтожаем сессию
session_destroy();

// Перенаправляем на главную страницу
header('Location: index.html');
exit;
