<?php
/**
 * index.php
 * Entry point — redirect ke login atau dashboard sesuai role
 */

require_once __DIR__ . '/config/config.php';

if (isLoggedIn()) {
    if (isAdmin()) {
        redirect(APP_URL . '/admin/dashboard.php');
    } else {
        redirect(APP_URL . '/mahasiswa/dashboard.php');
    }
} else {
    redirect(APP_URL . '/auth/login.php');
}
