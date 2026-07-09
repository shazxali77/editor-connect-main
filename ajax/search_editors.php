<?php
// ============================================================
// ajax/search_editors.php — AJAX Editor Search Results
// Returns HTML fragment of editor cards
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Grab GET params (sanitize)
$q     = trim($_GET['q']    ?? '');
$skill = trim($_GET['skill'] ?? '');
$exp   = intval($_GET['exp'] ?? 0);
$page  = max(1, intval($_GET['page'] ?? 1));
$perPage = 9;
$offset  = ($page - 1) * $perPage;

// Build dynamic WHERE clause
$where  = ["u.role = 'editor'"];
$params = [];

if ($q !== '') {
    $where[]  = "(u.name LIKE ? OR e.skills LIKE ? OR e.bio LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}

if ($skill !== '') {
    $where[]  = "e.skills LIKE ?";
    $params[] = "%$skill%";
}

if ($exp > 0) {
    $where[]  = "e.experience >= ?";
    $params[] = $exp;
}

$whereSQL = implode(' AND ', $where);

// Count total for pagination
$countSQL  = "SELECT COUNT(*) FROM users u JOIN editors e ON e.user_id = u.id WHERE $whereSQL";
$countStmt = $pdo->prepare($countSQL);
$countStmt->execute($params);
$total     = $countStmt->fetchColumn();
$pages     = ceil($total / $perPage);

// Fetch editors
$sql = "
    SELECT u.id, u.name, u.profile_picture, e.skills, e.experience, e.bio, e.hourly_rate, e.location,
           COALESCE(AVG(r.rating), 0) AS avg_rating,
           COUNT(DISTINCT r.id) AS review_count
    FROM users u
    JOIN editors e ON e.user_id = u.id
    LEFT JOIN reviews r ON r.editor_id = u.id
    WHERE $whereSQL
    GROUP BY u.id
    ORDER BY avg_rating DESC, u.id DESC
    LIMIT $perPage OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$editors = $stmt->fetchAll();
?>

<!-- Results count -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted-ec mb-0">
        Showing <strong class="text-accent"><?= $total ?></strong> editor<?= $total != 1 ? 's' : '' ?>
        <?= $q ? ' for "<strong>' . e($q) . '</strong>"' : '' ?>
    </p>
</div>

<?php if (empty($editors)): ?>
    <div class="text-center py-5">
        <i class="bi bi-search" style="font-size:3rem;color:var(--ec-text-muted)"></i>
        <h5 class="mt-3">No editors found</h5>
        <p class="text-muted-ec">Try different search terms or clear the filters.</p>
        <a href="<?= BASE_URL ?>editors.php" class="btn btn-outline-ec">Clear Filters</a>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($editors as $ed): ?>
        <div class="col-lg-4 col-md-6">
            <div class="editor-card">
                <div class="p-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <?php if (!empty($ed['profile_picture'])): ?>
                            <img src="<?= BASE_URL ?>uploads/avatars/<?= e($ed['profile_picture']) ?>"
                                 class="card-avatar" alt="<?= e($ed['name']) ?>">
                        <?php else: ?>
                            <div class="avatar-placeholder"><?= strtoupper(substr($ed['name'], 0, 1)) ?></div>
                        <?php endif; ?>
                        <div class="flex-1 min-w-0">
                            <h6 class="mb-0 text-truncate"><?= e($ed['name']) ?></h6>
                            <small class="text-muted-ec"><i class="bi bi-geo-alt me-1"></i><?= e($ed['location'] ?: 'Remote') ?></small>
                        </div>
                        <?php if ($ed['hourly_rate'] > 0): ?>
                        <div class="rate-badge flex-shrink-0">₹<?= number_format($ed['hourly_rate']) ?>/hr</div>
                        <?php endif; ?>
                    </div>

                    <!-- Rating -->
                    <div class="mb-2">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="bi bi-star<?= $i <= round($ed['avg_rating']) ? '-fill' : '' ?> star-rating"></i>
                        <?php endfor; ?>
                        <span class="text-muted-ec small ms-1"><?= number_format($ed['avg_rating'], 1) ?> (<?= $ed['review_count'] ?>)</span>
                    </div>

                    <!-- Experience -->
                    <p class="text-muted-ec small mb-2">
                        <i class="bi bi-briefcase me-1"></i><?= intval($ed['experience']) ?> yr<?= $ed['experience'] != 1 ? 's' : '' ?> experience
                    </p>

                    <!-- Bio snippet -->
                    <?php if (!empty($ed['bio'])): ?>
                    <p class="small text-muted-ec mb-3" style="overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;">
                        <?= e($ed['bio']) ?>
                    </p>
                    <?php endif; ?>

                    <!-- Skills -->
                    <div class="mb-3">
                        <?php
                        $skills = array_filter(array_slice(explode(',', $ed['skills'] ?? ''), 0, 3));
                        foreach ($skills as $s): ?>
                            <span class="skill-badge"><?= e(trim($s)) ?></span>
                        <?php endforeach; ?>
                    </div>

                    <a href="<?= BASE_URL ?>editor_profile.php?id=<?= $ed['id'] ?>" class="btn btn-ec btn-sm w-100">
                        View Profile
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($pages > 1): ?>
    <nav class="mt-5 d-flex justify-content-center">
        <ul class="pagination">
            <?php for ($p = 1; $p <= $pages; $p++): ?>
                <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                    <a class="page-link" href="?q=<?= urlencode($q) ?>&skill=<?= urlencode($skill) ?>&exp=<?= $exp ?>&page=<?= $p ?>"><?= $p ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
    <?php endif; ?>
<?php endif; ?>
