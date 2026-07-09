<?php
// ============================================================
// admin/portfolios.php — Manage All Portfolios
// ============================================================
$pageTitle = 'Manage Portfolios';
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('admin');

$activeNav = 'portfolios';

// Delete portfolio item
if (isset($_GET['delete'])) {
    $delId   = intval($_GET['delete']);
    $delStmt = $pdo->prepare("SELECT * FROM portfolios WHERE id=?");
    $delStmt->execute([$delId]);
    $item = $delStmt->fetch();
    if ($item) {
        $path = UPLOAD_PATH . 'portfolios/' . $item['file_path'];
        if (file_exists($path)) unlink($path);
        $pdo->prepare("DELETE FROM portfolios WHERE id=?")->execute([$delId]);
        redirect(BASE_URL . 'admin/portfolios.php', 'Portfolio item deleted.', 'info');
    }
}

$page    = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;
$offset  = ($page - 1) * $perPage;
$total   = $pdo->query("SELECT COUNT(*) FROM portfolios")->fetchColumn();
$pages   = ceil($total / $perPage);

$items = $pdo->prepare("
    SELECT p.*, u.name AS editor_name
    FROM portfolios p JOIN users u ON u.id = p.editor_id
    ORDER BY p.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$items->execute();
$items = $items->fetchAll();

require_once 'layout_top.php';
?>

<div class="mb-4">
    <h2 class="mb-1">Portfolios</h2>
    <p class="text-muted-ec"><?= $total ?> portfolio item<?= $total != 1 ? 's' : '' ?></p>
</div>

<div class="row g-3">
    <?php if (empty($items)): ?>
        <div class="col-12 text-center text-muted-ec py-5">No portfolio items uploaded yet.</div>
    <?php endif; ?>
    <?php foreach ($items as $item): ?>
    <div class="col-lg-3 col-md-4 col-sm-6">
        <div class="ec-card">
            <?php if ($item['file_type'] === 'video'): ?>
                <div class="portfolio-video-thumb" style="height:140px">
                    <i class="bi bi-play-circle-fill"></i>
                </div>
            <?php else: ?>
                <img src="<?= BASE_URL ?>uploads/portfolios/<?= e($item['file_path']) ?>"
                     style="width:100%;height:140px;object-fit:cover" alt="">
            <?php endif; ?>
            <div class="p-3">
                <strong class="d-block small mb-1"><?= e($item['title'] ?: 'Untitled') ?></strong>
                <small class="text-muted-ec">by <?= e($item['editor_name']) ?></small><br>
                <small class="text-muted-ec"><?= date('M j, Y', strtotime($item['created_at'])) ?></small>
                <div class="d-flex gap-2 mt-2">
                    <a href="<?= BASE_URL ?>uploads/portfolios/<?= e($item['file_path']) ?>"
                       target="_blank" class="btn btn-sm btn-outline-ec flex-fill">
                        <i class="bi bi-eye"></i>
                    </a>
                    <a href="?delete=<?= $item['id'] ?>" class="btn btn-sm btn-outline-danger flex-fill"
                       data-confirm="Delete this portfolio item?">
                        <i class="bi bi-trash"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php if ($pages > 1): ?>
<nav class="mt-4 d-flex justify-content-center">
    <ul class="pagination">
        <?php for ($p = 1; $p <= $pages; $p++): ?>
        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
            <a class="page-link" href="?page=<?= $p ?>"><?= $p ?></a>
        </li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>

<?php require_once 'layout_bottom.php'; ?>
