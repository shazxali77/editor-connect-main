<?php
// ============================================================
// admin/layout_top.php — Reusable Admin Layout Header
// Include AFTER setting $activeNav and $pageTitle
// ============================================================
if (!isset($activeNav)) $activeNav = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Admin') ?> | EditorConnect Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
<!-- Admin Top Bar -->
<nav class="navbar navbar-dark ec-navbar" style="padding:10px 0">
    <div class="container-fluid px-4">
        <a class="navbar-brand ec-brand" href="<?= BASE_URL ?>index.php">
            <span class="brand-icon"><i class="bi bi-scissors"></i></span>
            Editor<span class="brand-accent">Connect</span>
            <span class="badge ms-2" style="background:rgba(245,166,35,0.2);color:var(--ec-accent);font-size:0.65rem">ADMIN</span>
        </a>
        <div class="d-flex gap-3 align-items-center">
            <span class="text-white-50 small">Admin: <strong class="text-white"><?= e($_SESSION['name'] ?? '') ?></strong></span>
            <a href="<?= BASE_URL ?>logout.php" class="btn btn-outline-danger btn-sm">
                <i class="bi bi-box-arrow-right me-1"></i>Logout
            </a>
        </div>
    </div>
</nav>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="admin-sidebar-brand">
            <p class="text-muted-ec small mb-0">Admin Panel</p>
        </div>
        <nav>
            <a href="dashboard.php" class="admin-nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
                <i class="bi bi-grid"></i>Dashboard
            </a>
            <a href="users.php" class="admin-nav-link <?= $activeNav === 'users' ? 'active' : '' ?>">
                <i class="bi bi-people"></i>Users
            </a>
            <a href="editors.php" class="admin-nav-link <?= $activeNav === 'editors' ? 'active' : '' ?>">
                <i class="bi bi-person-badge"></i>Editors
            </a>
            <a href="portfolios.php" class="admin-nav-link <?= $activeNav === 'portfolios' ? 'active' : '' ?>">
                <i class="bi bi-images"></i>Portfolios
            </a>
            <a href="messages.php" class="admin-nav-link <?= $activeNav === 'messages' ? 'active' : '' ?>">
                <i class="bi bi-chat-dots"></i>Messages
            </a>
            <a href="reviews.php" class="admin-nav-link <?= $activeNav === 'reviews' ? 'active' : '' ?>">
                <i class="bi bi-star"></i>Reviews
            </a>
            <hr style="border-color:var(--ec-border);margin:8px 16px">
            <a href="<?= BASE_URL ?>index.php" class="admin-nav-link">
                <i class="bi bi-house"></i>View Site
            </a>
        </nav>
    </aside>
    <main class="admin-content">
        <?php flash(); ?>
