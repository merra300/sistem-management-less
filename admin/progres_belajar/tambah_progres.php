<?php
session_start();

// Memeriksa login admin
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit;
}

require_once '../../config.php';
$db = new Database();

// Mengambil pertemuan yang sudah dihadiri dan belum memiliki catatan progres
$pertemuan = $db->sql("
    SELECT
        attendances.id,
        attendances.meeting_date,
        users.name
    FROM attendances
    JOIN schedules ON attendances.schedule_id = schedules.id
    JOIN students ON schedules.student_id = students.id
    JOIN users ON students.user_id = users.id
    LEFT JOIN learning_progress ON attendances.id = learning_progress.attendance_id
    WHERE attendances.status = 'present'
    AND learning_progress.id IS NULL
    ORDER BY attendances.meeting_date DESC
");

// Memproses penyimpanan progres
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $attendanceId = (int) ($_POST['attendance_id'] ?? 0);
    $material = trim($_POST['material'] ?? '');
    $progressNotes = trim($_POST['progress_notes'] ?? '');
    $improvements = trim($_POST['improvements'] ?? '');
    $notes = trim($_POST['teacher_notes'] ?? '');

    $attendance = $db->get('attendances', [
        'id' => $attendanceId,
        'status' => 'present'
    ]);
    $progresAda = $db->get('learning_progress', ['attendance_id' => $attendanceId]);

    if (!$attendance || $progresAda || $material == '') {
        header("Location: tambah_progres.php?pesan=gagal");
        exit;
    }


    $hasil = $db->insert('learning_progress', [
        'attendance_id' => $attendanceId,
        'material' => $material,
        'progress_notes' => $progressNotes,
        'improvements' => $improvements,
        'teacher_notes' => $notes
    ]);

    if ($hasil) {
        header("Location: progres_belajar.php?pesan=berhasil");
    } else {
        header("Location: tambah_progres.php?pesan=gagal");
    }
    exit;
}

function h($data) {
    return htmlspecialchars($data ?? '-', ENT_QUOTES, 'UTF-8');
}

$judulHalaman = 'Tambah Progres Belajar';
require_once '../include/header.php';
?>

<div class="container-fluid">
    <div class="row">

        <?php require_once '../include/sidebar.php'; ?>

        <div class="col-md-9 col-lg-10 p-4 p-md-5">

            <div class="mb-4">
                <a href="progres_belajar.php" class="btn btn-outline-secondary btn-sm mb-3">&larr; Kembali</a>
                <h3 class="fw-bold">Tambah Progres Belajar</h3>
                <p class="text-muted mb-0">Catat materi dan perkembangan siswa setelah pertemuan.</p>
            </div>

            <?php if (isset($_GET['pesan'])): ?>
                <div class="alert alert-danger">
                    Data gagal disimpan. Pastikan pertemuan sudah berstatus hadir dan belum memiliki progres.
                </div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <?php if (empty($pertemuan)): ?>
                        <div class="alert alert-info mb-0">Belum ada pertemuan berstatus hadir yang dapat diberi catatan progres.</div>
                    <?php else: ?>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Pertemuan Siswa</label>
                                <select name="attendance_id" class="form-select" required>
                                    <option value="">Pilih pertemuan</option>
                                    <?php foreach ($pertemuan as $p): ?>
                                        <option value="<?= (int) $p['id']; ?>">
                                            <?= h($p['name']); ?> - <?= date('d-m-Y', strtotime($p['meeting_date'])); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Materi Pembelajaran</label>
                                <input type="text" name="material" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Catatan Perkembangan</label>
                                <textarea name="progress_notes" class="form-control" rows="3"></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Hal yang Perlu Ditingkatkan</label>
                                <textarea name="improvements" class="form-control" rows="3"></textarea>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Catatan Pengajar</label>
                                <textarea name="teacher_notes" class="form-control" rows="3"></textarea>
                            </div>

                            <button type="submit" class="btn btn-success">Simpan Progres</button>
                            <a href="progres_belajar.php" class="btn btn-secondary">Batal</a>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once '../include/footer.php'; ?>
