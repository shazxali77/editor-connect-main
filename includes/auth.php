<?php
// ============================================================
// includes/auth.php — Session & Authentication Helpers
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Get current user's role
function getRole() {
    return $_SESSION['role'] ?? null;
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

// Redirect if not a specific role
function requireRole($role) {
    requireLogin();
    if (getRole() !== $role) {
        header('Location: ' . BASE_URL . 'index.php');
        exit;
    }
}

// Sanitize output to prevent XSS
function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

// Redirect with a flash message
function redirect($url, $message = '', $type = 'success') {
    if ($message) {
        $_SESSION['flash'] = ['msg' => $message, 'type' => $type];
    }
    header('Location: ' . $url);
    exit;
}

// Display and clear flash message
function flash() {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        $icon = $f['type'] === 'success' ? '✓' : '✕';
        echo '<div class="alert alert-' . e($f['type']) . ' alert-dismissible fade show" role="alert">
            <strong>' . $icon . '</strong> ' . e($f['msg']) . '
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    }
}

// Hash a password
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

// Verify a password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Get current user data from DB
function getCurrentUser($pdo) {
    if (!isLoggedIn()) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// Get unread message count for current user
function getUnreadCount($pdo) {
    if (!isLoggedIn()) return 0;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetchColumn();
}
?>
