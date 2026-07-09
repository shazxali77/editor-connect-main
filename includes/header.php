<?php
// ============================================================
// includes/header.php — Global HTML Header + Navbar
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth.php';

$unread = isLoggedIn() ? getUnreadCount($pdo) : 0;
$pageTitle = $pageTitle ?? 'EditorConnect';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | EditorConnect</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= BASE_URL ?>assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- ===== NAVBAR ===== -->
<nav class="navbar navbar-expand-lg navbar-dark ec-navbar sticky-top">
    <div class="container">
        <!-- Brand Logo -->
        <a class="navbar-brand ec-brand" href="<?= BASE_URL ?>index.php">
            <span class="brand-icon"><i class="bi bi-scissors"></i></span>
            Editor<span class="brand-accent">Connect</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>editors.php">Browse Editors</a>
                </li>

                <?php if (isLoggedIn()): ?>
                    <?php if (getRole() === 'editor'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>editor/dashboard.php">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>editor/portfolio.php">My Portfolio</a>
                        </li>
                    <?php elseif (getRole() === 'client'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>client/dashboard.php">Dashboard</a>
                        </li>
                    <?php elseif (getRole() === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>admin/dashboard.php">Admin Panel</a>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>

            <ul class="navbar-nav ms-auto">
                <?php if (isLoggedIn()): ?>
                    <!-- Messages Bell -->
                    <?php if (getRole() !== 'admin'): ?>
                    <li class="nav-item me-2">
                        <a class="nav-link position-relative" href="<?= BASE_URL ?><?= getRole() ?>/messages.php">
                            <i class="bi bi-chat-dots fs-5"></i>
                            <?php if ($unread > 0): ?>
                                <span class="badge bg-danger rounded-pill position-absolute top-0 start-100 translate-middle badge-sm"><?= $unread ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <?php endif; ?>

                    <!-- User Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">
                            <?php $user = getCurrentUser($pdo); ?>
                            <?php if (!empty($user['profile_picture'])): ?>
                                <img src="<?= BASE_URL ?>uploads/avatars/<?= e($user['profile_picture']) ?>" class="rounded-circle nav-avatar" alt="avatar">
                            <?php else: ?>
                                <div class="nav-avatar-placeholder"><i class="bi bi-person-fill"></i></div>
                            <?php endif; ?>
                            <?= e($_SESSION['name']) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><span class="dropdown-item-text text-muted small"><?= ucfirst(getRole()) ?></span></li>
                            <li><hr class="dropdown-divider"></li>
                            <?php if (getRole() === 'editor'): ?>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>editor/profile.php"><i class="bi bi-person me-2"></i>My Profile</a></li>
                            <?php elseif (getRole() === 'client'): ?>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>client/dashboard.php"><i class="bi bi-grid me-2"></i>Dashboard</a></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn ec-btn-primary btn-sm ms-2" href="<?= BASE_URL ?>register.php">Get Started</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<main class="main-content">
