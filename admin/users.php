<?php
// ============================================================
// admin/users.php — Manage All Users
// ============================================================
$pageTitle = 'Manage Users';
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('admin');

// Delete user
if (isset($_GET['delete'])) {
    $delId = intval($_GET['delete']);
    // Delete associated uploads
    $files = $pdo->prepare("SELECT file_path FROM portfolios WHERE editor_id=?");
    $files->execute([$delId]);
    foreach ($files->fetchAll(PDO::FETCH_COLUMN) as $f) {
        $fp = UPLOAD_PATH . 'portfolios/' . $f;
        if (file_exists($fp)) unlink($fp);
    }
    // Delete avatar
    $av = $pdo->prepare("SELECT profile_picture FROM users WHERE id=?");
    $av->execute([$delId]);
    $pic = $av->fetchColumn();
    if ($pic && file_exists(UPLOAD_PATH . 'avatars/' . $pic)) {
        unlink(UPLOAD_PATH . 'avatars/' . $pic);
    }
    $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'")->execute([$delId]);
    redirect(BASE_URL . 'admin/users.php', 'User deleted.', 'info');
}

// Filters
$roleFilter = $_GET['role'] ?? '';
$search     = trim($_GET['q'] ?? '');
$page       = max(1, intval($_GET['page'] ?? 1));
$perPage    = 15;
$offset     = ($page - 1) * $perPage;

$where  = ["u.role != 'admin'"];
$params = [];
if ($roleFilter) { $where[] = "u.role = ?"; $params[] = $roleFilter; }
if ($search)     { $where[] = "(u.name LIKE ? OR u.email LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
$whereSQL = implode(' AND ', $where);

$total = $pdo->prepare("SELECT COUNT(*) FROM users u WHERE $whereSQL");
$total->execute($params);
$totalCount = $total->fetchColumn();
$pages = ceil($totalCount / $perPage);

$stmt = $pdo->prepare("
    SELECT u.*, e.skills, e.experience,
           (SELECT COUNT(*) FROM portfolios p WHERE p.editor_id = u.id) AS port_count
    FROM users u
    LEFT JOIN editors e ON e.user_id = u.id
    WHERE $whereSQL
    ORDER BY u.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$users = $stmt->fetchAll();

// Shared admin layout helper
$activeNav = 'users';
require_once 'layout_top.php';
?>

<div class="mb-4">
    <div class="d-flex justify-content-between align-items-start">
        <div>
            <h2 class="mb-1">All Users</h2>
            <p class="text-muted-ec"><?= $totalCount ?> registered user<?= $totalCount != 1 ? 's' : '' ?></p>
        </div>
    </div>

    <!-- Filters -->
    <form class="row g-2 mt-2" method="GET">
        <div class="col-md-5">
            <input type="text" name="q" class="form-control" placeholder="Search by name or email..."
                   value="<?= e($search) ?>">
        </div>
        <div class="col-md-3">
            <select name="role" class="form-select">
                <option value="">All Roles</option>
                <option value="editor" <?= $roleFilter === 'editor' ? 'selected' : '' ?>>Editors</option>
                <option value="client" <?= $roleFilter === 'client' ? 'selected' : '' ?>>Clients</option>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-ec">Filter</button>
            <a href="users.php" class="btn btn-outline-secondary ms-1">Reset</a>
        </div>
    </form>
</div>

<div class="dash-card">
    <div class="p-0">
        <table class="ec-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>User</th>
                    <th>Role</th>
                    <th>Details</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                <tr><td colspan="6" class="text-center text-muted-ec py-4">No users found.</td></tr>
                <?php endif; ?>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td class="text-muted-ec"><?= $u['id'] ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <?php if (!empty($u['profile_picture'])): ?>
                                <img src="<?= BASE_URL ?>uploads/avatars/<?= e($u['profile_picture']) ?>"
                                     class="nav-avatar" alt="">
                            <?php else: ?>
                                <div class="nav-avatar-placeholder"><?= strtoupper(substr($u['name'],0,1)) ?></div>
                            <?php endif; ?>
                            <div>
                                <div class="fw-medium"><?= e($u['name']) ?></div>
                                <small class="text-muted-ec"><?= e($u['email']) ?></small>
                            </div>
                        </div>
                    </td>
                    <td><span class="skill-badge"><?= ucfirst($u['role']) ?></span></td>
                    <td>
                        <?php if ($u['role'] === 'editor'): ?>
                            <small class="text-muted-ec">
                                <?= intval($u['experience']) ?>yr exp ·
                                <?= $u['port_count'] ?> portfolio items
                            </small>
                        <?php else: ?>
                            <small class="text-muted-ec">Client</small>
                        <?php endif; ?>
                    </td>
                    <td><small class="text-muted-ec"><?= date('M j, Y', strtotime($u['created_at'])) ?></small></td>
                    <td>
                        <div class="d-flex gap-1">
                            <?php if ($u['role'] === 'editor'): ?>
                                <a href="<?= BASE_URL ?>editor_profile.php?id=<?= $u['id'] ?>"
                                   target="_blank" class="btn btn-sm btn-outline-ec" title="View Profile">
                                    <i class="bi bi-eye"></i>
                                </a>
                            <?php endif; ?>
                            <a href="users.php?delete=<?= $u['id'] ?>"
                               class="btn btn-sm btn-outline-danger"
                               data-confirm="Delete user '<?= e($u['name']) ?>'? All their data will be removed."
                               title="Delete User">
                                <i class="bi bi-trash"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Pagination -->
<?php if ($pages > 1): ?>
<nav class="mt-4 d-flex justify-content-center">
    <ul class="pagination">
        <?php for ($p = 1; $p <= $pages; $p++): ?>
        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
            <a class="page-link" href="?q=<?= urlencode($search) ?>&role=<?= urlencode($roleFilter) ?>&page=<?= $p ?>"><?= $p ?></a>
        </li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>

<?php require_once 'layout_bottom.php'; ?>
