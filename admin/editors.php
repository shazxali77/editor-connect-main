<?php
// ============================================================
// admin/editors.php — View & Manage Editors
// ============================================================
$pageTitle = 'Manage Editors';
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('admin');

$activeNav = 'editors';

$editors = $pdo->query("
    SELECT u.*, e.skills, e.experience, e.hourly_rate, e.location,
           (SELECT COUNT(*) FROM portfolios p WHERE p.editor_id = u.id) AS port_count,
           COALESCE(AVG(r.rating),0) AS avg_rating
    FROM users u
    JOIN editors e ON e.user_id = u.id
    LEFT JOIN reviews r ON r.editor_id = u.id
    WHERE u.role = 'editor'
    GROUP BY u.id
    ORDER BY avg_rating DESC
")->fetchAll();

require_once 'layout_top.php';
?>

<div class="mb-4">
    <h2 class="mb-1">Editors</h2>
    <p class="text-muted-ec"><?= count($editors) ?> registered editor<?= count($editors) != 1 ? 's' : '' ?></p>
</div>

<div class="dash-card">
    <table class="ec-table">
        <thead>
            <tr>
                <th>Editor</th>
                <th>Location</th>
                <th>Experience</th>
                <th>Rate</th>
                <th>Portfolio</th>
                <th>Rating</th>
                <th>Skills</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($editors)): ?>
            <tr><td colspan="8" class="text-center text-muted-ec py-4">No editors found.</td></tr>
            <?php endif; ?>
            <?php foreach ($editors as $ed): ?>
            <tr>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <?php if (!empty($ed['profile_picture'])): ?>
                            <img src="<?= BASE_URL ?>uploads/avatars/<?= e($ed['profile_picture']) ?>" class="nav-avatar" alt="">
                        <?php else: ?>
                            <div class="nav-avatar-placeholder"><?= strtoupper(substr($ed['name'],0,1)) ?></div>
                        <?php endif; ?>
                        <div>
                            <div class="fw-medium"><?= e($ed['name']) ?></div>
                            <small class="text-muted-ec"><?= e($ed['email']) ?></small>
                        </div>
                    </div>
                </td>
                <td><small class="text-muted-ec"><?= e($ed['location'] ?: '—') ?></small></td>
                <td><?= intval($ed['experience']) ?> yr<?= $ed['experience'] != 1 ? 's' : '' ?></td>
                <td><?= $ed['hourly_rate'] > 0 ? '₹' . number_format($ed['hourly_rate']) . '/hr' : '—' ?></td>
                <td><span class="skill-badge"><?= $ed['port_count'] ?> items</span></td>
                <td>
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="bi bi-star<?= $i <= round($ed['avg_rating']) ? '-fill' : '' ?> star-rating" style="font-size:0.8rem"></i>
                    <?php endfor; ?>
                </td>
                <td style="max-width:180px">
                    <div class="text-truncate small text-muted-ec"><?= e($ed['skills'] ?: '—') ?></div>
                </td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="<?= BASE_URL ?>editor_profile.php?id=<?= $ed['id'] ?>" target="_blank"
                           class="btn btn-sm btn-outline-ec" title="View Profile">
                            <i class="bi bi-eye"></i>
                        </a>
                        <a href="users.php?delete=<?= $ed['id'] ?>"
                           class="btn btn-sm btn-outline-danger"
                           data-confirm="Delete editor '<?= e($ed['name']) ?>'? All data will be removed."
                           title="Delete">
                            <i class="bi bi-trash"></i>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once 'layout_bottom.php'; ?>
