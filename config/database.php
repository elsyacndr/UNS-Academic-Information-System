<?php
/**
 * config/database.php
 * Konfigurasi koneksi database menggunakan PDO
 * PDO lebih aman dan mendukung prepared statement
 */

// Konfigurasi database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ptik_uns_academic');
define('DB_CHARSET', 'utf8mb4');

/**
 * Fungsi untuk membuat koneksi PDO
 * Dipanggil setiap kali butuh koneksi database
 * 
 * @return PDO object koneksi database
 */
function getDB() {
    static $pdo = null; // static agar koneksi hanya dibuat sekali (singleton)

    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // lempar exception jika error
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // hasil fetch berupa array asosiatif
                PDO::ATTR_EMULATE_PREPARES   => false,                   // gunakan prepared statement asli
            ];

            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

        } catch (PDOException $e) {
            // Tampilkan pesan error yang ramah (jangan tampilkan detail di production)
            die('<div style="font-family:sans-serif;padding:20px;background:#f8d7da;color:#721c24;border:1px solid #f5c6cb;border-radius:8px;margin:20px;">
                <h3>❌ Koneksi Database Gagal</h3>
                <p>Pastikan XAMPP MySQL sudah berjalan dan database <strong>ptik_uns_academic</strong> sudah diimport.</p>
                <small>Error: ' . htmlspecialchars($e->getMessage()) . '</small>
            </div>');
        }
    }

    return $pdo;
}
