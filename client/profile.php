<?php
// ============================================================
// client/profile.php — Edit Client Profile
// ============================================================
$pageTitle = 'My Profile';
require_once '../includes/header.php';
requireRole('client');

$uid    = $_SESSION['user_id'];
$errors = [];

$userStmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
$userStmt->execute([$uid]);
$user = $userStmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    if (empty($name)) $errors[] = 'Name is required.';

    // Avatar upload
    $avatarFile = $user['profile_picture'];
    if (!empty($_FILES['avatar']['name'])) {
        $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
        if (!in_array($_FILES['avatar']['type'], $allowed)) {
            $errors[] = 'Avatar must be an image.';
        } elseif ($_FILES['avatar']['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Avatar max 2MB.';
        } else {
            $ext        = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
            $avatarFile = 'avatar_' . $uid . '_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['avatar']['tmp_name'], UPLOAD_PATH . 'avatars/' . $avatarFile);
        }
    }

    if (empty($errors)) {
        $pdo->prepare("UPDATE users SET name=?, profile_picture=? WHERE id=?")->execute([$name, $avatarFile, $uid]);
        $_SESSION['name'] = $name;
        redirect(BASE_URL . 'client/profile.php', 'Profile updated!');
    }
}
?>

<div class="dashboard-wrapper">
    <div class="container" style="max-width:600px">
        <?php flash(); ?>
        <div class="d-flex align-items-center gap-3 mb-4">
            <a href="<?= BASE_URL ?>client/dashboard.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i></a>
            <h2 class="mb-0">My Profile</h2>
        </div>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
        </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="ec-card p-4 mb-4">
                <h5 class="mb-3">Profile Picture</h5>
                <div class="d-flex align-items-center gap-4">
                    <?php if (!empty($user['profile_picture'])): ?>
                        <img src="<?= BASE_URL ?>uploads/avatars/<?= e($user['profile_picture']) ?>"
                             id="avatar-preview" class="profile-avatar" alt="">
                    <?php else: ?>
                        <img src="" id="avatar-preview" class="profile-avatar" style="display:none" alt="">
                        <div class="profile-avatar-placeholder"><?= strtoupper(substr($user['name'],0,1)) ?></div>
                    <?php endif; ?>
                    <div>
                        <label for="avatar-input" class="btn btn-outline-ec btn-sm">
                            <i class="bi bi-camera me-2"></i>Change Photo
                        </label>
                        <input type="file" name="avatar" id="avatar-input" accept="image/*" class="d-none">
                        <p class="small text-muted-ec mt-1 mb-0">Max 2MB</p>
                    </div>
                </div>
            </div>

            <div class="ec-card p-4 mb-4">
                <h5 class="mb-3">Account Info</h5>
                <div class="mb-3">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="name" class="form-control"
                           value="<?= e($_POST['name'] ?? $user['name']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
                    <small class="text-muted-ec">Email cannot be changed.</small>
                </div>
            </div>

            <div class="d-flex gap-3">
                <button type="submit" class="btn btn-ec">Save Changes</button>
                <a href="<?= BASE_URL ?>client/dashboard.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
