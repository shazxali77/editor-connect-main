<?php
// ============================================================
// client/dashboard.php — Client Dashboard
// ============================================================
$pageTitle = 'Client Dashboard';
require_once '../includes/header.php';
requireRole('client');

$uid = $_SESSION['user_id'];

// Stats
$msgSentStmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE sender_id = ?");
$msgSentStmt->execute([$uid]);
$msgSent = $msgSentStmt->fetchColumn();

$msgRecvStmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ?");
$msgRecvStmt->execute([$uid]);
$msgRecv = $msgRecvStmt->fetchColumn();

$reviewStmt = $pdo->prepare("SELECT COUNT(*) FROM reviews WHERE client_id = ?");
$reviewStmt->execute([$uid]);
$reviewCount = $reviewStmt->fetchColumn();

// Recent sent messages with editor info
$sentMsgs = $pdo->prepare("
    SELECT m.*, u.name AS receiver_name, u.id AS receiver_id
    FROM messages m JOIN users u ON u.id = m.receiver_id
    WHERE m.sender_id = ?
    GROUP BY m.receiver_id
    ORDER BY MAX(m.sent_at) DESC
    LIMIT 5
");
$sentMsgs->execute([$uid]);
$threads = $sentMsgs->fetchAll();
?>

<div class="dashboard-wrapper">
    <div class="container">
        <?php flash(); ?>
        <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-3">
            <div>
                <h2>Welcome, <?= e($_SESSION['name']) ?>! 👋</h2>
                <p class="text-muted-ec mb-0">Manage your editor connections and messages.</p>
            </div>
            <a href="<?= BASE_URL ?>editors.php" class="btn btn-ec">
                <i class="bi bi-search me-2"></i>Find Editors
            </a>
        </div>

        <!-- Stats -->
        <div class="row g-3 mb-4">
            <div class="col-lg-4 col-md-4">
                <div class="dash-stat-card">
                    <div class="dash-stat-icon blue"><i class="bi bi-send"></i></div>
                    <div>
                        <div class="dash-stat-number"><?= $msgSent ?></div>
                        <div class="dash-stat-label">Messages Sent</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-4">
                <div class="dash-stat-card">
                    <div class="dash-stat-icon gold"><i class="bi bi-chat-left-dots"></i></div>
                    <div>
                        <div class="dash-stat-number"><?= $msgRecv ?></div>
                        <div class="dash-stat-label">Replies Received</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-4">
                <div class="dash-stat-card">
                    <div class="dash-stat-icon green"><i class="bi bi-star-fill"></i></div>
                    <div>
                        <div class="dash-stat-number"><?= $reviewCount ?></div>
                        <div class="dash-stat-label">Reviews Given</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Active Conversations -->
            <div class="col-lg-7">
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h5><i class="bi bi-chat-dots me-2 text-accent"></i>Active Conversations</h5>
                        <a href="<?= BASE_URL ?>client/messages.php" class="btn btn-outline-ec btn-sm">View All</a>
                    </div>
                    <div class="p-3">
                        <?php if (empty($threads)): ?>
                            <div class="text-center py-4">
                                <p class="text-muted-ec mb-3">You haven't contacted any editors yet.</p>
                                <a href="<?= BASE_URL ?>editors.php" class="btn btn-ec btn-sm">Browse Editors</a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($threads as $t): ?>
                            <a href="<?= BASE_URL ?>client/messages.php?to=<?= $t['receiver_id'] ?>"
                               class="message-card d-block text-decoration-none mb-2">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="nav-avatar-placeholder flex-shrink-0">
                                        <?= strtoupper(substr($t['receiver_name'], 0, 1)) ?>
                                    </div>
                                    <div class="flex-1">
                                        <strong class="d-block"><?= e($t['receiver_name']) ?></strong>
                                        <span class="small text-muted-ec text-truncate d-block"><?= e($t['message']) ?></span>
                                    </div>
                                    <small class="text-muted-ec flex-shrink-0"><?= date('M j', strtotime($t['sent_at'])) ?></small>
                                </div>
                            </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="col-lg-5">
                <div class="dash-card mb-4">
                    <div class="dash-card-header"><h5>Quick Actions</h5></div>
                    <div class="p-3 d-flex flex-column gap-2">
                        <a href="<?= BASE_URL ?>editors.php" class="btn btn-outline-ec text-start">
                            <i class="bi bi-search me-2"></i>Browse All Editors
                        </a>
                        <a href="<?= BASE_URL ?>client/messages.php" class="btn btn-outline-ec text-start">
                            <i class="bi bi-envelope me-2"></i>View All Messages
                        </a>
                        <a href="<?= BASE_URL ?>client/profile.php" class="btn btn-outline-ec text-start">
                            <i class="bi bi-person-gear me-2"></i>Edit My Profile
                        </a>
                    </div>
                </div>

                <!-- Tips -->
                <div class="dash-card">
                    <div class="dash-card-header"><h5>💡 Tips</h5></div>
                    <div class="p-3">
                        <ul class="list-unstyled mb-0">
                            <li class="mb-2 d-flex gap-2"><i class="bi bi-check-circle-fill text-accent mt-1"></i>
                                <span class="small text-muted-ec">Search editors by skill to find the best match.</span></li>
                            <li class="mb-2 d-flex gap-2"><i class="bi bi-check-circle-fill text-accent mt-1"></i>
                                <span class="small text-muted-ec">View portfolios before reaching out.</span></li>
                            <li class="d-flex gap-2"><i class="bi bi-check-circle-fill text-accent mt-1"></i>
                                <span class="small text-muted-ec">Leave reviews to help other clients.</span></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
