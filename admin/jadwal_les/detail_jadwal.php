<?php
session_start();

// Memeriksa login admin
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit;
}

require_once '../../config.php';
$db = new Database();

// Mengambil ID jadwal
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Memproses persetujuan atau penolakan permintaan perubahan jadwal.
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['proses_permintaan'])) {
    $requestId = (int) ($_POST['request_id'] ?? 0);
    $aksiRequest = $_POST['aksi_request'] ?? '';
    $catatanAdmin = trim($_POST['admin_notes'] ?? '');
    $requestData = $db->get('reschedule_requests', ['id' => $requestId, 'schedule_id' => $id, 'status' => 'pending']);
    $jadwalAsal = $db->get('schedules', ['id' => $id]);

    if ($requestData && $jadwalAsal && $aksiRequest == 'tolak') {
        $db->save('reschedule_requests', ['status' => 'rejected', 'admin_notes' => $catatanAdmin], ['id' => $requestId]);
        header("Location: detail_jadwal.php?id=$id&pesan=permintaan_ditolak");
        exit;
    }

    if ($requestData && $jadwalAsal && $aksiRequest == 'setujui') {
        if ($requestData['request_type'] == 'weekly_change') {
            $hariBaru = $requestData['requested_day'];
            $jamBaru = $requestData['requested_start_time'];
            $modeBaru = $requestData['requested_mode'];
            $slotTerpakai = $db->sql("SELECT id FROM schedules WHERE day = '$hariBaru' AND start_time = '$jamBaru' AND status IN ('pending','awaiting_payment','active') AND (end_date IS NULL OR end_date >= CURDATE()) AND id <> $id LIMIT 1");

            if (!empty($slotTerpakai)) {
                header("Location: detail_jadwal.php?id=$id&pesan=slot");
                exit;
            }

            $tanggalMulaiBaru = new DateTime('today');
            while ($tanggalMulaiBaru->format('l') != $hariBaru || ($tanggalMulaiBaru->format('Y-m-d') == date('Y-m-d') && date('H:i:s') >= $jamBaru)) {
                $tanggalMulaiBaru->modify('+1 day');
            }
            $tanggalMulaiBaruStr = $tanggalMulaiBaru->format('Y-m-d');
            $tanggalAkhirLama = (clone $tanggalMulaiBaru)->modify('-1 day')->format('Y-m-d');
            $hasilJadwalBaru = $db->insert('schedules', [
                'student_id' => $jadwalAsal['student_id'],
                'day' => $hariBaru,
                'start_time' => $jamBaru,
                'end_time' => date('H:i:s', strtotime($jamBaru . ' +60 minutes')),
                'learning_mode' => $modeBaru,
                'start_date' => $tanggalMulaiBaruStr,
                'status' => 'active'
            ]);

            if ($hasilJadwalBaru) {
                $idJadwalBaru = (int) ($db->sql('SELECT LAST_INSERT_ID() AS id')[0]['id'] ?? 0);
                $db->save('schedules', ['end_date' => $tanggalAkhirLama], ['id' => $id]);
                $db->save('reschedule_requests', ['status' => 'approved', 'admin_notes' => $catatanAdmin, 'resulting_schedule_id' => $idJadwalBaru], ['id' => $requestId]);
                header("Location: detail_jadwal.php?id=$id&pesan=permintaan_disetujui");
                exit;
            }
        } elseif ($requestData['request_type'] == 'makeup') {
            $tanggalPengganti = $requestData['requested_date'];
            $jamPengganti = $requestData['requested_start_time'];
            $hariPengganti = date('l', strtotime($tanggalPengganti));
            $cekAbsensi = $db->sql("SELECT id FROM attendances WHERE meeting_date = '$tanggalPengganti' AND meeting_start_time = '$jamPengganti' AND status NOT IN ('teacher_cancelled','rescheduled') LIMIT 1");
            $cekJadwalRutin = $db->sql("SELECT id FROM schedules WHERE day = '$hariPengganti' AND start_time = '$jamPengganti' AND status = 'active' AND start_date <= '$tanggalPengganti' AND (end_date IS NULL OR end_date >= '$tanggalPengganti') LIMIT 1");

            if (!empty($cekAbsensi) || !empty($cekJadwalRutin)) {
                header("Location: detail_jadwal.php?id=$id&pesan=slot");
                exit;
            }

            $hasilMakeup = $db->insert('attendances', [
                'schedule_id' => $id,
                'reschedule_request_id' => $requestId,
                'replaces_attendance_id' => $requestData['attendance_id'],
                'session_type' => 'makeup',
                'meeting_date' => $tanggalPengganti,
                'meeting_start_time' => $jamPengganti,
                'meeting_end_time' => date('H:i:s', strtotime($jamPengganti . ' +60 minutes')),
                'learning_mode' => $requestData['requested_mode'],
                'status' => 'scheduled'
            ]);

            if ($hasilMakeup) {
                $db->save('attendances', ['status' => 'rescheduled'], ['id' => $requestData['attendance_id']]);
                $db->save('reschedule_requests', ['status' => 'approved', 'admin_notes' => $catatanAdmin], ['id' => $requestId]);
                header("Location: detail_jadwal.php?id=$id&pesan=permintaan_disetujui");
                exit;
            }
        }
    }

    header("Location: detail_jadwal.php?id=$id&pesan=gagal");
    exit;
}

// Memproses konfirmasi jadwal oleh admin
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['konfirmasi'])) {
    $jadwalKonfirmasi = $db->get('schedules', ['id' => $id, 'status' => 'pending']);

    if (!$jadwalKonfirmasi) {
        header("Location: detail_jadwal.php?id=$id&pesan=gagal");
        exit;
    }

    // Memeriksa kembali ketersediaan slot
    $hari = $jadwalKonfirmasi['day'];
    $jam = $jadwalKonfirmasi['start_time'];
    $slotDipakai = $db->sql("
        SELECT id FROM schedules
        WHERE day = '$hari'
        AND start_time = '$jam'
        AND status IN ('pending', 'awaiting_payment', 'active')
        AND (end_date IS NULL OR end_date >= CURDATE())
        AND id != $id
        LIMIT 1
    ");

    if (!empty($slotDipakai)) {
        header("Location: detail_jadwal.php?id=$id&pesan=slot");
        exit;
    }

    // Menentukan jumlah pertemuan tersisa pada bulan berjalan
    $tanggalMulai = new DateTime($jadwalKonfirmasi['start_date']);
    $hariIni = new DateTime(date('Y-m-d'));
    $tanggalAkhir = new DateTime(date('Y-m-t'));

    if ($tanggalMulai < $hariIni) {
        $tanggalMulai = clone $hariIni;
    }

    if ($tanggalMulai->format('Y-m-d') == date('Y-m-d') && $tanggalMulai->format('l') == $hari && date('H:i:s') >= $jam) {
        $tanggalMulai->modify('+1 day');
    }

    while ($tanggalMulai->format('l') != $hari) {
        $tanggalMulai->modify('+1 day');
    }

    $jumlahPertemuan = 0;

    if ($tanggalMulai <= $tanggalAkhir) {
        $periode = new DatePeriod($tanggalMulai, new DateInterval('P1D'), (clone $tanggalAkhir)->modify('+1 day'));

        foreach ($periode as $tanggal) {
            if ($tanggal->format('l') == $hari) {
                $jumlahPertemuan++;
            }
        }
    }

    $hargaAktif = $db->sql("SELECT total_sessions, price_per_session FROM lesson_pricing WHERE is_active = 1 ORDER BY id DESC LIMIT 1");
    if (empty($hargaAktif)) {
        header("Location: detail_jadwal.php?id=$id&pesan=harga");
        exit;
    }
    $jumlahPaket = (int) $hargaAktif[0]['total_sessions'];
    $hargaPerPertemuan = (int) $hargaAktif[0]['price_per_session'];

    $bulanTagihan = date('Y-m-01');

    // Jika tidak ada jadwal tersisa pada bulan ini, tagihkan bulan berikutnya
    if ($jumlahPertemuan == 0) {
        $bulanTagihan = date('Y-m-01', strtotime('first day of next month'));
        $jumlahPertemuan = $jumlahPaket;
    } else {
        $jumlahPertemuan = min($jumlahPertemuan, $jumlahPaket);
    }

    $invoiceData = $db->sql("SELECT * FROM invoices WHERE student_id = {$jadwalKonfirmasi['student_id']} AND billing_month = '$bulanTagihan' ORDER BY id DESC LIMIT 1");
    $invoiceAda = $invoiceData[0] ?? null;

    if (!$invoiceAda || in_array($invoiceAda['status'], ['expired', 'cancelled'], true)) {
        $nomorTagihan = 'RN-' . $jadwalKonfirmasi['student_id'] . '-' . date('Ym', strtotime($bulanTagihan)) . '-' . bin2hex(random_bytes(3));
        $hasilTagihan = $db->insert('invoices', [
            'student_id' => $jadwalKonfirmasi['student_id'],
            'invoice_number' => $nomorTagihan,
            'billing_month' => $bulanTagihan,
            'total_sessions' => $jumlahPertemuan,
            'price_per_session' => $hargaPerPertemuan,
            'total_amount' => $jumlahPertemuan * $hargaPerPertemuan,
            'status' => 'unpaid',
            'due_date' => date('Y-m-d H:i:s', strtotime('+24 hours'))
        ]);

        if (!$hasilTagihan) {
            header("Location: detail_jadwal.php?id=$id&pesan=gagal");
            exit;
        }
    }

    $statusJadwalBaru = ($invoiceAda && $invoiceAda['status'] == 'paid') ? 'active' : 'awaiting_payment';
    $hasilJadwal = $db->save('schedules', ['status' => $statusJadwalBaru], ['id' => $id]);

    if ($hasilJadwal) {
        $pesanBerhasil = $statusJadwalBaru == 'active' ? 'berhasil_lunas' : 'berhasil';
        header("Location: detail_jadwal.php?id=$id&pesan=$pesanBerhasil");
    } else {
        header("Location: detail_jadwal.php?id=$id&pesan=gagal");
    }
    exit;
}

// Mengambil detail jadwal dan siswa
$data = $db->sql("
    SELECT
        schedules.*,
        students.id AS student_id,
        users.name,
        users.email,
        students.phone
    FROM schedules
    JOIN students ON schedules.student_id = students.id
    JOIN users ON students.user_id = users.id
    WHERE schedules.id = $id
    LIMIT 1
");

if (empty($data)) {
    header("Location: jadwal_les.php");
    exit;
}

$j = $data[0];

// Mengambil riwayat pertemuan
$pertemuan = $db->sql("
    SELECT *
    FROM attendances
    WHERE schedule_id = $id
    ORDER BY meeting_date DESC, meeting_start_time DESC
");

// Mengambil permintaan perubahan jadwal
$perubahan = $db->sql("
    SELECT reschedule_requests.*, attendances.meeting_date AS original_meeting_date
    FROM reschedule_requests
    LEFT JOIN attendances ON reschedule_requests.attendance_id = attendances.id
    WHERE reschedule_requests.schedule_id = $id
    ORDER BY reschedule_requests.id DESC
");

function h($data) {
    return htmlspecialchars($data ?? '-', ENT_QUOTES, 'UTF-8');
}

$judulHalaman = 'Detail Jadwal';
require_once '../include/header.php';
?>

<div class="container-fluid">
    <div class="row">

        <?php require_once '../include/sidebar.php'; ?>

        <div class="col-md-9 col-lg-10 p-4 p-md-5">

            <div class="mb-4">
                <a href="jadwal_les.php" class="btn btn-outline-secondary btn-sm mb-3">&larr; Kembali</a>
                <h3 class="fw-bold">Detail Jadwal Les</h3>
                <p class="text-muted mb-0">Informasi jadwal dan riwayat pertemuan siswa.</p>
            </div>

            <?php if (isset($_GET['pesan'])): ?>
                <?php if ($_GET['pesan'] == 'berhasil'): ?>
                    <div class="alert alert-success">Jadwal berhasil dikonfirmasi. Tagihan pertama telah dibuat.</div>
                <?php elseif ($_GET['pesan'] == 'berhasil_lunas'): ?>
                    <div class="alert alert-success">Jadwal berhasil dikonfirmasi. Tagihan bulan ini sudah lunas.</div>
                <?php elseif ($_GET['pesan'] == 'permintaan_disetujui'): ?>
                    <div class="alert alert-success">Permintaan jadwal berhasil disetujui.</div>
                <?php elseif ($_GET['pesan'] == 'permintaan_ditolak'): ?>
                    <div class="alert alert-warning">Permintaan jadwal ditolak.</div>
                <?php elseif ($_GET['pesan'] == 'harga'): ?>
                    <div class="alert alert-danger">Belum ada paket harga aktif. Atur harga melalui menu Landing Page.</div>
                <?php elseif ($_GET['pesan'] == 'slot'): ?>
                    <div class="alert alert-warning">Slot jadwal sudah digunakan siswa lain. Jadwal ini belum dapat dikonfirmasi.</div>
                <?php else: ?>
                    <div class="alert alert-danger">Jadwal gagal diproses. Periksa kembali data dan tagihan.</div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($j['status'] == 'pending'): ?>
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-2">Konfirmasi Jadwal</h5>
                        <p class="text-muted">Setelah dikonfirmasi, sistem membuat tagihan pertama dengan batas pembayaran 24 jam.</p>
                        <form method="POST" onsubmit="return confirm('Konfirmasi jadwal dan buat tagihan pertama?');">
                            <button type="submit" name="konfirmasi" value="1" class="btn btn-success">Konfirmasi Jadwal</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Informasi Jadwal</h5>
                    <div class="table-responsive">
                        <table class="table table-borderless mb-0">
                            <tr><th width="180">Nama Siswa</th><td><?= h($j['name']); ?></td></tr>
                            <tr><th>Email</th><td><?= h($j['email']); ?></td></tr>
                            <tr><th>Nomor HP</th><td><?= h($j['phone']); ?></td></tr>
                            <tr><th>Hari</th><td><?= h($j['day']); ?></td></tr>
                            <tr><th>Waktu</th><td><?= h(substr($j['start_time'], 0, 5)); ?> - <?= h(substr($j['end_time'], 0, 5)); ?></td></tr>
                            <tr><th>Mode</th><td><?= h(ucfirst($j['learning_mode'])); ?></td></tr>
                            <tr><th>Link Pertemuan</th><td><?= $j['meeting_link'] ? '<a href="' . h($j['meeting_link']) . '" target="_blank" rel="noopener">Buka link</a>' : '-'; ?></td></tr>
                            <tr><th>Status</th><td><?= h(ucfirst(str_replace('_', ' ', $j['status']))); ?></td></tr>
                            <tr><th>Dibuat</th><td><?= h($j['created_at']); ?></td></tr>
                        </table>
                    </div>
                </div>
            </div>



            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Riwayat Pertemuan</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light"><tr><th>No.</th><th>Tanggal</th><th>Waktu</th><th>Jenis</th><th>Status</th><th>Catatan</th></tr></thead>
                            <tbody>
                                <?php if (empty($pertemuan)): ?>
                                    <tr><td colspan="6" class="text-center text-muted py-3">Belum ada riwayat pertemuan.</td></tr>
                                <?php else: ?>
                                    <?php $no = 1; ?>
                                    <?php foreach ($pertemuan as $p): ?>
                                        <tr>
                                            <td><?= $no++; ?></td>
                                            <td><?= date('d-m-Y', strtotime($p['meeting_date'])); ?></td>
                                            <td><?= h(substr($p['meeting_start_time'], 0, 5)); ?> - <?= h(substr($p['meeting_end_time'], 0, 5)); ?></td>
                                            <td><?= h(ucfirst($p['session_type'])); ?></td>
                                            <td><?= h(ucfirst(str_replace('_', ' ', $p['status']))); ?></td>
                                            <td><?= h($p['notes']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Permintaan Perubahan Jadwal</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light"><tr><th>No.</th><th>Jenis</th><th>Tanggal</th><th>Hari / Waktu</th><th>Status</th><th>Aksi</th></tr></thead>
                            <tbody>
                                <?php if (empty($perubahan)): ?>
                                    <tr><td colspan="6" class="text-center text-muted py-3">Belum ada permintaan perubahan jadwal.</td></tr>
                                <?php else: ?>
                                    <?php $no = 1; ?>
                                    <?php foreach ($perubahan as $p): ?>
                                        <tr>
                                            <td><?= $no++; ?></td>
                                            <td><?= h(ucfirst(str_replace('_', ' ', $p['request_type']))); ?></td>
                                            <td><?= h($p['requested_date']); ?></td>
                                            <td><?= h($p['requested_day']); ?> <?= $p['requested_start_time'] ? h(substr($p['requested_start_time'], 0, 5)) : ''; ?></td>
                                            <td><?= h(ucfirst($p['status'])); ?></td>
                                            <td>
                                                <?php if ($p['status'] == 'pending'): ?>
                                                    <form method="POST" class="d-flex flex-column gap-2">
                                                        <input type="hidden" name="request_id" value="<?= (int)$p['id']; ?>">
                                                        <input type="text" name="admin_notes" class="form-control form-control-sm" placeholder="Catatan (opsional)">
                                                        <button name="aksi_request" value="setujui" class="btn btn-sm btn-success" onclick="return confirm('Setujui permintaan ini?');">Setujui</button>
                                                        <button name="aksi_request" value="tolak" class="btn btn-sm btn-outline-danger" onclick="return confirm('Tolak permintaan ini?');">Tolak</button>
                                                        <input type="hidden" name="proses_permintaan" value="1">
                                                    </form>
                                                <?php else: ?>- <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once '../include/footer.php'; ?>
