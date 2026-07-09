<?php
// ============================================================
// editor/dashboard.php — Editor Dashboard
// ============================================================
$pageTitle = 'Editor Dashboard';
require_once '../includes/header.php';
requireRole('editor');

$uid = $_SESSION['user_id'];

// Stats
$portCount = $pdo->prepare("SELECT COUNT(*) FROM portfolios WHERE editor_id = ?");
$portCount->execute([$uid]);
$portfolioCount = $portCount->fetchColumn();

$msgCount = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ?");
$msgCount->execute([$uid]);
$messageCount = $msgCount->fetchColumn();

$unreadMsg = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
$unreadMsg->execute([$uid]);
$unreadCount = $unreadMsg->fetchColumn();

$revStmt = $pdo->prepare("SELECT COALESCE(AVG(rating),0) AS avg, COUNT(*) AS cnt FROM reviews WHERE editor_id = ?");
$revStmt->execute([$uid]);
$revData = $revStmt->fetch();

// Recent messages
$recentMsg = $pdo->prepare("
    SELECT m.*, u.name AS sender_name
    FROM messages m JOIN users u ON u.id = m.sender_id
    WHERE m.receiver_id = ?
    ORDER BY m.sent_at DESC LIMIT 5
");
$recentMsg->execute([$uid]);
$msgs = $recentMsg->fetchAll();

// Recent portfolio
$recentPort = $pdo->prepare("SELECT * FROM portfolios WHERE editor_id = ? ORDER BY created_at DESC LIMIT 4");
$recentPort->execute([$uid]);
$recentPortfolio = $recentPort->fetchAll();

// Editor profile completeness
$epStmt = $pdo->prepare("SELECT * FROM editors WHERE user_id = ?");
$epStmt->execute([$uid]);
$ep = $epStmt->fetch();
$complete = 0;
if (!empty($ep['skills']))     $complete += 25;
if (!empty($ep['bio']))        $complete += 25;
if (!empty($ep['hourly_rate']) && $ep['hourly_rate'] > 0) $complete += 25;
if ($portfolioCount > 0)       $complete += 25;
?>

<div class="dashboard-wrapper">
    <div class="container">
        <?php flash(); ?>

        <!-- Welcome -->
        <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-3">
            <div>
                <h2>Welcome back, <?= e($_SESSION['name']) ?>! 👋</h2>
                <p class="text-muted-ec mb-0">Here's an overview of your editor account.</p>
            </div>
            <a href="<?= BASE_URL ?>editor/profile.php" class="btn btn-ec">
                <i class="bi bi-pencil me-2"></i>Edit Profile
            </a>
        </div>

        <!-- Profile Completeness -->
        <?php if ($complete < 100): ?>
        <div class="ec-card p-3 mb-4 d-flex align-items-center gap-3 flex-wrap">
            <div>
                <strong>Profile Completeness: <?= $complete ?>%</strong>
                <div class="progress mt-1" style="height:6px;width:200px;background:var(--ec-surface-2)">
                    <div class="progress-bar" style="width:<?= $complete ?>%;background:var(--ec-accent)"></div>
                </div>
            </div>
            <small class="text-muted-ec">
                Complete your profile to attract more clients.
                <?php if (empty($ep['skills'])): ?><a href="profile.php" class="text-accent">Add skills.</a><?php endif; ?>
                <?php if ($portfolioCount === 0): ?><a href="portfolio.php" class="text-accent">Upload portfolio.</a><?php endif; ?>
            </small>
        </div>
        <?php endif; ?>

        <!-- Stats Row -->
        <div class="row g-3 mb-4">
            <div class="col-lg-3 col-6">
                <div class="dash-stat-card">
                    <div class="dash-stat-icon gold"><i class="bi bi-images"></i></div>
                    <div>
                        <div class="dash-stat-number"><?= $portfolioCount ?></div>
                        <div class="dash-stat-label">Portfolio Items</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="dash-stat-card">
                    <div class="dash-stat-icon blue"><i class="bi bi-chat-dots"></i></div>
                    <div>
                        <div class="dash-stat-number"><?= $messageCount ?></div>
                        <div class="dash-stat-label">Total Messages</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="dash-stat-card">
                    <div class="dash-stat-icon red"><i class="bi bi-bell"></i></div>
                    <div>
                        <div class="dash-stat-number"><?= $unreadCount ?></div>
                        <div class="dash-stat-label">Unread Messages</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="dash-stat-card">
                    <div class="dash-stat-icon green"><i class="bi bi-star-fill"></i></div>
                    <div>
                        <div class="dash-stat-number"><?= number_format($revData['avg'], 1) ?></div>
                        <div class="dash-stat-label"><?= $revData['cnt'] ?> Reviews</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Recent Messages -->
            <div class="col-lg-7">
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h5><i class="bi bi-chat-dots me-2 text-accent"></i>Recent Messages</h5>
                        <a href="<?= BASE_URL ?>editor/messages.php" class="btn btn-outline-ec btn-sm">View All</a>
                    </div>
                    <div class="p-3">
                        <?php if (empty($msgs)): ?>
                            <p class="text-muted-ec text-center py-3 mb-0">No messages yet.</p>
                        <?php else: ?>
                            <?php foreach ($msgs as $m): ?>
                            <div class="message-card <?= !$m['is_read'] ? 'unread' : '' ?>">
                                <div class="d-flex justify-content-between align-items-start">
                                    <strong><?= e($m['sender_name']) ?></strong>
                                    <small class="text-muted-ec"><?= date('M j', strtotime($m['sent_at'])) ?></small>
                                </div>
                                <p class="mb-0 small text-muted-ec mt-1" style="overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;">
                                    <?= e($m['message']) ?>
                                </p>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recent Portfolio & Quick Links -->
            <div class="col-lg-5">
                <div class="dash-card mb-4">
                    <div class="dash-card-header">
                        <h5><i class="bi bi-images me-2 text-accent"></i>Portfolio Preview</h5>
                        <a href="<?= BASE_URL ?>editor/portfolio.php" class="btn btn-outline-ec btn-sm">Manage</a>
                    </div>
                    <div class="p-3">
                        <?php if (empty($recentPortfolio)): ?>
                            <div class="text-center py-3">
                                <p class="text-muted-ec mb-2">No portfolio items yet.</p>
                                <a href="portfolio.php" class="btn btn-ec btn-sm">Upload Work</a>
                            </div>
                        <?php else: ?>
                            <div class="row g-2">
                                <?php foreach ($recentPortfolio as $p): ?>
                                <div class="col-6">
                                    <?php if ($p['file_type'] === 'video'): ?>
                                        <div class="portfolio-video-thumb rounded" style="height:80px;font-size:1.5rem;border-radius:8px">
                                            <i class="bi bi-play-circle-fill"></i>
                                        </div>
                                    <?php else: ?>
                                        <img src="<?= BASE_URL ?>uploads/portfolios/<?= e($p['file_path']) ?>"
                                             class="w-100 rounded" style="height:80px;object-fit:cover" alt="">
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="dash-card">
                    <div class="dash-card-header"><h5>Quick Actions</h5></div>
                    <div class="p-3 d-flex flex-column gap-2">
                        <a href="<?= BASE_URL ?>editor/profile.php" class="btn btn-outline-ec text-start">
                            <i class="bi bi-person-gear me-2"></i>Edit Profile
                        </a>
                        <a href="<?= BASE_URL ?>editor/portfolio.php" class="btn btn-outline-ec text-start">
                            <i class="bi bi-cloud-upload me-2"></i>Upload Portfolio
                        </a>
                        <a href="<?= BASE_URL ?>editor/messages.php" class="btn btn-outline-ec text-start">
                            <i class="bi bi-envelope me-2"></i>View Messages
                            <?php if ($unreadCount > 0): ?><span class="badge bg-danger ms-1"><?= $unreadCount ?></span><?php endif; ?>
                        </a>
                        <a href="<?= BASE_URL ?>editor_profile.php?id=<?= $uid ?>" class="btn btn-outline-ec text-start" target="_blank">
                            <i class="bi bi-eye me-2"></i>Public Profile
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
