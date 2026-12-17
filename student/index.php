<?php
session_start();

// Memeriksa login siswa
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'student') {
    header("Location: ../login.php");
    exit;
}

require_once '../config.php';
$db = new Database();

// Mengambil data akun siswa
$user = $db->get('users', ['id' => $_SESSION['user_id']]);

if (!$user) {
    header("Location: ../logout.php");
    exit;
}

// Meminta siswa mengganti password awal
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

// Mengambil slot mingguan tanpa menampilkan identitas siswa lain.
$slotTerisi = $db->sql("SELECT day, start_time, student_id, status FROM schedules WHERE status IN ('pending', 'awaiting_payment', 'active') AND (end_date IS NULL OR end_date >= CURDATE())");
$kalenderSiswa = [];
foreach ($slotTerisi as $slot) {
    if ((int) $slot['student_id'] == $idSiswa) {
        $labelSlot = $slot['status'] == 'pending' ? 'Menunggu Konfirmasi' : ($slot['status'] == 'awaiting_payment' ? 'Menunggu Pembayaran' : 'Jadwal Saya');
    } else {
        $labelSlot = 'Tidak tersedia';
    }
    $kalenderSiswa[$slot['day']][$slot['start_time']] = $labelSlot;
}
$hariKalender = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat'];
$jamKalender = ['16:00:00' => '16.00 - 17.00', '17:30:00' => '17.30 - 18.30', '19:00:00' => '19.00 - 20.00', '20:30:00' => '20.30 - 21.30'];

// Mengambil jadwal siswa
$jadwal = $db->sql("
    SELECT *
    FROM schedules
    WHERE student_id = $idSiswa
    ORDER BY id DESC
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
    <title>Jadwal Les | Ruang Nada</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-success">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">Ruang Nada</a>
        <div class="d-flex align-items-center gap-3">
            <span class="text-white small"><?= h($user['name']); ?></span>
            <a href="../logout.php" class="btn btn-outline-light btn-sm" onclick="return confirm('Yakin ingin keluar?');">Logout</a>
        </div>
    </div>
</nav>

<div class="container py-4">
    <div class="mb-4">
        <h3 class="fw-bold">Jadwal Les</h3>
        <p class="text-muted mb-0">Lihat jadwal les dan akses layanan belajar Ruang Nada.</p>
    </div>

    <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'password'): ?>
        <div class="alert alert-success">Password berhasil diperbarui.</div>
    <?php elseif (isset($_GET['pesan']) && $_GET['pesan'] == 'jadwal'): ?>
        <div class="alert alert-success">Pilihan jadwal berhasil dikirim dan menunggu konfirmasi pengajar.</div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><a href="pilih_jadwal.php" class="btn btn-success w-100 py-3">Ajukan Jadwal</a></div>
        <div class="col-md-3"><a href="permintaan_jadwal.php" class="btn btn-outline-success w-100 py-3">Ubah / Ganti Jadwal</a></div>
        <div class="col-md-3"><a href="absensi.php" class="btn btn-outline-success w-100 py-3">Absensi</a></div>
        <div class="col-md-3"><a href="progres.php" class="btn btn-outline-success w-100 py-3">Progress Belajar</a></div>
        <div class="col-md-3"><a href="pembayaran.php" class="btn btn-outline-success w-100 py-3">Pembayaran</a></div>
        <div class="col-md-3"><a href="profil.php" class="btn btn-outline-secondary w-100 py-3">Profil</a></div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">Kalender Ketersediaan Mingguan</h5>
            <div class="table-responsive"><table class="table table-bordered text-center align-middle">
                <thead class="table-light"><tr><th>Waktu</th><?php foreach ($hariKalender as $namaHari): ?><th><?= $namaHari; ?></th><?php endforeach; ?></tr></thead>
                <tbody>
                <?php foreach ($jamKalender as $jamMulai => $labelJam): ?>
                    <tr><th class="table-light text-nowrap"><?= $labelJam; ?></th>
                    <?php foreach ($hariKalender as $kodeHari => $namaHari): ?>
                        <?php $statusSlot = $kalenderSiswa[$kodeHari][$jamMulai] ?? 'Tersedia'; ?>
                        <td><span class="badge <?= $statusSlot == 'Jadwal Saya' ? 'bg-success' : (in_array($statusSlot, ['Menunggu Konfirmasi', 'Menunggu Pembayaran'], true) ? 'bg-warning text-dark' : ($statusSlot == 'Tidak tersedia' ? 'bg-secondary' : 'bg-light text-dark border')); ?>"><?= h($statusSlot); ?></span></td>
                    <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <small class="text-muted">Nama dan informasi siswa lain tidak ditampilkan.</small>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">Jadwal Saya</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>No.</th><th>Hari</th><th>Waktu</th><th>Mode</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php if (empty($jadwal)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">Kamu belum memiliki jadwal les.</td></tr>
                        <?php else: ?>
                            <?php $no = 1; ?>
                            <?php foreach ($jadwal as $j): ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= h($j['day']); ?></td>
                                    <td><?= h(substr($j['start_time'], 0, 5)); ?> - <?= h(substr($j['end_time'], 0, 5)); ?></td>
                                    <td><?= h(ucfirst($j['learning_mode'])); ?></td>
                                    <td><?= h(ucfirst(str_replace('_', ' ', $j['status']))); ?></td>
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
