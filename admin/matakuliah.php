<?php
/**
 * admin/matakuliah.php
 * CRUD Mata Kuliah
 */

require_once __DIR__ . '/../config/config.php';
requireAdmin();

$db        = getDB();
$action    = $_GET['action'] ?? 'list';
$pageTitle = 'Manajemen Mata Kuliah';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    if ($act === 'add') {
        $code     = clean($_POST['code'] ?? '');
        $name     = clean($_POST['name'] ?? '');
        $sks      = (int)($_POST['sks'] ?? 2);
        $semester = (int)($_POST['semester'] ?? 1);

        if (empty($code) || empty($name)) {
            setFlash('danger', 'Kode dan Nama Mata Kuliah wajib diisi.');
            redirect(APP_URL . '/admin/matakuliah.php');
        }

        $cek = $db->prepare("SELECT id FROM courses WHERE code = ?");
        $cek->execute([$code]);
        if ($cek->fetch()) {
            setFlash('danger', 'Kode mata kuliah sudah ada.');
            redirect(APP_URL . '/admin/matakuliah.php');
        }

        $stmt = $db->prepare("INSERT INTO courses (code, name, sks, semester) VALUES (?, ?, ?, ?)");
        $stmt->execute([$code, $name, $sks, $semester]);

        setFlash('success', 'Mata kuliah ' . $name . ' berhasil ditambahkan.');
        redirect(APP_URL . '/admin/matakuliah.php');
    }

    if ($act === 'edit') {
        $editId   = (int)($_POST['id'] ?? 0);
        $code     = clean($_POST['code'] ?? '');
        $name     = clean($_POST['name'] ?? '');
        $sks      = (int)($_POST['sks'] ?? 2);
        $semester = (int)($_POST['semester'] ?? 1);

        if (empty($code) || empty($name)) {
            setFlash('danger', 'Kode dan Nama wajib diisi.');
            redirect(APP_URL . '/admin/matakuliah.php');
        }

        $stmt = $db->prepare("UPDATE courses SET code=?, name=?, sks=?, semester=? WHERE id=?");
        $stmt->execute([$code, $name, $sks, $semester, $editId]);

        setFlash('success', 'Mata kuliah ' . $name . ' berhasil diperbarui.');
        redirect(APP_URL . '/admin/matakuliah.php');
    }

    if ($act === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        $old   = $db->prepare("SELECT name FROM courses WHERE id = ?");
        $old->execute([$delId]);
        $oldData = $old->fetch();

        if ($oldData) {
            $db->prepare("DELETE FROM courses WHERE id = ?")->execute([$delId]);
            setFlash('success', 'Mata kuliah ' . $oldData['name'] . ' berhasil dihapus.');
        }
        redirect(APP_URL . '/admin/matakuliah.php');
    }
}

$search = clean($_GET['search'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));

$countStmt = $db->prepare("SELECT COUNT(*) FROM courses WHERE name LIKE ? OR code LIKE ?");
$countStmt->execute(["%$search%", "%$search%"]);
$totalData  = $countStmt->fetchColumn();
$pagination = paginate($totalData, $page);

$stmt = $db->prepare("
    SELECT * FROM courses
    WHERE name LIKE ? OR code LIKE ?
    ORDER BY semester ASC, name ASC
    LIMIT ? OFFSET ?
");
$stmt->execute(["%$search%", "%$search%", $pagination['per_page'], $pagination['offset']]);
$courses = $stmt->fetchAll();

// Warna badge semester
$semesterColors = [
    1 => 'primary', 2 => 'success', 3 => 'warning',
    4 => 'danger',  5 => 'info',    6 => 'secondary',
    7 => 'dark',    8 => 'primary',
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
                    <h4><i class="bi bi-book-fill me-2 text-primary"></i><?= $pageTitle ?></h4>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="<?= APP_URL ?>/admin/dashboard.php">Dashboard</a></li>
                            <li class="breadcrumb-item active">Mata Kuliah</li>
                        </ol>
                    </nav>
                </div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Mata Kuliah
                </button>
            </div>

            <div class="table-container">
                <div class="table-header">
                    <h6><i class="bi bi-table me-2"></i>Daftar Mata Kuliah
                        <span class="badge bg-primary ms-2"><?= $totalData ?></span>
                    </h6>
                    <form method="GET" action="" class="d-flex gap-2">
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" name="search" id="searchInput" class="form-control form-control-sm"
                                   placeholder="Cari nama atau kode MK..."
                                   value="<?= clean($search) ?>">
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary">Cari</button>
                        <?php if ($search): ?>
                        <a href="<?= APP_URL ?>/admin/matakuliah.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th width="40">#</th>
                                <th>Kode MK</th>
                                <th>Nama Mata Kuliah</th>
                                <th>SKS</th>
                                <th>Semester</th>
                                <th width="130">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($courses)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <div class="empty-state">
                                        <i class="bi bi-book"></i>
                                        <p>Tidak ada data mata kuliah</p>
                                    </div>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php $no = $pagination['offset'] + 1; ?>
                            <?php foreach ($courses as $c): ?>
                            <tr>
                                <td class="text-muted"><?= $no++ ?></td>
                                <td>
                                    <span class="badge bg-primary"><?= clean($c['code']) ?></span>
                                </td>
                                <td class="fw-500"><?= clean($c['name']) ?></td>
                                <td>
                                    <span class="badge bg-info text-dark"><?= $c['sks'] ?> SKS</span>
                                </td>
                                <td>
                                    <?php $color = $semesterColors[$c['semester']] ?? 'secondary'; ?>
                                    <span class="badge bg-<?= $color ?> bg-opacity-15 text-<?= $color ?>">
                                        Semester <?= $c['semester'] ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-warning me-1"
                                            onclick="editMK(<?= htmlspecialchars(json_encode($c), ENT_QUOTES) ?>)"
                                            title="Edit">
                                        <i class="bi bi-pencil-fill"></i>
                                    </button>
                                    <form method="POST" action="" class="d-inline">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger btn-delete"
                                                data-name="<?= clean($c['name']) ?>" title="Hapus">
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
                                <a class="page-link" href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>
                            <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                            </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $page >= $pagination['total_pages'] ? 'disabled' : '' ?>">
                                <a class="page-link" href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>">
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
                <h5 class="modal-title"><i class="bi bi-book me-2"></i>Tambah Mata Kuliah</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Kode MK <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control" placeholder="Contoh: PTI101" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">SKS <span class="text-danger">*</span></label>
                            <select name="sks" class="form-select" required>
                                <option value="1">1 SKS</option>
                                <option value="2" selected>2 SKS</option>
                                <option value="3">3 SKS</option>
                                <option value="4">4 SKS</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Nama Mata Kuliah <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="Nama mata kuliah" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Semester <span class="text-danger">*</span></label>
                            <select name="semester" class="form-select" required>
                                <?php for ($s = 1; $s <= 8; $s++): ?>
                                <option value="<?= $s ?>">Semester <?= $s ?></option>
                                <?php endfor; ?>
                            </select>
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
                <h5 class="modal-title"><i class="bi bi-pencil-fill me-2"></i>Edit Mata Kuliah</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editId">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Kode MK <span class="text-danger">*</span></label>
                            <input type="text" name="code" id="editCode" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">SKS</label>
                            <select name="sks" id="editSks" class="form-select">
                                <option value="1">1 SKS</option>
                                <option value="2">2 SKS</option>
                                <option value="3">3 SKS</option>
                                <option value="4">4 SKS</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Nama Mata Kuliah <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="editName" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Semester</label>
                            <select name="semester" id="editSemester" class="form-select">
                                <?php for ($s = 1; $s <= 8; $s++): ?>
                                <option value="<?= $s ?>">Semester <?= $s ?></option>
                                <?php endfor; ?>
                            </select>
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

<script>
function editMK(data) {
    document.getElementById('editId').value       = data.id;
    document.getElementById('editCode').value     = data.code;
    document.getElementById('editName').value     = data.name;
    document.getElementById('editSks').value      = data.sks;
    document.getElementById('editSemester').value = data.semester;
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>
