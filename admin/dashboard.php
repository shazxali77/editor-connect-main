<?php
// ============================================================
// admin/dashboard.php — Admin Panel Dashboard
// ============================================================
$pageTitle = 'Admin Dashboard';
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('admin');

// Platform stats
$totalUsers    = $pdo->query("SELECT COUNT(*) FROM users WHERE role != 'admin'")->fetchColumn();
$totalEditors  = $pdo->query("SELECT COUNT(*) FROM users WHERE role='editor'")->fetchColumn();
$totalClients  = $pdo->query("SELECT COUNT(*) FROM users WHERE role='client'")->fetchColumn();
$totalMessages = $pdo->query("SELECT COUNT(*) FROM messages")->fetchColumn();
$totalPortfolio= $pdo->query("SELECT COUNT(*) FROM portfolios")->fetchColumn();
$totalReviews  = $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();

// Recent users
$recentUsers = $pdo->query("SELECT * FROM users WHERE role != 'admin' ORDER BY created_at DESC LIMIT 8")->fetchAll();

// Recent messages
$recentMsgs = $pdo->query("
    SELECT m.*, s.name AS sender_name, r.name AS receiver_name
    FROM messages m
    JOIN users s ON s.id = m.sender_id
    JOIN users r ON r.id = m.receiver_id
    ORDER BY m.sent_at DESC LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | EditorConnect</title>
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
            <span class="text-white-50 small">Logged in as <strong class="text-white"><?= e($_SESSION['name']) ?></strong></span>
            <a href="<?= BASE_URL ?>logout.php" class="btn btn-outline-danger btn-sm">
                <i class="bi bi-box-arrow-right me-1"></i>Logout
            </a>
        </div>
    </div>
</nav>

<div class="admin-layout">
    <!-- Sidebar -->
    <aside class="admin-sidebar">
        <div class="admin-sidebar-brand">
            <p class="text-muted-ec small mb-0">Navigation</p>
        </div>
        <nav>
            <a href="dashboard.php" class="admin-nav-link active"><i class="bi bi-grid"></i>Dashboard</a>
            <a href="users.php" class="admin-nav-link"><i class="bi bi-people"></i>Users</a>
            <a href="editors.php" class="admin-nav-link"><i class="bi bi-person-badge"></i>Editors</a>
            <a href="portfolios.php" class="admin-nav-link"><i class="bi bi-images"></i>Portfolios</a>
            <a href="messages.php" class="admin-nav-link"><i class="bi bi-chat-dots"></i>Messages</a>
            <a href="reviews.php" class="admin-nav-link"><i class="bi bi-star"></i>Reviews</a>
            <hr style="border-color:var(--ec-border);margin:8px 16px">
            <a href="<?= BASE_URL ?>index.php" class="admin-nav-link"><i class="bi bi-house"></i>View Site</a>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="admin-content">
        <?php if (isset($_SESSION['flash'])): ?>
            <?php flash(); ?>
        <?php endif; ?>

        <div class="mb-4">
            <h2 class="mb-1">Dashboard Overview</h2>
            <p class="text-muted-ec">Welcome back, <?= e($_SESSION['name']) ?>. Here's your platform snapshot.</p>
        </div>

        <!-- Stat Cards -->
        <div class="row g-3 mb-5">
            <div class="col-lg-2 col-md-4 col-6">
                <div class="dash-stat-card">
                    <div class="dash-stat-icon gold"><i class="bi bi-people"></i></div>
                    <div>
                        <div class="dash-stat-number"><?= $totalUsers ?></div>
                        <div class="dash-stat-label">Total Users</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6">
                <div class="dash-stat-card">
                    <div class="dash-stat-icon blue"><i class="bi bi-person-badge"></i></div>
                    <div>
                        <div class="dash-stat-number"><?= $totalEditors ?></div>
                        <div class="dash-stat-label">Editors</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6">
                <div class="dash-stat-card">
                    <div class="dash-stat-icon green"><i class="bi bi-person-video3"></i></div>
                    <div>
                        <div class="dash-stat-number"><?= $totalClients ?></div>
                        <div class="dash-stat-label">Clients</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6">
                <div class="dash-stat-card">
                    <div class="dash-stat-icon red"><i class="bi bi-chat-dots"></i></div>
                    <div>
                        <div class="dash-stat-number"><?= $totalMessages ?></div>
                        <div class="dash-stat-label">Messages</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6">
                <div class="dash-stat-card">
                    <div class="dash-stat-icon gold"><i class="bi bi-images"></i></div>
                    <div>
                        <div class="dash-stat-number"><?= $totalPortfolio ?></div>
                        <div class="dash-stat-label">Portfolios</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6">
                <div class="dash-stat-card">
                    <div class="dash-stat-icon green"><i class="bi bi-star-fill"></i></div>
                    <div>
                        <div class="dash-stat-number"><?= $totalReviews ?></div>
                        <div class="dash-stat-label">Reviews</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Recent Users -->
            <div class="col-lg-7">
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h5>Recent Users</h5>
                        <a href="users.php" class="btn btn-outline-ec btn-sm">View All</a>
                    </div>
                    <div class="p-0">
                        <table class="ec-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Role</th>
                                    <th>Joined</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentUsers as $u): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="nav-avatar-placeholder"><?= strtoupper(substr($u['name'],0,1)) ?></div>
                                            <div>
                                                <div class="fw-medium"><?= e($u['name']) ?></div>
                                                <small class="text-muted-ec"><?= e($u['email']) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="skill-badge"><?= ucfirst($u['role']) ?></span>
                                    </td>
                                    <td><small class="text-muted-ec"><?= date('M j, Y', strtotime($u['created_at'])) ?></small></td>
                                    <td>
                                        <a href="users.php?delete=<?= $u['id'] ?>" class="btn btn-sm btn-outline-danger"
                                           data-confirm="Delete user <?= e($u['name']) ?>? This cannot be undone.">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Recent Messages -->
            <div class="col-lg-5">
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h5>Recent Messages</h5>
                        <a href="messages.php" class="btn btn-outline-ec btn-sm">View All</a>
                    </div>
                    <div class="p-3">
                        <?php foreach ($recentMsgs as $m): ?>
                        <div class="message-card mb-2">
                            <div class="d-flex justify-content-between mb-1">
                                <strong class="small"><?= e($m['sender_name']) ?></strong>
                                <small class="text-muted-ec">→ <?= e($m['receiver_name']) ?></small>
                            </div>
                            <p class="small text-muted-ec mb-0 text-truncate"><?= e($m['message']) ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
</body>
</html>
