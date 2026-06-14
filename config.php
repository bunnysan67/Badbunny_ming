<?php
// ============================================================
//  NEON DYNASTY — Student Freelancer Marketplace
//  Configuration & Database Connection
// ============================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'neon_dynasty');

define('SITE_NAME', 'NEON DYNASTY');
define('SITE_URL',  'http://localhost/freelance_market');
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('UPLOAD_URL',  SITE_URL . '/uploads/');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die('<div style="background:#0a0a0f;color:#ff003c;font-family:monospace;padding:40px;text-align:center;">
        <h2>⚡ DATABASE CONNECTION FAILED ⚡</h2>
        <p>' . $conn->connect_error . '</p>
        <p style="color:#00ffcc;">Make sure XAMPP MySQL is running and you ran install.php first.</p>
        <a href="install.php" style="color:#ff6600;">→ Run Installer</a>
    </div>');
}

$conn->set_charset("utf8mb4");

// Helper: Sanitize input
function clean($conn, $data) {
    return $conn->real_escape_string(htmlspecialchars(strip_tags(trim($data))));
}

// Helper: Check login
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Helper: Redirect
function redirect($url) {
    header("Location: $url");
    exit();
}

// Helper: Flash messages
function setFlash($type, $msg) {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

// Helper: Format currency
function formatMoney($amount) {
    return '¥' . number_format($amount, 0);
}

// Helper: Time ago
function timeAgo($datetime) {
    $now  = new DateTime();
    $ago  = new DateTime($datetime);
    $diff = $now->diff($ago);
    if ($diff->y > 0) return $diff->y . 'y ago';
    if ($diff->m > 0) return $diff->m . 'mo ago';
    if ($diff->d > 0) return $diff->d . 'd ago';
    if ($diff->h > 0) return $diff->h . 'h ago';
    if ($diff->i > 0) return $diff->i . 'm ago';
    return 'just now';
}

// Helper: Get current user
function getCurrentUser($conn) {
    if (!isLoggedIn()) return null;
    $id = (int)$_SESSION['user_id'];
    $r  = $conn->query("SELECT * FROM users WHERE id=$id");
    return $r ? $r->fetch_assoc() : null;
}
?>
