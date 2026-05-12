<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . getBaseUrl() . 'login.php');
        exit;
    }
}

function getBaseUrl() {
    $script = $_SERVER['SCRIPT_NAME'];
    $path = dirname($script);
    if ($path === '/' || $path === '\\') return '/';
    return rtrim($path, '/\\') . '/';
}

function recordLoginAttempt($identifier) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO login_attempts (identifier) VALUES (?)");
    $stmt->bind_param("s", $identifier);
    $stmt->execute();
}

function clearLoginAttempts($identifier) {
    global $conn;
    $stmt = $conn->prepare("DELETE FROM login_attempts WHERE identifier = ?");
    $stmt->bind_param("s", $identifier);
    $stmt->execute();
}

function getLoginAttemptsCount($identifier) {
    global $conn;
    $stmt = $conn->prepare("SELECT COUNT(*) FROM login_attempts WHERE identifier = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
    $stmt->bind_param("s", $identifier);
    $stmt->execute();
    return $stmt->get_result()->fetch_row()[0];
}
