<?php
/**
 * admin/dosen.php
 * CRUD Dosen — Tambah, Edit, Hapus, Lihat dengan Search & Pagination
 */

require_once __DIR__ . '/../config/config.php';
requireAdmin();

$db        = getDB();
$action    = $_GET['action'] ?? 'list';
$pageTitle = 'Manajemen Dosen';

// ===== PROSES FORM (POST) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    // --- TAMBAH DOSEN ---
    if ($act === 'add') {
        $nidn      = clean($_POST['nidn'] ?? '');
        $name      = clean($_POST['name'] ?? '');
        $email     = clean($_POST['email'] ?? '');
        $phone     = clean($_POST['phone'] ?? '');
        $expertise = clean($_POST['expertise'] ?? '');

        if (empty($nidn) || empty($name)) {
            setFlash('danger', 'NIDN dan Nama wajib diisi.');
            redirect(APP_URL . '/admin/dosen.php?action=add');
        }

        // Cek NIDN sudah ada
        $cek = $db->prepare("SELECT id FROM lecturers WHERE nidn = ?");
        $cek->execute([$nidn]);
        if ($cek->fetch()) {
            setFlash('danger', 'NIDN sudah terdaftar.');
            redirect(APP_URL . '/admin/dosen.php?action=add');
        }

        $stmt = $db->prepare("
            INSERT INTO lecturers (nidn, name, email, phone, expertise)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$nidn, $name, $email, $phone, $expertise]);

        setFlash('success', 'Dosen ' . $name . ' berhasil ditambahkan.');
        redirect(APP_URL . '/admin/dosen.php');
    }

    // --- EDIT DOSEN ---
    if ($act === 'edit') {
        $editId    = (int)($_POST['id'] ?? 0);
        $nidn      = clean($_POST['nidn'] ?? '');
        $name      = clean($_POST['name'] ?? '');
        $email     = clean($_POST['email'] ?? '');
        $phone     = clean($_POST['phone'] ?? '');
        $expertise = clean($_POST['expertise'] ?? '');

        if (empty($nidn) || empty($name)) {
            setFlash('danger', 'NIDN dan Nama wajib diisi.');
            redirect(APP_URL . '/admin/dosen.php');
        }

        $stmt = $db->prepare("
            UPDATE lecturers SET nidn=?, name=?, email=?, phone=?, expertise=?
            WHERE id=?
        ");
        $stmt->execute([$nidn, $name, $email, $phone, $expertise, $editId]);

        setFlash('success', 'Data dosen ' . $name . ' berhasil diperbarui.');
        redirect(APP_URL . '/admin/dosen.php');
    }

    // --- HAPUS DOSEN ---
    if ($act === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        $old   = $db->prepare("SELECT name FROM lecturers WHERE id = ?");
        $old->execute([$delId]);
        $oldData = $old->fetch();

        if ($oldData) {
            $db->prepare("DELETE FROM lecturers WHERE id = ?")->execute([$delId]);
            setFlash('success', 'Dosen ' . $oldData['name'] . ' berhasil dihapus.');
        } else {
            setFlash('danger', 'Data tidak ditemukan.');
        }
        redirect(APP_URL . '/admin/dosen.php');
    }
}

// ===== LIST + SEARCH + PAGINATION =====
$search = clean($_GET['search'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));

$countStmt = $db->prepare("
    SELECT COUNT(*) FROM lecturers
    WHERE name LIKE ? OR nidn LIKE ? OR expertise LIKE ?
");
$countStmt->execute(["%$search%", "%$search%", "%$search%"]);
$totalData  = $countStmt->fetchColumn();
$pagination = paginate($totalData, $page);

$stmt = $db->prepare("
    SELECT * FROM lecturers
    WHERE name LIKE ? OR nidn LIKE ? OR expertise LIKE ?
    ORDER BY name ASC
    LIMIT ? OFFSET ?
");
$stmt->execute(["%$search%", "%$search%", "%$search%", $pagination['per_page'], $pagination['offset']]);
$lecturers = $stmt->fetchAll();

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
                    <h4><i class="bi bi-person-badge-fill me-2 text-primary"></i><?= $pageTitle ?></h4>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="<?= APP_URL ?>/admin/dashboard.php">Dashboard</a></li>
                            <li class="breadcrumb-item active">Dosen</li>
                        </ol>
                    </nav>
                </div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Dosen
                </button>
            </div>

            <!-- Tabel Dosen -->
            <div class="table-container">
                <div class="table-header">
                    <h6><i class="bi bi-table me-2"></i>Daftar Dosen
                        <span class="badge bg-primary ms-2"><?= $totalData ?></span>
                    </h6>
                    <form method="GET" action="" class="d-flex gap-2">
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" name="search" id="searchInput" class="form-control form-control-sm"
                                   placeholder="Cari nama, NIDN, keahlian..."
                                   value="<?= clean($search) ?>">
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary">Cari</button>
                        <?php if ($search): ?>
                        <a href="<?= APP_URL ?>/admin/dosen.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th width="40">#</th>
                                <th>Nama Dosen</th>
                                <th>NIDN</th>
                                <th>Email</th>
                                <th>No. HP</th>
                                <th>Bidang Keahlian</th>
                                <th width="130">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($lecturers)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="empty-state">
                                        <i class="bi bi-person-badge"></i>
                                        <p>Tidak ada data dosen</p>
                                    </div>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php $no = $pagination['offset'] + 1; ?>
                            <?php foreach ($lecturers as $l): ?>
                            <tr>
                                <td class="text-muted"><?= $no++ ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <!-- Avatar inisial -->
                                        <div style="width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,#003d82,#0066cc);display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:0.85rem;flex-shrink:0;">
                                            <?= strtoupper(substr($l['name'], 0, 1)) ?>
                                        </div>
                                        <span class="fw-600"><?= clean($l['name']) ?></span>
                                    </div>
                                </td>
                                <td><code><?= clean($l['nidn']) ?></code></td>
                                <td><?= clean($l['email'] ?? '-') ?></td>
                                <td><?= clean($l['phone'] ?? '-') ?></td>
                                <td>
                                    <span class="badge bg-success bg-opacity-10 text-success">
                                        <?= clean($l['expertise'] ?? '-') ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-warning me-1"
                                            onclick="editDosen(<?= htmlspecialchars(json_encode($l), ENT_QUOTES) ?>)"
                                            title="Edit">
                                        <i class="bi bi-pencil-fill"></i>
                                    </button>
                                    <form method="POST" action="" class="d-inline">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $l['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger btn-delete"
                                                data-name="<?= clean($l['name']) ?>" title="Hapus">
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
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus-fill me-2"></i>Tambah Dosen</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">NIDN <span class="text-danger">*</span></label>
                            <input type="text" name="nidn" class="form-control" placeholder="Contoh: 0001018001" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nama Dosen <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="Nama lengkap dengan gelar" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" placeholder="email@staff.uns.ac.id">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">No. HP</label>
                            <input type="text" name="phone" class="form-control" placeholder="08xxxxxxxxxx">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Bidang Keahlian</label>
                            <input type="text" name="expertise" class="form-control" placeholder="Contoh: Rekayasa Perangkat Lunak">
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
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil-fill me-2"></i>Edit Dosen</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editId">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">NIDN <span class="text-danger">*</span></label>
                            <input type="text" name="nidn" id="editNidn" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nama Dosen <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="editName" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" id="editEmail" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">No. HP</label>
                            <input type="text" name="phone" id="editPhone" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Bidang Keahlian</label>
                            <input type="text" name="expertise" id="editExpertise" class="form-control">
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
function editDosen(data) {
    document.getElementById('editId').value        = data.id;
    document.getElementById('editNidn').value      = data.nidn;
    document.getElementById('editName').value      = data.name;
    document.getElementById('editEmail').value     = data.email || '';
    document.getElementById('editPhone').value     = data.phone || '';
    document.getElementById('editExpertise').value = data.expertise || '';
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
<?php if ($action === 'add'): ?>
document.addEventListener('DOMContentLoaded', function() {
    new bootstrap.Modal(document.getElementById('modalTambah')).show();
});
<?php endif; ?>
</script>
