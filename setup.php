<?php
// ============================================================
// setup.php — EditorConnect Demo Data Installer
//
// Run this ONCE after importing database.sql:
//   http://localhost/editorconnect/setup.php
//
// This script uses PHP's own password_hash() to generate
// correct bcrypt hashes — so login always works!
// ============================================================

require_once 'config/db.php';

// ── Security: disable this file after first run ──
// Once setup is done, either delete this file or add a check
// like: if (file_exists('setup.lock')) die('Already set up.');

$log = [];
$errors = [];

// ============================================================
// Demo users to create
// ============================================================
$users = [
    [
        'name'     => 'Admin',
        'email'    => 'admin@editorconnect.com',
        'password' => 'admin123',
        'role'     => 'admin',
    ],
    [
        'name'     => 'Alex Rivera',
        'email'    => 'alex@example.com',
        'password' => 'password123',
        'role'     => 'editor',
        'editor'   => [
            'skills'      => 'Video Editing, Color Grading, Motion Graphics, Adobe Premiere, After Effects',
            'experience'  => 5,
            'bio'         => 'Passionate video editor with 5 years of experience in commercial and documentary filmmaking. I specialize in cinematic color grading and dynamic motion graphics.',
            'hourly_rate' => 3500.00,
            'location'    => 'Mumbai, Maharashtra',
        ],
    ],
    [
        'name'     => 'Sara Kim',
        'email'    => 'sara@example.com',
        'password' => 'password123',
        'role'     => 'editor',
        'editor'   => [
            'skills'      => 'Photo Editing, Retouching, Lightroom, Photoshop, Product Photography',
            'experience'  => 3,
            'bio'         => 'Creative photo editor skilled in high-end retouching and product photography. I bring your visual stories to life with a clean, modern aesthetic.',
            'hourly_rate' => 2500.00,
            'location'    => 'Bengaluru, Karnataka',
        ],
    ],
    [
        'name'     => 'Marcus Johnson',
        'email'    => 'marcus@example.com',
        'password' => 'password123',
        'role'     => 'editor',
        'editor'   => [
            'skills'      => 'Video Editing, Podcast Editing, Audio Mixing, DaVinci Resolve, Final Cut Pro',
            'experience'  => 7,
            'bio'         => 'Senior editor with 7 years in broadcast and online media. Expert in fast-turnaround news editing and long-form documentary post-production.',
            'hourly_rate' => 5000.00,
            'location'    => 'Delhi, NCR',
        ],
    ],
    [
        'name'     => 'Emily Watson',
        'email'    => 'emily@example.com',
        'password' => 'password123',
        'role'     => 'client',
    ],
    [
        'name'     => 'David Chen',
        'email'    => 'david@example.com',
        'password' => 'password123',
        'role'     => 'client',
    ],
];

$insertedIds = [];

foreach ($users as $u) {
    // Check if already exists
    $chk = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $chk->execute([$u['email']]);
    $existing = $chk->fetchColumn();

    if ($existing) {
        // Update the password hash in case it was wrong before
        $newHash = password_hash($u['password'], PASSWORD_BCRYPT);
        $pdo->prepare("UPDATE users SET password = ? WHERE email = ?")
            ->execute([$newHash, $u['email']]);
        $log[] = "✅ Updated password hash for <strong>{$u['email']}</strong> (already existed)";
        $insertedIds[$u['email']] = $existing;
        continue;
    }

    // Hash password using PHP on THIS server — always correct!
    $hash = password_hash($u['password'], PASSWORD_BCRYPT);

    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->execute([$u['name'], $u['email'], $hash, $u['role']]);
    $newId = $pdo->lastInsertId();
    $insertedIds[$u['email']] = $newId;

    $log[] = "✅ Created user <strong>{$u['name']}</strong> ({$u['role']}) — ID: $newId";

    // Create editor profile if needed
    if ($u['role'] === 'editor' && isset($u['editor'])) {
        $ep = $u['editor'];
        $epChk = $pdo->prepare("SELECT id FROM editors WHERE user_id = ?");
        $epChk->execute([$newId]);
        if (!$epChk->fetchColumn()) {
            $pdo->prepare("INSERT INTO editors (user_id, skills, experience, bio, hourly_rate, location) VALUES (?,?,?,?,?,?)")
                ->execute([$newId, $ep['skills'], $ep['experience'], $ep['bio'], $ep['hourly_rate'], $ep['location']]);
            $log[] = "&nbsp;&nbsp;&nbsp;↳ Editor profile created";
        }
    }
}

// ============================================================
// Seed sample messages (only if none exist)
// ============================================================
$msgCount = $pdo->query("SELECT COUNT(*) FROM messages")->fetchColumn();
if ($msgCount == 0) {
    $emilyId  = $insertedIds['emily@example.com'] ?? null;
    $davidId  = $insertedIds['david@example.com'] ?? null;
    $alexId   = $insertedIds['alex@example.com']  ?? null;
    $saraId   = $insertedIds['sara@example.com']  ?? null;

    if ($emilyId && $alexId) {
        $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?,?,?)")
            ->execute([$emilyId, $alexId, 'Hi Alex! I love your portfolio. I have a short film that needs color grading. Are you available next week?']);
        $log[] = "✅ Sample message created (Emily → Alex)";
    }
    if ($davidId && $saraId) {
        $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?,?,?)")
            ->execute([$davidId, $saraId, 'Sara, I need product photos edited for my e-commerce store. Can you give me a quote?']);
        $log[] = "✅ Sample message created (David → Sara)";
    }
}

// ============================================================
// Seed sample reviews (only if none exist)
// ============================================================
$revCount = $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
if ($revCount == 0) {
    $emilyId = $insertedIds['emily@example.com'] ?? null;
    $davidId = $insertedIds['david@example.com'] ?? null;
    $alexId  = $insertedIds['alex@example.com']  ?? null;
    $saraId  = $insertedIds['sara@example.com']  ?? null;

    if ($emilyId && $alexId) {
        $pdo->prepare("INSERT INTO reviews (editor_id, client_id, rating, review_text) VALUES (?,?,?,?)")
            ->execute([$alexId, $emilyId, 5, 'Alex did an amazing job on my project! Very professional and delivered on time.']);
        $log[] = "✅ Sample review created (Emily reviewed Alex — 5 stars)";
    }
    if ($davidId && $saraId) {
        $pdo->prepare("INSERT INTO reviews (editor_id, client_id, rating, review_text) VALUES (?,?,?,?)")
            ->execute([$saraId, $davidId, 4, 'Great work on the photo edits. Would definitely hire again.']);
        $log[] = "✅ Sample review created (David reviewed Sara — 4 stars)";
    }
}

// Create lock file so setup can't be run accidentally again
file_put_contents(__DIR__ . '/setup.lock', date('Y-m-d H:i:s'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EditorConnect Setup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body { background: #0d0d0d; color: #e8e8e0; font-family: 'DM Sans', sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .setup-card { background: #161616; border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; padding: 40px; max-width: 640px; width: 100%; }
        h1 { font-family: 'Syne', sans-serif; font-weight: 800; }
        .brand-accent { color: #f5a623; }
        .log-item { padding: 8px 12px; background: rgba(255,255,255,0.03); border-radius: 6px; margin-bottom: 6px; font-size: 0.9rem; border-left: 3px solid #f5a623; }
        .creds-table th { background: #1e1e1e; color: #888; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; padding: 10px 14px; }
        .creds-table td { padding: 10px 14px; border-bottom: 1px solid rgba(255,255,255,0.06); vertical-align: middle; }
        .creds-table tr:last-child td { border-bottom: none; }
        .badge-role { background: rgba(245,166,35,0.12); color: #f5a623; border: 1px solid rgba(245,166,35,0.25); border-radius: 20px; padding: 3px 10px; font-size: 0.75rem; }
        .btn-go { background: #f5a623; color: #0d0d0d; font-weight: 700; font-family: 'Syne', sans-serif; border: none; border-radius: 8px; padding: 12px 28px; text-decoration: none; display: inline-block; }
        .btn-go:hover { background: #e8873a; color: #0d0d0d; }
        .warning-box { background: rgba(231,76,60,0.1); border: 1px solid rgba(231,76,60,0.3); border-radius: 8px; padding: 14px; color: #e74c3c; font-size: 0.85rem; }
    </style>
</head>
<body>
<div class="setup-card">
    <div class="text-center mb-4">
        <h1>✂️ Editor<span class="brand-accent">Connect</span></h1>
        <p style="color:#888">Setup Complete</p>
    </div>

    <!-- Log -->
    <div class="mb-4">
        <h5 class="mb-3" style="font-family:'Syne',sans-serif">Setup Log</h5>
        <?php foreach ($log as $entry): ?>
            <div class="log-item"><?= $entry ?></div>
        <?php endforeach; ?>
        <?php if (empty($log)): ?>
            <div class="log-item">✅ Everything was already set up correctly.</div>
        <?php endif; ?>
    </div>

    <!-- Credentials Table -->
    <div class="mb-4">
        <h5 class="mb-3" style="font-family:'Syne',sans-serif">Demo Login Credentials</h5>
        <div style="border: 1px solid rgba(255,255,255,0.08); border-radius: 10px; overflow: hidden;">
            <table class="creds-table w-100">
                <thead>
                    <tr>
                        <th>Role</th>
                        <th>Email</th>
                        <th>Password</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="badge-role">Admin</span></td>
                        <td>admin@editorconnect.com</td>
                        <td><code style="color:#f5a623">admin123</code></td>
                    </tr>
                    <tr>
                        <td><span class="badge-role">Editor</span></td>
                        <td>alex@example.com</td>
                        <td><code style="color:#f5a623">password123</code></td>
                    </tr>
                    <tr>
                        <td><span class="badge-role">Editor</span></td>
                        <td>sara@example.com</td>
                        <td><code style="color:#f5a623">password123</code></td>
                    </tr>
                    <tr>
                        <td><span class="badge-role">Editor</span></td>
                        <td>marcus@example.com</td>
                        <td><code style="color:#f5a623">password123</code></td>
                    </tr>
                    <tr>
                        <td><span class="badge-role">Client</span></td>
                        <td>emily@example.com</td>
                        <td><code style="color:#f5a623">password123</code></td>
                    </tr>
                    <tr>
                        <td><span class="badge-role">Client</span></td>
                        <td>david@example.com</td>
                        <td><code style="color:#f5a623">password123</code></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Security Warning -->
    <div class="warning-box mb-4">
        ⚠️ <strong>Security:</strong> A <code>setup.lock</code> file has been created to prevent re-running setup. Before going live, <strong>delete setup.php</strong> and <strong>setup.lock</strong> from your server.
    </div>

    <div class="text-center">
        <a href="<?= BASE_URL ?>login.php" class="btn-go">🚀 Go to Login Page</a>
    </div>
</div>
</body>
</html>
