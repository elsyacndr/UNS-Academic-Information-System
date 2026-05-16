<?php
/**
 * includes/navbar.php
 * Top navbar — dipakai di semua halaman (admin & mahasiswa)
 * Menerima variabel $pageTitle dari halaman yang memanggil
 */
?>

<!-- ===== TOP NAVBAR ===== -->
<header class="topbar">
    <!-- Tombol toggle sidebar (untuk mobile) -->
    <button class="sidebar-toggle" id="sidebarToggle" title="Toggle Sidebar">
        <i class="bi bi-list"></i>
    </button>

    <!-- Judul halaman -->
    <div class="topbar-title">
        <h5 class="mb-0"><?= isset($pageTitle) ? clean($pageTitle) : 'Dashboard' ?></h5>
        <small class="text-muted d-none d-md-block">
            <?= APP_NAME ?>
        </small>
    </div>

    <!-- Spacer -->
    <div class="flex-grow-1"></div>

    <!-- Tanggal & Waktu -->
    <div class="topbar-clock d-none d-lg-flex align-items-center me-3">
        <i class="bi bi-clock me-2 text-primary"></i>
        <span id="liveClock" class="fw-500 text-dark" style="font-size:0.88rem;"></span>
    </div>

    <!-- Notifikasi (dekoratif) -->
    <div class="topbar-notif me-2">
        <button class="btn btn-light btn-sm rounded-circle position-relative" style="width:38px;height:38px;">
            <i class="bi bi-bell"></i>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.6rem;">
                3
            </span>
        </button>
    </div>

    <!-- User Dropdown -->
    <div class="dropdown">
        <button class="btn btn-light d-flex align-items-center gap-2 rounded-pill px-3 py-1"
                data-bs-toggle="dropdown" aria-expanded="false">
            <?php $photo = $_SESSION['photo'] ?? 'default.png'; ?>
            <img src="<?= UPLOAD_URL . $photo ?>" alt="Foto"
                 style="width:32px;height:32px;border-radius:50%;object-fit:cover;"
                 onerror="this.onerror=null;this.src='<?= APP_URL ?>/assets/images/default.png'">
            <span class="d-none d-md-block fw-500" style="font-size:0.88rem;">
                <?= clean($_SESSION['name'] ?? 'User') ?>
            </span>
            <i class="bi bi-chevron-down" style="font-size:0.75rem;"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-1">
            <li>
                <div class="dropdown-header">
                    <div class="fw-600"><?= clean($_SESSION['name'] ?? '') ?></div>
                    <small class="text-muted"><?= clean($_SESSION['email'] ?? '') ?></small>
                </div>
            </li>
            <li><hr class="dropdown-divider"></li>
            <?php if (isAdmin()): ?>
            <li>
                <a class="dropdown-item" href="<?= APP_URL ?>/admin/dashboard.php">
                    <i class="bi bi-speedometer2 me-2 text-primary"></i> Dashboard
                </a>
            </li>
            <?php else: ?>
            <li>
                <a class="dropdown-item" href="<?= APP_URL ?>/mahasiswa/profil.php">
                    <i class="bi bi-person me-2 text-primary"></i> Profil Saya
                </a>
            </li>
            <?php endif; ?>
            <li><hr class="dropdown-divider"></li>
            <li>
                <a class="dropdown-item text-danger" href="<?= APP_URL ?>/auth/logout.php"
                   onclick="return confirm('Yakin ingin keluar?')">
                    <i class="bi bi-box-arrow-left me-2"></i> Logout
                </a>
            </li>
        </ul>
    </div>
</header>
<!-- ===== END NAVBAR ===== -->
