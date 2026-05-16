<?php
/**
 * mahasiswa/dashboard.php
 * Dashboard untuk mahasiswa — menampilkan info akademik ringkas
 */

require_once __DIR__ . '/../config/config.php';
requireMahasiswa();

$db        = getDB();
$pageTitle = 'Dashboard Mahasiswa';
$nim       = $_SESSION['nim'] ?? '';

// Ambil data mahasiswa berdasarkan NIM dari session
$stmt = $db->prepare("SELECT * FROM students WHERE nim = ?");
$stmt->execute([$nim]);
$student = $stmt->fetch();

if (!$student) {
    setFlash('warning', 'Data profil mahasiswa belum lengkap. Hubungi admin.');
}

// Hitung total nilai yang sudah ada
$totalNilai = 0;
$avgNilai   = 0;
$ipk        = 0;

if ($student) {
    $nilaiStmt = $db->prepare("
        SELECT COUNT(*) as total, AVG(final_score) as avg_score
        FROM grades WHERE student_id = ?
    ");
    $nilaiStmt->execute([$student['id']]);
    $nilaiData  = $nilaiStmt->fetch();
    $totalNilai = $nilaiData['total'];
    $avgNilai   = round($nilaiData['avg_score'] ?? 0, 2);

    // Hitung IPK sederhana (konversi nilai ke 4.0)
    $ipk = round(($avgNilai / 100) * 4, 2);
}

// Jadwal hari ini
$hariMap = [
    'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu',
];
$hariIndonesia = $hariMap[date('l')] ?? 'Senin';

$jadwalHariIni = $db->prepare("
    SELECT s.*, c.name AS course_name, c.code, l.name AS lecturer_name
    FROM schedules s
    JOIN courses c ON s.course_id = c.id
    JOIN lecturers l ON s.lecturer_id = l.id
    WHERE s.day = ?
    ORDER BY s.time
");
$jadwalHariIni->execute([$hariIndonesia]);
$jadwalHariIni = $jadwalHariIni->fetchAll();

// 5 nilai terbaru
$nilaiTerbaru = [];
if ($student) {
    $nilaiStmt2 = $db->prepare("
        SELECT g.*, c.name AS course_name, c.code
        FROM grades g
        JOIN courses c ON g.course_id = c.id
        WHERE g.student_id = ?
        ORDER BY g.created_at DESC
        LIMIT 5
    ");
    $nilaiStmt2->execute([$student['id']]);
    $nilaiTerbaru = $nilaiStmt2->fetchAll();
}

include __DIR__ . '/../includes/header.php';
?>

<div class="wrapper">
    <?php include __DIR__ . '/../includes/sidebar_mahasiswa.php'; ?>

    <div class="main-content">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>

        <div class="page-content">
            <?php include __DIR__ . '/../includes/alert.php'; ?>

            <!-- Selamat Datang -->
            <div class="card mb-4" style="background:linear-gradient(135deg,#003d82,#0066cc);border:none;">
                <div class="card-body p-4 text-white">
                    <div class="row align-items-center">
                        <div class="col-auto">
                            <img src="<?= UPLOAD_URL . ($student['photo'] ?? 'default.png') ?>"
                                 alt="Foto"
                                 style="width:70px;height:70px;border-radius:50%;object-fit:cover;border:3px solid rgba(255,255,255,0.4);"
                                 onerror="this.onerror=null;this.src='<?= APP_URL ?>/assets/images/default.png'">
                        </div>
                        <div class="col">
                            <h5 class="fw-700 mb-1">Selamat Datang, <?= clean($student['name'] ?? $_SESSION['name']) ?>!</h5>
                            <p class="mb-0 opacity-85" style="font-size:0.88rem;">
                                <i class="bi bi-mortarboard me-1"></i>
                                NIM: <?= clean($nim) ?> &nbsp;|&nbsp;
                                Angkatan <?= clean($student['angkatan'] ?? '-') ?> &nbsp;|&nbsp;
                                Kelas <?= clean($student['kelas'] ?? '-') ?>
                            </p>
                        </div>
                        <div class="col-auto d-none d-md-block">
                            <div class="text-end">
                                <div style="font-size:0.78rem;opacity:0.75;">Hari ini</div>
                                <div class="fw-600"><?= $hariIndonesia ?>, <?= date('d M Y') ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stat Cards -->
            <div class="row g-3 mb-4">
                <div class="col-md-3 col-sm-6">
                    <div class="stat-card stat-blue">
                        <div class="stat-icon"><i class="bi bi-clipboard2-check-fill"></i></div>
                        <div class="stat-number"><?= $totalNilai ?></div>
                        <div class="stat-label">Mata Kuliah Dinilai</div>
                        <i class="bi bi-clipboard2-check-fill stat-bg-icon"></i>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="stat-card stat-green">
                        <div class="stat-icon"><i class="bi bi-graph-up"></i></div>
                        <div class="stat-number"><?= $avgNilai ?></div>
                        <div class="stat-label">Rata-rata Nilai</div>
                        <i class="bi bi-graph-up stat-bg-icon"></i>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="stat-card stat-orange">
                        <div class="stat-icon"><i class="bi bi-star-fill"></i></div>
                        <div class="stat-number"><?= $ipk ?></div>
                        <div class="stat-label">IPK (estimasi)</div>
                        <i class="bi bi-star-fill stat-bg-icon"></i>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="stat-card stat-purple">
                        <div class="stat-icon"><i class="bi bi-calendar-check"></i></div>
                        <div class="stat-number"><?= count($jadwalHariIni) ?></div>
                        <div class="stat-label">Jadwal Hari Ini</div>
                        <i class="bi bi-calendar-check stat-bg-icon"></i>
                    </div>
                </div>
            </div>

            <!-- Row: Jadwal + Nilai Terbaru -->
            <div class="row g-3">
                <!-- Jadwal Hari Ini -->
                <div class="col-lg-6">
                    <div class="table-container">
                        <div class="table-header">
                            <h6><i class="bi bi-calendar-day me-2 text-primary"></i>Jadwal <?= $hariIndonesia ?> Ini</h6>
                            <a href="<?= APP_URL ?>/mahasiswa/jadwal.php" class="btn btn-sm btn-outline-primary">
                                Semua Jadwal
                            </a>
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
                                    <?php foreach ($jadwalHariIni as $j): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-600" style="font-size:0.85rem;"><?= clean($j['course_name']) ?></div>
                                            <small class="text-muted"><?= clean($j['lecturer_name']) ?></small>
                                        </td>
                                        <td><span class="schedule-badge"><?= clean($j['time']) ?></span></td>
                                        <td><small><?= clean($j['room']) ?></small></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Nilai Terbaru -->
                <div class="col-lg-6">
                    <div class="table-container">
                        <div class="table-header">
                            <h6><i class="bi bi-clipboard2-data me-2 text-primary"></i>Nilai Terbaru</h6>
                            <a href="<?= APP_URL ?>/mahasiswa/nilai.php" class="btn btn-sm btn-outline-primary">
                                Semua Nilai
                            </a>
                        </div>
                        <?php if (empty($nilaiTerbaru)): ?>
                        <div class="empty-state">
                            <i class="bi bi-clipboard2-x"></i>
                            <p>Belum ada data nilai</p>
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Mata Kuliah</th>
                                        <th class="text-center">Nilai Akhir</th>
                                        <th class="text-center">Grade</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($nilaiTerbaru as $n): ?>
                                    <?php
                                    $gc = 'grade-E';
                                    if (in_array($n['grade'], ['A','A-'])) $gc = 'grade-A';
                                    elseif (in_array($n['grade'], ['B+','B','B-'])) $gc = 'grade-B';
                                    elseif (in_array($n['grade'], ['C+','C'])) $gc = 'grade-C';
                                    elseif ($n['grade'] === 'D') $gc = 'grade-D';
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="fw-500" style="font-size:0.85rem;"><?= clean($n['course_name']) ?></div>
                                            <small class="text-muted"><?= clean($n['code']) ?></small>
                                        </td>
                                        <td class="text-center fw-700"><?= number_format($n['final_score'], 2) ?></td>
                                        <td class="text-center">
                                            <span class="badge <?= $gc ?>"><?= clean($n['grade']) ?></span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
