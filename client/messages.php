<?php
// ============================================================
// client/messages.php — Client Message Threads
// ============================================================
$pageTitle = 'My Messages';
require_once '../includes/header.php';
requireRole('client');

$uid = $_SESSION['user_id'];

// All editors the client has messaged
$threads = $pdo->prepare("
    SELECT m.receiver_id AS editor_id, u.name AS editor_name,
           MAX(m.sent_at) AS last_time,
           (SELECT message FROM messages WHERE sender_id=? AND receiver_id=m.receiver_id ORDER BY sent_at DESC LIMIT 1) AS last_msg
    FROM messages m JOIN users u ON u.id = m.receiver_id
    WHERE m.sender_id = ?
    GROUP BY m.receiver_id
    ORDER BY last_time DESC
");
$threads->execute([$uid, $uid]);
$threads = $threads->fetchAll();

// Also add editors who replied to client
$replies = $pdo->prepare("
    SELECT m.sender_id AS editor_id, u.name AS editor_name,
           MAX(m.sent_at) AS last_time, m.message AS last_msg
    FROM messages m JOIN users u ON u.id = m.sender_id
    WHERE m.receiver_id = ? AND u.role = 'editor'
    GROUP BY m.sender_id
    ORDER BY last_time DESC
");
$replies->execute([$uid]);
// Merge without duplicates
$existing = array_column($threads, 'editor_id');
foreach ($replies->fetchAll() as $r) {
    if (!in_array($r['editor_id'], $existing)) {
        $threads[] = $r;
        $existing[] = $r['editor_id'];
    }
}

// Selected conversation
$toId        = intval($_GET['to'] ?? 0);
$conversation = [];
$editorUser   = null;
if ($toId) {
    $conv = $pdo->prepare("
        SELECT m.*, u.name AS sender_name
        FROM messages m JOIN users u ON u.id = m.sender_id
        WHERE (m.sender_id=? AND m.receiver_id=?)
           OR (m.sender_id=? AND m.receiver_id=?)
        ORDER BY m.sent_at ASC
    ");
    $conv->execute([$uid, $toId, $toId, $uid]);
    $conversation = $conv->fetchAll();

    $eu = $pdo->prepare("SELECT * FROM users WHERE id=?");
    $eu->execute([$toId]);
    $editorUser = $eu->fetch();
}

// Send message from this page too
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $toId) {
    $msg = trim($_POST['message'] ?? '');
    if ($msg !== '') {
        $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?,?,?)")
            ->execute([$uid, $toId, $msg]);
        redirect(BASE_URL . "client/messages.php?to=$toId");
    }
}
?>

<div class="dashboard-wrapper">
    <div class="container">
        <?php flash(); ?>
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-0">Messages</h2>
                <p class="text-muted-ec mb-0">Your editor conversations</p>
            </div>
            <a href="<?= BASE_URL ?>client/dashboard.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Dashboard
            </a>
        </div>

        <div class="row g-4">
            <!-- Threads -->
            <div class="col-lg-4">
                <div class="dash-card" style="position:sticky;top:80px">
                    <div class="dash-card-header"><h5>Conversations</h5></div>
                    <div>
                        <?php if (empty($threads)): ?>
                            <div class="p-4 text-center">
                                <p class="text-muted-ec mb-2">No conversations yet.</p>
                                <a href="<?= BASE_URL ?>editors.php" class="btn btn-ec btn-sm">Find Editors</a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($threads as $t): ?>
                            <a href="?to=<?= $t['editor_id'] ?>"
                               class="d-block p-3 border-bottom text-decoration-none"
                               style="border-color:var(--ec-border)!important;background:<?= $toId == $t['editor_id'] ? 'rgba(245,166,35,0.06)' : 'transparent' ?>">
                                <div class="d-flex gap-2 align-items-center">
                                    <div class="nav-avatar-placeholder flex-shrink-0">
                                        <?= strtoupper(substr($t['editor_name'], 0, 1)) ?>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="d-flex justify-content-between">
                                            <strong class="small"><?= e($t['editor_name']) ?></strong>
                                            <small class="text-muted-ec"><?= date('M j', strtotime($t['last_time'])) ?></small>
                                        </div>
                                        <p class="small text-muted-ec mb-0 text-truncate"><?= e($t['last_msg']) ?></p>
                                    </div>
                                </div>
                            </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Conversation -->
            <div class="col-lg-8">
                <?php if ($toId && $editorUser): ?>
                <div class="dash-card">
                    <div class="dash-card-header">
                        <div class="d-flex align-items-center gap-2">
                            <div class="nav-avatar-placeholder"><?= strtoupper(substr($editorUser['name'],0,1)) ?></div>
                            <h5 class="mb-0"><?= e($editorUser['name']) ?></h5>
                        </div>
                        <a href="<?= BASE_URL ?>editor_profile.php?id=<?= $toId ?>" target="_blank"
                           class="btn btn-outline-ec btn-sm">View Profile</a>
                    </div>
                    <div class="p-4" style="max-height:460px;overflow-y:auto" id="chat-body">
                        <?php foreach ($conversation as $msg): ?>
                        <div class="mb-3 d-flex <?= $msg['sender_id'] == $uid ? 'justify-content-end' : '' ?>">
                            <div style="max-width:75%">
                                <div class="rounded p-3" style="background:<?= $msg['sender_id'] == $uid
                                    ? 'rgba(245,166,35,0.12);border:1px solid rgba(245,166,35,0.25)'
                                    : 'var(--ec-surface-2)' ?>">
                                    <p class="mb-1 small"><?= nl2br(e($msg['message'])) ?></p>
                                </div>
                                <small class="text-muted-ec"><?= date('M j, g:i A', strtotime($msg['sent_at'])) ?></small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="p-4 border-top" style="border-color:var(--ec-border)!important">
                        <form method="POST" class="d-flex gap-2">
                            <textarea name="message" class="form-control" rows="2"
                                placeholder="Type a message..." required style="resize:none"></textarea>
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
                    <p class="text-muted-ec">Or <a href="<?= BASE_URL ?>editors.php" class="text-accent">browse editors</a> to start one.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Scroll chat to bottom
const chatBody = document.getElementById('chat-body');
if (chatBody) chatBody.scrollTop = chatBody.scrollHeight;
</script>

<?php require_once '../includes/footer.php'; ?>
