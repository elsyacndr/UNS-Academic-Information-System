<?php
/**
 * admin/dashboard.php
 * Halaman dashboard admin — menampilkan statistik dan ringkasan data
 */

require_once __DIR__ . '/../config/config.php';
requireAdmin(); // Middleware: hanya admin yang boleh akses

$pageTitle = 'Dashboard Admin';
$db = getDB();

// ===== Ambil data statistik =====
$totalMahasiswa  = $db->query("SELECT COUNT(*) FROM students")->fetchColumn();
$totalDosen      = $db->query("SELECT COUNT(*) FROM lecturers")->fetchColumn();
$totalMataKuliah = $db->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$totalJadwal     = $db->query("SELECT COUNT(*) FROM schedules")->fetchColumn();
$totalNilai      = $db->query("SELECT COUNT(*) FROM grades")->fetchColumn();

// Mahasiswa per angkatan (untuk chart)
$angkatanData = $db->query("
    SELECT angkatan, COUNT(*) as total
    FROM students
    GROUP BY angkatan
    ORDER BY angkatan
")->fetchAll();

// 5 mahasiswa terbaru
$mahasiswaTerbaru = $db->query("
    SELECT * FROM students ORDER BY created_at DESC LIMIT 5
")->fetchAll();

// Jadwal hari ini
$hariIni = date('l'); // English day name
$hariMap = [
    'Monday'    => 'Senin',
    'Tuesday'   => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday'  => 'Kamis',
    'Friday'    => 'Jumat',
    'Saturday'  => 'Sabtu',
    'Sunday'    => 'Minggu',
];
$hariIndonesia = $hariMap[$hariIni] ?? 'Senin';

$jadwalHariIni = $db->prepare("
    SELECT s.*, c.name AS course_name, c.code AS course_code,
           l.name AS lecturer_name
    FROM schedules s
    JOIN courses c ON s.course_id = c.id
    JOIN lecturers l ON s.lecturer_id = l.id
    WHERE s.day = ?
    ORDER BY s.time
");
$jadwalHariIni->execute([$hariIndonesia]);
$jadwalHariIni = $jadwalHariIni->fetchAll();

// Distribusi grade
$gradeDistrib = $db->query("
    SELECT grade, COUNT(*) as total
    FROM grades
    WHERE grade IS NOT NULL
    GROUP BY grade
    ORDER BY grade
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="wrapper">
    <!-- Sidebar -->
    <?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Navbar -->
        <?php include __DIR__ . '/../includes/navbar.php'; ?>

        <!-- Page Content -->
        <div class="page-content">
            <!-- Flash Message -->
            <?php include __DIR__ . '/../includes/alert.php'; ?>

            <!-- Page Header -->
            <div class="page-header">
                <h4><i class="bi bi-speedometer2 me-2 text-primary"></i><?= $pageTitle ?></h4>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item active">Dashboard</li>
                    </ol>
                </nav>
            </div>

            <!-- ===== STAT CARDS ===== -->
            <div class="row g-3 mb-4">
                <!-- Total Mahasiswa -->
                <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                    <div class="stat-card stat-blue">
                        <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
                        <div class="stat-number"><?= $totalMahasiswa ?></div>
                        <div class="stat-label">Total Mahasiswa</div>
                        <i class="bi bi-people-fill stat-bg-icon"></i>
                    </div>
                </div>
                <!-- Total Dosen -->
                <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                    <div class="stat-card stat-green">
                        <div class="stat-icon"><i class="bi bi-person-badge-fill"></i></div>
                        <div class="stat-number"><?= $totalDosen ?></div>
                        <div class="stat-label">Total Dosen</div>
                        <i class="bi bi-person-badge-fill stat-bg-icon"></i>
                    </div>
                </div>
                <!-- Total Mata Kuliah -->
                <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                    <div class="stat-card stat-orange">
                        <div class="stat-icon"><i class="bi bi-book-fill"></i></div>
                        <div class="stat-number"><?= $totalMataKuliah ?></div>
                        <div class="stat-label">Mata Kuliah</div>
                        <i class="bi bi-book-fill stat-bg-icon"></i>
                    </div>
                </div>
                <!-- Total Jadwal -->
                <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                    <div class="stat-card stat-purple">
                        <div class="stat-icon"><i class="bi bi-calendar3"></i></div>
                        <div class="stat-number"><?= $totalJadwal ?></div>
                        <div class="stat-label">Jadwal Kuliah</div>
                        <i class="bi bi-calendar3 stat-bg-icon"></i>
                    </div>
                </div>
                <!-- Total Nilai -->
                <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                    <div class="stat-card stat-teal">
                        <div class="stat-icon"><i class="bi bi-clipboard2-data-fill"></i></div>
                        <div class="stat-number"><?= $totalNilai ?></div>
                        <div class="stat-label">Data Nilai</div>
                        <i class="bi bi-clipboard2-data-fill stat-bg-icon"></i>
                    </div>
                </div>
                <!-- Hari Ini -->
                <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                    <div class="stat-card stat-red">
                        <div class="stat-icon"><i class="bi bi-calendar-check-fill"></i></div>
                        <div class="stat-number"><?= count($jadwalHariIni) ?></div>
                        <div class="stat-label">Jadwal Hari Ini</div>
                        <i class="bi bi-calendar-check-fill stat-bg-icon"></i>
                    </div>
                </div>
            </div>

            <!-- ===== ROW 2: Mahasiswa Terbaru + Jadwal Hari Ini ===== -->
            <div class="row g-3 mb-4">
                <!-- Mahasiswa Terbaru -->
                <div class="col-lg-7">
                    <div class="table-container">
                        <div class="table-header">
                            <h6><i class="bi bi-people me-2 text-primary"></i>Mahasiswa Terbaru</h6>
                            <a href="<?= APP_URL ?>/admin/mahasiswa.php" class="btn btn-sm btn-outline-primary">
                                Lihat Semua <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Mahasiswa</th>
                                        <th>NIM</th>
                                        <th>Angkatan</th>
                                        <th>Kelas</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($mahasiswaTerbaru)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">
                                            <i class="bi bi-inbox d-block fs-3 mb-2"></i>
                                            Belum ada data mahasiswa
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                    <?php foreach ($mahasiswaTerbaru as $mhs): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="<?= UPLOAD_URL . $mhs['photo'] ?>"
                                                     class="table-avatar"
                                                     onerror="this.onerror=null;this.src='<?= APP_URL ?>/assets/images/default.png'"
                                                     alt="Foto">
                                                <span class="fw-500"><?= clean($mhs['name']) ?></span>
                                            </div>
                                        </td>
                                        <td><code><?= clean($mhs['nim']) ?></code></td>
                                        <td><?= clean($mhs['angkatan']) ?></td>
                                        <td>
                                            <span class="badge bg-primary bg-opacity-10 text-primary">
                                                Kelas <?= clean($mhs['kelas']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Jadwal Hari Ini -->
                <div class="col-lg-5">
                    <div class="table-container h-100">
                        <div class="table-header">
                            <h6>
                                <i class="bi bi-calendar-day me-2 text-primary"></i>
                                Jadwal <?= $hariIndonesia ?> Ini
                            </h6>
                            <span class="badge bg-primary"><?= date('d M Y') ?></span>
                        </div>
                        <?php if (empty($jadwalHariIni)): ?>
                        <div class="empty-state">
                            <i class="bi bi-calendar-x"></i>
                            <p>Tidak ada jadwal hari ini</p>
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Mata Kuliah</th>
                                        <th>Jam</th>
                                        <th>Ruang</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($jadwalHariIni as $jadwal): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-500" style="font-size:0.82rem;">
                                                <?= clean($jadwal['course_name']) ?>
                                            </div>
                                            <small class="text-muted"><?= clean($jadwal['lecturer_name']) ?></small>
                                        </td>
                                        <td>
                                            <span class="schedule-badge"><?= clean($jadwal['time']) ?></span>
                                        </td>
                                        <td><small><?= clean($jadwal['room']) ?></small></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- ===== ROW 3: Distribusi Grade ===== -->
            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-bar-chart-fill me-2 text-primary"></i>Distribusi Grade</span>
                            <a href="<?= APP_URL ?>/admin/nilai.php" class="btn btn-sm btn-outline-primary">Detail</a>
                        </div>
                        <div class="card-body">
                            <?php
                            $gradeColors = [
                                'A'  => '#059669', 'A-' => '#10b981',
                                'B+' => '#0066cc', 'B'  => '#3b82f6', 'B-' => '#60a5fa',
                                'C+' => '#d97706', 'C'  => '#f59e0b',
                                'D'  => '#dc2626', 'E'  => '#6b7280',
                            ];
                            $totalGrades = array_sum(array_column($gradeDistrib, 'total'));
                            ?>
                            <?php if (empty($gradeDistrib)): ?>
                            <div class="empty-state">
                                <i class="bi bi-clipboard2-x"></i>
                                <p>Belum ada data nilai</p>
                            </div>
                            <?php else: ?>
                            <?php foreach ($gradeDistrib as $g): ?>
                            <?php
                                $pct   = $totalGrades > 0 ? round(($g['total'] / $totalGrades) * 100) : 0;
                                $color = $gradeColors[$g['grade']] ?? '#6b7280';
                            ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="fw-600" style="font-size:0.85rem;">Grade <?= clean($g['grade']) ?></span>
                                    <span class="text-muted" style="font-size:0.82rem;">
                                        <?= $g['total'] ?> mahasiswa (<?= $pct ?>%)
                                    </span>
                                </div>
                                <div class="progress" style="height:8px;border-radius:4px;">
                                    <div class="progress-bar" role="progressbar"
                                         style="width:<?= $pct ?>%;background:<?= $color ?>;border-radius:4px;"
                                         aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100">
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header">
                            <i class="bi bi-lightning-fill me-2 text-warning"></i>Akses Cepat
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-6">
                                    <a href="<?= APP_URL ?>/admin/mahasiswa.php?action=add"
                                       class="btn btn-outline-primary w-100 py-3 d-flex flex-column align-items-center gap-2">
                                        <i class="bi bi-person-plus-fill fs-4"></i>
                                        <span style="font-size:0.82rem;">Tambah Mahasiswa</span>
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="<?= APP_URL ?>/admin/dosen.php?action=add"
                                       class="btn btn-outline-success w-100 py-3 d-flex flex-column align-items-center gap-2">
                                        <i class="bi bi-person-badge fs-4"></i>
                                        <span style="font-size:0.82rem;">Tambah Dosen</span>
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="<?= APP_URL ?>/admin/jadwal.php?action=add"
                                       class="btn btn-outline-warning w-100 py-3 d-flex flex-column align-items-center gap-2">
                                        <i class="bi bi-calendar-plus fs-4"></i>
                                        <span style="font-size:0.82rem;">Tambah Jadwal</span>
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="<?= APP_URL ?>/admin/nilai.php?action=add"
                                       class="btn btn-outline-info w-100 py-3 d-flex flex-column align-items-center gap-2">
                                        <i class="bi bi-clipboard2-plus fs-4"></i>
                                        <span style="font-size:0.82rem;">Input Nilai</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div><!-- end page-content -->
    </div><!-- end main-content -->
</div><!-- end wrapper -->

<?php include __DIR__ . '/../includes/footer.php'; ?>
