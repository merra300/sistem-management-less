<?php
session_start();

// Memeriksa login siswa
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'student') {
    header("Location: ../login.php");
    exit;
}

require_once '../config.php';
$db = new Database();

$user = $db->get('users', ['id' => $_SESSION['user_id']]);
if (!$user) {
    header("Location: ../logout.php");
    exit;
}

if ($user['must_change_password'] == 1) {
    header("Location: ganti_password.php");
    exit;
}

$siswa = $db->get('students', ['user_id' => $user['id']]);
if (!$siswa) {
    header("Location: ../logout.php");
    exit;
}

$idSiswa = (int) $siswa['id'];
$pesanTugas = '';

// Mengirim atau mengirim ulang tugas sebelum batas waktu dan sebelum dinilai.
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assignment_id'])) {
    $assignmentId = (int) $_POST['assignment_id'];
    $tugasDipilih = $db->sql("SELECT assignments.* FROM assignments JOIN learning_progress ON assignments.progress_id = learning_progress.id JOIN attendances ON learning_progress.attendance_id = attendances.id JOIN schedules ON attendances.schedule_id = schedules.id WHERE assignments.id = $assignmentId AND schedules.student_id = $idSiswa LIMIT 1");

    if (empty($tugasDipilih)) {
        $pesanTugas = 'Tugas tidak ditemukan.';
    } else {
        $tugas = $tugasDipilih[0];
        if ($tugas['status'] == 'reviewed' || (!empty($tugas['deadline']) && $tugas['deadline'] < date('Y-m-d'))) {
            $pesanTugas = 'Tugas sudah ditutup atau sudah dinilai.';
        } elseif (!isset($_FILES['submission_file']) || $_FILES['submission_file']['error'] != UPLOAD_ERR_OK) {
            $pesanTugas = 'Pilih file tugas terlebih dahulu.';
        } elseif ($_FILES['submission_file']['size'] > 5 * 1024 * 1024) {
            $pesanTugas = 'Ukuran file maksimal 5 MB.';
        } else {
            $ekstensi = strtolower(pathinfo($_FILES['submission_file']['name'], PATHINFO_EXTENSION));
            $ekstensiDiizinkan = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
            $mimeDiizinkan = [
                'pdf' => ['application/pdf'],
                'doc' => ['application/msword', 'application/octet-stream'],
                'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
                'jpg' => ['image/jpeg'],
                'jpeg' => ['image/jpeg'],
                'png' => ['image/png']
            ];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeFile = $finfo ? finfo_file($finfo, $_FILES['submission_file']['tmp_name']) : '';
            if ($finfo) { finfo_close($finfo); }

            if (!in_array($ekstensi, $ekstensiDiizinkan, true) || !in_array($mimeFile, $mimeDiizinkan[$ekstensi] ?? [], true)) {
                $pesanTugas = 'Format file harus PDF, DOC, DOCX, JPG, atau PNG yang valid.';
            } else {
                $folderTugas = '../uploads/tugas/';
                if (!is_dir($folderTugas)) { mkdir($folderTugas, 0755, true); }
                $namaFile = 'tugas_' . $assignmentId . '_' . bin2hex(random_bytes(8)) . '.' . $ekstensi;
                if (move_uploaded_file($_FILES['submission_file']['tmp_name'], $folderTugas . $namaFile)) {
                    $db->save('assignments', ['submission_file' => 'uploads/tugas/' . $namaFile, 'status' => 'submitted'], ['id' => $assignmentId]);
                    header('Location: progres.php?pesan=tugas');
                    exit;
                }
                $pesanTugas = 'File gagal diunggah.';
            }
        }
    }
}

// Mengambil catatan progres belajar siswa
$progres = $db->sql("
    SELECT
        learning_progress.*,
        attendances.meeting_date,
        attendances.session_type
    FROM learning_progress
    JOIN attendances ON learning_progress.attendance_id = attendances.id
    JOIN schedules ON attendances.schedule_id = schedules.id
    WHERE schedules.student_id = $idSiswa
    ORDER BY attendances.meeting_date DESC
");

$tugasSiswa = $db->sql("SELECT assignments.*, attendances.meeting_date FROM assignments JOIN learning_progress ON assignments.progress_id = learning_progress.id JOIN attendances ON learning_progress.attendance_id = attendances.id JOIN schedules ON attendances.schedule_id = schedules.id WHERE schedules.student_id = $idSiswa ORDER BY assignments.id DESC");

function h($data) {
    return htmlspecialchars($data ?? '-', ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progres Belajar | Ruang Nada</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-success"><div class="container"><a href="index.php" class="navbar-brand fw-bold">Ruang Nada</a><a href="../logout.php" class="btn btn-outline-light btn-sm">Logout</a></div></nav>

<div class="container py-4">
    <div class="mb-4">
        <a href="index.php" class="btn btn-outline-secondary btn-sm mb-3">&larr; Kembali</a>
        <h3 class="fw-bold">Progres Belajar</h3>
        <p class="text-muted mb-0">Lihat materi, catatan perkembangan, dan tugas belajarmu.</p>
    </div>
    <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'tugas'): ?><div class="alert alert-success">Tugas berhasil dikirim.</div><?php endif; ?>
    <?php if ($pesanTugas != ''): ?><div class="alert alert-danger"><?= h($pesanTugas); ?></div><?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light"><tr><th>No.</th><th>Tanggal</th><th>Jenis Pertemuan</th><th>Materi</th><th>Catatan Perkembangan</th><th>Perlu Dilatih</th><th>Catatan Pengajar</th></tr></thead>
                    <tbody>
                        <?php if (empty($progres)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada catatan progres belajar.</td></tr>
                        <?php else: ?>
                            <?php $no = 1; ?>
                            <?php foreach ($progres as $p): ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= date('d-m-Y', strtotime($p['meeting_date'])); ?></td>
                                    <td><?= h(ucfirst($p['session_type'])); ?></td>
                                    <td><?= h($p['material']); ?></td>
                                    <td><?= nl2br(h($p['progress_notes'])); ?></td>
                                    <td><?= nl2br(h($p['improvements'])); ?></td>
                                    <td><?= nl2br(h($p['teacher_notes'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mt-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">Tugas</h5>
            <?php if (empty($tugasSiswa)): ?>
                <p class="text-muted mb-0">Belum ada tugas dari pengajar.</p>
            <?php else: foreach ($tugasSiswa as $t): ?>
                <div class="border rounded p-3 mb-3">
                    <div class="d-flex justify-content-between flex-wrap gap-2"><strong><?= h($t['title']); ?></strong><span class="badge bg-secondary"><?= h(ucfirst($t['status'])); ?></span></div>
                    <p class="mb-1"><?= nl2br(h($t['description'])); ?></p>
                    <small class="text-muted">Materi tanggal <?= date('d-m-Y', strtotime($t['meeting_date'])); ?> | Batas: <?= h($t['deadline']); ?></small>
                    <?php if (!empty($t['feedback'])): ?><p class="mt-2 mb-2"><strong>Feedback pengajar:</strong> <?= nl2br(h($t['feedback'])); ?></p><?php endif; ?>
                    <?php if (!empty($t['submission_file'])): ?><p class="mt-2"><a href="../<?= h($t['submission_file']); ?>" target="_blank" rel="noopener">Lihat file yang dikirim</a></p><?php endif; ?>
                    <?php if ($t['status'] != 'reviewed' && (empty($t['deadline']) || $t['deadline'] >= date('Y-m-d'))): ?>
                        <form method="POST" enctype="multipart/form-data" class="mt-2"><input type="hidden" name="assignment_id" value="<?= (int)$t['id']; ?>"><div class="row g-2"><div class="col-md-8"><input type="file" name="submission_file" class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required></div><div class="col-md-4"><button class="btn btn-success">Kirim / Kirim Ulang</button></div></div><small class="text-muted">PDF, DOC, DOCX, JPG, PNG. Maksimal 5 MB.</small></form>
                    <?php endif; ?>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>
<script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
