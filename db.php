<?php
// 1. Database Connection Logic
$host = "localhost";
$dbname = "crud_app";
$username = "root";
$password = "";

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// 2. Session Management
// Required to store CSRF tokens and handle status messages across pages
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 3. Include authentication helpers
require_once __DIR__ . '/auth.php';

/**
 * 4. CSRF Protection: Token Generation
 * Creates a unique, random string stored in the user's session.
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * 5. CSRF Protection: Token Verification
 * Compares the token sent via POST with the one stored in the session.
 */
function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
?>