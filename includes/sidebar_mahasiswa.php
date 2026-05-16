<?php
/**
 * includes/sidebar_mahasiswa.php
 * Sidebar navigasi untuk halaman mahasiswa
 */

$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!-- ===== SIDEBAR MAHASISWA ===== -->
<nav id="sidebar" class="sidebar">
    <!-- Logo & Brand -->
    <div class="sidebar-brand">
        <div class="brand-icon">
            <i class="bi bi-mortarboard-fill"></i>
        </div>
        <div class="brand-text">
            <span class="brand-title">PTIK UNS</span>
            <span class="brand-subtitle">Portal Mahasiswa</span>
        </div>
    </div>

    <hr class="sidebar-divider">

    <!-- Menu Navigasi -->
    <ul class="sidebar-menu">
        <!-- Dashboard -->
        <li class="menu-item">
            <a href="<?= APP_URL ?>/mahasiswa/dashboard.php"
               class="menu-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                <i class="bi bi-house-fill"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <!-- Profil -->
        <li class="menu-item">
            <a href="<?= APP_URL ?>/mahasiswa/profil.php"
               class="menu-link <?= $currentPage === 'profil.php' ? 'active' : '' ?>">
                <i class="bi bi-person-circle"></i>
                <span>Profil Saya</span>
            </a>
        </li>

        <li class="menu-label">Akademik</li>

        <!-- Jadwal -->
        <li class="menu-item">
            <a href="<?= APP_URL ?>/mahasiswa/jadwal.php"
               class="menu-link <?= $currentPage === 'jadwal.php' ? 'active' : '' ?>">
                <i class="bi bi-calendar3"></i>
                <span>Jadwal Kuliah</span>
            </a>
        </li>

        <!-- Nilai -->
        <li class="menu-item">
            <a href="<?= APP_URL ?>/mahasiswa/nilai.php"
               class="menu-link <?= $currentPage === 'nilai.php' ? 'active' : '' ?>">
                <i class="bi bi-clipboard2-check-fill"></i>
                <span>Nilai Saya</span>
            </a>
        </li>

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

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <div class="user-avatar">
            <?php $photo = $_SESSION['photo'] ?? 'default.png'; ?>
            <img src="<?= UPLOAD_URL . $photo ?>" alt="Foto" class="avatar-img"
                 onerror="this.onerror=null;this.src='<?= APP_URL ?>/assets/images/default.png'">
        </div>
        <div class="user-info">
            <span class="user-name"><?= clean($_SESSION['name'] ?? 'Mahasiswa') ?></span>
            <span class="user-role"><?= clean($_SESSION['nim'] ?? '') ?></span>
        </div>
    </div>
</nav>
<!-- ===== END SIDEBAR MAHASISWA ===== -->
