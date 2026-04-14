<?php
// ============================================
// АВТОРИЗАЦИЯ И РЕГИСТРАЦИЯ
// ============================================

require_once 'functions.php';

$action = $_GET['action'] ?? 'login';
$error = '';
$success = '';

// Обработка POST запросов
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Проверка CSRF
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Ошибка безопасности. Пожалуйста, обновите страницу.';
    } else {
        $db = getDB();
        
        // ====== РЕГИСТРАЦИЯ ======
        if ($action === 'register') {
            $login = cleanInput($_POST['login'] ?? '');
            $email = cleanInput($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $passwordConfirm = $_POST['password_confirm'] ?? '';
            
            // Валидация
            if (!$login || !$email || !$password) {
                $error = 'Заполните все обязательные поля';
            } elseif (!isValidLength($login, 3, 50)) {
                $error = 'Логин должен быть от 3 до 50 символов';
            } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $login)) {
                $error = 'Логин может содержать только буквы, цифры и подчёркивание';
            } elseif (!isValidEmail($email)) {
                $error = 'Введите корректный email';
            } elseif (!isValidLength($password, 6, 100)) {
                $error = 'Пароль должен быть минимум 6 символов';
            } elseif ($password !== $passwordConfirm) {
                $error = 'Пароли не совпадают';
            } else {
                // Проверка уникальности
                $stmt = $db->prepare("SELECT id FROM users WHERE login = ? OR email = ?");
                $stmt->execute([$login, $email]);
                if ($stmt->fetch()) {
                    $error = 'Пользователь с таким логином или email уже существует';
                } else {
                    // Создание пользователя
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $db->prepare("INSERT INTO users (login, email, password_hash, role) VALUES (?, ?, ?, ?)");
                    if ($stmt->execute([$login, $email, $hash, ROLE_USER])) {
                        $success = 'Регистрация успешна! Теперь вы можете войти.';
                        $action = 'login';
                    } else {
                        $error = 'Ошибка при регистрации';
                    }
                }
            }
        }
        
        // ====== АВТОРИЗАЦИЯ ======
        elseif ($action === 'login') {
            $login = cleanInput($_POST['login'] ?? '');
            $password = $_POST['password'] ?? '';
            $remember = isset($_POST['remember']);
            
            if (!$login || !$password) {
                $error = 'Введите логин и пароль';
            } else {
                $stmt = $db->prepare("SELECT * FROM users WHERE login = ? OR email = ?");
                $stmt->execute([$login, $login]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($password, $user['password_hash'])) {
                    // Успешный вход
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_login'] = $user['login'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['user_email'] = $user['email'];
                    
                    // Remember me (опционально)
                    if ($remember) {
                        $token = bin2hex(random_bytes(32));
                        setcookie('remember_token', $token, time() + 30*24*60*60, '/', '', false, true);
                    }
                    
                    redirect('index.php');
                } else {
                    $error = 'Неверный логин или пароль';
                }
            }
        }
    }
}

echo getHeader($action === 'login' ? 'Вход' : 'Регистрация');

if ($error) echo showError($error);
if ($success) echo showSuccess($success);
?>

<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow">
            <div class="card-header text-center">
                <h4><?= $action === 'login' ? '🔐 Вход' : '📝 Регистрация' ?></h4>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrfField() ?>
                    
                    <?php if ($action === 'register'): ?>
                    <div class="mb-3">
                        <label class="form-label">Логин</label>
                        <input type="text" name="login" class="form-control" 
                               value="<?= htmlspecialchars($_POST['login'] ?? '') ?>" required>
                        <div class="form-text">Только буквы, цифры и подчёркивание</div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label class="form-label"><?= $action === 'register' ? 'Email' : 'Логин или Email' ?></label>
                        <input type="text" name="login" class="form-control" required>
                    </div>
                    
                    <?php if ($action === 'register'): ?>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label class="form-label">Пароль</label>
                        <input type="password" name="password" class="form-control" required>
                        <?php if ($action === 'register'): ?>
                        <div class="form-text">Минимум 6 символов</div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($action === 'register'): ?>
                    <div class="mb-3">
                        <label class="form-label">Подтверждение пароля</label>
                        <input type="password" name="password_confirm" class="form-control" required>
                    </div>
                    <?php else: ?>
                    <div class="mb-3 form-check">
                        <input type="checkbox" name="remember" class="form-check-input" id="remember">
                        <label class="form-check-label" for="remember">Запомнить меня</label>
                    </div>
                    <?php endif; ?>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            <?= $action === 'login' ? 'Войти' : 'Зарегистрироваться' ?>
                        </button>
                    </div>
                </form>
            </div>
            <div class="card-footer text-center">
                <?php if ($action === 'login'): ?>
                    <p class="mb-0">Нет аккаунта? <a href="?action=register">Зарегистрироваться</a></p>
                <?php else: ?>
                    <p class="mb-0">Уже есть аккаунт? <a href="?action=login">Войти</a></p>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if ($action === 'login'): ?>
        <div class="text-center mt-3">
            <small class="text-muted">
                <strong>Тестовый доступ:</strong><br>
                Админ: login <code>admin</code>, password <code>admin123</code><br>
                Пользователь: login <code>user</code>, password <code>user123</code>
            </small>
        </div>
        <?php endif; ?>
    </div>
</div>

<?= getFooter(); ?>
