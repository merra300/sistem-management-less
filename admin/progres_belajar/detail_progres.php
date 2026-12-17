<?php
session_start();

// Memeriksa login admin
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit;
}

require_once '../../config.php';
$db = new Database();

// Mengambil ID progres
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Mengambil detail progres dan informasi pertemuan
$data = $db->sql("
    SELECT
        learning_progress.*,
        attendances.meeting_date,
        attendances.meeting_start_time,
        attendances.meeting_end_time,
        attendances.session_type,
        attendances.status AS attendance_status,
        users.name,
        users.email
    FROM learning_progress
    JOIN attendances ON learning_progress.attendance_id = attendances.id
    JOIN schedules ON attendances.schedule_id = schedules.id
    JOIN students ON schedules.student_id = students.id
    JOIN users ON students.user_id = users.id
    WHERE learning_progress.id = $id
    LIMIT 1
");

if (empty($data)) {
    header("Location: progres_belajar.php");
    exit;
}

$p = $data[0];

// Memberikan feedback dan menandai tugas sudah diperiksa.
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['review_tugas'])) {
    $assignmentId = (int) ($_POST['assignment_id'] ?? 0);
    $feedback = trim($_POST['feedback'] ?? '');
    $tugasValid = $db->get('assignments', ['id' => $assignmentId, 'progress_id' => $id]);
    if ($tugasValid && $tugasValid['status'] == 'submitted') {
        $db->save('assignments', ['feedback' => $feedback, 'status' => 'reviewed'], ['id' => $assignmentId, 'progress_id' => $id]);
    }
    header("Location: detail_progres.php?id=$id");
    exit;
}

// Menambahkan tugas yang terhubung dengan catatan progres.
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_tugas'])) {
    $judulTugas = trim($_POST['title'] ?? '');
    $deskripsiTugas = trim($_POST['description'] ?? '');
    $deadline = !empty($_POST['deadline']) ? $_POST['deadline'] : null;

    if ($judulTugas != '') {
        $db->insert('assignments', [
            'progress_id' => $id,
            'title' => $judulTugas,
            'description' => $deskripsiTugas,
            'deadline' => $deadline,
            'status' => 'assigned'
        ]);
    }
    header("Location: detail_progres.php?id=$id");
    exit;
}

$tugas = $db->getWhere('assignments', ['progress_id' => $id]);

function h($data) {
    return htmlspecialchars($data ?? '-', ENT_QUOTES, 'UTF-8');
}

$judulHalaman = 'Detail Progres Belajar';
require_once '../include/header.php';
?>

<div class="container-fluid">
    <div class="row">

        <?php require_once '../include/sidebar.php'; ?>

        <div class="col-md-9 col-lg-10 p-4 p-md-5">

            <div class="mb-4">
                <a href="progres_belajar.php" class="btn btn-outline-secondary btn-sm mb-3">&larr; Kembali</a>
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div><h3 class="fw-bold mb-1">Detail Progres Belajar</h3><p class="text-muted mb-0">Catatan perkembangan belajar siswa.</p></div>
                    <a href="edit_progres.php?id=<?= $id; ?>" class="btn btn-warning btn-sm">Edit Progres</a>
                </div>
                <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'edit'): ?><div class="alert alert-success mt-3">Progres berhasil diperbarui.</div><?php endif; ?>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Informasi Progres</h5>
                    <div class="table-responsive">
                        <table class="table table-borderless align-middle mb-0">
                            <tr><th width="190">Nama Siswa</th><td><?= h($p['name']); ?></td></tr>
                            <tr><th>Email</th><td><?= h($p['email']); ?></td></tr>
                            <tr><th>Tanggal Pertemuan</th><td><?= date('d-m-Y', strtotime($p['meeting_date'])); ?></td></tr>
                            <tr><th>Waktu</th><td><?= h(substr($p['meeting_start_time'], 0, 5)); ?> - <?= h(substr($p['meeting_end_time'], 0, 5)); ?></td></tr>
                            <tr><th>Jenis Pertemuan</th><td><?= h(ucfirst($p['session_type'])); ?></td></tr>
                            <tr><th>Status Kehadiran</th><td><?= h(ucfirst(str_replace('_', ' ', $p['attendance_status']))); ?></td></tr>
                            <tr><th>Materi</th><td><?= h($p['material']); ?></td></tr>
                            <tr><th>Catatan Perkembangan</th><td><?= nl2br(h($p['progress_notes'])); ?></td></tr>
                            <tr><th>Hal yang Perlu Ditingkatkan</th><td><?= nl2br(h($p['improvements'])); ?></td></tr>
                            <tr><th>Catatan Pengajar</th><td><?= nl2br(h($p['teacher_notes'])); ?></td></tr>
                            <tr><th>Tanggal Catatan</th><td><?= h($p['created_at']); ?></td></tr>
                        </table>
                    </div>

                </div>
            </div>

            <div class="card border-0 shadow-sm mt-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Tugas Siswa</h5>
                    <form method="POST" class="border rounded p-3 mb-4">
                        <div class="mb-3"><label class="form-label">Judul Tugas</label><input type="text" name="title" class="form-control" maxlength="150" required></div>
                        <div class="mb-3"><label class="form-label">Instruksi</label><textarea name="description" class="form-control" rows="3"></textarea></div>
                        <div class="mb-3"><label class="form-label">Batas Pengumpulan</label><input type="date" name="deadline" class="form-control"></div>
                        <button type="submit" name="tambah_tugas" value="1" class="btn btn-success btn-sm">Tambah Tugas</button>
                    </form>
                    <?php if (empty($tugas)): ?>
                        <p class="text-muted mb-0">Belum ada tugas untuk catatan progres ini.</p>
                    <?php else: ?>
                        <?php foreach ($tugas as $t): ?>
                            <div class="border rounded p-3 mb-2">
                                <strong><?= h($t['title']); ?></strong>
                                <p class="mb-1"><?= nl2br(h($t['description'])); ?></p>
                                <small class="text-muted">Batas: <?= h($t['deadline']); ?> | Status: <?= h(ucfirst($t['status'])); ?></small>
                                <?php if (!empty($t['submission_file'])): ?>
                                    <p class="mt-2"><a href="../../<?= h($t['submission_file']); ?>" target="_blank" rel="noopener">Buka hasil tugas siswa</a></p>
                                <?php endif; ?>
                                <?php if ($t['status'] == 'submitted'): ?>
                                    <form method="POST" class="mt-2">
                                        <input type="hidden" name="assignment_id" value="<?= (int)$t['id']; ?>">
                                        <label class="form-label">Feedback Pengajar</label>
                                        <textarea name="feedback" class="form-control mb-2" rows="2"><?= h($t['feedback']); ?></textarea>
                                        <button type="submit" name="review_tugas" value="1" class="btn btn-sm btn-outline-success">Simpan Feedback & Tandai Diperiksa</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once '../include/footer.php'; ?>
