<?php
// ============================================
// УПРАВЛЕНИЕ ЗАПИСЯМИ ПОЛЬЗОВАТЕЛЯ (CRUD)
// ============================================

require_once 'functions.php';

// Проверка авторизации
if (!isLoggedIn()) {
    redirect('auth.php?action=login');
}

$db = getDB();
$userId = $_SESSION['user_id'];
$isAdmin = isAdmin();
$message = '';
$action = $_GET['action'] ?? 'list';

// ====== CRUD ОПЕРАЦИИ ======

// Создание/обновление
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_record'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $message = showError('Ошибка безопасности');
    } else {
        $id = intval($_POST['id'] ?? 0);
        $title = cleanInput($_POST['title'] ?? '');
        $content = cleanInput($_POST['content'] ?? '');
        
        if (!$title) {
            $message = showError('Заголовок обязателен');
        } else {
            // Проверка владельца записи
            if ($id) {
                $stmt = $db->prepare("SELECT user_id FROM records WHERE id = ?");
                $stmt->execute([$id]);
                $record = $stmt->fetch();
                if (!$record || ($record['user_id'] != $userId && !$isAdmin)) {
                    $message = showError('Доступ запрещён');
                }
            }
            
            if (!$message) {
                $image = $_POST['old_image'] ?? '';
                
                // Загрузка изображения
                if (!empty($_FILES['image']['name'])) {
                    $upload = uploadFile($_FILES['image'], 'records');
                    if (isset($upload['error'])) {
                        $message = showError($upload['error']);
                    } else {
                        if ($image) deleteFile($image);
                        $image = $upload['path'];
                    }
                }
                
                if (!$message) {
                    if ($id) {
                        // Обновление (админ может редактировать любые, пользователь - только свои)
                        if ($isAdmin) {
                            $stmt = $db->prepare("UPDATE records SET title=?, content=?, image=? WHERE id=?");
                            $stmt->execute([$title, $content, $image, $id]);
                        } else {
                            $stmt = $db->prepare("UPDATE records SET title=?, content=?, image=? WHERE id=? AND user_id=?");
                            $stmt->execute([$title, $content, $image, $id, $userId]);
                        }
                        $message = showSuccess('Запись обновлена');
                    } else {
                        // Создание
                        $stmt = $db->prepare("INSERT INTO records (title, content, user_id, image, status) VALUES (?, ?, ?, ?, 'active')");
                        $stmt->execute([$title, $content, $userId, $image]);
                        $message = showSuccess('Запись создана');
                    }
                    $action = 'list';
                }
            }
        }
    }
}

// Удаление
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Получаем запись для удаления изображения
    $stmt = $db->prepare("SELECT image, user_id FROM records WHERE id = ?");
    $stmt->execute([$id]);
    $record = $stmt->fetch();
    
    if ($record && ($record['user_id'] == $userId || $isAdmin)) {
        if ($record['image']) {
            deleteFile($record['image']);
        }
        
        if ($isAdmin) {
            $db->prepare("DELETE FROM records WHERE id = ?")->execute([$id]);
        } else {
            $db->prepare("DELETE FROM records WHERE id = ? AND user_id = ?")->execute([$id, $userId]);
        }
        $message = showSuccess('Запись удалена');
    } else {
        $message = showError('Доступ запрещён');
    }
    $action = 'list';
}

echo getHeader('Мои записи');
?>

<div class="row">
    <div class="col-lg-8">
        <?= $message ?>
        
        <?php if ($action === 'edit' || $action === 'create'): ?>
            <?php
            $editId = ($action === 'edit' && isset($_GET['id'])) ? intval($_GET['id']) : 0;
            $editRecord = ['id' => '', 'title' => '', 'content' => '', 'image' => ''];
            
            if ($editId) {
                $stmt = $db->prepare("SELECT * FROM records WHERE id = ?");
                $stmt->execute([$editId]);
                $editRecord = $stmt->fetch();
                
                if (!$editRecord || ($editRecord['user_id'] != $userId && !$isAdmin)) {
                    echo showError('Доступ запрещён');
                    $action = 'list';
                }
            }
            ?>
            
            <?php if ($action !== 'list'): ?>
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><?= $editId ? '✏️ Редактирование' : '📝 Новая запись' ?></h5>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= $editRecord['id'] ?>">
                        <input type="hidden" name="old_image" value="<?= htmlspecialchars($editRecord['image'] ?? '') ?>">
                        
                        <div class="mb-3">
                            <label class="form-label">Заголовок *</label>
                            <input type="text" name="title" class="form-control" 
                                   value="<?= htmlspecialchars($editRecord['title'] ?? '') ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Содержание</label>
                            <textarea name="content" class="form-control" rows="6"><?= htmlspecialchars($editRecord['content'] ?? '') ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Изображение</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                            <?php if (!empty($editRecord['image'])): ?>
                            <div class="mt-2">
                                <img src="<?= htmlspecialchars($editRecord['image']) ?>" height="150" class="img-thumbnail">
                                <div class="form-text">Загрузите новое для замены</div>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" name="save_record" class="btn btn-primary">💾 Сохранить</button>
                            <a href="records.php" class="btn btn-secondary">← Назад</a>
                        </div>
                    </form>
                </div>
            </div>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2>📝 Мои записи</h2>
                <a href="?action=create" class="btn btn-primary">+ Новая запись</a>
            </div>
            
            <?php
            $page = max(1, intval($_GET['page'] ?? 1));
            $perPage = 10;
            $offset = ($page - 1) * $perPage;
            
            if ($isAdmin) {
                $stmt = $db->prepare("SELECT r.*, u.login as author FROM records r JOIN users u ON r.user_id = u.id ORDER BY r.created_at DESC LIMIT ? OFFSET ?");
                $stmt->execute([$perPage, $offset]);
                $total = $db->query("SELECT COUNT(*) FROM records")->fetchColumn();
            } else {
                $stmt = $db->prepare("SELECT * FROM records WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
                $stmt->execute([$userId, $perPage, $offset]);
                $total = $db->prepare("SELECT COUNT(*) FROM records WHERE user_id = ?");
                $total->execute([$userId]);
                $total = $total->fetchColumn();
            }
            $records = $stmt->fetchAll();
            ?>
            
            <?php if (empty($records)): ?>
                <div class="alert alert-info">У вас пока нет записей. <a href="?action=create">Создайте первую!</a></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Заголовок</th>
                                <?php if ($isAdmin): ?><th>Автор</th><?php endif; ?>
                                <th>Статус</th>
                                <th>Дата</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $r): ?>
                            <tr>
                                <td><?= $r['id'] ?></td>
                                <td><?= htmlspecialchars(mb_substr($r['title'], 0, 40)) ?><?= mb_strlen($r['title']) > 40 ? '...' : '' ?></td>
                                <?php if ($isAdmin): ?><td><?= htmlspecialchars($r['author']) ?></td><?php endif; ?>
                                <td>
                                    <span class="badge bg-<?= $r['status'] === 'active' ? 'success' : 'secondary' ?>">
                                        <?= $r['status'] === 'active' ? 'Активна' : 'Неактивна' ?>
                                    </span>
                                </td>
                                <td><?= date('d.m.Y', strtotime($r['created_at'])) ?></td>
                                <td>
                                    <a href="?action=edit&id=<?= $r['id'] ?>" class="btn btn-sm btn-warning">✏️</a>
                                    <a href="?delete=1&id=<?= $r['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Удалить эту запись?')">🗑️</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?= getPagination($page, $total, $perPage) ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">📊 Информация</div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item">
                    Пользователь: <strong><?= htmlspecialchars($_SESSION['user_login']) ?></strong>
                </li>
                <li class="list-group-item">
                    Всего записей: 
                    <span class="badge bg-primary">
                        <?= $isAdmin ? $db->query("SELECT COUNT(*) FROM records")->fetchColumn() : 
                            $db->prepare("SELECT COUNT(*) FROM records WHERE user_id = ?")->execute([$userId]) && $db->prepare("SELECT COUNT(*) FROM records WHERE user_id = ?")->fetchColumn() ?>
                    </span>
                </li>
                <li class="list-group-item">
                    Роль: 
                    <span class="badge bg-<?= $isAdmin ? 'danger' : 'primary' ?>">
                        <?= $isAdmin ? '👑 Администратор' : '👤 Пользователь' ?>
                    </span>
                </li>
            </ul>
        </div>
    </div>
</div>

<?= getFooter(); ?>
