<?php
// ============================================
// ВЫХОД ИЗ СИСТЕМЫ
// ============================================

require_once 'config.php';

// Очистка сессии
$_SESSION = array();

// Удаление cookie сессии
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Уничтожение сессии
session_destroy();

// Удаление remember cookie
setcookie('remember_token', '', time() - 3600, '/');

// Перенаправление
header("Location: index.php");
exit();
