<?php
/**
 * mahasiswa/jadwal.php
 * Halaman jadwal kuliah untuk mahasiswa
 */

require_once __DIR__ . '/../config/config.php';
requireMahasiswa();

$db        = getDB();
$pageTitle = 'Jadwal Kuliah';

// Ambil semua jadwal, dikelompokkan per hari
$stmt = $db->query("
    SELECT s.*, c.name AS course_name, c.code, c.sks,
           l.name AS lecturer_name
    FROM schedules s
    JOIN courses c ON s.course_id = c.id
    JOIN lecturers l ON s.lecturer_id = l.id
    ORDER BY FIELD(s.day,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), s.time
");
$allSchedules = $stmt->fetchAll();

// Kelompokkan jadwal per hari
$jadwalPerHari = [];
foreach ($allSchedules as $j) {
    $jadwalPerHari[$j['day']][] = $j;
}

$hariOptions = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$hariColors  = [
    'Senin'  => 'primary', 'Selasa' => 'success',
    'Rabu'   => 'warning', 'Kamis'  => 'danger',
    'Jumat'  => 'info',    'Sabtu'  => 'secondary',
];

// Hari ini
$hariMap = [
    'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu',
];
$hariIni = $hariMap[date('l')] ?? '';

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
                    <h4><i class="bi bi-calendar3 me-2 text-primary"></i><?= $pageTitle ?></h4>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="<?= APP_URL ?>/mahasiswa/dashboard.php">Dashboard</a></li>
                            <li class="breadcrumb-item active">Jadwal Kuliah</li>
                        </ol>
                    </nav>
                </div>
                <!-- Tombol Cetak -->
                <button onclick="cetakJadwal()" class="btn btn-success d-print-none">
                    <i class="bi bi-printer-fill me-1"></i> Cetak Jadwal
                </button>
            </div>

            <!-- Info Hari Ini -->
            <div class="alert alert-primary d-flex align-items-center gap-2 mb-4" style="border-radius:10px;">
                <i class="bi bi-calendar-check-fill fs-5"></i>
                <span>Hari ini: <strong><?= $hariIni ?: 'Minggu' ?>, <?= date('d F Y') ?></strong>
                    <?php if ($hariIni && isset($jadwalPerHari[$hariIni])): ?>
                    — Ada <strong><?= count($jadwalPerHari[$hariIni]) ?></strong> jadwal kuliah
                    <?php elseif ($hariIni): ?>
                    — Tidak ada jadwal kuliah
                    <?php endif; ?>
                </span>
            </div>

            <!-- Jadwal per Hari -->
            <?php foreach ($hariOptions as $hari): ?>
            <?php if (!isset($jadwalPerHari[$hari])) continue; ?>
            <div class="card mb-3 <?= $hari === $hariIni ? 'border border-primary' : '' ?>">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-<?= $hariColors[$hari] ?> fs-6 px-3 py-2"><?= $hari ?></span>
                        <?php if ($hari === $hariIni): ?>
                        <span class="badge bg-warning text-dark">Hari Ini</span>
                        <?php endif; ?>
                    </div>
                    <span class="text-muted" style="font-size:0.82rem;">
                        <?= count($jadwalPerHari[$hari]) ?> mata kuliah
                    </span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th width="40">#</th>
                                    <th>Mata Kuliah</th>
                                    <th>Dosen</th>
                                    <th>Jam</th>
                                    <th>Ruang</th>
                                    <th>SKS</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($jadwalPerHari[$hari] as $i => $j): ?>
                                <tr <?= $hari === $hariIni ? 'class="table-primary"' : '' ?>>
                                    <td class="text-muted"><?= $i + 1 ?></td>
                                    <td>
                                        <div class="fw-600"><?= clean($j['course_name']) ?></div>
                                        <small class="text-muted"><?= clean($j['code']) ?></small>
                                    </td>
                                    <td><?= clean($j['lecturer_name']) ?></td>
                                    <td>
                                        <span class="schedule-badge"><?= clean($j['time']) ?></span>
                                    </td>
                                    <td>
                                        <i class="bi bi-geo-alt text-muted me-1"></i>
                                        <?= clean($j['room']) ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-info text-dark"><?= $j['sks'] ?> SKS</span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if (empty($allSchedules)): ?>
            <div class="empty-state">
                <i class="bi bi-calendar-x"></i>
                <p>Belum ada jadwal kuliah yang tersedia</p>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<style>
/* ===== PRINT STYLES ===== */
@media print {
    /* Sembunyikan elemen yang tidak perlu dicetak */
    .sidebar, .topbar, .breadcrumb, .d-print-none,
    .alert-primary, .badge.bg-warning { display: none !important; }

    /* Reset margin untuk print */
    .main-content { margin-left: 0 !important; }
    .page-content { padding: 0 !important; }
    body { background: white !important; }

    /* Header print */
    .print-header { display: block !important; }

    /* Tabel lebih rapi saat print */
    .card { box-shadow: none !important; border: 1px solid #dee2e6 !important; }
    .card-header { background: #f8f9fa !important; -webkit-print-color-adjust: exact; }
    .table-primary td { background-color: #cfe2ff !important; -webkit-print-color-adjust: exact; }
    .badge { border: 1px solid #dee2e6 !important; -webkit-print-color-adjust: exact; }

    /* Page break antar hari */
    .card { page-break-inside: avoid; }
}
</style>

<!-- Header khusus print (tersembunyi di layar) -->
<div class="print-header" style="display:none;">
    <div style="text-align:center;border-bottom:2px solid #003d82;padding-bottom:12px;margin-bottom:20px;">
        <h4 style="color:#003d82;margin:0;font-weight:700;">PROGRAM STUDI S1 PTIK</h4>
        <p style="margin:2px 0;font-size:0.9rem;">Fakultas Keguruan dan Ilmu Pendidikan — Universitas Sebelas Maret</p>
        <h5 style="margin:8px 0 2px;font-weight:700;">JADWAL KULIAH</h5>
        <p style="margin:0;font-size:0.85rem;">Dicetak: <?= date('d F Y, H:i') ?> WIB</p>
    </div>
</div>

<script>
function cetakJadwal() {
    // Tampilkan header print sebelum cetak
    document.querySelector('.print-header').style.display = 'block';
    window.print();
    // Sembunyikan lagi setelah dialog print ditutup
    setTimeout(function() {
        document.querySelector('.print-header').style.display = 'none';
    }, 1000);
}
</script>
