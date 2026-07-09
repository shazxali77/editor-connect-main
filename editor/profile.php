<?php
// ============================================================
// editor/profile.php — Edit Editor Profile
// ============================================================
$pageTitle = 'Edit Profile';
require_once '../includes/header.php';
requireRole('editor');

$uid = $_SESSION['user_id'];
$errors = [];

// Fetch current data
$userStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$userStmt->execute([$uid]);
$user = $userStmt->fetch();

$epStmt = $pdo->prepare("SELECT * FROM editors WHERE user_id = ?");
$epStmt->execute([$uid]);
$ep = $epStmt->fetch();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name       = trim($_POST['name'] ?? '');
    $skills     = trim($_POST['skills'] ?? '');
    $experience = intval($_POST['experience'] ?? 0);
    $bio        = trim($_POST['bio'] ?? '');
    $hourly     = floatval($_POST['hourly_rate'] ?? 0);
    $location   = trim($_POST['location'] ?? '');

    if (empty($name)) $errors[] = 'Name is required.';

    // Handle avatar upload
    $avatarFile = $user['profile_picture'];
    if (!empty($_FILES['avatar']['name'])) {
        $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
        $ftype   = $_FILES['avatar']['type'];
        $fsize   = $_FILES['avatar']['size'];
        if (!in_array($ftype, $allowed)) {
            $errors[] = 'Avatar must be JPG, PNG, GIF or WebP.';
        } elseif ($fsize > 2 * 1024 * 1024) {
            $errors[] = 'Avatar max size is 2MB.';
        } else {
            $ext        = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
            $avatarFile = 'avatar_' . $uid . '_' . time() . '.' . $ext;
            $dest       = UPLOAD_PATH . 'avatars/' . $avatarFile;
            if (!move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) {
                $errors[] = 'Failed to upload avatar.';
                $avatarFile = $user['profile_picture'];
            }
        }
    }

    if (empty($errors)) {
        $pdo->prepare("UPDATE users SET name=?, profile_picture=? WHERE id=?")->execute([$name, $avatarFile, $uid]);
        $pdo->prepare("UPDATE editors SET skills=?, experience=?, bio=?, hourly_rate=?, location=? WHERE user_id=?")
            ->execute([$skills, $experience, $bio, $hourly, $location, $uid]);

        $_SESSION['name'] = $name;
        redirect(BASE_URL . 'editor/profile.php', 'Profile updated successfully!');
    }
}
?>

<div class="dashboard-wrapper">
    <div class="container" style="max-width:760px">
        <?php flash(); ?>
        <div class="d-flex align-items-center gap-3 mb-4">
            <a href="<?= BASE_URL ?>editor/dashboard.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <h2 class="mb-0">Edit Profile</h2>
                <p class="text-muted-ec mb-0 small">Update your public editor profile</p>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $e): ?><div><?= e($e) ?></div><?php endforeach; ?>
        </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <!-- Avatar -->
            <div class="ec-card p-4 mb-4">
                <h5 class="mb-3">Profile Picture</h5>
                <div class="d-flex align-items-center gap-4">
                    <?php if (!empty($user['profile_picture'])): ?>
                        <img src="<?= BASE_URL ?>uploads/avatars/<?= e($user['profile_picture']) ?>"
                             id="avatar-preview" class="profile-avatar" alt="avatar">
                    <?php else: ?>
                        <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg'%3E%3C/svg%3E"
                             id="avatar-preview" class="profile-avatar" style="display:none" alt="">
                        <div class="profile-avatar-placeholder" id="avatar-placeholder">
                            <?= strtoupper(substr($user['name'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                    <div>
                        <label for="avatar-input" class="btn btn-outline-ec btn-sm">
                            <i class="bi bi-camera me-2"></i>Change Photo
                        </label>
                        <input type="file" name="avatar" id="avatar-input" accept="image/*" class="d-none">
                        <p class="small text-muted-ec mt-1 mb-0">JPG, PNG, GIF or WebP · Max 2MB</p>
                    </div>
                </div>
            </div>

            <!-- Basic Info -->
            <div class="ec-card p-4 mb-4">
                <h5 class="mb-3">Basic Information</h5>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Full Name *</label>
                        <input type="text" name="name" class="form-control"
                               value="<?= e($_POST['name'] ?? $user['name']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Location</label>
                        <input type="text" name="location" class="form-control" placeholder="e.g. Los Angeles, CA"
                               value="<?= e($_POST['location'] ?? $ep['location'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Experience (years)</label>
                        <input type="number" name="experience" class="form-control" min="0" max="50"
                               value="<?= e($_POST['experience'] ?? $ep['experience'] ?? 0) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Hourly Rate (INR ₹)</label>
                        <div class="input-group">
                            <span class="input-group-text" style="background:var(--ec-surface-2);border-color:var(--ec-border);color:var(--ec-accent)">₹</span>
                            <input type="number" name="hourly_rate" class="form-control" min="0" step="0.01"
                                   placeholder="0.00"
                                   value="<?= e($_POST['hourly_rate'] ?? $ep['hourly_rate'] ?? '') ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Skills -->
            <div class="ec-card p-4 mb-4">
                <h5 class="mb-3">Skills</h5>
                <label class="form-label">Skills (comma-separated)</label>
                <input type="text" name="skills" class="form-control"
                       placeholder="e.g. Video Editing, Color Grading, After Effects, Premiere Pro"
                       value="<?= e($_POST['skills'] ?? $ep['skills'] ?? '') ?>">
                <small class="text-muted-ec">Separate each skill with a comma</small>
            </div>

            <!-- Bio -->
            <div class="ec-card p-4 mb-4">
                <h5 class="mb-3">Bio</h5>
                <label class="form-label">About You</label>
                <textarea name="bio" class="form-control" rows="5"
                    placeholder="Tell clients about your background, specialties, and what makes you unique..."><?= e($_POST['bio'] ?? $ep['bio'] ?? '') ?></textarea>
            </div>

            <div class="d-flex gap-3">
                <button type="submit" class="btn btn-ec px-4">
                    <i class="bi bi-check-lg me-2"></i>Save Changes
                </button>
                <a href="<?= BASE_URL ?>editor/dashboard.php" class="btn btn-outline-secondary">Cancel</a>
                <a href="<?= BASE_URL ?>editor_profile.php?id=<?= $uid ?>" target="_blank" class="btn btn-outline-ec ms-auto">
                    <i class="bi bi-eye me-2"></i>Preview Profile
                </a>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
