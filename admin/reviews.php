<?php
// ============================================================
// admin/reviews.php — Manage All Reviews
// ============================================================
$pageTitle = 'All Reviews';
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('admin');

$activeNav = 'reviews';

// Delete review
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM reviews WHERE id=?")->execute([intval($_GET['delete'])]);
    redirect(BASE_URL . 'admin/reviews.php', 'Review deleted.', 'info');
}

$reviews = $pdo->query("
    SELECT r.*, e.name AS editor_name, c.name AS client_name
    FROM reviews r
    JOIN users e ON e.id = r.editor_id
    JOIN users c ON c.id = r.client_id
    ORDER BY r.created_at DESC
")->fetchAll();

require_once 'layout_top.php';
?>

<div class="mb-4">
    <h2 class="mb-1">All Reviews</h2>
    <p class="text-muted-ec"><?= count($reviews) ?> review<?= count($reviews) != 1 ? 's' : '' ?></p>
</div>

<div class="dash-card">
    <table class="ec-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Client</th>
                <th>Editor</th>
                <th>Rating</th>
                <th>Review</th>
                <th>Date</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($reviews)): ?>
            <tr><td colspan="7" class="text-center text-muted-ec py-4">No reviews yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($reviews as $r): ?>
            <tr>
                <td class="text-muted-ec"><?= $r['id'] ?></td>
                <td><strong><?= e($r['client_name']) ?></strong></td>
                <td><?= e($r['editor_name']) ?></td>
                <td>
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="bi bi-star<?= $i <= $r['rating'] ? '-fill' : '' ?> star-rating" style="font-size:0.8rem"></i>
                    <?php endfor; ?>
                    <span class="ms-1 text-accent"><?= $r['rating'] ?>/5</span>
                </td>
                <td>
                    <span class="text-muted-ec small" title="<?= e($r['review_text']) ?>">
                        <?= e(substr($r['review_text'] ?? '', 0, 60)) ?><?= strlen($r['review_text'] ?? '') > 60 ? '…' : '' ?>
                    </span>
                </td>
                <td><small class="text-muted-ec"><?= date('M j, Y', strtotime($r['created_at'])) ?></small></td>
                <td>
                    <a href="?delete=<?= $r['id'] ?>" class="btn btn-sm btn-outline-danger"
                       data-confirm="Delete this review?">
                        <i class="bi bi-trash"></i>
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once 'layout_bottom.php'; ?>
