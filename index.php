<?php
// ============================================
// ГЛАВНАЯ СТРАНИЦА
// ============================================

require_once 'functions.php';

$db = getDB();
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 6;
$offset = ($page - 1) * $perPage;

// Получение записей
$stmt = $db->prepare("
    SELECT r.*, u.login as author 
    FROM records r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.status = 'active' 
    ORDER BY r.created_at DESC 
    LIMIT ? OFFSET ?
");
$stmt->execute([$perPage, $offset]);
$records = $stmt->fetchAll();

// Подсчёт для пагинации
$total = $db->query("SELECT COUNT(*) FROM records WHERE status = 'active'")->fetchColumn();

echo getHeader('Главная');
?>

<div class="row">
    <div class="col-lg-8">
        <h1 class="mb-4">📋 Последние записи</h1>
        
        <?php if (empty($records)): ?>
            <div class="alert alert-info">Пока нет записей</div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($records as $record): ?>
                <div class="col-md-6 mb-4">
                    <div class="card h-100 shadow-sm">
                        <?php if ($record['image']): ?>
                        <img src="<?= htmlspecialchars($record['image']) ?>" class="card-img-top" alt="" style="height: 200px; object-fit: cover;">
                        <?php else: ?>
                        <div class="bg-light text-center py-5">
                            <span class="text-muted">📝</span>
                        </div>
                        <?php endif; ?>
                        <div class="card-body">
                            <h5 class="card-title"><?= htmlspecialchars($record['title']) ?></h5>
                            <p class="card-text text-muted"><?= mb_substr(strip_tags($record['content']), 0, 100) ?>...</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    👤 <?= htmlspecialchars($record['author']) ?> • 
                                    <?= date('d.m.Y', strtotime($record['created_at'])) ?>
                                </small>
                            </div>
                        </div>
                        <div class="card-footer bg-transparent">
                            <a href="record.php?id=<?= $record['id'] ?>" class="btn btn-sm btn-outline-primary">Подробнее</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <?= getPagination($page, $total, $perPage) ?>
        <?php endif; ?>
    </div>
    
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header">👋 Добро пожаловать</div>
            <div class="card-body">
                <?php if (isLoggedIn()): ?>
                    <p>Привет, <strong><?= htmlspecialchars($_SESSION['user_login']) ?></strong>!</p>
                    <a href="records.php" class="btn btn-primary btn-sm">Мои записи</a>
                    <?php if (isAdmin()): ?>
                        <a href="admin.php" class="btn btn-warning btn-sm">Админ-панель</a>
                    <?php endif; ?>
                <?php else: ?>
                    <p>Войдите или зарегистрируйтесь для создания записей</p>
                    <a href="auth.php?action=login" class="btn btn-primary btn-sm">Войти</a>
                    <a href="auth.php?action=register" class="btn btn-outline-primary btn-sm">Регистрация</a>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">📊 Статистика</div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item d-flex justify-content-between">
                    <span>Пользователей</span>
                    <span class="badge bg-primary"><?= $db->query("SELECT COUNT(*) FROM users")->fetchColumn() ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                    <span>Записей</span>
                    <span class="badge bg-success"><?= $db->query("SELECT COUNT(*) FROM records")->fetchColumn() ?></span>
                </li>
            </ul>
        </div>
    </div>
</div>

<?= getFooter(); ?>
