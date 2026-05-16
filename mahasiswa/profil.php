<?php
/**
 * mahasiswa/profil.php
 * Halaman profil mahasiswa — lihat dan edit profil
 */

require_once __DIR__ . '/../config/config.php';
requireMahasiswa();

$db        = getDB();
$pageTitle = 'Profil Saya';
$nim       = $_SESSION['nim'] ?? '';

// Ambil data mahasiswa
$stmt = $db->prepare("SELECT * FROM students WHERE nim = ?");
$stmt->execute([$nim]);
$student = $stmt->fetch();

// Proses update profil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act    = $_POST['action'] ?? '';
    $alamat = clean($_POST['alamat'] ?? '');
    $email  = clean($_POST['email'] ?? '');

    if ($act === 'update_profil' && $student) {
        // Upload foto baru jika ada
        $photo = $student['photo'];
        if (!empty($_FILES['photo']['name'])) {
            $uploadResult = uploadFoto($_FILES['photo'], $student['photo']);
            if ($uploadResult === false) {
                setFlash('danger', 'Gagal upload foto. Format JPG/PNG, maks 2MB.');
                redirect(APP_URL . '/mahasiswa/profil.php');
            }
            $photo = $uploadResult;

            // Update foto di tabel users juga
            $stmtUser = $db->prepare("UPDATE users SET photo = ? WHERE nim = ?");
            $stmtUser->execute([$photo, $nim]);
            $_SESSION['photo'] = $photo;
        }

        // Update data mahasiswa
        $stmtUpdate = $db->prepare("UPDATE students SET email = ?, alamat = ?, photo = ? WHERE nim = ?");
        $stmtUpdate->execute([$email, $alamat, $photo, $nim]);

        // Update email di users juga
        if (!empty($email)) {
            $stmtUserEmail = $db->prepare("UPDATE users SET email = ? WHERE nim = ?");
            $stmtUserEmail->execute([$email, $nim]);
            $_SESSION['email'] = $email;
        }

        setFlash('success', 'Profil berhasil diperbarui.');
        redirect(APP_URL . '/mahasiswa/profil.php');
    }

    // Ganti password
    if ($act === 'ganti_password') {
        $oldPass  = $_POST['old_password'] ?? '';
        $newPass  = $_POST['new_password'] ?? '';
        $confPass = $_POST['confirm_password'] ?? '';

        if (empty($oldPass) || empty($newPass) || empty($confPass)) {
            setFlash('danger', 'Semua field password wajib diisi.');
            redirect(APP_URL . '/mahasiswa/profil.php');
        }

        if ($newPass !== $confPass) {
            setFlash('danger', 'Konfirmasi password tidak cocok.');
            redirect(APP_URL . '/mahasiswa/profil.php');
        }

        if (strlen($newPass) < 6) {
            setFlash('danger', 'Password minimal 6 karakter.');
            redirect(APP_URL . '/mahasiswa/profil.php');
        }

        // Verifikasi password lama
        $userStmt = $db->prepare("SELECT * FROM users WHERE nim = ?");
        $userStmt->execute([$nim]);
        $user = $userStmt->fetch();

        if (!$user || !password_verify($oldPass, $user['password'])) {
            setFlash('danger', 'Password lama tidak sesuai.');
            redirect(APP_URL . '/mahasiswa/profil.php');
        }

        $newHash = password_hash($newPass, PASSWORD_DEFAULT);
        $db->prepare("UPDATE users SET password = ? WHERE nim = ?")->execute([$newHash, $nim]);

        setFlash('success', 'Password berhasil diubah. Silakan login ulang.');
        redirect(APP_URL . '/auth/logout.php');
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="wrapper">
    <?php include __DIR__ . '/../includes/sidebar_mahasiswa.php'; ?>
    <div class="main-content">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <div class="page-content">
            <?php include __DIR__ . '/../includes/alert.php'; ?>

            <div class="page-header">
                <h4><i class="bi bi-person-circle me-2 text-primary"></i><?= $pageTitle ?></h4>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="<?= APP_URL ?>/mahasiswa/dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">Profil</li>
                    </ol>
                </nav>
            </div>

            <div class="row g-4">
                <!-- Kartu Profil -->
                <div class="col-lg-4">
                    <div class="profile-card mb-3">
                        <img src="<?= UPLOAD_URL . ($student['photo'] ?? 'default.png') ?>"
                             alt="Foto Profil"
                             class="profile-photo"
                             onerror="this.onerror=null;this.src='<?= APP_URL ?>/assets/images/default.png'">
                        <h5 class="fw-700 mb-1"><?= clean($student['name'] ?? $_SESSION['name']) ?></h5>
                        <p class="mb-1 opacity-85" style="font-size:0.88rem;">
                            <?= clean($student['nim'] ?? $nim) ?>
                        </p>
                        <span class="badge" style="background:rgba(255,255,255,0.25);font-size:0.78rem;">
                            Angkatan <?= clean($student['angkatan'] ?? '-') ?> | Kelas <?= clean($student['kelas'] ?? '-') ?>
                        </span>
                    </div>

                    <!-- Info Detail -->
                    <div class="card">
                        <div class="card-body">
                            <h6 class="fw-700 mb-3 text-primary">
                                <i class="bi bi-info-circle me-2"></i>Informasi Akademik
                            </h6>
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td class="text-muted" style="font-size:0.82rem;width:40%;">NIM</td>
                                    <td class="fw-600" style="font-size:0.85rem;"><?= clean($student['nim'] ?? '-') ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted" style="font-size:0.82rem;">Program Studi</td>
                                    <td style="font-size:0.82rem;">S1 PTIK</td>
                                </tr>
                                <tr>
                                    <td class="text-muted" style="font-size:0.82rem;">Fakultas</td>
                                    <td style="font-size:0.82rem;">FKIP UNS</td>
                                </tr>
                                <tr>
                                    <td class="text-muted" style="font-size:0.82rem;">Angkatan</td>
                                    <td style="font-size:0.82rem;"><?= clean($student['angkatan'] ?? '-') ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted" style="font-size:0.82rem;">Kelas</td>
                                    <td style="font-size:0.82rem;">Kelas <?= clean($student['kelas'] ?? '-') ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted" style="font-size:0.82rem;">Email</td>
                                    <td style="font-size:0.82rem;"><?= clean($student['email'] ?? '-') ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Form Edit Profil -->
                <div class="col-lg-8">
                    <!-- Edit Profil -->
                    <div class="card mb-3">
                        <div class="card-header">
                            <i class="bi bi-pencil-fill me-2 text-primary"></i>Edit Profil
                        </div>
                        <div class="card-body">
                            <form method="POST" action="" enctype="multipart/form-data">
                                <input type="hidden" name="action" value="update_profil">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">NIM</label>
                                        <input type="text" class="form-control bg-light"
                                               value="<?= clean($student['nim'] ?? '') ?>" readonly>
                                        <small class="text-muted">NIM tidak dapat diubah</small>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Nama Lengkap</label>
                                        <input type="text" class="form-control bg-light"
                                               value="<?= clean($student['name'] ?? '') ?>" readonly>
                                        <small class="text-muted">Nama tidak dapat diubah</small>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Email</label>
                                        <input type="email" name="email" class="form-control"
                                               value="<?= clean($student['email'] ?? '') ?>"
                                               placeholder="email@student.uns.ac.id">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Alamat</label>
                                        <textarea name="alamat" class="form-control" rows="3"
                                                  placeholder="Alamat lengkap"><?= clean($student['alamat'] ?? '') ?></textarea>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Foto Profil</label>
                                        <input type="file" name="photo" id="photoInput" class="form-control" accept="image/*">
                                        <div class="mt-2">
                                            <img id="photoPreview" src="" alt="Preview"
                                                 style="display:none;width:80px;height:80px;border-radius:50%;object-fit:cover;border:2px solid #e2e8f0;">
                                        </div>
                                        <small class="text-muted">Format: JPG, PNG. Maks: 2MB</small>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-save me-1"></i> Simpan Perubahan
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Ganti Password -->
                    <div class="card">
                        <div class="card-header">
                            <i class="bi bi-lock-fill me-2 text-warning"></i>Ganti Password
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="ganti_password">
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label">Password Lama</label>
                                        <input type="password" name="old_password" class="form-control"
                                               placeholder="Masukkan password lama" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Password Baru</label>
                                        <input type="password" name="new_password" class="form-control"
                                               placeholder="Minimal 6 karakter" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Konfirmasi Password</label>
                                        <input type="password" name="confirm_password" class="form-control"
                                               placeholder="Ulangi password baru" required>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <button type="submit" class="btn btn-warning">
                                        <i class="bi bi-key me-1"></i> Ganti Password
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
