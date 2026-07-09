<?php
// ============================================================
// logout.php — Destroy session and redirect
// ============================================================
require_once 'config/db.php';
require_once 'includes/auth.php';

session_destroy();
header('Location: ' . BASE_URL . 'login.php');
exit;
?>
