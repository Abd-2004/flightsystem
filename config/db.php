<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'root');
define('DB_NAME', 'flight_booking');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        die('Database connection error: ' . $conn->connect_error);
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}

function sendJSON($data, $status_code = 200) {
    if (!headers_sent()) {
        http_response_code($status_code);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode($data);
    exit();
}

function sanitize($value) {
    if (is_array($value)) {
        foreach ($value as $k => $v) {
            $value[$k] = sanitize($v);
        }
        return $value;
    }
    $value = trim((string)$value);
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function isLoggedIn() {
    return !empty($_SESSION['user_id']);
}

function getUserType() {
    return $_SESSION['user_type'] ?? null;
}

function requireLogin() {
    if (isLoggedIn()) {
        return;
    }

    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    if (strpos($script, '/services/') !== false || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
        sendJSON(['success' => false, 'message' => 'Not authenticated'], 401);
    } else {
        header('Location: login.php');
        exit();
    }
}
function requireUserType($requiredType) {
    if (!isLoggedIn()) {
        requireLogin();
    }

    $current = getUserType();
    if ($current !== $requiredType) {
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        if (strpos($script, '/services/') !== false || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
            sendJSON(['success' => false, 'message' => 'Unauthorized'], 403);
        } else {
            header('Location: index.php');
            exit();
        }
    }
}
