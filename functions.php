<?php
// ============================================
// ОБЩИЕ ФУНКЦИИ
// ============================================

require_once 'config.php';

/**
 * Проверка авторизации пользователя
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Проверка роли администратора
 */
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === ROLE_ADMIN;
}

/**
 * Получение данных текущего пользователя
 */
function getCurrentUser() {
    if (!isLoggedIn()) return null;
    
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/**
 * Перенаправление на другую страницу
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Вывод сообщения об ошибке
 */
function showError($message) {
    return '<div class="alert alert-danger alert-dismissible fade show" role="alert">' . 
           htmlspecialchars($message) . 
           '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}

/**
 * Вывод сообщения об успехе
 */
function showSuccess($message) {
    return '<div class="alert alert-success alert-dismissible fade show" role="alert">' . 
           htmlspecialchars($message) . 
           '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}

/**
 * Очистка входных данных
 */
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Валидация email
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Валидация длины строки
 */
function isValidLength($string, $min = 3, $max = 255) {
    $len = mb_strlen($string);
    return $len >= $min && $len <= $max;
}

/**
 * Генерация CSRF токена
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Проверка CSRF токена
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Получение CSRF поля для формы
 */
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . generateCSRFToken() . '">';
}

/**
 * Загрузка файла
 */
function uploadFile($file, $subdir = '') {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'Ошибка загрузки файла'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['error' => 'Файл слишком большой (макс. 5MB)'];
    }
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS)) {
        return ['error' => 'Недопустимый формат файла'];
    }
    
    $filename = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9.-]/', '_', $file['name']);
    $uploadPath = UPLOAD_DIR . ($subdir ? $subdir . '/' : '') . $filename;
    
    if (!is_dir(UPLOAD_DIR . $subdir)) {
        mkdir(UPLOAD_DIR . $subdir, 0755, true);
    }
    
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        return ['success' => true, 'path' => $uploadPath, 'filename' => $filename];
    }
    
    return ['error' => 'Не удалось сохранить файл'];
}

/**
 * Удаление файла
 */
function deleteFile($filepath) {
    if (file_exists($filepath) && is_file($filepath)) {
        return unlink($filepath);
    }
    return false;
}

/**
 * Шапка страницы
 */
function getHeader($title = '') {
    $pageTitle = $title ? $title . ' - ' . SITE_NAME : SITE_NAME;
    return '<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . htmlspecialchars($pageTitle) . '</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">' . SITE_NAME . '</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Главная</a>
                    </li>
                    ' . (isLoggedIn() ? '
                    <li class="nav-item">
                        <a class="nav-link" href="records.php">Мои записи</a>
                    </li>
                    ' : '') . '
                    ' . (isAdmin() ? '
                    <li class="nav-item">
                        <a class="nav-link" href="admin.php">Админ-панель</a>
                    </li>
                    ' : '') . '
                </ul>
                <ul class="navbar-nav">
                    ' . (isLoggedIn() ? '
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            👤 ' . htmlspecialchars($_SESSION['user_login']) . '
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php">Профиль</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">Выйти</a></li>
                        </ul>
                    </li>
                    ' : '
                    <li class="nav-item">
                        <a class="nav-link" href="auth.php?action=login">Вход</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="auth.php?action=register">Регистрация</a>
                    </li>
                    ' ) . '
                </ul>
            </div>
        </div>
    </nav>
    <main class="container my-4">';
}

/**
 * Подвал страницы
 */
function getFooter() {
    return '</main>
    <footer class="bg-dark text-light py-3 mt-auto">
        <div class="container text-center">
            <small>&copy; ' . date('Y') . ' ' . SITE_NAME . '</small>
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>';
}

/**
 * Пагинация
 */
function getPagination($page, $total, $perPage = 10) {
    $totalPages = ceil($total / $perPage);
    if ($totalPages <= 1) return '';
    
    $html = '<nav class="mt-4"><ul class="pagination justify-content-center">';
    
    // Предыдущая
    $html .= '<li class="page-item ' . ($page <= 1 ? 'disabled' : '') . '">';
    $html .= '<a class="page-link" href="?page=' . ($page - 1) . '">←</a></li>';
    
    // Страницы
    for ($i = 1; $i <= $totalPages; $i++) {
        if ($i == $page) {
            $html .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
        } else {
            $html .= '<li class="page-item"><a class="page-link" href="?page=' . $i . '">' . $i . '</a></li>';
        }
    }
    
    // Следующая
    $html .= '<li class="page-item ' . ($page >= $totalPages ? 'disabled' : '') . '">';
    $html .= '<a class="page-link" href="?page=' . ($page + 1) . '">→</a></li>';
    
    $html .= '</ul></nav>';
    return $html;
}
