<?php
// ============================================================
// editor/messages.php — View Inbox
// ============================================================
$pageTitle = 'My Messages';
require_once '../includes/header.php';
requireRole('editor');

$uid = $_SESSION['user_id'];

// Mark all as read
$pdo->prepare("UPDATE messages SET is_read=1 WHERE receiver_id=?")->execute([$uid]);

// Get thread view: unique senders with latest message
$threads = $pdo->prepare("
    SELECT m.*, u.name AS sender_name, u.profile_picture,
           (SELECT COUNT(*) FROM messages m2 WHERE m2.sender_id = m.sender_id AND m2.receiver_id = ? AND m2.is_read=0) AS unread
    FROM messages m
    JOIN users u ON u.id = m.sender_id
    WHERE m.receiver_id = ?
    AND m.id = (
        SELECT MAX(m3.id) FROM messages m3
        WHERE m3.sender_id = m.sender_id AND m3.receiver_id = ?
    )
    ORDER BY m.sent_at DESC
");
$threads->execute([$uid, $uid, $uid]);
$threads = $threads->fetchAll();

// Selected thread
$selectedId  = intval($_GET['from'] ?? 0);
$conversation = [];
$senderUser   = null;
if ($selectedId) {
    $allMsgs = $pdo->prepare("
        SELECT m.*, u.name AS sender_name
        FROM messages m JOIN users u ON u.id = m.sender_id
        WHERE (m.sender_id = ? AND m.receiver_id = ?)
           OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.sent_at ASC
    ");
    $allMsgs->execute([$uid, $selectedId, $selectedId, $uid]);
    $conversation = $allMsgs->fetchAll();

    $senderStmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
    $senderStmt->execute([$selectedId]);
    $senderUser = $senderStmt->fetch();

    // Mark read
    $pdo->prepare("UPDATE messages SET is_read=1 WHERE sender_id=? AND receiver_id=?")->execute([$selectedId, $uid]);
}

// Reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $selectedId) {
    $reply = trim($_POST['reply'] ?? '');
    if ($reply !== '') {
        $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?,?,?)")
            ->execute([$uid, $selectedId, $reply]);
        redirect(BASE_URL . "editor/messages.php?from=$selectedId");
    }
}
?>

<div class="dashboard-wrapper">
    <div class="container">
        <?php flash(); ?>
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-0">Messages</h2>
                <p class="text-muted-ec mb-0"><?= count($threads) ?> conversation<?= count($threads) != 1 ? 's' : '' ?></p>
            </div>
            <a href="<?= BASE_URL ?>editor/dashboard.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Dashboard
            </a>
        </div>

        <div class="row g-4">
            <!-- Thread List -->
            <div class="col-lg-4">
                <div class="dash-card" style="position:sticky;top:80px">
                    <div class="dash-card-header"><h5>Inbox</h5></div>
                    <div>
                        <?php if (empty($threads)): ?>
                            <p class="text-muted-ec text-center p-4 mb-0">No messages yet.</p>
                        <?php else: ?>
                            <?php foreach ($threads as $t): ?>
                            <a href="?from=<?= $t['sender_id'] ?>"
                               class="d-block p-3 text-decoration-none border-bottom"
                               style="border-color:var(--ec-border)!important;background:<?= $selectedId == $t['sender_id'] ? 'rgba(245,166,35,0.06)' : 'transparent' ?>;transition:background 0.2s">
                                <div class="d-flex gap-2 align-items-center">
                                    <div class="nav-avatar-placeholder flex-shrink-0">
                                        <?= strtoupper(substr($t['sender_name'], 0, 1)) ?>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="d-flex justify-content-between">
                                            <strong class="small"><?= e($t['sender_name']) ?></strong>
                                            <small class="text-muted-ec"><?= date('M j', strtotime($t['sent_at'])) ?></small>
                                        </div>
                                        <p class="small text-muted-ec mb-0 text-truncate"><?= e($t['message']) ?></p>
                                    </div>
                                </div>
                            </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Conversation View -->
            <div class="col-lg-8">
                <?php if ($selectedId && $senderUser): ?>
                <div class="dash-card">
                    <div class="dash-card-header">
                        <div class="d-flex align-items-center gap-2">
                            <div class="nav-avatar-placeholder"><?= strtoupper(substr($senderUser['name'],0,1)) ?></div>
                            <h5 class="mb-0"><?= e($senderUser['name']) ?></h5>
                        </div>
                        <a href="<?= BASE_URL ?>editor_profile.php?id=<?= $selectedId ?>" target="_blank"
                           class="btn btn-outline-ec btn-sm">View Profile</a>
                    </div>
                    <div class="p-4" style="max-height:500px;overflow-y:auto">
                        <?php foreach ($conversation as $msg): ?>
                        <div class="mb-3 d-flex <?= $msg['sender_id'] == $uid ? 'justify-content-end' : '' ?>">
                            <div style="max-width:75%">
                                <div class="rounded p-3" style="background:<?= $msg['sender_id'] == $uid ? 'rgba(245,166,35,0.12);border:1px solid rgba(245,166,35,0.25)' : 'var(--ec-surface-2)' ?>">
                                    <p class="mb-1 small"><?= nl2br(e($msg['message'])) ?></p>
                                </div>
                                <small class="text-muted-ec"><?= date('M j, g:i A', strtotime($msg['sent_at'])) ?></small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <!-- Reply -->
                    <div class="p-4 border-top" style="border-color:var(--ec-border)!important">
                        <form method="POST" class="d-flex gap-2">
                            <textarea name="reply" class="form-control" rows="2"
                                placeholder="Type a reply..." required style="resize:none"></textarea>
                            <button type="submit" class="btn btn-ec align-self-end px-3">
                                <i class="bi bi-send-fill"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <?php else: ?>
                <div class="dash-card p-5 text-center">
                    <i class="bi bi-chat-dots" style="font-size:3rem;color:var(--ec-text-muted)"></i>
                    <h5 class="mt-3">Select a Conversation</h5>
                    <p class="text-muted-ec">Choose a message from your inbox to read it.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
