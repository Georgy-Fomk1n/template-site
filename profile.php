<?php
// ============================================
// ПРОФИЛЬ ПОЛЬЗОВАТЕЛЯ
// ============================================

require_once 'functions.php';

if (!isLoggedIn()) {
    redirect('auth.php?action=login');
}

$db = getDB();
$userId = $_SESSION['user_id'];
$message = '';

// Обновление профиля
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $message = showError('Ошибка безопасности');
    } else {
        $email = cleanInput($_POST['email'] ?? '');
        $newPassword = $_POST['new_password'] ?? '';
        $currentPassword = $_POST['current_password'] ?? '';
        
        if (!isValidEmail($email)) {
            $message = showError('Введите корректный email');
        } elseif ($newPassword && !isValidLength($newPassword, 6, 100)) {
            $message = showError('Новый пароль должен быть минимум 6 символов');
        } else {
            // Проверка текущего пароля если меняем пароль
            if ($newPassword) {
                $stmt = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch();
                
                if (!$currentPassword || !password_verify($currentPassword, $user['password_hash'])) {
                    $message = showError('Неверный текущий пароль');
                }
            }
            
            if (!$message) {
                // Проверка уникальности email
                $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$email, $userId]);
                if ($stmt->fetch()) {
                    $message = showError('Этот email уже используется');
                } else {
                    // Обновление
                    if ($newPassword) {
                        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                        $stmt = $db->prepare("UPDATE users SET email = ?, password_hash = ? WHERE id = ?");
                        $stmt->execute([$email, $hash, $userId]);
                        $message = showSuccess('Профиль и пароль обновлены');
                    } else {
                        $stmt = $db->prepare("UPDATE users SET email = ? WHERE id = ?");
                        $stmt->execute([$email, $userId]);
                        $message = showSuccess('Профиль обновлён');
                    }
                    $_SESSION['user_email'] = $email;
                }
            }
        }
    }
}

// Получение данных пользователя
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Статистика
$recordsCount = $db->prepare("SELECT COUNT(*) FROM records WHERE user_id = ?");
$recordsCount->execute([$userId]);
$recordsCount = $recordsCount->fetchColumn();

echo getHeader('Профиль');
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <h2 class="mb-4">👤 Профиль пользователя</h2>
        
        <?= $message ?>
        
        <div class="row">
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <div class="display-1 mb-3">👤</div>
                        <h5 class="card-title"><?= htmlspecialchars($user['login']) ?></h5>
                        <span class="badge bg-<?= $user['role'] === 'admin' ? 'danger' : 'primary' ?>">
                            <?= $user['role'] === 'admin' ? 'Администратор' : 'Пользователь' ?>
                        </span>
                    </div>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item">
                            <strong>Записей:</strong> <?= $recordsCount ?>
                        </li>
                        <li class="list-group-item">
                            <strong>С нами с:</strong><br>
                            <?= date('d.m.Y', strtotime($user['created_at'])) ?>
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">⚙️ Настройки</div>
                    <div class="card-body">
                        <form method="POST">
                            <?= csrfField() ?>
                            
                            <div class="mb-3">
                                <label class="form-label">Логин</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($user['login']) ?>" disabled>
                                <div class="form-text">Логин изменить нельзя</div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                            </div>
                            
                            <hr class="my-4">
                            <h6>🔐 Смена пароля</h6>
                            <div class="form-text mb-3">Оставьте пустым, если не хотите менять</div>
                            
                            <div class="mb-3">
                                <label class="form-label">Текущий пароль</label>
                                <input type="password" name="current_password" class="form-control">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Новый пароль</label>
                                <input type="password" name="new_password" class="form-control">
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">💾 Сохранить изменения</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= getFooter(); ?>
