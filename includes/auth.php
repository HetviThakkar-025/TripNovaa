<?php
// includes/auth.php
require_once __DIR__ . '/../config/db.php';

function is_user_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'user';
}

function is_captain_logged_in() {
    return isset($_SESSION['captain_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'captain';
}

function is_admin_logged_in() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function require_user_login() {
    if (!is_user_logged_in()) {
        $_SESSION['error'] = "Please log in to continue.";
        header("Location: ../auth/login.php");
        exit;
    }
}

function require_captain_login() {
    if (!is_captain_logged_in()) {
        $_SESSION['error'] = "Please log in to continue.";
        header("Location: ../auth/login.php");
        exit;
    }
}

function require_admin_login() {
    if (!is_admin_logged_in()) {
        $_SESSION['error'] = "Please log in to continue.";
        header("Location: ../admin/login.php");
        exit;
    }
}

function logout() {
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}
?>
