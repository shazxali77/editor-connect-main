<?php
// ============================================================
// editor/portfolio.php — Manage Portfolio
// ============================================================
$pageTitle = 'My Portfolio';
require_once '../includes/header.php';
requireRole('editor');

$uid    = $_SESSION['user_id'];
$errors = [];

// ── Upload new portfolio item ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload'])) {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (empty($_FILES['portfolio_file']['name'])) {
        $errors[] = 'Please select a file to upload.';
    } else {
        $allowedImages = ['image/jpeg','image/png','image/gif','image/webp'];
        $allowedVideos = ['video/mp4','video/webm','video/quicktime','video/x-msvideo'];
        $ftype = mime_content_type($_FILES['portfolio_file']['tmp_name']);
        $fsize = $_FILES['portfolio_file']['size'];

        if (!in_array($ftype, array_merge($allowedImages, $allowedVideos))) {
            $errors[] = 'Only images (JPG/PNG/GIF/WebP) and videos (MP4/WebM/MOV/AVI) are allowed.';
        } elseif ($fsize > 50 * 1024 * 1024) {
            $errors[] = 'File size must not exceed 50MB.';
        } else {
            $ext       = strtolower(pathinfo($_FILES['portfolio_file']['name'], PATHINFO_EXTENSION));
            $filename  = 'port_' . $uid . '_' . time() . '.' . $ext;
            $dest      = UPLOAD_PATH . 'portfolios/' . $filename;
            $fileKind  = in_array($ftype, $allowedImages) ? 'image' : 'video';

            if (move_uploaded_file($_FILES['portfolio_file']['tmp_name'], $dest)) {
                $pdo->prepare("INSERT INTO portfolios (editor_id, file_path, file_type, title, description) VALUES (?,?,?,?,?)")
                    ->execute([$uid, $filename, $fileKind, $title, $description]);
                redirect(BASE_URL . 'editor/portfolio.php', 'Portfolio item uploaded!');
            } else {
                $errors[] = 'Upload failed. Check server permissions on /uploads/portfolios/';
            }
        }
    }
}

// ── Delete portfolio item ──
if (isset($_GET['delete'])) {
    $delId = intval($_GET['delete']);
    $delStmt = $pdo->prepare("SELECT * FROM portfolios WHERE id = ? AND editor_id = ?");
    $delStmt->execute([$delId, $uid]);
    $delItem = $delStmt->fetch();
    if ($delItem) {
        // Delete file from disk
        $path = UPLOAD_PATH . 'portfolios/' . $delItem['file_path'];
        if (file_exists($path)) unlink($path);
        $pdo->prepare("DELETE FROM portfolios WHERE id = ?")->execute([$delId]);
        redirect(BASE_URL . 'editor/portfolio.php', 'Item deleted.', 'info');
    }
}

// Fetch all portfolio items (paginated)
$page    = max(1, intval($_GET['page'] ?? 1));
$perPage = 12;
$offset  = ($page - 1) * $perPage;

$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM portfolios WHERE editor_id = ?");
$totalStmt->execute([$uid]);
$total = $totalStmt->fetchColumn();
$pages = ceil($total / $perPage);

$portStmt = $pdo->prepare("SELECT * FROM portfolios WHERE editor_id = ? ORDER BY created_at DESC LIMIT $perPage OFFSET $offset");
$portStmt->execute([$uid]);
$items = $portStmt->fetchAll();
?>

<div class="dashboard-wrapper">
    <div class="container">
        <?php flash(); ?>
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div>
                <h2 class="mb-0">My Portfolio</h2>
                <p class="text-muted-ec mb-0"><?= $total ?> item<?= $total != 1 ? 's' : '' ?></p>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= BASE_URL ?>editor/dashboard.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i>Dashboard
                </a>
                <button class="btn btn-ec" data-bs-toggle="modal" data-bs-target="#uploadModal">
                    <i class="bi bi-plus-lg me-2"></i>Upload Work
                </button>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger mb-4">
            <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Portfolio Grid -->
        <?php if (empty($items)): ?>
        <div class="text-center py-5">
            <div class="upload-area mx-auto" style="max-width:400px" onclick="document.getElementById('uploadModalBtn').click()">
                <div class="upload-icon"><i class="bi bi-cloud-upload"></i></div>
                <h5>Upload Your First Work</h5>
                <p class="text-muted-ec">Share images or videos of your best editing work.</p>
                <button id="uploadModalBtn" class="btn btn-ec" data-bs-toggle="modal" data-bs-target="#uploadModal">
                    <i class="bi bi-plus me-2"></i>Upload Now
                </button>
            </div>
        </div>
        <?php else: ?>
        <div class="portfolio-grid">
            <?php foreach ($items as $item): ?>
            <div class="portfolio-item">
                <?php if ($item['file_type'] === 'video'): ?>
                    <div class="portfolio-video-thumb">
                        <i class="bi bi-play-circle-fill"></i>
                    </div>
                <?php else: ?>
                    <img src="<?= BASE_URL ?>uploads/portfolios/<?= e($item['file_path']) ?>"
                         alt="<?= e($item['title']) ?>" loading="lazy">
                <?php endif; ?>

                <!-- Hover Overlay -->
                <div class="portfolio-overlay">
                    <a href="<?= BASE_URL ?>uploads/portfolios/<?= e($item['file_path']) ?>"
                       target="_blank" class="btn btn-sm btn-light" title="View">
                        <i class="bi bi-eye"></i>
                    </a>
                    <button class="btn btn-sm btn-warning" data-bs-toggle="modal"
                            data-bs-target="#editModal<?= $item['id'] ?>" title="Edit">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <a href="?delete=<?= $item['id'] ?>" class="btn btn-sm btn-danger"
                       data-confirm="Delete this portfolio item?" title="Delete">
                        <i class="bi bi-trash"></i>
                    </a>
                </div>

                <?php if (!empty($item['title'])): ?>
                <div class="portfolio-caption">
                    <strong class="d-block small"><?= e($item['title']) ?></strong>
                    <?php if (!empty($item['description'])): ?>
                        <p><?= e($item['description']) ?></p>
                    <?php endif; ?>
                    <small class="text-muted-ec"><?= date('M j, Y', strtotime($item['created_at'])) ?></small>
                </div>
                <?php endif; ?>
            </div>

            <!-- Edit Modal for each item -->
            <div class="modal fade" id="editModal<?= $item['id'] ?>" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Edit Portfolio Item</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <form method="POST" action="portfolio_edit.php">
                            <input type="hidden" name="id" value="<?= $item['id'] ?>">
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label">Title</label>
                                    <input type="text" name="title" class="form-control" value="<?= e($item['title']) ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea name="description" class="form-control" rows="3"><?= e($item['description']) ?></textarea>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-ec">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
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
        <?php endif; ?>
    </div>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-cloud-upload me-2"></i>Upload Portfolio Item</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">File (Image or Video) *</label>
                        <div class="upload-area" onclick="document.getElementById('portfolio-file').click()">
                            <div class="upload-icon"><i class="bi bi-cloud-upload"></i></div>
                            <p class="mb-1">Click to select or drag & drop</p>
                            <small class="text-muted-ec">JPG, PNG, GIF, WebP, MP4, WebM, MOV · Max 50MB</small>
                            <input type="file" name="portfolio_file" id="portfolio-file"
                                   accept="image/*,video/*" class="d-none" required>
                        </div>
                        <img id="portfolio-preview" class="mt-3 rounded w-100" style="display:none;max-height:200px;object-fit:contain" alt="preview">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" class="form-control" placeholder="e.g. Wedding Film — 4K Color Grade">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3"
                            placeholder="Describe the work, tools used, techniques applied..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="upload" class="btn btn-ec">
                        <i class="bi bi-cloud-upload me-2"></i>Upload
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
