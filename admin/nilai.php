<?php
/**
 * admin/nilai.php
 * CRUD Nilai Mahasiswa — dengan kalkulasi otomatis nilai akhir & grade
 */

require_once __DIR__ . '/../config/config.php';
requireAdmin();

$db        = getDB();
$action    = $_GET['action'] ?? 'list';
$pageTitle = 'Manajemen Nilai Mahasiswa';

// Ambil data untuk dropdown
$allStudents = $db->query("SELECT id, nim, name FROM students ORDER BY name")->fetchAll();
$allCourses  = $db->query("SELECT id, code, name FROM courses ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    if ($act === 'add' || $act === 'edit') {
        $studentId = (int)($_POST['student_id'] ?? 0);
        $courseId  = (int)($_POST['course_id'] ?? 0);
        $tugas     = (float)($_POST['tugas'] ?? 0);
        $uts       = (float)($_POST['uts'] ?? 0);
        $uas       = (float)($_POST['uas'] ?? 0);

        if (!$studentId || !$courseId) {
            setFlash('danger', 'Mahasiswa dan Mata Kuliah wajib dipilih.');
            redirect(APP_URL . '/admin/nilai.php');
        }

        // Hitung nilai akhir dan grade otomatis
        $finalScore = hitungNilaiAkhir($tugas, $uts, $uas);
        $grade      = hitungGrade($finalScore);

        if ($act === 'add') {
            // Cek apakah sudah ada nilai untuk kombinasi ini
            $cek = $db->prepare("SELECT id FROM grades WHERE student_id = ? AND course_id = ?");
            $cek->execute([$studentId, $courseId]);
            if ($cek->fetch()) {
                setFlash('danger', 'Nilai untuk mahasiswa dan mata kuliah ini sudah ada. Gunakan Edit.');
                redirect(APP_URL . '/admin/nilai.php');
            }

            $stmt = $db->prepare("
                INSERT INTO grades (student_id, course_id, tugas, uts, uas, final_score, grade)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$studentId, $courseId, $tugas, $uts, $uas, $finalScore, $grade]);
            setFlash('success', 'Nilai berhasil ditambahkan.');
        } else {
            $editId = (int)($_POST['id'] ?? 0);
            $stmt   = $db->prepare("
                UPDATE grades SET student_id=?, course_id=?, tugas=?, uts=?, uas=?, final_score=?, grade=?
                WHERE id=?
            ");
            $stmt->execute([$studentId, $courseId, $tugas, $uts, $uas, $finalScore, $grade, $editId]);
            setFlash('success', 'Nilai berhasil diperbarui.');
        }
        redirect(APP_URL . '/admin/nilai.php');
    }

    if ($act === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        $db->prepare("DELETE FROM grades WHERE id = ?")->execute([$delId]);
        setFlash('success', 'Data nilai berhasil dihapus.');
        redirect(APP_URL . '/admin/nilai.php');
    }
}

// Filter & Search
$filterStudent = (int)($_GET['student_id'] ?? 0);
$filterCourse  = (int)($_GET['course_id'] ?? 0);
$search        = clean($_GET['search'] ?? '');
$page          = max(1, (int)($_GET['page'] ?? 1));

$where  = "WHERE 1=1";
$params = [];

if ($filterStudent) {
    $where   .= " AND g.student_id = ?";
    $params[] = $filterStudent;
}
if ($filterCourse) {
    $where   .= " AND g.course_id = ?";
    $params[] = $filterCourse;
}
if ($search) {
    $where   .= " AND (s.name LIKE ? OR s.nim LIKE ? OR c.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$countStmt = $db->prepare("
    SELECT COUNT(*) FROM grades g
    JOIN students s ON g.student_id = s.id
    JOIN courses c ON g.course_id = c.id
    $where
");
$countStmt->execute($params);
$totalData  = $countStmt->fetchColumn();
$pagination = paginate($totalData, $page);

$queryParams = array_merge($params, [$pagination['per_page'], $pagination['offset']]);
$stmt = $db->prepare("
    SELECT g.*, s.name AS student_name, s.nim, s.angkatan, s.kelas,
           c.name AS course_name, c.code AS course_code
    FROM grades g
    JOIN students s ON g.student_id = s.id
    JOIN courses c ON g.course_id = c.id
    $where
    ORDER BY s.name ASC, c.name ASC
    LIMIT ? OFFSET ?
");
$stmt->execute($queryParams);
$grades = $stmt->fetchAll();

// Fungsi warna grade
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
    <?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>
    <div class="main-content">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <div class="page-content">
            <?php include __DIR__ . '/../includes/alert.php'; ?>

            <div class="page-header d-flex align-items-center justify-content-between">
                <div>
                    <h4><i class="bi bi-clipboard2-data-fill me-2 text-primary"></i><?= $pageTitle ?></h4>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="<?= APP_URL ?>/admin/dashboard.php">Dashboard</a></li>
                            <li class="breadcrumb-item active">Nilai</li>
                        </ol>
                    </nav>
                </div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
                    <i class="bi bi-plus-lg me-1"></i> Input Nilai
                </button>
            </div>

            <!-- Info Formula -->
            <div class="alert alert-info d-flex align-items-center gap-2 mb-3" style="border-radius:10px;">
                <i class="bi bi-info-circle-fill"></i>
                <span>Formula Nilai Akhir: <strong>30% Tugas + 30% UTS + 40% UAS</strong></span>
            </div>

            <!-- Filter -->
            <div class="card mb-3">
                <div class="card-body py-3">
                    <form method="GET" action="" class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label mb-1" style="font-size:0.82rem;">Filter Mahasiswa</label>
                            <select name="student_id" class="form-select form-select-sm">
                                <option value="">Semua Mahasiswa</option>
                                <?php foreach ($allStudents as $s): ?>
                                <option value="<?= $s['id'] ?>" <?= $filterStudent == $s['id'] ? 'selected' : '' ?>>
                                    [<?= clean($s['nim']) ?>] <?= clean($s['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1" style="font-size:0.82rem;">Filter Mata Kuliah</label>
                            <select name="course_id" class="form-select form-select-sm">
                                <option value="">Semua Mata Kuliah</option>
                                <?php foreach ($allCourses as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $filterCourse == $c['id'] ? 'selected' : '' ?>>
                                    [<?= clean($c['code']) ?>] <?= clean($c['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label mb-1" style="font-size:0.82rem;">Cari</label>
                            <div class="search-box">
                                <i class="bi bi-search"></i>
                                <input type="text" name="search" class="form-control form-control-sm"
                                       placeholder="Nama, NIM, MK..." value="<?= clean($search) ?>">
                            </div>
                        </div>
                        <div class="col-md-1">
                            <button type="submit" class="btn btn-sm btn-primary w-100">Filter</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="table-container">
                <div class="table-header">
                    <h6><i class="bi bi-table me-2"></i>Data Nilai
                        <span class="badge bg-primary ms-2"><?= $totalData ?></span>
                    </h6>
                    <?php if ($filterStudent || $filterCourse || $search): ?>
                    <a href="<?= APP_URL ?>/admin/nilai.php" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-x-circle me-1"></i> Reset Filter
                    </a>
                    <?php endif; ?>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th width="40">#</th>
                                <th>Mahasiswa</th>
                                <th>Mata Kuliah</th>
                                <th class="text-center">Tugas</th>
                                <th class="text-center">UTS</th>
                                <th class="text-center">UAS</th>
                                <th class="text-center">Nilai Akhir</th>
                                <th class="text-center">Grade</th>
                                <th width="130">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($grades)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    <div class="empty-state">
                                        <i class="bi bi-clipboard2-x"></i>
                                        <p>Tidak ada data nilai</p>
                                    </div>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php $no = $pagination['offset'] + 1; ?>
                            <?php foreach ($grades as $g): ?>
                            <tr>
                                <td class="text-muted"><?= $no++ ?></td>
                                <td>
                                    <div class="fw-600"><?= clean($g['student_name']) ?></div>
                                    <small class="text-muted"><?= clean($g['nim']) ?> | Kelas <?= clean($g['kelas']) ?></small>
                                </td>
                                <td>
                                    <div><?= clean($g['course_name']) ?></div>
                                    <small class="text-muted"><?= clean($g['course_code']) ?></small>
                                </td>
                                <td class="text-center"><?= number_format($g['tugas'], 1) ?></td>
                                <td class="text-center"><?= number_format($g['uts'], 1) ?></td>
                                <td class="text-center"><?= number_format($g['uas'], 1) ?></td>
                                <td class="text-center fw-700"><?= number_format($g['final_score'], 2) ?></td>
                                <td class="text-center">
                                    <span class="badge <?= gradeClass($g['grade']) ?>">
                                        <?= clean($g['grade']) ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-warning me-1"
                                            onclick="editNilai(<?= htmlspecialchars(json_encode($g), ENT_QUOTES) ?>)"
                                            title="Edit">
                                        <i class="bi bi-pencil-fill"></i>
                                    </button>
                                    <form method="POST" action="" class="d-inline">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $g['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger btn-delete"
                                                data-name="nilai ini" title="Hapus">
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
                                <a class="page-link" href="?page=<?= $page-1 ?>&student_id=<?= $filterStudent ?>&course_id=<?= $filterCourse ?>&search=<?= urlencode($search) ?>">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>
                            <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?>&student_id=<?= $filterStudent ?>&course_id=<?= $filterCourse ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                            </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $page >= $pagination['total_pages'] ? 'disabled' : '' ?>">
                                <a class="page-link" href="?page=<?= $page+1 ?>&student_id=<?= $filterStudent ?>&course_id=<?= $filterCourse ?>&search=<?= urlencode($search) ?>">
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

<!-- Modal Tambah Nilai -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-clipboard2-plus me-2"></i>Input Nilai</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Mahasiswa <span class="text-danger">*</span></label>
                            <select name="student_id" class="form-select" required>
                                <option value="">-- Pilih Mahasiswa --</option>
                                <?php foreach ($allStudents as $s): ?>
                                <option value="<?= $s['id'] ?>">[<?= clean($s['nim']) ?>] <?= clean($s['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Mata Kuliah <span class="text-danger">*</span></label>
                            <select name="course_id" class="form-select" required>
                                <option value="">-- Pilih Mata Kuliah --</option>
                                <?php foreach ($allCourses as $c): ?>
                                <option value="<?= $c['id'] ?>">[<?= clean($c['code']) ?>] <?= clean($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nilai Tugas (30%)</label>
                            <input type="number" name="tugas" id="tugas" class="form-control"
                                   min="0" max="100" step="0.01" value="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nilai UTS (30%)</label>
                            <input type="number" name="uts" id="uts" class="form-control"
                                   min="0" max="100" step="0.01" value="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nilai UAS (40%)</label>
                            <input type="number" name="uas" id="uas" class="form-control"
                                   min="0" max="100" step="0.01" value="0">
                        </div>
                        <!-- Nilai Akhir & Grade (readonly, dihitung otomatis) -->
                        <div class="col-md-6">
                            <label class="form-label">Nilai Akhir <small class="text-muted">(otomatis)</small></label>
                            <input type="number" name="final_score" id="final_score" class="form-control bg-light"
                                   readonly value="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Grade <small class="text-muted">(otomatis)</small></label>
                            <input type="text" name="grade" id="grade" class="form-control bg-light fw-700"
                                   readonly value="-">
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

<!-- Modal Edit Nilai -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil-fill me-2"></i>Edit Nilai</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editId">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Mahasiswa</label>
                            <select name="student_id" id="editStudentId" class="form-select" required>
                                <?php foreach ($allStudents as $s): ?>
                                <option value="<?= $s['id'] ?>">[<?= clean($s['nim']) ?>] <?= clean($s['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Mata Kuliah</label>
                            <select name="course_id" id="editCourseId" class="form-select" required>
                                <?php foreach ($allCourses as $c): ?>
                                <option value="<?= $c['id'] ?>">[<?= clean($c['code']) ?>] <?= clean($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nilai Tugas (30%)</label>
                            <input type="number" name="tugas" id="editTugas" class="form-control"
                                   min="0" max="100" step="0.01">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nilai UTS (30%)</label>
                            <input type="number" name="uts" id="editUts" class="form-control"
                                   min="0" max="100" step="0.01">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nilai UAS (40%)</label>
                            <input type="number" name="uas" id="editUas" class="form-control"
                                   min="0" max="100" step="0.01">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nilai Akhir <small class="text-muted">(otomatis)</small></label>
                            <input type="number" name="final_score" id="editFinalScore" class="form-control bg-light" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Grade <small class="text-muted">(otomatis)</small></label>
                            <input type="text" name="grade" id="editGrade" class="form-control bg-light fw-700" readonly>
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
function editNilai(data) {
    document.getElementById('editId').value          = data.id;
    document.getElementById('editStudentId').value   = data.student_id;
    document.getElementById('editCourseId').value    = data.course_id;
    document.getElementById('editTugas').value       = data.tugas;
    document.getElementById('editUts').value         = data.uts;
    document.getElementById('editUas').value         = data.uas;
    document.getElementById('editFinalScore').value  = data.final_score;
    document.getElementById('editGrade').value       = data.grade;

    // Pasang event listener untuk kalkulasi otomatis di modal edit
    ['editTugas','editUts','editUas'].forEach(function(id) {
        document.getElementById(id).addEventListener('input', hitungNilaiEdit);
    });

    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}

function hitungNilaiEdit() {
    const tugas = parseFloat(document.getElementById('editTugas').value) || 0;
    const uts   = parseFloat(document.getElementById('editUts').value)   || 0;
    const uas   = parseFloat(document.getElementById('editUas').value)   || 0;
    const final = (tugas * 0.30) + (uts * 0.30) + (uas * 0.40);
    const finalRounded = Math.round(final * 100) / 100;

    document.getElementById('editFinalScore').value = finalRounded.toFixed(2);

    let grade = '';
    if (finalRounded >= 85)      grade = 'A';
    else if (finalRounded >= 80) grade = 'A-';
    else if (finalRounded >= 75) grade = 'B+';
    else if (finalRounded >= 70) grade = 'B';
    else if (finalRounded >= 65) grade = 'B-';
    else if (finalRounded >= 60) grade = 'C+';
    else if (finalRounded >= 55) grade = 'C';
    else if (finalRounded >= 50) grade = 'D';
    else                         grade = 'E';

    document.getElementById('editGrade').value = grade;
}

<?php if ($action === 'add'): ?>
document.addEventListener('DOMContentLoaded', function() {
    new bootstrap.Modal(document.getElementById('modalTambah')).show();
});
<?php endif; ?>
</script>
