<?php
/**
 * auth/logout.php
 * Proses logout: hapus semua session dan redirect ke login
 */

require_once __DIR__ . '/../config/config.php';

// Hapus semua data session
$_SESSION = [];

// Hapus cookie session jika ada
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Hancurkan session
session_destroy();

// Redirect ke halaman login
redirect(APP_URL . '/auth/login.php');
