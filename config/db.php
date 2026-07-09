<?php
// ============================================================
// config/db.php — Database Connection
// ============================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Change for production
define('DB_PASS', '');           // Change for production
define('DB_NAME', 'editorconnect');

// Base URL — adjust if your folder name differs
define('BASE_URL', 'http://localhost/projects/editorconnect/');
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('UPLOAD_URL', BASE_URL . 'uploads/');

// Create PDO connection (more secure than mysqli)
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // Show friendly error; hide details in production
    die('<div style="font-family:sans-serif;padding:40px;text-align:center;">
        <h2 style="color:#e74c3c;">Database Connection Failed</h2>
        <p>Please ensure MySQL is running in XAMPP and the database <strong>editorconnect</strong> has been created.</p>
        <code style="background:#f8f8f8;padding:10px;display:inline-block;">' . htmlspecialchars($e->getMessage()) . '</code>
    </div>');
}
?>
