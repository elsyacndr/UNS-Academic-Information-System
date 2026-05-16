<?php
/**
 * admin/mahasiswa.php
 * CRUD Mahasiswa — Tambah, Edit, Hapus, Lihat dengan Search & Pagination
 */

require_once __DIR__ . '/../config/config.php';
requireAdmin();

$db     = getDB();
$action = $_GET['action'] ?? 'list';
$id     = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$pageTitle = 'Manajemen Mahasiswa';

// ===== PROSES FORM (POST) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    // --- TAMBAH MAHASISWA ---
    if ($act === 'add') {
        $nim     = clean($_POST['nim'] ?? '');
        $name    = clean($_POST['name'] ?? '');
        $email   = clean($_POST['email'] ?? '');
        $angkatan = (int)($_POST['angkatan'] ?? date('Y'));
        $kelas   = clean($_POST['kelas'] ?? '');
        $alamat  = clean($_POST['alamat'] ?? '');

        // Validasi wajib isi
        if (empty($nim) || empty($name) || empty($kelas)) {
            setFlash('danger', 'NIM, Nama, dan Kelas wajib diisi.');
            redirect(APP_URL . '/admin/mahasiswa.php?action=add');
        }

        // Cek NIM sudah ada
        $cek = $db->prepare("SELECT id FROM students WHERE nim = ?");
        $cek->execute([$nim]);
        if ($cek->fetch()) {
            setFlash('danger', 'NIM sudah terdaftar. Gunakan NIM lain.');
            redirect(APP_URL . '/admin/mahasiswa.php?action=add');
        }

        // Upload foto
        $photo = 'default.png';
        if (!empty($_FILES['photo']['name'])) {
            $uploadResult = uploadFoto($_FILES['photo']);
            if ($uploadResult === false) {
                setFlash('danger', 'Gagal upload foto. Pastikan format JPG/PNG dan ukuran max 2MB.');
                redirect(APP_URL . '/admin/mahasiswa.php?action=add');
            }
            $photo = $uploadResult;
        }

        // Insert ke database
        $stmt = $db->prepare("
            INSERT INTO students (nim, name, email, angkatan, kelas, alamat, photo)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$nim, $name, $email, $angkatan, $kelas, $alamat, $photo]);

        // Buat akun user untuk mahasiswa agar bisa login
        $defaultPass = password_hash('password', PASSWORD_DEFAULT);
        $userEmail   = !empty($email) ? $email : strtolower(str_replace(' ', '.', $name)) . '@student.uns.ac.id';
        $cekUser = $db->prepare("SELECT id FROM users WHERE email = ?");
        $cekUser->execute([$userEmail]);
        if (!$cekUser->fetch()) {
            $stmtUser = $db->prepare("
                INSERT INTO users (role, nim, name, email, password, photo)
                VALUES ('mahasiswa', ?, ?, ?, ?, ?)
            ");
            $stmtUser->execute([$nim, $name, $userEmail, $defaultPass, $photo]);
        }

        setFlash('success', 'Mahasiswa ' . $name . ' berhasil ditambahkan.');
        redirect(APP_URL . '/admin/mahasiswa.php');
    }

    // --- EDIT MAHASISWA ---
    if ($act === 'edit') {
        $editId  = (int)($_POST['id'] ?? 0);
        $nim     = clean($_POST['nim'] ?? '');
        $name    = clean($_POST['name'] ?? '');
        $email   = clean($_POST['email'] ?? '');
        $angkatan = (int)($_POST['angkatan'] ?? date('Y'));
        $kelas   = clean($_POST['kelas'] ?? '');
        $alamat  = clean($_POST['alamat'] ?? '');

        if (empty($nim) || empty($name) || empty($kelas)) {
            setFlash('danger', 'NIM, Nama, dan Kelas wajib diisi.');
            redirect(APP_URL . '/admin/mahasiswa.php?action=edit&id=' . $editId);
        }

        // Ambil data lama untuk foto
        $old = $db->prepare("SELECT * FROM students WHERE id = ?");
        $old->execute([$editId]);
        $oldData = $old->fetch();

        if (!$oldData) {
            setFlash('danger', 'Data mahasiswa tidak ditemukan.');
            redirect(APP_URL . '/admin/mahasiswa.php');
        }

        // Upload foto baru jika ada
        $photo = $oldData['photo'];
        if (!empty($_FILES['photo']['name'])) {
            $uploadResult = uploadFoto($_FILES['photo'], $oldData['photo']);
            if ($uploadResult === false) {
                setFlash('danger', 'Gagal upload foto.');
                redirect(APP_URL . '/admin/mahasiswa.php?action=edit&id=' . $editId);
            }
            $photo = $uploadResult;
        }

        // Update data
        $stmt = $db->prepare("
            UPDATE students SET nim=?, name=?, email=?, angkatan=?, kelas=?, alamat=?, photo=?
            WHERE id=?
        ");
        $stmt->execute([$nim, $name, $email, $angkatan, $kelas, $alamat, $photo, $editId]);

        setFlash('success', 'Data mahasiswa ' . $name . ' berhasil diperbarui.');
        redirect(APP_URL . '/admin/mahasiswa.php');
    }

    // --- HAPUS MAHASISWA ---
    if ($act === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        $old   = $db->prepare("SELECT * FROM students WHERE id = ?");
        $old->execute([$delId]);
        $oldData = $old->fetch();

        if ($oldData) {
            // Hapus foto jika bukan default
            if ($oldData['photo'] !== 'default.png' && file_exists(UPLOAD_PATH . $oldData['photo'])) {
                unlink(UPLOAD_PATH . $oldData['photo']);
            }
            $db->prepare("DELETE FROM students WHERE id = ?")->execute([$delId]);
            setFlash('success', 'Mahasiswa ' . $oldData['name'] . ' berhasil dihapus.');
        } else {
            setFlash('danger', 'Data tidak ditemukan.');
        }
        redirect(APP_URL . '/admin/mahasiswa.php');
    }
}

// ===== AMBIL DATA UNTUK EDIT =====
$editData = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->execute([$id]);
    $editData = $stmt->fetch();
    if (!$editData) {
        setFlash('danger', 'Data tidak ditemukan.');
        redirect(APP_URL . '/admin/mahasiswa.php');
    }
}

// ===== LIST + SEARCH + PAGINATION =====
$search  = clean($_GET['search'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));

// Hitung total data
$countStmt = $db->prepare("
    SELECT COUNT(*) FROM students
    WHERE name LIKE ? OR nim LIKE ? OR kelas LIKE ?
");
$countStmt->execute(["%$search%", "%$search%", "%$search%"]);
$totalData = $countStmt->fetchColumn();

$pagination = paginate($totalData, $page);

// Ambil data dengan limit & offset
$stmt = $db->prepare("
    SELECT * FROM students
    WHERE name LIKE ? OR nim LIKE ? OR kelas LIKE ?
    ORDER BY angkatan DESC, name ASC
    LIMIT ? OFFSET ?
");
$stmt->execute(["%$search%", "%$search%", "%$search%", $pagination['per_page'], $pagination['offset']]);
$students = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="wrapper">
    <?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>

    <div class="main-content">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>

        <div class="page-content">
            <?php include __DIR__ . '/../includes/alert.php'; ?>

            <!-- Page Header -->
            <div class="page-header d-flex align-items-center justify-content-between">
                <div>
                    <h4><i class="bi bi-people-fill me-2 text-primary"></i><?= $pageTitle ?></h4>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="<?= APP_URL ?>/admin/dashboard.php">Dashboard</a></li>
                            <li class="breadcrumb-item active">Mahasiswa</li>
                        </ol>
                    </nav>
                </div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Mahasiswa
                </button>
            </div>

            <!-- ===== TABEL MAHASISWA ===== -->
            <div class="table-container">
                <div class="table-header">
                    <h6><i class="bi bi-table me-2"></i>Daftar Mahasiswa
                        <span class="badge bg-primary ms-2"><?= $totalData ?></span>
                    </h6>
                    <!-- Search Form -->
                    <form method="GET" action="" class="d-flex gap-2">
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" name="search" id="searchInput" class="form-control form-control-sm"
                                   placeholder="Cari nama, NIM, kelas..."
                                   value="<?= clean($search) ?>">
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary">Cari</button>
                        <?php if ($search): ?>
                        <a href="<?= APP_URL ?>/admin/mahasiswa.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th width="40">#</th>
                                <th>Mahasiswa</th>
                                <th>NIM</th>
                                <th>Email</th>
                                <th>Angkatan</th>
                                <th>Kelas</th>
                                <th width="130">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($students)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="empty-state">
                                        <i class="bi bi-people"></i>
                                        <p>Tidak ada data mahasiswa<?= $search ? ' untuk pencarian "' . clean($search) . '"' : '' ?></p>
                                    </div>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php $no = $pagination['offset'] + 1; ?>
                            <?php foreach ($students as $s): ?>
                            <tr>
                                <td class="text-muted"><?= $no++ ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="<?= UPLOAD_URL . $s['photo'] ?>"
                                             class="table-avatar"
                                             onerror="this.onerror=null;this.src='<?= APP_URL ?>/assets/images/default.png'"
                                             alt="Foto">
                                        <div>
                                            <div class="fw-600"><?= clean($s['name']) ?></div>
                                            <small class="text-muted"><?= clean($s['alamat'] ?? '-') ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><code><?= clean($s['nim']) ?></code></td>
                                <td><?= clean($s['email'] ?? '-') ?></td>
                                <td><?= clean($s['angkatan']) ?></td>
                                <td>
                                    <span class="badge bg-primary bg-opacity-10 text-primary">
                                        Kelas <?= clean($s['kelas']) ?>
                                    </span>
                                </td>
                                <td>
                                    <!-- Tombol Edit -->
                                    <button class="btn btn-sm btn-warning me-1"
                                            onclick="editMahasiswa(<?= htmlspecialchars(json_encode($s), ENT_QUOTES) ?>)"
                                            title="Edit">
                                        <i class="bi bi-pencil-fill"></i>
                                    </button>
                                    <!-- Tombol Hapus -->
                                    <form method="POST" action="" class="d-inline">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger btn-delete"
                                                data-name="<?= clean($s['name']) ?>" title="Hapus">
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

                <!-- Pagination -->
                <?php if ($pagination['total_pages'] > 1): ?>
                <div class="d-flex align-items-center justify-content-between px-3 py-3 border-top">
                    <small class="text-muted">
                        Menampilkan <?= $pagination['offset'] + 1 ?>–<?= min($pagination['offset'] + $pagination['per_page'], $totalData) ?>
                        dari <?= $totalData ?> data
                    </small>
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <!-- Prev -->
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>
                            <!-- Nomor halaman -->
                            <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                            <?php endfor; ?>
                            <!-- Next -->
                            <li class="page-item <?= $page >= $pagination['total_pages'] ? 'disabled' : '' ?>">
                                <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">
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

<!-- ===== MODAL TAMBAH MAHASISWA ===== -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus-fill me-2"></i>Tambah Mahasiswa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">NIM <span class="text-danger">*</span></label>
                            <input type="text" name="nim" class="form-control" placeholder="Contoh: K3520001" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="Nama lengkap mahasiswa" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" placeholder="email@student.uns.ac.id">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Angkatan <span class="text-danger">*</span></label>
                            <select name="angkatan" class="form-select" required>
                                <?php for ($y = date('Y'); $y >= 2018; $y--): ?>
                                <option value="<?= $y ?>"><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Kelas <span class="text-danger">*</span></label>
                            <select name="kelas" class="form-select" required>
                                <option value="A">Kelas A</option>
                                <option value="B">Kelas B</option>
                                <option value="C">Kelas C</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Alamat</label>
                            <textarea name="alamat" class="form-control" rows="2" placeholder="Alamat lengkap"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Foto</label>
                            <input type="file" name="photo" id="photoInput" class="form-control" accept="image/*">
                            <div class="mt-2">
                                <img id="photoPreview" src="" alt="Preview" style="display:none;width:80px;height:80px;border-radius:50%;object-fit:cover;border:2px solid #e2e8f0;">
                            </div>
                            <small class="text-muted">Format: JPG, PNG. Maks: 2MB</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ===== MODAL EDIT MAHASISWA ===== -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil-fill me-2"></i>Edit Mahasiswa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editId">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">NIM <span class="text-danger">*</span></label>
                            <input type="text" name="nim" id="editNim" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="editName" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" id="editEmail" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Angkatan</label>
                            <select name="angkatan" id="editAngkatan" class="form-select">
                                <?php for ($y = date('Y'); $y >= 2018; $y--): ?>
                                <option value="<?= $y ?>"><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Kelas</label>
                            <select name="kelas" id="editKelas" class="form-select">
                                <option value="A">Kelas A</option>
                                <option value="B">Kelas B</option>
                                <option value="C">Kelas C</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Alamat</label>
                            <textarea name="alamat" id="editAlamat" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Foto Baru (kosongkan jika tidak diganti)</label>
                            <input type="file" name="photo" class="form-control" accept="image/*">
                            <small class="text-muted">Format: JPG, PNG. Maks: 2MB</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-save me-1"></i> Update
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
// Fungsi untuk mengisi form edit dengan data mahasiswa
function editMahasiswa(data) {
    document.getElementById('editId').value       = data.id;
    document.getElementById('editNim').value      = data.nim;
    document.getElementById('editName').value     = data.name;
    document.getElementById('editEmail').value    = data.email || '';
    document.getElementById('editAngkatan').value = data.angkatan;
    document.getElementById('editKelas').value    = data.kelas;
    document.getElementById('editAlamat').value   = data.alamat || '';

    // Tampilkan modal edit
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}

// Jika ada action=add di URL, buka modal tambah otomatis
<?php if ($action === 'add'): ?>
document.addEventListener('DOMContentLoaded', function() {
    new bootstrap.Modal(document.getElementById('modalTambah')).show();
});
<?php endif; ?>
</script>
