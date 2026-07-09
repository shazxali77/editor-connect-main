<?php
// ============================================================
// admin/messages.php — View All Messages
// ============================================================
$pageTitle = 'All Messages';
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('admin');

$activeNav = 'messages';

// Delete message
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM messages WHERE id=?")->execute([intval($_GET['delete'])]);
    redirect(BASE_URL . 'admin/messages.php', 'Message deleted.', 'info');
}

$page    = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;
$offset  = ($page - 1) * $perPage;
$total   = $pdo->query("SELECT COUNT(*) FROM messages")->fetchColumn();
$pages   = ceil($total / $perPage);

$msgs = $pdo->prepare("
    SELECT m.*, s.name AS sender_name, r.name AS receiver_name
    FROM messages m
    JOIN users s ON s.id = m.sender_id
    JOIN users r ON r.id = m.receiver_id
    ORDER BY m.sent_at DESC
    LIMIT $perPage OFFSET $offset
");
$msgs->execute();
$msgs = $msgs->fetchAll();

require_once 'layout_top.php';
?>

<div class="mb-4">
    <h2 class="mb-1">All Messages</h2>
    <p class="text-muted-ec"><?= $total ?> message<?= $total != 1 ? 's' : '' ?> on the platform</p>
</div>

<div class="dash-card">
    <table class="ec-table">
        <thead>
            <tr>
                <th>#</th>
                <th>From</th>
                <th>To</th>
                <th>Message</th>
                <th>Date</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($msgs)): ?>
            <tr><td colspan="7" class="text-center text-muted-ec py-4">No messages yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($msgs as $m): ?>
            <tr>
                <td class="text-muted-ec"><?= $m['id'] ?></td>
                <td><strong><?= e($m['sender_name']) ?></strong></td>
                <td><?= e($m['receiver_name']) ?></td>
                <td>
                    <span title="<?= e($m['message']) ?>" style="cursor:help">
                        <?= e(substr($m['message'], 0, 60)) ?><?= strlen($m['message']) > 60 ? '…' : '' ?>
                    </span>
                </td>
                <td><small class="text-muted-ec"><?= date('M j, Y g:i A', strtotime($m['sent_at'])) ?></small></td>
                <td>
                    <?php if ($m['is_read']): ?>
                        <span class="skill-badge" style="background:rgba(46,204,113,0.1);color:var(--ec-success);border-color:rgba(46,204,113,0.3)">Read</span>
                    <?php else: ?>
                        <span class="skill-badge" style="background:rgba(231,76,60,0.1);color:var(--ec-danger);border-color:rgba(231,76,60,0.3)">Unread</span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="?delete=<?= $m['id'] ?>" class="btn btn-sm btn-outline-danger"
                       data-confirm="Delete this message?">
                        <i class="bi bi-trash"></i>
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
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
