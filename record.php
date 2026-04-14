<?php
// ============================================
// ПРОСМОТР ОДНОЙ ЗАПИСИ
// ============================================

require_once 'functions.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    redirect('index.php');
}

$db = getDB();
$stmt = $db->prepare("
    SELECT r.*, u.login as author 
    FROM records r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.id = ? AND r.status = 'active'
");
$stmt->execute([$id]);
$record = $stmt->fetch();

if (!$record) {
    echo getHeader('Запись не найдена');
    echo '<div class="alert alert-warning">Запись не найдена или неактивна</div>';
    echo '<a href="index.php" class="btn btn-primary">← На главную</a>';
    echo getFooter();
    exit;
}

echo getHeader(htmlspecialchars($record['title']));
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Главная</a></li>
                <li class="breadcrumb-item active"><?= htmlspecialchars(mb_substr($record['title'], 0, 50)) ?><?= mb_strlen($record['title']) > 50 ? '...' : '' ?></li>
            </ol>
        </nav>
        
        <article class="card shadow">
            <?php if ($record['image']): ?>
            <img src="<?= htmlspecialchars($record['image']) ?>" class="card-img-top" alt="" style="max-height: 400px; object-fit: cover;">
            <?php endif; ?>
            
            <div class="card-body">
                <h1 class="card-title"><?= htmlspecialchars($record['title']) ?></h1>
                
                <div class="text-muted mb-3">
                    👤 <a href="#"><?= htmlspecialchars($record['author']) ?></a> • 
                    📅 <?= date('d.m.Y H:i', strtotime($record['created_at'])) ?>
                </div>
                
                <hr>
                
                <div class="card-text" style="white-space: pre-wrap;">
                    <?= nl2br(htmlspecialchars($record['content'])) ?>
                </div>
            </div>
            
            <div class="card-footer bg-transparent">
                <a href="index.php" class="btn btn-secondary">← Назад</a>
                
                <?php if (isLoggedIn() && ($record['user_id'] == $_SESSION['user_id'] || isAdmin())): ?>
                <a href="records.php?action=edit&id=<?= $record['id'] ?>" class="btn btn-warning">✏️ Редактировать</a>
                <?php endif; ?>
            </div>
        </article>
    </div>
</div>

<?= getFooter(); ?>
