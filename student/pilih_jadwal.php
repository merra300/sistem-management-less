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
$pesan = '';
$db->execute("UPDATE waitlists SET status = 'skipped' WHERE student_id = $idSiswa AND status = 'offered' AND response_deadline < NOW()");

// Memeriksa apakah siswa sudah memiliki jadwal yang sedang berjalan
$jadwalAktif = $db->sql("
    SELECT * FROM schedules
    WHERE student_id = $idSiswa
    AND status IN ('pending', 'awaiting_payment', 'active')
    AND (end_date IS NULL OR end_date >= CURDATE())
");
$waitlistSaya = $db->sql("SELECT * FROM waitlists WHERE student_id = $idSiswa ORDER BY id DESC");
$adaWaitlistAktif = false;
foreach ($waitlistSaya as $itemWaitlist) {
    if (in_array($itemWaitlist['status'], ['waiting', 'offered'], true)) {
        $adaWaitlistAktif = true;
        break;
    }
}

// Memproses pendaftaran waitlist.
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['daftar_waitlist'])) {
    $hariPilihan = $_POST['preferred_day'] ?? '';
    $jamPilihan = $_POST['preferred_start_time'] ?? '';
    $modePilihan = $_POST['preferred_mode'] ?? '';
    $adaWaitlist = $db->sql("SELECT id FROM waitlists WHERE student_id = $idSiswa AND status IN ('waiting', 'offered') LIMIT 1");
    if (!in_array($hariPilihan, ['Monday','Tuesday','Wednesday','Thursday','Friday'], true) || !in_array($jamPilihan, ['16:00:00','17:30:00','19:00:00','20:30:00'], true) || !in_array($modePilihan, ['offline','online','flexible'], true)) {
        $pesan = 'Pilihan waitlist tidak valid.';
    } elseif (!empty($jadwalAktif) || !empty($adaWaitlist)) {
        $pesan = 'Kamu sudah memiliki jadwal yang diproses atau permintaan waitlist aktif.';
    } else {
        $db->insert('waitlists', ['student_id' => $idSiswa, 'preferred_day' => $hariPilihan, 'preferred_start_time' => $jamPilihan, 'preferred_mode' => $modePilihan, 'status' => 'waiting']);
        header('Location: pilih_jadwal.php?pesan=waitlist'); exit;
    }
}

// Menerima atau melewatkan slot yang ditawarkan admin.
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['respon_waitlist'])) {
    $waitlistId = (int) ($_POST['waitlist_id'] ?? 0);
    $respon = $_POST['respon_waitlist'];
    $tawaran = $db->get('waitlists', ['id' => $waitlistId, 'student_id' => $idSiswa, 'status' => 'offered']);
    if ($tawaran && !empty($tawaran['response_deadline']) && strtotime($tawaran['response_deadline']) >= time() && $respon == 'accept' && !empty($tawaran['offered_day']) && !empty($tawaran['offered_start_time']) && !empty($tawaran['offered_mode'])) {
        $slotAda = $db->sql("SELECT id FROM schedules WHERE day = '{$tawaran['offered_day']}' AND start_time = '{$tawaran['offered_start_time']}' AND status IN ('pending','awaiting_payment','active') AND (end_date IS NULL OR end_date >= CURDATE()) LIMIT 1");
        if (empty($slotAda)) {
            $tanggalMulai = new DateTime('today');
            while ($tanggalMulai->format('l') != $tawaran['offered_day'] || ($tanggalMulai->format('Y-m-d') == date('Y-m-d') && date('H:i:s') >= $tawaran['offered_start_time'])) { $tanggalMulai->modify('+1 day'); }
            $hasilJadwal = $db->insert('schedules', ['student_id' => $idSiswa, 'day' => $tawaran['offered_day'], 'start_time' => $tawaran['offered_start_time'], 'end_time' => date('H:i:s', strtotime($tawaran['offered_start_time'] . ' +60 minutes')), 'learning_mode' => $tawaran['offered_mode'], 'start_date' => $tanggalMulai->format('Y-m-d'), 'status' => 'pending']);
            if ($hasilJadwal) { $db->save('waitlists', ['status' => 'accepted'], ['id' => $waitlistId]); }
            else { $pesan = 'Jadwal gagal dibuat. Silakan hubungi pengajar.'; }
        } else { $pesan = 'Slot yang ditawarkan sudah terisi. Hubungi pengajar.'; }
    } elseif ($tawaran && $respon == 'skip') {
        $db->save('waitlists', ['status' => 'skipped'], ['id' => $waitlistId]);
    } else {
        $pesan = 'Penawaran tidak valid atau sudah melewati batas respons.';
    }
    if ($pesan == '') { header('Location: pilih_jadwal.php?pesan=waitlist_respon'); exit; }
}

// Memproses pilihan jadwal reguler.
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_POST['daftar_waitlist']) && !isset($_POST['respon_waitlist'])) {
    $hari = $_POST['day'] ?? '';
    $jam = $_POST['start_time'] ?? '';
    $mode = $_POST['learning_mode'] ?? '';

    $hariTersedia = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
    $jamTersedia = ['16:00:00', '17:30:00', '19:00:00', '20:30:00'];

    if (!in_array($hari, $hariTersedia) || !in_array($jam, $jamTersedia) || !in_array($mode, ['offline', 'online'])) {
        $pesan = 'Pilihan jadwal tidak valid.';
    } else {
        // Memeriksa apakah siswa sudah memiliki jadwal aktif atau menunggu
        $jadwalSiswa = $db->sql("
            SELECT * FROM schedules
            WHERE student_id = $idSiswa
            AND status IN ('pending', 'awaiting_payment', 'active')
            AND (end_date IS NULL OR end_date >= CURDATE())
        ");

        if (!empty($jadwalSiswa) || $adaWaitlistAktif) {
            $pesan = 'Kamu masih memiliki jadwal aktif atau sedang diproses.';
        } else {
            // Memeriksa apakah slot sudah digunakan siswa lain
            $cekSlot = $db->sql("
                SELECT id FROM schedules
                WHERE day = '$hari'
                AND start_time = '$jam'
                AND status IN ('pending', 'awaiting_payment', 'active')
                AND (end_date IS NULL OR end_date >= CURDATE())
                LIMIT 1
            ");

            if (!empty($cekSlot)) {
                $pesan = 'Jadwal tersebut sudah terisi. Silakan pilih waktu lain.';
            } else {
                $jamSelesai = date('H:i:s', strtotime($jam . ' +60 minutes'));
                $tanggalMulai = new DateTime('today');
                while ($tanggalMulai->format('l') != $hari || ($tanggalMulai->format('Y-m-d') == date('Y-m-d') && date('H:i:s') >= $jam)) {
                    $tanggalMulai->modify('+1 day');
                }

                $hasil = $db->insert('schedules', [
                    'student_id' => $idSiswa,
                    'day' => $hari,
                    'start_time' => $jam,
                    'end_time' => $jamSelesai,
                    'learning_mode' => $mode,
                    'start_date' => $tanggalMulai->format('Y-m-d'),
                    'status' => 'pending'
                ]);

                if ($hasil) {
                    header("Location: index.php?pesan=jadwal");
                    exit;
                }

                $pesan = 'Pilihan jadwal gagal disimpan.';
            }
        }
    }
}

// Mengambil slot yang sudah terisi
$slotTerisi = $db->sql("
    SELECT day, start_time
    FROM schedules
    WHERE status IN ('pending', 'awaiting_payment', 'active')
    AND (end_date IS NULL OR end_date >= CURDATE())
    ORDER BY day, start_time
");

$hariIndonesia = [
    'Monday' => 'Senin',
    'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis',
    'Friday' => 'Jumat'
];

$jamTersedia = [
    '16:00:00' => '16.00 - 17.00',
    '17:30:00' => '17.30 - 18.30',
    '19:00:00' => '19.00 - 20.00',
    '20:30:00' => '20.30 - 21.30'
];

// Fungsi keamanan output
function h($data) {
    return htmlspecialchars($data ?? '-', ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Jadwal | Ruang Nada</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-success"><div class="container"><a href="index.php" class="navbar-brand fw-bold">Ruang Nada</a><a href="../logout.php" class="btn btn-outline-light btn-sm">Logout</a></div></nav>

<div class="container py-4">
    <div class="mb-4">
        <a href="index.php" class="btn btn-outline-secondary btn-sm mb-3">&larr; Kembali</a>
        <h3 class="fw-bold">Pilih Jadwal Les</h3>
        <p class="text-muted mb-0">Pilih satu jadwal mingguan. Jadwal akan diperiksa dan dikonfirmasi oleh pengajar.</p>
    </div>

    <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'waitlist'): ?><div class="alert alert-success">Permintaan waitlist berhasil dikirim.</div><?php endif; ?>
    <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'waitlist_respon'): ?><div class="alert alert-success">Respons waitlist berhasil disimpan.</div><?php endif; ?>
    <?php if ($pesan != ''): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <?php if (!empty($jadwalAktif) || $adaWaitlistAktif): ?>
        <div class="alert alert-info">
            Kamu masih memiliki jadwal yang sedang diproses atau aktif. Hubungi pengajar jika ingin mengajukan perubahan jadwal.
        </div>
    <?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Hari</label>
                    <select name="day" class="form-select" required>
                        <option value="">Pilih hari</option>
                        <?php foreach ($hariIndonesia as $kode => $nama): ?>
                            <option value="<?= $kode; ?>"><?= $nama; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Waktu</label>
                    <select name="start_time" class="form-select" required>
                        <option value="">Pilih waktu</option>
                        <?php foreach ($jamTersedia as $kode => $nama): ?>
                            <option value="<?= $kode; ?>"><?= $nama; ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted">Slot yang sudah digunakan akan ditolak saat dikirim.</small>
                </div>

                <div class="mb-4">
                    <label class="form-label">Metode Pembelajaran</label>
                    <select name="learning_mode" class="form-select" required>
                        <option value="">Pilih metode</option>
                        <option value="offline">Offline</option>
                        <option value="online">Online</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-success">Kirim Pilihan Jadwal</button>
                <a href="index.php" class="btn btn-secondary">Batal</a>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <?php if (empty($jadwalAktif)): ?>
    <div class="card border-0 shadow-sm mt-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">Daftar Tunggu (Waitlist)</h5>
            <p class="text-muted">Jika belum menemukan slot yang sesuai, kamu dapat mengajukan satu pilihan waitlist.</p>
            <?php $tawaranAktif = null; foreach ($waitlistSaya as $w) { if ($w['status'] == 'offered') { $tawaranAktif = $w; break; } } ?>
            <?php if ($tawaranAktif): ?>
                <div class="alert alert-info">Pengajar menawarkan <?= h($hariIndonesia[$tawaranAktif['offered_day']] ?? $tawaranAktif['offered_day']); ?> pukul <?= h(substr($tawaranAktif['offered_start_time'],0,5)); ?> (<?= h($tawaranAktif['offered_mode']); ?>). Batas respons: <?= h($tawaranAktif['response_deadline']); ?>.
                    <form method="POST" class="d-flex gap-2 mt-2"><input type="hidden" name="waitlist_id" value="<?= (int)$tawaranAktif['id']; ?>"><button name="respon_waitlist" value="accept" class="btn btn-success btn-sm">Terima</button><button name="respon_waitlist" value="skip" class="btn btn-outline-secondary btn-sm">Lewati</button></form>
                </div>
            <?php elseif (!$adaWaitlistAktif): ?>
                <form method="POST" class="row g-3">
                    <div class="col-md-4"><label class="form-label">Hari Pilihan</label><select name="preferred_day" class="form-select" required><?php foreach ($hariIndonesia as $kode=>$nama): ?><option value="<?= $kode; ?>"><?= $nama; ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-4"><label class="form-label">Waktu Pilihan</label><select name="preferred_start_time" class="form-select" required><?php foreach ($jamTersedia as $kode=>$nama): ?><option value="<?= $kode; ?>"><?= $nama; ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-4"><label class="form-label">Mode</label><select name="preferred_mode" class="form-select" required><option value="flexible">Fleksibel</option><option value="offline">Offline</option><option value="online">Online</option></select></div>
                    <div class="col-12"><button type="submit" name="daftar_waitlist" value="1" class="btn btn-outline-success">Kirim Permintaan Waitlist</button></div>
                </form>
            <?php else: ?>
                <p class="mb-0">Permintaan waitlist kamu sedang menunggu pengajar.</p>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mt-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">Slot yang Sudah Terisi</h5>
            <?php if (empty($slotTerisi)): ?>
                <p class="text-muted mb-0">Belum ada slot yang terisi.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light"><tr><th>Hari</th><th>Waktu</th></tr></thead>
                        <tbody>
                            <?php foreach ($slotTerisi as $slot): ?>
                                <tr>
                                    <td><?= $hariIndonesia[$slot['day']] ?? h($slot['day']); ?></td>
                                    <td><?= h(substr($slot['start_time'], 0, 5)); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card border-0 shadow-sm mt-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">Ketentuan Jadwal</h5>
            <ul class="mb-0">
                <li>Jadwal berlangsung satu kali setiap minggu.</li>
                <li>Durasi les 60 menit dengan jeda antarjadwal.</li>
                <li>Jam tersedia mulai pukul 16.00 sampai 21.30.</li>
                <li>Jadwal belum aktif sebelum dikonfirmasi pengajar dan pembayaran diverifikasi.</li>
            </ul>
        </div>
    </div>
</div>
<script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
