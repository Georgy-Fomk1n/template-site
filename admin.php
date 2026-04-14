<?php
// ============================================
// АДМИН-ПАНЕЛЬ
// ============================================

require_once 'functions.php';

// Проверка прав администратора
if (!isAdmin()) {
    redirect('index.php');
}

$db = getDB();
$message = '';
$section = $_GET['section'] ?? 'records';

// ====== CRUD ОПЕРАЦИИ ======

// Создание/обновление записи
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_record'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $message = showError('Ошибка безопасности');
    } else {
        $id = intval($_POST['id'] ?? 0);
        $title = cleanInput($_POST['title'] ?? '');
        $content = cleanInput($_POST['content'] ?? '');
        $user_id = intval($_POST['user_id'] ?? $_SESSION['user_id']);
        $status = $_POST['status'] ?? 'active';
        
        if (!$title) {
            $message = showError('Заголовок обязателен');
        } else {
            $image = $_POST['old_image'] ?? '';
            
            // Загрузка нового изображения
            if (!empty($_FILES['image']['name'])) {
                $upload = uploadFile($_FILES['image'], 'records');
                if (isset($upload['error'])) {
                    $message = showError($upload['error']);
                } else {
                    // Удаление старого
                    if ($image) deleteFile($image);
                    $image = $upload['path'];
                }
            }
            
            if (!$message) {
                if ($id) {
                    // Обновление
                    $stmt = $db->prepare("UPDATE records SET title=?, content=?, user_id=?, status=?, image=? WHERE id=?");
                    $stmt->execute([$title, $content, $user_id, $status, $image, $id]);
                    $message = showSuccess('Запись обновлена');
                } else {
                    // Создание
                    $stmt = $db->prepare("INSERT INTO records (title, content, user_id, status, image) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$title, $content, $user_id, $status, $image]);
                    $message = showSuccess('Запись создана');
                }
            }
        }
    }
}

// Удаление записи
if (isset($_GET['delete_record'])) {
    $id = intval($_GET['delete_record']);
    $record = $db->query("SELECT image FROM records WHERE id=$id")->fetch();
    if ($record && $record['image']) {
        deleteFile($record['image']);
    }
    $db->query("DELETE FROM records WHERE id=$id");
    $message = showSuccess('Запись удалена');
    redirect('admin.php?section=records');
}

// Удаление пользователя
if (isset($_GET['delete_user'])) {
    $id = intval($_GET['delete_user']);
    if ($id != $_SESSION['user_id']) {
        $db->query("DELETE FROM users WHERE id=$id");
        $message = showSuccess('Пользователь удалён');
    } else {
        $message = showError('Нельзя удалить себя');
    }
    redirect('admin.php?section=users');
}

// Изменение роли
if (isset($_GET['toggle_role'])) {
    $id = intval($_GET['toggle_role']);
    if ($id != $_SESSION['user_id']) {
        $db->query("UPDATE users SET role = IF(role='admin', 'user', 'admin') WHERE id=$id");
        $message = showSuccess('Роль изменена');
    } else {
        $message = showError('Нельзя изменить свою роль');
    }
    redirect('admin.php?section=users');
}

echo getHeader('Админ-панель');
?>

<div class="row">
    <div class="col-md-3">
        <div class="list-group mb-4">
            <a href="?section=records" class="list-group-item <?= $section === 'records' ? 'active' : '' ?>">
                📝 Записи
            </a>
            <a href="?section=users" class="list-group-item <?= $section === 'users' ? 'active' : '' ?>">
                👥 Пользователи
            </a>
            <a href="index.php" class="list-group-item">
                🏠 На сайт
            </a>
        </div>
    </div>
    
    <div class="col-md-9">
        <?= $message ?>
        
        <?php if ($section === 'records'): ?>
            <?php
            $page = max(1, intval($_GET['page'] ?? 1));
            $perPage = 10;
            $offset = ($page - 1) * $perPage;
            
            $stmt = $db->prepare("
                SELECT r.*, u.login as author 
                FROM records r 
                JOIN users u ON r.user_id = u.id 
                ORDER BY r.created_at DESC 
                LIMIT ? OFFSET ?
            ");
            $stmt->execute([$perPage, $offset]);
            $records = $stmt->fetchAll();
            $total = $db->query("SELECT COUNT(*) FROM records")->fetchColumn();
            ?>
            
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2>Управление записями</h2>
                <a href="?section=records&action=edit" class="btn btn-primary">+ Добавить</a>
            </div>
            
            <?php if (isset($_GET['action']) && $_GET['action'] === 'edit'): ?>
                <?php
                $editId = intval($_GET['id'] ?? 0);
                $editRecord = ['id' => '', 'title' => '', 'content' => '', 'user_id' => '', 'status' => 'active', 'image' => ''];
                if ($editId) {
                    $stmt = $db->prepare("SELECT * FROM records WHERE id = ?");
                    $stmt->execute([$editId]);
                    $editRecord = $stmt->fetch() ?: $editRecord;
                }
                $users = $db->query("SELECT id, login FROM users ORDER BY login")->fetchAll();
                ?>
                <div class="card">
                    <div class="card-header"><?= $editId ? 'Редактирование' : 'Новая запись' ?></div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= $editRecord['id'] ?>">
                            <input type="hidden" name="old_image" value="<?= htmlspecialchars($editRecord['image']) ?>">
                            
                            <div class="mb-3">
                                <label class="form-label">Заголовок *</label>
                                <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($editRecord['title']) ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Содержание</label>
                                <textarea name="content" class="form-control" rows="4"><?= htmlspecialchars($editRecord['content']) ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Автор</label>
                                <select name="user_id" class="form-select">
                                    <?php foreach ($users as $u): ?>
                                    <option value="<?= $u['id'] ?>" <?= $editRecord['user_id'] == $u['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($u['login']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Статус</label>
                                <select name="status" class="form-select">
                                    <option value="active" <?= $editRecord['status'] === 'active' ? 'selected' : '' ?>>Активна</option>
                                    <option value="inactive" <?= $editRecord['status'] === 'inactive' ? 'selected' : '' ?>>Неактивна</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Изображение</label>
                                <input type="file" name="image" class="form-control" accept="image/*">
                                <?php if ($editRecord['image']): ?>
                                <div class="mt-2">
                                    <img src="<?= htmlspecialchars($editRecord['image']) ?>" height="100" class="img-thumbnail">
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <button type="submit" name="save_record" class="btn btn-primary">Сохранить</button>
                            <a href="?section=records" class="btn btn-secondary">Отмена</a>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Заголовок</th>
                                <th>Автор</th>
                                <th>Статус</th>
                                <th>Дата</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $r): ?>
                            <tr>
                                <td><?= $r['id'] ?></td>
                                <td><?= htmlspecialchars(mb_substr($r['title'], 0, 50)) ?></td>
                                <td><?= htmlspecialchars($r['author']) ?></td>
                                <td>
                                    <span class="badge bg-<?= $r['status'] === 'active' ? 'success' : 'secondary' ?>">
                                        <?= $r['status'] === 'active' ? 'Активна' : 'Неактивна' ?>
                                    </span>
                                </td>
                                <td><?= date('d.m.Y', strtotime($r['created_at'])) ?></td>
                                <td>
                                    <a href="?section=records&action=edit&id=<?= $r['id'] ?>" class="btn btn-sm btn-warning">✏️</a>
                                    <a href="?section=records&delete_record=<?= $r['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Удалить?')">🗑️</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?= getPagination($page, $total, $perPage) ?>
            <?php endif; ?>
            
        <?php elseif ($section === 'users'): ?>
            <?php
            $page = max(1, intval($_GET['page'] ?? 1));
            $perPage = 10;
            $offset = ($page - 1) * $perPage;
            
            $stmt = $db->prepare("SELECT * FROM users ORDER BY created_at DESC LIMIT ? OFFSET ?");
            $stmt->execute([$perPage, $offset]);
            $users = $stmt->fetchAll();
            $total = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
            ?>
            
            <h2 class="mb-3">Управление пользователями</h2>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Логин</th>
                            <th>Email</th>
                            <th>Роль</th>
                            <th>Дата регистрации</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?= $u['id'] ?></td>
                            <td><?= htmlspecialchars($u['login']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td>
                                <span class="badge bg-<?= $u['role'] === 'admin' ? 'danger' : 'primary' ?>">
                                    <?= $u['role'] === 'admin' ? '👑 Админ' : '👤 Пользователь' ?>
                                </span>
                            </td>
                            <td><?= date('d.m.Y', strtotime($u['created_at'])) ?></td>
                            <td>
                                <a href="?section=users&toggle_role=<?= $u['id'] ?>" class="btn btn-sm btn-info" onclick="return confirm('Изменить роль?')">🔄</a>
                                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                <a href="?section=users&delete_user=<?= $u['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Удалить пользователя?')">🗑️</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= getPagination($page, $total, $perPage) ?>
        <?php endif; ?>
    </div>
</div>

<?= getFooter(); ?>
