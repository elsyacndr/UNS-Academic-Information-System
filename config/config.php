<?php
/**
 * config/config.php
 * Konfigurasi global aplikasi
 */

// Mulai session jika belum dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Informasi aplikasi
define('APP_NAME',    'PTIK UNS Academic Information System');
define('APP_VERSION', '1.0.0');
define('APP_URL',     'http://localhost/ptik');

// Path folder upload foto
define('UPLOAD_PATH', __DIR__ . '/../assets/images/photos/');
define('UPLOAD_URL',  APP_URL . '/assets/images/photos/');

// Jumlah data per halaman (pagination)
define('PER_PAGE', 10);

// Include koneksi database
require_once __DIR__ . '/database.php';

/**
 * Fungsi helper: redirect ke URL tertentu
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Fungsi helper: cek apakah user sudah login
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Fungsi helper: cek role user
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isMahasiswa() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'mahasiswa';
}

/**
 * Middleware: wajib login, jika belum redirect ke login
 */
function requireLogin() {
    if (!isLoggedIn()) {
        redirect(APP_URL . '/auth/login.php');
    }
}

/**
 * Middleware: wajib role admin
 */
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        redirect(APP_URL . '/mahasiswa/dashboard.php');
    }
}

/**
 * Middleware: wajib role mahasiswa
 */
function requireMahasiswa() {
    requireLogin();
    if (!isMahasiswa()) {
        redirect(APP_URL . '/admin/dashboard.php');
    }
}

/**
 * Fungsi helper: sanitasi input untuk mencegah XSS
 */
function clean($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

/**
 * Fungsi helper: set flash message (pesan sementara)
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Fungsi helper: tampilkan dan hapus flash message
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Fungsi helper: hitung nilai akhir dan grade
 * Formula: 30% tugas + 30% UTS + 40% UAS
 */
function hitungNilaiAkhir($tugas, $uts, $uas) {
    return round(($tugas * 0.30) + ($uts * 0.30) + ($uas * 0.40), 2);
}

function hitungGrade($nilai) {
    if ($nilai >= 85)      return 'A';
    elseif ($nilai >= 80)  return 'A-';
    elseif ($nilai >= 75)  return 'B+';
    elseif ($nilai >= 70)  return 'B';
    elseif ($nilai >= 65)  return 'B-';
    elseif ($nilai >= 60)  return 'C+';
    elseif ($nilai >= 55)  return 'C';
    elseif ($nilai >= 50)  return 'D';
    else                   return 'E';
}

/**
 * Fungsi helper: upload foto
 */
function uploadFoto($file, $oldPhoto = 'default.png') {
    // Jika tidak ada file yang diupload
    if (empty($file['name'])) {
        return $oldPhoto;
    }

    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxSize = 2 * 1024 * 1024; // 2MB

    // Validasi tipe file
    if (!in_array($file['type'], $allowedTypes)) {
        return false;
    }

    // Validasi ukuran file
    if ($file['size'] > $maxSize) {
        return false;
    }

    // Generate nama file unik
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $newName = uniqid('photo_') . '.' . $ext;
    $destination = UPLOAD_PATH . $newName;

    // Pindahkan file ke folder upload
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        // Hapus foto lama jika bukan default
        if ($oldPhoto !== 'default.png' && file_exists(UPLOAD_PATH . $oldPhoto)) {
            unlink(UPLOAD_PATH . $oldPhoto);
        }
        return $newName;
    }

    return false;
}

/**
 * Fungsi helper: pagination
 */
function paginate($totalData, $currentPage, $perPage = PER_PAGE) {
    $totalPages = ceil($totalData / $perPage);
    $offset     = ($currentPage - 1) * $perPage;

    return [
        'total'       => $totalData,
        'per_page'    => $perPage,
        'current'     => $currentPage,
        'total_pages' => $totalPages,
        'offset'      => $offset,
    ];
}
