<?php
// ============================================================
// login.php — User Login
// ============================================================
$pageTitle = 'Login';
require_once 'config/db.php';
require_once 'includes/auth.php';

if (isLoggedIn()) { header('Location: ' . BASE_URL); exit; }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && verifyPassword($password, $user['password'])) {
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['role']    = $user['role'];

            // Redirect based on role
            if ($user['role'] === 'admin') {
                redirect(BASE_URL . 'admin/dashboard.php', 'Welcome back, Admin!');
            } elseif ($user['role'] === 'editor') {
                redirect(BASE_URL . 'editor/dashboard.php', 'Welcome back, ' . $user['name'] . '!');
            } else {
                redirect(BASE_URL . 'client/dashboard.php', 'Welcome back, ' . $user['name'] . '!');
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | EditorConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php require_once 'includes/header.php'; ?>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="text-center mb-4">
            <a class="ec-brand justify-content-center" href="<?= BASE_URL ?>index.php">
                <span class="brand-icon"><i class="bi bi-scissors"></i></span>
                Editor<span class="brand-accent">Connect</span>
            </a>
        </div>
        <h1 class="auth-title text-center">Welcome Back</h1>
        <p class="auth-subtitle text-center">Sign in to your account</p>

        <?php flash(); ?>
        <?php
        $userCount = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        if ($userCount == 0): ?>
        <div class="alert alert-warning">
            <strong>&#9888; First Time Setup!</strong> No users found.<br>
            <a href="<?= BASE_URL ?>setup.php" class="fw-bold">&#128073; Run setup.php to create demo users</a>
        </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" placeholder="you@example.com"
                       value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
            </div>
            <div class="mb-4">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <input type="password" name="password" id="pwd" class="form-control" placeholder="Your password" required>
                    <button type="button" class="btn btn-outline-secondary" onclick="togglePwd()">
                        <i class="bi bi-eye" id="eye-icon"></i>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn btn-ec w-100 py-2">Login</button>
        </form>

        <hr class="divider">

        <!-- Demo Accounts -->
        <div class="mb-3">
            <p class="text-muted-ec small text-center mb-2">Quick Demo Login:</p>
            <div class="d-flex gap-2 flex-wrap justify-content-center">
                <button class="btn btn-outline-secondary btn-sm" onclick="fillLogin('admin@editorconnect.com','admin123')">
                    Admin
                </button>
                <button class="btn btn-outline-secondary btn-sm" onclick="fillLogin('alex@example.com','password123')">
                    Editor
                </button>
                <button class="btn btn-outline-secondary btn-sm" onclick="fillLogin('emily@example.com','password123')">
                    Client
                </button>
            </div>
            <p class="text-muted-ec" style="font-size:0.72rem; text-align:center; margin-top:6px;">
                Note: Demo passwords are shown for setup only. Remove in production.
            </p>
        </div>

        <p class="text-center text-muted-ec mb-0">
            Don't have an account? <a href="<?= BASE_URL ?>register.php" class="text-accent">Register</a>
        </p>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
<script>
function togglePwd() {
    const inp = document.getElementById('pwd');
    const ico = document.getElementById('eye-icon');
    inp.type = inp.type === 'password' ? 'text' : 'password';
    ico.className = inp.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
}
function fillLogin(email, pass) {
    document.querySelector('[name="email"]').value = email;
    document.getElementById('pwd').value = pass;
}
</script>
