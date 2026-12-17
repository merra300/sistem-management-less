<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit;
}

require_once '../../config.php';
$db = new Database();

$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
    $tanggal = date('Y-m-d');
}
$hari = date('l', strtotime($tanggal));

// Membuat catatan pertemuan reguler untuk jadwal aktif pada tanggal yang dipilih.
$jadwalHariIni = $db->sql("SELECT * FROM schedules WHERE status = 'active' AND day = '$hari' AND start_date <= '$tanggal' AND (end_date IS NULL OR end_date >= '$tanggal')");
foreach ($jadwalHariIni as $jadwal) {
    $sudahAda = $db->get('attendances', [
        'schedule_id' => $jadwal['id'],
        'meeting_date' => $tanggal
    ]);

    // Menentukan urutan pertemuan dalam bulan ini agar pertemuan kelima tidak dibuat.
    $awalBulan = new DateTime(date('Y-m-01', strtotime($tanggal)));
    $tanggalMulaiJadwal = new DateTime($jadwal['start_date']);
    if ($tanggalMulaiJadwal > $awalBulan) {
        $awalBulan = $tanggalMulaiJadwal;
    }
    $tanggalDipilih = new DateTime($tanggal);
    $urutanPertemuan = 0;
    $tanggalHitung = clone $awalBulan;

    while ($tanggalHitung <= $tanggalDipilih) {
        if ($tanggalHitung->format('l') == $jadwal['day']) {
            $urutanPertemuan++;
        }
        $tanggalHitung->modify('+1 day');
    }

    if (!$sudahAda && $urutanPertemuan <= 4) {
        $db->insert('attendances', [
            'schedule_id' => $jadwal['id'],
            'session_type' => 'regular',
            'meeting_date' => $tanggal,
            'meeting_start_time' => $jadwal['start_time'],
            'meeting_end_time' => $jadwal['end_time'],
            'learning_mode' => $jadwal['learning_mode'],
            'status' => 'scheduled'
        ]);
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $idAbsensi = (int) ($_POST['attendance_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $catatan = trim($_POST['notes'] ?? '');
    $statusValid = ['scheduled', 'present', 'absent', 'excused', 'teacher_cancelled', 'rescheduled'];

    if ($idAbsensi > 0 && in_array($status, $statusValid, true)) {
        $db->save('attendances', ['status' => $status, 'notes' => $catatan], [
            'id' => $idAbsensi,
            'meeting_date' => $tanggal
        ]);
    }

    header("Location: absensi.php?tanggal=$tanggal");
    exit;
}

$absensi = $db->sql("SELECT attendances.*, users.name, students.phone FROM attendances JOIN schedules ON attendances.schedule_id = schedules.id JOIN students ON schedules.student_id = students.id JOIN users ON students.user_id = users.id WHERE attendances.meeting_date = '$tanggal' ORDER BY attendances.meeting_start_time");

function h($data) {
    return htmlspecialchars($data ?? '-', ENT_QUOTES, 'UTF-8');
}

$judulHalaman = 'Absensi';
require_once '../include/header.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php require_once '../include/sidebar.php'; ?>
        <div class="col-md-9 col-lg-10 p-4 p-md-5">
            <div class="mb-4">
                <h3 class="fw-bold">Absensi</h3>
                <p class="text-muted mb-0">Catat kehadiran siswa berdasarkan jadwal les.</p>
            </div>
            <form method="GET" class="row g-2 mb-4">
                <div class="col-auto"><input type="date" name="tanggal" class="form-control" value="<?= h($tanggal); ?>" required></div>
                <div class="col-auto"><button class="btn btn-success">Tampilkan</button></div>
            </form>
            <div class="card border-0 shadow-sm"><div class="card-body p-4">
                <div class="table-responsive"><table class="table table-hover align-middle">
                    <thead class="table-light"><tr><th>Waktu</th><th>Nama Siswa</th><th>Mode</th><th>Status Kehadiran</th><th>Catatan</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php if (empty($absensi)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada jadwal pada tanggal ini.</td></tr>
                    <?php else: foreach ($absensi as $a): ?>
                        <tr>
                            <td><?= h(substr($a['meeting_start_time'], 0, 5)); ?>–<?= h(substr($a['meeting_end_time'], 0, 5)); ?></td>
                            <td><?= h($a['name']); ?><br><small class="text-muted"><?= h($a['phone']); ?></small></td>
                            <td><?= h(ucfirst($a['learning_mode'])); ?></td>
                            <td><select name="status" form="formAbsensi<?= (int)$a['id']; ?>" class="form-select form-select-sm">
                                <?php foreach (['scheduled'=>'Terjadwal','present'=>'Hadir','absent'=>'Tidak hadir','excused'=>'Izin','teacher_cancelled'=>'Pengajar berhalangan','rescheduled'=>'Dijadwalkan ulang'] as $key=>$label): ?>
                                    <option value="<?= $key; ?>" <?= $a['status']==$key?'selected':''; ?>><?= $label; ?></option>
                                <?php endforeach; ?>
                            </select></td>
                            <td><input type="text" name="notes" form="formAbsensi<?= (int)$a['id']; ?>" class="form-control form-control-sm" value="<?= h($a['notes']); ?>"></td>
                            <td>
                                <form method="POST" id="formAbsensi<?= (int)$a['id']; ?>">
                                    <input type="hidden" name="attendance_id" value="<?= (int)$a['id']; ?>">
                                    <button class="btn btn-sm btn-success">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table></div>
            </div></div>
        </div>
    </div>
</div>
<?php require_once '../include/footer.php'; ?>
