<?php
/**
 * includes/sidebar_admin.php
 * Sidebar navigasi untuk halaman admin
 * Komponen reusable — dipakai di semua halaman admin
 */

// Tentukan halaman aktif berdasarkan URL saat ini
$currentPage = basename($_SERVER['PHP_SELF']);
$currentDir  = basename(dirname($_SERVER['PHP_SELF']));
?>

<!-- ===== SIDEBAR ===== -->
<nav id="sidebar" class="sidebar">
    <!-- Logo & Brand -->
    <div class="sidebar-brand">
        <div class="brand-icon">
            <i class="bi bi-mortarboard-fill"></i>
        </div>
        <div class="brand-text">
            <span class="brand-title">PTIK UNS</span>
            <span class="brand-subtitle">Academic System</span>
        </div>
    </div>

    <!-- Divider -->
    <hr class="sidebar-divider">

    <!-- Menu Navigasi -->
    <ul class="sidebar-menu">
        <!-- Dashboard -->
        <li class="menu-item">
            <a href="<?= APP_URL ?>/admin/dashboard.php"
               class="menu-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <!-- Divider Label -->
        <li class="menu-label">Data Master</li>

        <!-- Mahasiswa -->
        <li class="menu-item">
            <a href="<?= APP_URL ?>/admin/mahasiswa.php"
               class="menu-link <?= $currentPage === 'mahasiswa.php' ? 'active' : '' ?>">
                <i class="bi bi-people-fill"></i>
                <span>Mahasiswa</span>
            </a>
        </li>

        <!-- Dosen -->
        <li class="menu-item">
            <a href="<?= APP_URL ?>/admin/dosen.php"
               class="menu-link <?= $currentPage === 'dosen.php' ? 'active' : '' ?>">
                <i class="bi bi-person-badge-fill"></i>
                <span>Dosen</span>
            </a>
        </li>

        <!-- Mata Kuliah -->
        <li class="menu-item">
            <a href="<?= APP_URL ?>/admin/matakuliah.php"
               class="menu-link <?= $currentPage === 'matakuliah.php' ? 'active' : '' ?>">
                <i class="bi bi-book-fill"></i>
                <span>Mata Kuliah</span>
            </a>
        </li>

        <!-- Divider Label -->
        <li class="menu-label">Akademik</li>

        <!-- Jadwal -->
        <li class="menu-item">
            <a href="<?= APP_URL ?>/admin/jadwal.php"
               class="menu-link <?= $currentPage === 'jadwal.php' ? 'active' : '' ?>">
                <i class="bi bi-calendar3"></i>
                <span>Jadwal Kuliah</span>
            </a>
        </li>

        <!-- Nilai -->
        <li class="menu-item">
            <a href="<?= APP_URL ?>/admin/nilai.php"
               class="menu-link <?= $currentPage === 'nilai.php' ? 'active' : '' ?>">
                <i class="bi bi-clipboard2-data-fill"></i>
                <span>Nilai Mahasiswa</span>
            </a>
        </li>

        <!-- Divider Label -->
        <li class="menu-label">Akun</li>

        <!-- Logout -->
        <li class="menu-item">
            <a href="<?= APP_URL ?>/auth/logout.php" class="menu-link text-danger"
               onclick="return confirm('Yakin ingin keluar?')">
                <i class="bi bi-box-arrow-left"></i>
                <span>Logout</span>
            </a>
        </li>
    </ul>

    <!-- Sidebar Footer: info user -->
    <div class="sidebar-footer">
        <div class="user-avatar">
            <?php
            $photo = $_SESSION['photo'] ?? 'default.png';
            $photoPath = UPLOAD_URL . $photo;
            ?>
            <img src="<?= $photoPath ?>" alt="Foto" class="avatar-img"
                 onerror="this.onerror=null;this.src='<?= APP_URL ?>/assets/images/default.png'">
        </div>
        <div class="user-info">
            <span class="user-name"><?= clean($_SESSION['name'] ?? 'Admin') ?></span>
            <span class="user-role">Administrator</span>
        </div>
    </div>
</nav>
<!-- ===== END SIDEBAR ===== -->
