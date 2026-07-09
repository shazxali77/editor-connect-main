<?php
// ============================================================
// register.php — User Registration
// ============================================================
$pageTitle = 'Create Account';
require_once 'config/db.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: ' . BASE_URL);
    exit;
}

$errors = [];
$success = '';
$prefillRole = $_GET['role'] ?? 'client';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';
    $role     = $_POST['role'] ?? 'client';

    // Validation
    if (empty($name))                     $errors[] = 'Name is required.';
    if (strlen($name) > 100)              $errors[] = 'Name too long (max 100 chars).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';
    if (strlen($password) < 6)            $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm)           $errors[] = 'Passwords do not match.';
    if (!in_array($role, ['editor','client'])) $errors[] = 'Invalid role.';

    // Check email uniqueness
    if (empty($errors)) {
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $chk->execute([$email]);
        if ($chk->fetch()) $errors[] = 'Email already registered. Please login.';
    }

    if (empty($errors)) {
        // Insert user
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $email, hashPassword($password), $role]);
        $newId = $pdo->lastInsertId();

        // If editor, create empty editor profile
        if ($role === 'editor') {
            $pdo->prepare("INSERT INTO editors (user_id) VALUES (?)")->execute([$newId]);
        }

        redirect(BASE_URL . 'login.php', 'Account created! Please login.', 'success');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | EditorConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php require_once 'includes/header.php'; ?>

<div class="auth-wrapper">
    <div class="auth-card" style="max-width:500px">
        <div class="text-center mb-4">
            <a class="ec-brand justify-content-center" href="<?= BASE_URL ?>index.php">
                <span class="brand-icon"><i class="bi bi-scissors"></i></span>
                Editor<span class="brand-accent">Connect</span>
            </a>
        </div>
        <h1 class="auth-title text-center">Create Account</h1>
        <p class="auth-subtitle text-center">Join thousands of creative professionals</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $err): ?>
                    <div><?= e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <!-- Role Selection -->
            <div class="mb-4">
                <label class="form-label">I want to...</label>
                <div class="row g-2">
                    <div class="col-6">
                        <div class="role-card <?= $prefillRole === 'client' ? 'selected' : '' ?>" data-role="client">
                            <div class="role-card-icon"><i class="bi bi-person-video3"></i></div>
                            <strong>Hire an Editor</strong>
                            <p class="small text-muted-ec mb-0 mt-1">I'm a client looking for talent</p>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="role-card <?= $prefillRole === 'editor' ? 'selected' : '' ?>" data-role="editor">
                            <div class="role-card-icon"><i class="bi bi-scissors"></i></div>
                            <strong>Offer Services</strong>
                            <p class="small text-muted-ec mb-0 mt-1">I'm an editor seeking work</p>
                        </div>
                    </div>
                </div>
                <input type="hidden" name="role" id="role-input" value="<?= e($prefillRole) ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control" placeholder="Your full name"
                       value="<?= e($_POST['name'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" placeholder="you@example.com"
                       value="<?= e($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <input type="password" name="password" id="pwd" class="form-control" placeholder="Min 6 characters" required>
                    <button type="button" class="btn btn-outline-secondary" onclick="togglePwd('pwd','eye1')">
                        <i class="bi bi-eye" id="eye1"></i>
                    </button>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label">Confirm Password</label>
                <input type="password" name="confirm" class="form-control" placeholder="Repeat password" required>
            </div>

            <button type="submit" class="btn btn-ec w-100 py-2">Create Account</button>
        </form>

        <p class="text-center text-muted-ec mt-4 mb-0">
            Already have an account? <a href="<?= BASE_URL ?>login.php" class="text-accent">Login</a>
        </p>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
<script>
function togglePwd(inputId, iconId) {
    const inp = document.getElementById(inputId);
    const ico = document.getElementById(iconId);
    if (inp.type === 'password') {
        inp.type = 'text';
        ico.className = 'bi bi-eye-slash';
    } else {
        inp.type = 'password';
        ico.className = 'bi bi-eye';
    }
}
</script>
