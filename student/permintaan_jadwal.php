<?php
session_start();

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
$jadwalData = $db->sql("SELECT * FROM schedules WHERE student_id = $idSiswa AND status = 'active' AND (end_date IS NULL OR end_date >= CURDATE()) ORDER BY id DESC LIMIT 1");
$pesan = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($jadwalData)) {
    $jadwal = $jadwalData[0];
    $jenis = $_POST['request_type'] ?? '';
    $alasan = trim($_POST['reason'] ?? '');
    $hariValid = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
    $jamValid = ['16:00:00', '17:30:00', '19:00:00', '20:30:00'];

    // Memastikan siswa tidak memiliki permintaan lain yang masih diproses.
    $permintaanPending = $db->sql("SELECT id FROM reschedule_requests WHERE schedule_id = {$jadwal['id']} AND status = 'pending' LIMIT 1");

    if (!empty($permintaanPending)) {
        $pesan = 'Masih ada permintaan jadwal yang menunggu keputusan pengajar.';
    } elseif ($alasan == '') {
        $pesan = 'Alasan permintaan wajib diisi.';
    } elseif ($jenis == 'weekly_change') {
        $hari = $_POST['requested_day'] ?? '';
        $jam = $_POST['requested_start_time'] ?? '';
        $mode = $_POST['requested_mode'] ?? '';

        if (!in_array($hari, $hariValid, true) || !in_array($jam, $jamValid, true) || !in_array($mode, ['offline', 'online'], true)) {
            $pesan = 'Pilihan jadwal baru tidak valid.';
        } else {
            $db->insert('reschedule_requests', [
                'schedule_id' => $jadwal['id'],
                'request_type' => 'weekly_change',
                'requested_day' => $hari,
                'requested_start_time' => $jam,
                'requested_mode' => $mode,
                'reason' => $alasan,
                'status' => 'pending'
            ]);
            header('Location: permintaan_jadwal.php?pesan=terkirim');
            exit;
        }
    } elseif ($jenis == 'makeup') {
        $attendanceId = (int) ($_POST['attendance_id'] ?? 0);
        $tanggal = $_POST['requested_date'] ?? '';
        $jam = $_POST['requested_start_time'] ?? '';
        $attendance = $db->get('attendances', ['id' => $attendanceId, 'schedule_id' => $jadwal['id']]);

        if (!$attendance || !in_array($attendance['status'], ['absent', 'excused'], true) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || !in_array($jam, $jamValid, true)) {
            $pesan = 'Pilih pertemuan yang tidak dihadiri dan waktu pengganti yang valid.';
        } elseif (date('Y-m', strtotime($tanggal)) != date('Y-m', strtotime($attendance['meeting_date'])) || $tanggal < date('Y-m-d')) {
            $pesan = 'Jadwal pengganti harus berada pada bulan yang sama dan bukan tanggal yang sudah lewat.';
        } else {
            $db->insert('reschedule_requests', [
                'schedule_id' => $jadwal['id'],
                'attendance_id' => $attendanceId,
                'request_type' => 'makeup',
                'requested_day' => date('l', strtotime($tanggal)),
                'requested_date' => $tanggal,
                'requested_start_time' => $jam,
                'requested_mode' => $jadwal['learning_mode'],
                'reason' => $alasan,
                'status' => 'pending'
            ]);
            header('Location: permintaan_jadwal.php?pesan=terkirim');
            exit;
        }
    } else {
        $pesan = 'Jenis permintaan tidak valid.';
    }
}

// Menampilkan seluruh riwayat permintaan milik siswa, termasuk jadwal lama.
$permintaan = $db->sql("SELECT reschedule_requests.* FROM reschedule_requests JOIN schedules ON reschedule_requests.schedule_id = schedules.id WHERE schedules.student_id = $idSiswa ORDER BY reschedule_requests.id DESC");

$absensiBisaMakeup = [];
if (!empty($jadwalData)) {
    $idJadwal = (int) $jadwalData[0]['id'];
    $absensiBisaMakeup = $db->sql("SELECT * FROM attendances WHERE schedule_id = $idJadwal AND status IN ('absent', 'excused') AND MONTH(meeting_date) = MONTH(CURDATE()) AND YEAR(meeting_date) = YEAR(CURDATE()) ORDER BY meeting_date DESC");
}

function h($data) {
    return htmlspecialchars($data ?? '-', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Permintaan Jadwal | Ruang Nada</title>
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
    <h3 class="fw-bold mb-3">Permintaan Jadwal</h3>
    <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'terkirim'): ?>
        <div class="alert alert-success">Permintaan berhasil dikirim dan menunggu keputusan pengajar.</div>
    <?php endif; ?>
    <?php if ($pesan != ''): ?><div class="alert alert-danger"><?= h($pesan); ?></div><?php endif; ?>

    <?php if (empty($jadwalData)): ?>
        <div class="alert alert-info">Kamu belum memiliki jadwal les aktif.</div>
    <?php else: ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Perubahan Jadwal Mingguan</h5>
                <form method="POST">
                    <input type="hidden" name="request_type" value="weekly_change">
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label">Hari Baru</label><select name="requested_day" class="form-select" required><?php foreach (['Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat'] as $key=>$label): ?><option value="<?= $key; ?>"><?= $label; ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-4"><label class="form-label">Waktu Baru</label><select name="requested_start_time" class="form-select" required><?php foreach (['16:00:00','17:30:00','19:00:00','20:30:00'] as $jam): ?><option value="<?= $jam; ?>"><?= substr($jam,0,5); ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-4"><label class="form-label">Mode</label><select name="requested_mode" class="form-select" required><option value="offline">Offline</option><option value="online">Online</option></select></div>
                        <div class="col-12"><label class="form-label">Alasan</label><textarea name="reason" class="form-control" rows="2" required></textarea></div>
                    </div>
                    <button class="btn btn-success mt-3">Kirim Permintaan Perubahan</button>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Permintaan Kelas Pengganti</h5>
                <?php if (empty($absensiBisaMakeup)): ?>
                    <p class="text-muted mb-0">Tidak ada pertemuan yang memenuhi syarat untuk diajukan sebagai kelas pengganti bulan ini.</p>
                <?php else: ?>
                    <form method="POST">
                        <input type="hidden" name="request_type" value="makeup">
                        <div class="mb-3"><label class="form-label">Pertemuan yang Diganti</label><select name="attendance_id" class="form-select" required><?php foreach ($absensiBisaMakeup as $a): ?><option value="<?= (int)$a['id']; ?>"><?= date('d-m-Y', strtotime($a['meeting_date'])); ?> (<?= h(ucfirst($a['status'])); ?>)</option><?php endforeach; ?></select></div>
                        <div class="row g-3"><div class="col-md-6"><label class="form-label">Tanggal Pengganti</label><input type="date" name="requested_date" class="form-control" min="<?= date('Y-m-01'); ?>" max="<?= date('Y-m-t'); ?>" required></div><div class="col-md-6"><label class="form-label">Waktu Pengganti</label><select name="requested_start_time" class="form-select" required><?php foreach (['16:00:00','17:30:00','19:00:00','20:30:00'] as $jam): ?><option value="<?= $jam; ?>"><?= substr($jam,0,5); ?></option><?php endforeach; ?></select></div></div>
                        <div class="mt-3"><label class="form-label">Alasan</label><textarea name="reason" class="form-control" rows="2" required></textarea></div>
                        <button class="btn btn-success mt-3">Kirim Permintaan Pengganti</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">Riwayat Permintaan</h5>
            <div class="table-responsive"><table class="table table-hover"><thead class="table-light"><tr><th>Tanggal</th><th>Jenis</th><th>Permintaan</th><th>Status</th><th>Catatan Pengajar</th></tr></thead><tbody>
            <?php if (empty($permintaan)): ?><tr><td colspan="5" class="text-center text-muted">Belum ada permintaan.</td></tr><?php else: foreach ($permintaan as $r): ?>
                <tr><td><?= date('d-m-Y', strtotime($r['created_at'])); ?></td><td><?= h(ucfirst(str_replace('_',' ',$r['request_type']))); ?></td><td><?= h($r['requested_date'] ?: $r['requested_day']); ?> <?= h($r['requested_start_time'] ? substr($r['requested_start_time'],0,5) : ''); ?></td><td><?= h(ucfirst($r['status'])); ?></td><td><?= h($r['admin_notes']); ?></td></tr>
            <?php endforeach; endif; ?>
            </tbody></table></div>
        </div>
    </div>
</div>
<script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
