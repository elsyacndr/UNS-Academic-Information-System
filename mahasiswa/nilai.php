<?php
/**
 * mahasiswa/nilai.php
 * Halaman nilai untuk mahasiswa — lihat semua nilai dan transkrip
 */

require_once __DIR__ . '/../config/config.php';
requireMahasiswa();

$db        = getDB();
$pageTitle = 'Nilai Saya';
$nim       = $_SESSION['nim'] ?? '';

// Ambil data mahasiswa
$stmt = $db->prepare("SELECT * FROM students WHERE nim = ?");
$stmt->execute([$nim]);
$student = $stmt->fetch();

$grades = [];
$totalSks = 0;
$totalBobot = 0;
$ipk = 0;

if ($student) {
    // Ambil semua nilai mahasiswa ini
    $nilaiStmt = $db->prepare("
        SELECT g.*, c.name AS course_name, c.code, c.sks, c.semester
        FROM grades g
        JOIN courses c ON g.course_id = c.id
        WHERE g.student_id = ?
        ORDER BY c.semester ASC, c.name ASC
    ");
    $nilaiStmt->execute([$student['id']]);
    $grades = $nilaiStmt->fetchAll();

    // Hitung IPK
    // Konversi grade ke nilai mutu (skala 4.0)
    $nilaiMutu = [
        'A' => 4.0, 'A-' => 3.7,
        'B+' => 3.3, 'B' => 3.0, 'B-' => 2.7,
        'C+' => 2.3, 'C' => 2.0,
        'D' => 1.0, 'E' => 0.0,
    ];

    foreach ($grades as $g) {
        $mutu = $nilaiMutu[$g['grade']] ?? 0;
        $totalSks   += $g['sks'];
        $totalBobot += $mutu * $g['sks'];
    }

    if ($totalSks > 0) {
        $ipk = round($totalBobot / $totalSks, 2);
    }
}

// Kelompokkan per semester
$gradesBySemester = [];
foreach ($grades as $g) {
    $gradesBySemester[$g['semester']][] = $g;
}

function gradeClass($grade) {
    if (in_array($grade, ['A', 'A-']))       return 'grade-A';
    if (in_array($grade, ['B+', 'B', 'B-'])) return 'grade-B';
    if (in_array($grade, ['C+', 'C']))       return 'grade-C';
    if ($grade === 'D')                       return 'grade-D';
    return 'grade-E';
}

include __DIR__ . '/../includes/header.php';
?>

<div class="wrapper">
    <?php include __DIR__ . '/../includes/sidebar_mahasiswa.php'; ?>
    <div class="main-content">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <div class="page-content">
            <?php include __DIR__ . '/../includes/alert.php'; ?>

            <div class="page-header d-flex align-items-start justify-content-between">
                <div>
                    <h4><i class="bi bi-clipboard2-check-fill me-2 text-primary"></i><?= $pageTitle ?></h4>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="<?= APP_URL ?>/mahasiswa/dashboard.php">Dashboard</a></li>
                            <li class="breadcrumb-item active">Nilai</li>
                        </ol>
                    </nav>
                </div>
                <button onclick="window.print()" class="btn btn-success d-print-none">
                    <i class="bi bi-printer-fill me-1"></i> Cetak Transkrip
                </button>
            </div>

            <!-- Ringkasan IPK -->
            <div class="row g-3 mb-4">
                <div class="col-md-3 col-sm-6">
                    <div class="stat-card stat-blue">
                        <div class="stat-icon"><i class="bi bi-star-fill"></i></div>
                        <div class="stat-number"><?= $ipk ?></div>
                        <div class="stat-label">IPK (skala 4.0)</div>
                        <i class="bi bi-star-fill stat-bg-icon"></i>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="stat-card stat-green">
                        <div class="stat-icon"><i class="bi bi-book-fill"></i></div>
                        <div class="stat-number"><?= count($grades) ?></div>
                        <div class="stat-label">Mata Kuliah</div>
                        <i class="bi bi-book-fill stat-bg-icon"></i>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="stat-card stat-orange">
                        <div class="stat-icon"><i class="bi bi-layers-fill"></i></div>
                        <div class="stat-number"><?= $totalSks ?></div>
                        <div class="stat-label">Total SKS</div>
                        <i class="bi bi-layers-fill stat-bg-icon"></i>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="stat-card stat-purple">
                        <div class="stat-icon"><i class="bi bi-graph-up-arrow"></i></div>
                        <div class="stat-number">
                            <?php
                            $gradeA = count(array_filter($grades, fn($g) => in_array($g['grade'], ['A','A-'])));
                            echo $gradeA;
                            ?>
                        </div>
                        <div class="stat-label">Nilai A / A-</div>
                        <i class="bi bi-graph-up-arrow stat-bg-icon"></i>
                    </div>
                </div>
            </div>

            <!-- Keterangan Grade -->
            <div class="card mb-4">
                <div class="card-body py-3">
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <span class="fw-600 me-2" style="font-size:0.85rem;">Keterangan Grade:</span>
                        <span class="badge grade-A">A ≥ 85</span>
                        <span class="badge grade-A">A- ≥ 80</span>
                        <span class="badge grade-B">B+ ≥ 75</span>
                        <span class="badge grade-B">B ≥ 70</span>
                        <span class="badge grade-B">B- ≥ 65</span>
                        <span class="badge grade-C">C+ ≥ 60</span>
                        <span class="badge grade-C">C ≥ 55</span>
                        <span class="badge grade-D">D ≥ 50</span>
                        <span class="badge grade-E">E &lt; 50</span>
                    </div>
                </div>
            </div>

            <!-- Tabel Nilai per Semester -->
            <?php if (empty($grades)): ?>
            <div class="empty-state">
                <i class="bi bi-clipboard2-x"></i>
                <p>Belum ada data nilai yang tersedia</p>
                <small class="text-muted">Hubungi admin jika ada pertanyaan</small>
            </div>
            <?php else: ?>

            <?php foreach ($gradesBySemester as $semester => $semGrades): ?>
            <div class="table-container mb-3">
                <div class="table-header">
                    <h6>
                        <i class="bi bi-calendar3 me-2 text-primary"></i>
                        Semester <?= $semester ?>
                    </h6>
                    <span class="text-muted" style="font-size:0.82rem;">
                        <?= count($semGrades) ?> mata kuliah
                    </span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th width="40">#</th>
                                <th>Kode</th>
                                <th>Mata Kuliah</th>
                                <th>SKS</th>
                                <th class="text-center">Tugas</th>
                                <th class="text-center">UTS</th>
                                <th class="text-center">UAS</th>
                                <th class="text-center">Nilai Akhir</th>
                                <th class="text-center">Grade</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($semGrades as $i => $g): ?>
                            <tr>
                                <td class="text-muted"><?= $i + 1 ?></td>
                                <td><span class="badge bg-primary"><?= clean($g['code']) ?></span></td>
                                <td class="fw-500"><?= clean($g['course_name']) ?></td>
                                <td><?= $g['sks'] ?></td>
                                <td class="text-center"><?= number_format($g['tugas'], 1) ?></td>
                                <td class="text-center"><?= number_format($g['uts'], 1) ?></td>
                                <td class="text-center"><?= number_format($g['uas'], 1) ?></td>
                                <td class="text-center fw-700"><?= number_format($g['final_score'], 2) ?></td>
                                <td class="text-center">
                                    <span class="badge <?= gradeClass($g['grade']) ?>">
                                        <?= clean($g['grade']) ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endforeach; ?>

            <!-- Ringkasan Total -->
            <div class="card">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h6 class="fw-700 mb-1">Ringkasan Akademik</h6>
                            <p class="text-muted mb-0" style="font-size:0.85rem;">
                                Total <?= count($grades) ?> mata kuliah | <?= $totalSks ?> SKS
                            </p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="fw-700 text-primary" style="font-size:1.5rem;">IPK: <?= $ipk ?></div>
                            <small class="text-muted">Indeks Prestasi Kumulatif (skala 4.0)</small>
                        </div>
                    </div>
                </div>
            </div>

            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<style>
@media print {
    .sidebar, .topbar, .breadcrumb, .d-print-none,
    .stat-card, .card:has(.progress) { display: none !important; }
    .main-content { margin-left: 0 !important; }
    .page-content { padding: 0 !important; }
    body { background: white !important; }
    .print-header { display: block !important; }
    .card { box-shadow: none !important; border: 1px solid #dee2e6 !important; margin-bottom: 12px !important; }
    .badge { -webkit-print-color-adjust: exact; border: 1px solid #ccc; }
    .table-container { box-shadow: none !important; }
}
</style>

<div class="print-header" style="display:none;">
    <div style="text-align:center;border-bottom:2px solid #003d82;padding-bottom:12px;margin-bottom:20px;">
        <h4 style="color:#003d82;margin:0;font-weight:700;">PROGRAM STUDI S1 PTIK — FKIP UNS</h4>
        <h5 style="margin:8px 0 4px;font-weight:700;">TRANSKRIP NILAI SEMENTARA</h5>
        <table style="margin:8px auto;font-size:0.88rem;border-collapse:collapse;">
            <tr>
                <td style="padding:2px 12px;">Nama</td>
                <td>: <strong><?= clean($student['name'] ?? '') ?></strong></td>
                <td style="padding:2px 12px;">NIM</td>
                <td>: <strong><?= clean($student['nim'] ?? '') ?></strong></td>
            </tr>
            <tr>
                <td style="padding:2px 12px;">Angkatan</td>
                <td>: <?= clean($student['angkatan'] ?? '') ?></td>
                <td style="padding:2px 12px;">Kelas</td>
                <td>: <?= clean($student['kelas'] ?? '') ?></td>
            </tr>
            <tr>
                <td style="padding:2px 12px;">IPK</td>
                <td>: <strong><?= $ipk ?></strong> (skala 4.0)</td>
                <td style="padding:2px 12px;">Total SKS</td>
                <td>: <?= $totalSks ?> SKS</td>
            </tr>
        </table>
        <p style="margin:4px 0 0;font-size:0.8rem;color:#666;">Dicetak: <?= date('d F Y, H:i') ?> WIB — Dokumen ini bukan transkrip resmi</p>
    </div>
</div>
