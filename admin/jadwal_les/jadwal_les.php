
<?php
session_start();

// Memeriksa login admin
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit;
}

require_once '../../config.php';
$db = new Database();

// Memperbarui tagihan yang melewati batas pembayaran
$db->execute("UPDATE invoices SET status = 'expired' WHERE status = 'unpaid' AND due_date < NOW() AND NOT EXISTS (SELECT 1 FROM payments WHERE payments.invoice_id = invoices.id AND payments.status = 'pending')");

// Melepaskan jadwal jika tagihan terakhir siswa sudah kedaluwarsa
$db->execute("
    UPDATE schedules
    JOIN (
        SELECT student_id, MAX(id) AS invoice_id
        FROM invoices
        GROUP BY student_id
    ) AS tagihan_terakhir ON schedules.student_id = tagihan_terakhir.student_id
    JOIN invoices ON invoices.id = tagihan_terakhir.invoice_id
    SET schedules.status = 'cancelled'
    WHERE schedules.status = 'awaiting_payment'
    AND invoices.status = 'expired'
");

// Mengambil data jadwal dan siswa
$jadwal = $db->sql("
    SELECT
        schedules.*,
        users.name,
        users.email
    FROM schedules
    JOIN students ON schedules.student_id = students.id
    JOIN users ON students.user_id = users.id
    ORDER BY schedules.id DESC
");

// Menyiapkan data untuk tampilan kalender mingguan
$hariKalender = [
    'Monday' => 'Senin',
    'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis',
    'Friday' => 'Jumat'
];

$jamKalender = [
    '16:00:00' => '16.00 - 17.00',
    '17:30:00' => '17.30 - 18.30',
    '19:00:00' => '19.00 - 20.00',
    '20:30:00' => '20.30 - 21.30'
];

$kalender = [];
foreach ($jadwal as $j) {
    if ($j['status'] != 'cancelled' && (empty($j['end_date']) || $j['end_date'] >= date('Y-m-d'))) {
        $kalender[$j['day']][$j['start_time']] = $j;
    }
}

// Menghitung jumlah jadwal
$totalJadwal = count($jadwal);

$jadwalAktif = 0;
$jadwalMenunggu = 0;
$jadwalDibatalkan = 0;

foreach ($jadwal as $j) {
    if ($j['status'] == 'active') {
        $jadwalAktif++;
    } elseif (
        $j['status'] == 'pending' ||
        $j['status'] == 'awaiting_payment'
    ) {
        $jadwalMenunggu++;
    } elseif ($j['status'] == 'cancelled') {
        $jadwalDibatalkan++;
    }
}

// Fungsi keamanan output
function h($data) {
    return htmlspecialchars($data ?? '-', ENT_QUOTES, 'UTF-8');
}

// Judul halaman
$judulHalaman = 'Jadwal Les';
require_once '../include/header.php';
?>

<div class="container-fluid">
    <div class="row">

        <?php require_once '../include/sidebar.php'; ?>

        <div class="col-md-9 col-lg-10 p-4 p-md-5">

            <!-- Judul halaman -->
            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h3 class="fw-bold">Jadwal Les</h3>
                        <p class="text-muted mb-0">Kelola jadwal les siswa Ruang Nada.</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="permintaan.php" class="btn btn-outline-primary">Permintaan</a>
                        <a href="waitlist.php" class="btn btn-outline-success">Waitlist</a>
                    </div>
                </div>
            </div>

            <!-- Ringkasan -->
            <div class="row mb-4">

                <div class="col-md-3 mb-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <p class="text-muted mb-1">Total Jadwal</p>
                            <h3 class="fw-bold mb-0">
                                <?= $totalJadwal; ?>
                            </h3>
                        </div>
                    </div>
                </div>

                <div class="col-md-3 mb-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <p class="text-muted mb-1">Jadwal Aktif</p>
                            <h3 class="fw-bold text-success mb-0">
                                <?= $jadwalAktif; ?>
                            </h3>
                        </div>
                    </div>
                </div>

                <div class="col-md-3 mb-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <p class="text-muted mb-1">Menunggu</p>
                            <h3 class="fw-bold text-warning mb-0">
                                <?= $jadwalMenunggu; ?>
                            </h3>
                        </div>
                    </div>
                </div>

                <div class="col-md-3 mb-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <p class="text-muted mb-1">Dibatalkan</p>
                            <h3 class="fw-bold text-secondary mb-0">
                                <?= $jadwalDibatalkan; ?>
                            </h3>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Kalender Jadwal Mingguan -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Kalender Jadwal Mingguan</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle text-center">
                            <thead class="table-light">
                                <tr>
                                    <th>Waktu</th>
                                    <?php foreach ($hariKalender as $namaHari): ?>
                                        <th><?= $namaHari; ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($jamKalender as $jamMulai => $labelJam): ?>
                                    <tr>
                                        <th class="table-light text-nowrap"><?= $labelJam; ?></th>
                                        <?php foreach ($hariKalender as $kodeHari => $namaHari): ?>
                                            <td>
                                                <?php if (isset($kalender[$kodeHari][$jamMulai])): ?>
                                                    <?php $isi = $kalender[$kodeHari][$jamMulai]; ?>
                                                    <a href="detail_jadwal.php?id=<?= (int) $isi['id']; ?>" class="text-decoration-none">
                                                        <span class="badge <?= $isi['status'] == 'active' ? 'bg-success' : 'bg-warning text-dark'; ?>">
                                                            <?= h($isi['name']); ?>
                                                        </span>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted small">Kosong</span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Tabel Jadwal -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">Daftar Jadwal Les</h5>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">

                            <thead class="table-light">
                                <tr>
                                    <th>No.</th>
                                    <th>Nama Siswa</th>
                                    <th>Hari</th>
                                    <th>Jam</th>
                                    <th>Mode Les</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (empty($jadwal)): ?>

                                    <tr>
                                        <td colspan="7"
                                            class="text-center text-muted py-4">
                                            Belum ada jadwal les.
                                        </td>
                                    </tr>

                                <?php else: ?>

                                    <?php $no = 1; ?>

                                    <?php foreach ($jadwal as $j): ?>

                                        <tr>
                                            <td><?= $no++; ?></td>

                                            <td><?= h($j['name']); ?></td>

                                            <td><?= h($j['day']); ?></td>

                                            <td>
                                                <?= h(substr($j['start_time'], 0, 5)); ?>
                                                -
                                                <?= h(substr($j['end_time'], 0, 5)); ?>
                                            </td>

                                            <td>
                                                <?= h(ucfirst($j['learning_mode'])); ?>
                                            </td>

                                            <td>
                                                <?php if ($j['status'] == 'active'): ?>

                                                    <span class="badge bg-success">
                                                        Aktif
                                                    </span>

                                                <?php elseif (
                                                    $j['status'] == 'pending' ||
                                                    $j['status'] == 'awaiting_payment'
                                                ): ?>

                                                    <span class="badge bg-warning text-dark">
                                                        Menunggu
                                                    </span>

                                                <?php else: ?>

                                                    <span class="badge bg-secondary">
                                                        Dibatalkan
                                                    </span>

                                                <?php endif; ?>
                                            </td>

                                            <td>
                                                <a href="detail_jadwal.php?id=<?= (int) $j['id']; ?>"
                                                   class="btn btn-sm btn-outline-primary">
                                                    Detail
                                                </a>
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
