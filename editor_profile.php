<?php
// ============================================================
// editor_profile.php — Public Editor Profile
// ============================================================
require_once 'config/db.php';
require_once 'includes/auth.php';

$editorId = intval($_GET['id'] ?? 0);
if (!$editorId) { header('Location: ' . BASE_URL . 'editors.php'); exit; }

// Fetch editor
$stmt = $pdo->prepare("
    SELECT u.*, e.skills, e.experience, e.bio, e.hourly_rate, e.location
    FROM users u JOIN editors e ON e.user_id = u.id
    WHERE u.id = ? AND u.role = 'editor'
");
$stmt->execute([$editorId]);
$editor = $stmt->fetch();
if (!$editor) { header('Location: ' . BASE_URL . 'editors.php'); exit; }

// Fetch portfolio (paginated)
$portStmt = $pdo->prepare("SELECT * FROM portfolios WHERE editor_id = ? ORDER BY created_at DESC LIMIT 12");
$portStmt->execute([$editorId]);
$portfolio = $portStmt->fetchAll();

// Fetch reviews
$revStmt = $pdo->prepare("
    SELECT r.*, u.name AS client_name, u.profile_picture AS client_pic
    FROM reviews r JOIN users u ON u.id = r.client_id
    WHERE r.editor_id = ? ORDER BY r.created_at DESC
");
$revStmt->execute([$editorId]);
$reviews = $revStmt->fetchAll();

$avgRating   = count($reviews) ? array_sum(array_column($reviews, 'rating')) / count($reviews) : 0;
$pageTitle   = e($editor['name']) . ' — Editor Profile';

// Handle message form
$msgSuccess = '';
$msgError   = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    if (!isLoggedIn()) {
        $msgError = 'Please login to send a message.';
    } elseif (getRole() !== 'client') {
        $msgError = 'Only clients can send messages.';
    } else {
        $msg = trim($_POST['message'] ?? '');
        if (empty($msg)) {
            $msgError = 'Message cannot be empty.';
        } else {
            $ins = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?,?,?)");
            $ins->execute([$_SESSION['user_id'], $editorId, $msg]);
            $msgSuccess = 'Message sent successfully!';
        }
    }
}

// Handle review form
$revError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isLoggedIn() || getRole() !== 'client') {
        $revError = 'Only logged-in clients can leave reviews.';
    } else {
        $rating = intval($_POST['rating'] ?? 0);
        $text   = trim($_POST['review_text'] ?? '');
        if ($rating < 1 || $rating > 5) {
            $revError = 'Please select a rating.';
        } else {
            // Upsert review
            $pdo->prepare("
                INSERT INTO reviews (editor_id, client_id, rating, review_text)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE rating=VALUES(rating), review_text=VALUES(review_text)
            ")->execute([$editorId, $_SESSION['user_id'], $rating, $text]);
            header("Location: editor_profile.php?id=$editorId&reviewed=1");
            exit;
        }
    }
}

require_once 'includes/header.php';
?>

<div class="container py-5">
    <?php flash(); ?>
    <?php if (isset($_GET['reviewed'])): ?>
        <div class="alert alert-success">Review submitted!</div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- LEFT: Profile Info -->
        <div class="col-lg-4">
            <div class="profile-hero">
                <div class="d-flex flex-column align-items-center text-center mb-4">
                    <?php if (!empty($editor['profile_picture'])): ?>
                        <img src="<?= BASE_URL ?>uploads/avatars/<?= e($editor['profile_picture']) ?>"
                             class="profile-avatar mb-3" alt="<?= e($editor['name']) ?>">
                    <?php else: ?>
                        <div class="profile-avatar-placeholder mb-3"><?= strtoupper(substr($editor['name'], 0, 1)) ?></div>
                    <?php endif; ?>
                    <h2 class="mb-1"><?= e($editor['name']) ?></h2>
                    <p class="text-muted-ec mb-2">
                        <i class="bi bi-geo-alt me-1"></i><?= e($editor['location'] ?: 'Remote') ?>
                    </p>
                    <?php if ($editor['hourly_rate'] > 0): ?>
                        <div class="rate-badge mb-2">₹<?= number_format($editor['hourly_rate'], 2) ?>/hr</div>
                    <?php endif; ?>
                    <!-- Stars -->
                    <div class="mb-1">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="bi bi-star<?= $i <= round($avgRating) ? '-fill' : '' ?> star-rating fs-5"></i>
                        <?php endfor; ?>
                    </div>
                    <small class="text-muted-ec"><?= number_format($avgRating, 1) ?> avg · <?= count($reviews) ?> review<?= count($reviews) != 1 ? 's' : '' ?></small>
                </div>

                <hr class="divider">

                <!-- Stats -->
                <div class="row text-center g-3 mb-3">
                    <div class="col-6">
                        <div class="dash-stat-number"><?= intval($editor['experience']) ?></div>
                        <div class="dash-stat-label">Years Exp.</div>
                    </div>
                    <div class="col-6">
                        <div class="dash-stat-number"><?= count($portfolio) ?></div>
                        <div class="dash-stat-label">Portfolio Items</div>
                    </div>
                </div>

                <!-- Skills -->
                <?php if (!empty($editor['skills'])): ?>
                <div class="mb-3">
                    <h6 class="text-muted-ec small text-uppercase ls-1 mb-2">Skills</h6>
                    <?php foreach (explode(',', $editor['skills']) as $s): ?>
                        <span class="skill-badge"><?= e(trim($s)) ?></span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Contact Button -->
                <?php if (isLoggedIn() && getRole() === 'client'): ?>
                    <button class="btn btn-ec w-100 mt-2" data-bs-toggle="modal" data-bs-target="#msgModal">
                        <i class="bi bi-chat-dots me-2"></i>Send Message
                    </button>
                <?php elseif (!isLoggedIn()): ?>
                    <a href="<?= BASE_URL ?>login.php" class="btn btn-outline-ec w-100 mt-2">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Login to Contact
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- RIGHT: Bio, Portfolio, Reviews -->
        <div class="col-lg-8">
            <!-- Bio -->
            <?php if (!empty($editor['bio'])): ?>
            <div class="ec-card p-4 mb-4">
                <h5 class="mb-3">About</h5>
                <p class="text-muted-ec mb-0" style="white-space:pre-wrap"><?= e($editor['bio']) ?></p>
            </div>
            <?php endif; ?>

            <!-- Portfolio -->
            <div class="ec-card p-4 mb-4">
                <h5 class="mb-3">Portfolio</h5>
                <?php if (empty($portfolio)): ?>
                    <p class="text-muted-ec">No portfolio items yet.</p>
                <?php else: ?>
                <div class="portfolio-grid">
                    <?php foreach ($portfolio as $item): ?>
                    <div class="portfolio-item">
                        <?php if ($item['file_type'] === 'video'): ?>
                            <div class="portfolio-video-thumb">
                                <i class="bi bi-play-circle-fill"></i>
                            </div>
                        <?php else: ?>
                            <img src="<?= BASE_URL ?>uploads/portfolios/<?= e($item['file_path']) ?>"
                                 alt="<?= e($item['title']) ?>" loading="lazy">
                        <?php endif; ?>
                        <div class="portfolio-overlay">
                            <a href="<?= BASE_URL ?>uploads/portfolios/<?= e($item['file_path']) ?>"
                               target="_blank" class="btn btn-sm btn-light">
                                <i class="bi bi-eye"></i>
                            </a>
                        </div>
                        <?php if (!empty($item['title']) || !empty($item['description'])): ?>
                        <div class="portfolio-caption">
                            <?php if (!empty($item['title'])): ?>
                                <strong class="d-block small"><?= e($item['title']) ?></strong>
                            <?php endif; ?>
                            <?php if (!empty($item['description'])): ?>
                                <p class="mb-0"><?= e($item['description']) ?></p>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Reviews -->
            <div class="ec-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">Reviews</h5>
                    <?php if (isLoggedIn() && getRole() === 'client'): ?>
                        <button class="btn btn-outline-ec btn-sm" data-bs-toggle="modal" data-bs-target="#reviewModal">
                            <i class="bi bi-star me-1"></i>Write Review
                        </button>
                    <?php endif; ?>
                </div>

                <?php if (!empty($revError)): ?>
                    <div class="alert alert-danger"><?= e($revError) ?></div>
                <?php endif; ?>

                <?php if (empty($reviews)): ?>
                    <p class="text-muted-ec">No reviews yet. Be the first!</p>
                <?php else: ?>
                    <?php foreach ($reviews as $rev): ?>
                    <div class="message-card mb-3">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <div class="nav-avatar-placeholder"><i class="bi bi-person-fill"></i></div>
                            <div>
                                <strong class="d-block"><?= e($rev['client_name']) ?></strong>
                                <small class="text-muted-ec"><?= date('M j, Y', strtotime($rev['created_at'])) ?></small>
                            </div>
                            <div class="ms-auto">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="bi bi-star<?= $i <= $rev['rating'] ? '-fill' : '' ?> star-rating"></i>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <?php if (!empty($rev['review_text'])): ?>
                            <p class="mb-0 text-muted-ec"><?= e($rev['review_text']) ?></p>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Message Modal -->
<div class="modal fade" id="msgModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-chat-dots me-2"></i>Message <?= e($editor['name']) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php if ($msgError): ?><div class="alert alert-danger"><?= e($msgError) ?></div><?php endif; ?>
                    <?php if ($msgSuccess): ?><div class="alert alert-success"><?= e($msgSuccess) ?></div><?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label">Your Message</label>
                        <textarea name="message" class="form-control" rows="5"
                            placeholder="Introduce yourself and describe your project..."
                            required><?= e($_POST['message'] ?? '') ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="send_message" class="btn btn-ec">
                        <i class="bi bi-send me-2"></i>Send Message
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Review Modal -->
<div class="modal fade" id="reviewModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-star me-2"></i>Review <?= e($editor['name']) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Rating</label>
                        <div class="star-input d-flex gap-2">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="bi bi-star-fill fs-3" data-star="<?= $i ?>"
                                   style="color:var(--ec-surface-2);cursor:pointer;transition:color 0.2s"></i>
                            <?php endfor; ?>
                            <input type="hidden" name="rating" value="0">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Review (optional)</label>
                        <textarea name="review_text" class="form-control" rows="4"
                            placeholder="Share your experience working with this editor..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="submit_review" class="btn btn-ec">Submit Review</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
