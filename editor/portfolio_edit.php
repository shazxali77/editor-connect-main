<?php
// ============================================================
// editor/portfolio_edit.php — Update Portfolio Item
// ============================================================
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('editor');

$uid = $_SESSION['user_id'];
$id  = intval($_POST['id'] ?? 0);

// Verify ownership
$stmt = $pdo->prepare("SELECT id FROM portfolios WHERE id = ? AND editor_id = ?");
$stmt->execute([$id, $uid]);
if (!$stmt->fetch()) {
    redirect(BASE_URL . 'editor/portfolio.php', 'Item not found.', 'danger');
}

$title       = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');

$pdo->prepare("UPDATE portfolios SET title=?, description=? WHERE id=?")
    ->execute([$title, $description, $id]);

redirect(BASE_URL . 'editor/portfolio.php', 'Portfolio item updated!');
