<?php
/**
 * admin/jadwal.php
 * CRUD Jadwal Kuliah
 */

require_once __DIR__ . '/../config/config.php';
requireAdmin();

$db        = getDB();
$action    = $_GET['action'] ?? 'list';
$pageTitle = 'Manajemen Jadwal Kuliah';

// Ambil data untuk dropdown
$allCourses   = $db->query("SELECT id, code, name FROM courses ORDER BY name")->fetchAll();
$allLecturers = $db->query("SELECT id, name FROM lecturers ORDER BY name")->fetchAll();

$hariOptions = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    if ($act === 'add' || $act === 'edit') {
        $courseId   = (int)($_POST['course_id'] ?? 0);
        $lecturerId = (int)($_POST['lecturer_id'] ?? 0);
        $day        = clean($_POST['day'] ?? '');
        $time       = clean($_POST['time'] ?? '');
        $room       = clean($_POST['room'] ?? '');

        if (!$courseId || !$lecturerId || empty($day) || empty($time) || empty($room)) {
            setFlash('danger', 'Semua field wajib diisi.');
            redirect(APP_URL . '/admin/jadwal.php');
        }

        if ($act === 'add') {
            $stmt = $db->prepare("
                INSERT INTO schedules (course_id, lecturer_id, day, time, room)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$courseId, $lecturerId, $day, $time, $room]);
            setFlash('success', 'Jadwal berhasil ditambahkan.');
        } else {
            $editId = (int)($_POST['id'] ?? 0);
            $stmt   = $db->prepare("
                UPDATE schedules SET course_id=?, lecturer_id=?, day=?, time=?, room=?
                WHERE id=?
            ");
            $stmt->execute([$courseId, $lecturerId, $day, $time, $room, $editId]);
            setFlash('success', 'Jadwal berhasil diperbarui.');
        }
        redirect(APP_URL . '/admin/jadwal.php');
    }

    if ($act === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        $db->prepare("DELETE FROM schedules WHERE id = ?")->execute([$delId]);
        setFlash('success', 'Jadwal berhasil dihapus.');
        redirect(APP_URL . '/admin/jadwal.php');
    }
}

// Filter hari
$filterHari = clean($_GET['hari'] ?? '');
$search     = clean($_GET['search'] ?? '');
$page       = max(1, (int)($_GET['page'] ?? 1));

$where  = "WHERE 1=1";
$params = [];

if ($filterHari) {
    $where   .= " AND s.day = ?";
    $params[] = $filterHari;
}
if ($search) {
    $where   .= " AND (c.name LIKE ? OR l.name LIKE ? OR s.room LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$countStmt = $db->prepare("
    SELECT COUNT(*) FROM schedules s
    JOIN courses c ON s.course_id = c.id
    JOIN lecturers l ON s.lecturer_id = l.id
    $where
");
$countStmt->execute($params);
$totalData  = $countStmt->fetchColumn();
$pagination = paginate($totalData, $page);

$queryParams = array_merge($params, [$pagination['per_page'], $pagination['offset']]);
$stmt = $db->prepare("
    SELECT s.*, c.name AS course_name, c.code AS course_code,
           l.name AS lecturer_name
    FROM schedules s
    JOIN courses c ON s.course_id = c.id
    JOIN lecturers l ON s.lecturer_id = l.id
    $where
    ORDER BY FIELD(s.day,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), s.time
    LIMIT ? OFFSET ?
");
$stmt->execute($queryParams);
$schedules = $stmt->fetchAll();

$hariColors = [
    'Senin'  => 'primary', 'Selasa' => 'success',
    'Rabu'   => 'warning', 'Kamis'  => 'danger',
    'Jumat'  => 'info',    'Sabtu'  => 'secondary',
];

include __DIR__ . '/../includes/header.php';
?>

<div class="wrapper">
    <?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>
    <div class="main-content">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <div class="page-content">
            <?php include __DIR__ . '/../includes/alert.php'; ?>

            <div class="page-header d-flex align-items-center justify-content-between">
                <div>
                    <h4><i class="bi bi-calendar3 me-2 text-primary"></i><?= $pageTitle ?></h4>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="<?= APP_URL ?>/admin/dashboard.php">Dashboard</a></li>
                            <li class="breadcrumb-item active">Jadwal</li>
                        </ol>
                    </nav>
                </div>
                <div class="d-flex gap-2">
                    <button onclick="window.print()" class="btn btn-success d-print-none">
                        <i class="bi bi-printer-fill me-1"></i> Cetak
                    </button>
                    <button class="btn btn-primary d-print-none" data-bs-toggle="modal" data-bs-target="#modalTambah">
                        <i class="bi bi-plus-lg me-1"></i> Tambah Jadwal
                    </button>
                </div>
            </div>

            <!-- Filter Hari -->
            <div class="mb-3 d-flex gap-2 flex-wrap">
                <a href="?hari=&search=<?= urlencode($search) ?>"
                   class="btn btn-sm <?= !$filterHari ? 'btn-primary' : 'btn-outline-primary' ?>">
                    Semua Hari
                </a>
                <?php foreach ($hariOptions as $h): ?>
                <a href="?hari=<?= $h ?>&search=<?= urlencode($search) ?>"
                   class="btn btn-sm <?= $filterHari === $h ? 'btn-' . ($hariColors[$h] ?? 'secondary') : 'btn-outline-' . ($hariColors[$h] ?? 'secondary') ?>">
                    <?= $h ?>
                </a>
                <?php endforeach; ?>
            </div>

            <div class="table-container">
                <div class="table-header">
                    <h6><i class="bi bi-table me-2"></i>Daftar Jadwal
                        <span class="badge bg-primary ms-2"><?= $totalData ?></span>
                    </h6>
                    <form method="GET" action="" class="d-flex gap-2">
                        <input type="hidden" name="hari" value="<?= clean($filterHari) ?>">
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" name="search" id="searchInput" class="form-control form-control-sm"
                                   placeholder="Cari mata kuliah, dosen, ruang..."
                                   value="<?= clean($search) ?>">
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary">Cari</button>
                        <?php if ($search): ?>
                        <a href="?hari=<?= urlencode($filterHari) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th width="40">#</th>
                                <th>Mata Kuliah</th>
                                <th>Dosen</th>
                                <th>Hari</th>
                                <th>Jam</th>
                                <th>Ruang</th>
                                <th width="130">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($schedules)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="empty-state">
                                        <i class="bi bi-calendar-x"></i>
                                        <p>Tidak ada data jadwal</p>
                                    </div>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php $no = $pagination['offset'] + 1; ?>
                            <?php foreach ($schedules as $s): ?>
                            <tr>
                                <td class="text-muted"><?= $no++ ?></td>
                                <td>
                                    <div class="fw-600"><?= clean($s['course_name']) ?></div>
                                    <small class="text-muted"><?= clean($s['course_code']) ?></small>
                                </td>
                                <td><?= clean($s['lecturer_name']) ?></td>
                                <td>
                                    <?php $hColor = $hariColors[$s['day']] ?? 'secondary'; ?>
                                    <span class="badge bg-<?= $hColor ?>"><?= clean($s['day']) ?></span>
                                </td>
                                <td>
                                    <span class="schedule-badge"><?= clean($s['time']) ?></span>
                                </td>
                                <td>
                                    <i class="bi bi-geo-alt text-muted me-1"></i>
                                    <?= clean($s['room']) ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-warning me-1"
                                            onclick="editJadwal(<?= htmlspecialchars(json_encode($s), ENT_QUOTES) ?>)"
                                            title="Edit">
                                        <i class="bi bi-pencil-fill"></i>
                                    </button>
                                    <form method="POST" action="" class="d-inline">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger btn-delete"
                                                data-name="jadwal ini" title="Hapus">
                                            <i class="bi bi-trash-fill"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($pagination['total_pages'] > 1): ?>
                <div class="d-flex align-items-center justify-content-between px-3 py-3 border-top">
                    <small class="text-muted">
                        Menampilkan <?= $pagination['offset'] + 1 ?>–<?= min($pagination['offset'] + $pagination['per_page'], $totalData) ?>
                        dari <?= $totalData ?> data
                    </small>
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="?page=<?= $page-1 ?>&hari=<?= urlencode($filterHari) ?>&search=<?= urlencode($search) ?>">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>
                            <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?>&hari=<?= urlencode($filterHari) ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                            </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $page >= $pagination['total_pages'] ? 'disabled' : '' ?>">
                                <a class="page-link" href="?page=<?= $page+1 ?>&hari=<?= urlencode($filterHari) ?>&search=<?= urlencode($search) ?>">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-calendar-plus me-2"></i>Tambah Jadwal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Mata Kuliah <span class="text-danger">*</span></label>
                            <select name="course_id" class="form-select" required>
                                <option value="">-- Pilih Mata Kuliah --</option>
                                <?php foreach ($allCourses as $c): ?>
                                <option value="<?= $c['id'] ?>">[<?= clean($c['code']) ?>] <?= clean($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Dosen <span class="text-danger">*</span></label>
                            <select name="lecturer_id" class="form-select" required>
                                <option value="">-- Pilih Dosen --</option>
                                <?php foreach ($allLecturers as $l): ?>
                                <option value="<?= $l['id'] ?>"><?= clean($l['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Hari <span class="text-danger">*</span></label>
                            <select name="day" class="form-select" required>
                                <option value="">-- Pilih Hari --</option>
                                <?php foreach ($hariOptions as $h): ?>
                                <option value="<?= $h ?>"><?= $h ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Jam <span class="text-danger">*</span></label>
                            <input type="text" name="time" class="form-control" placeholder="Contoh: 07:00 - 09:30" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Ruang <span class="text-danger">*</span></label>
                            <input type="text" name="room" class="form-control" placeholder="Contoh: Lab Komputer 1" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil-fill me-2"></i>Edit Jadwal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editId">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Mata Kuliah</label>
                            <select name="course_id" id="editCourseId" class="form-select" required>
                                <?php foreach ($allCourses as $c): ?>
                                <option value="<?= $c['id'] ?>">[<?= clean($c['code']) ?>] <?= clean($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Dosen</label>
                            <select name="lecturer_id" id="editLecturerId" class="form-select" required>
                                <?php foreach ($allLecturers as $l): ?>
                                <option value="<?= $l['id'] ?>"><?= clean($l['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Hari</label>
                            <select name="day" id="editDay" class="form-select" required>
                                <?php foreach ($hariOptions as $h): ?>
                                <option value="<?= $h ?>"><?= $h ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Jam</label>
                            <input type="text" name="time" id="editTime" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Ruang</label>
                            <input type="text" name="room" id="editRoom" class="form-control" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning"><i class="bi bi-save me-1"></i> Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<style>
@media print {
    .sidebar, .topbar, .breadcrumb, .d-print-none,
    .mb-3.d-flex, form { display: none !important; }
    .main-content { margin-left: 0 !important; }
    .page-content { padding: 0 !important; }
    body { background: white !important; }
    .print-header { display: block !important; }
    .card { box-shadow: none !important; border: 1px solid #dee2e6 !important; }
    .badge { -webkit-print-color-adjust: exact; }
}
</style>

<div class="print-header" style="display:none;">
    <div style="text-align:center;border-bottom:2px solid #003d82;padding-bottom:12px;margin-bottom:20px;">
        <h4 style="color:#003d82;margin:0;font-weight:700;">PROGRAM STUDI S1 PTIK — FKIP UNS</h4>
        <h5 style="margin:8px 0 2px;font-weight:700;">REKAP JADWAL KULIAH</h5>
        <p style="margin:0;font-size:0.85rem;">Dicetak: <?= date('d F Y, H:i') ?> WIB</p>
    </div>
</div>

<script>
function editJadwal(data) {
    document.getElementById('editId').value          = data.id;
    document.getElementById('editCourseId').value    = data.course_id;
    document.getElementById('editLecturerId').value  = data.lecturer_id;
    document.getElementById('editDay').value         = data.day;
    document.getElementById('editTime').value        = data.time;
    document.getElementById('editRoom').value        = data.room;
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
<?php if ($action === 'add'): ?>
document.addEventListener('DOMContentLoaded', function() {
    new bootstrap.Modal(document.getElementById('modalTambah')).show();
});
<?php endif; ?>
</script>
