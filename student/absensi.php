<?php
session_start();

// Memeriksa login siswa.
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'student') {
    header('Location: ../login.php');
    exit;
}

require_once '../config.php';
$db = new Database();

$user = $db->get('users', ['id' => $_SESSION['user_id']]);
$siswa = $db->get('students', ['user_id' => $_SESSION['user_id']]);

if (!$user || !$siswa) {
    header('Location: ../logout.php');
    exit;
}

if ($user['must_change_password'] == 1) {
    header('Location: ganti_password.php');
    exit;
}

$idSiswa = (int) $siswa['id'];

// Mengambil riwayat absensi milik siswa.
$absensi = $db->sql("
    SELECT attendances.*
    FROM attendances
    JOIN schedules ON attendances.schedule_id = schedules.id
    WHERE schedules.student_id = $idSiswa
    ORDER BY attendances.meeting_date DESC, attendances.meeting_start_time DESC
");

function h($data) {
    return htmlspecialchars($data ?? '-', ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi | Ruang Nada</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-success">
    <div class="container">
        <a href="index.php" class="navbar-brand fw-bold">Ruang Nada</a>
        <a href="../logout.php" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
</nav>

<div class="container py-4">
    <a href="index.php" class="btn btn-outline-secondary btn-sm mb-3">&larr; Kembali</a>
    <h3 class="fw-bold mb-4">Riwayat Absensi</h3>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Waktu</th>
                            <th>Jenis</th>
                            <th>Status</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($absensi)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    Belum ada riwayat absensi.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($absensi as $a): ?>
                                <tr>
                                    <td><?= date('d-m-Y', strtotime($a['meeting_date'])); ?></td>
                                    <td>
                                        <?= h(substr($a['meeting_start_time'], 0, 5)); ?> -
                                        <?= h(substr($a['meeting_end_time'], 0, 5)); ?>
                                    </td>
                                    <td><?= h(ucfirst($a['session_type'])); ?></td>
                                    <td><?= h(ucfirst(str_replace('_', ' ', $a['status']))); ?></td>
                                    <td><?= h($a['notes']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
