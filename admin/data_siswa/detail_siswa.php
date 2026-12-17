<?php
session_start();

// Memeriksa login admin
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit;
}

require_once '../../config.php';
$db = new Database();

// Mengambil ID siswa
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Mengambil data siswa dan akun
$data = $db->sql("
    SELECT
        students.*,
        users.name,
        users.email,
        users.status AS account_status,
        users.must_change_password
    FROM students
    JOIN users ON students.user_id = users.id
    WHERE students.id = $id
    LIMIT 1
");

if (empty($data)) {
    header("Location: data_siswa.php");
    exit;
}

$siswa = $data[0];

// Mengambil jadwal siswa
$jadwal = $db->sql("
    SELECT *
    FROM schedules
    WHERE student_id = $id
    ORDER BY id DESC
");

// Mengambil tagihan siswa
$tagihan = $db->sql("
    SELECT *
    FROM invoices
    WHERE student_id = $id
    ORDER BY billing_month DESC
");

// Fungsi keamanan output
function h($data) {
    return htmlspecialchars($data ?? '-', ENT_QUOTES, 'UTF-8');
}

$judulHalaman = 'Detail Siswa';
require_once '../include/header.php';
?>

<div class="container-fluid">
    <div class="row">

        <?php require_once '../include/sidebar.php'; ?>

        <div class="col-md-9 col-lg-10 p-4 p-md-5">

            <div class="mb-4">
                <a href="data_siswa.php" class="btn btn-outline-secondary btn-sm mb-3">
                    &larr; Kembali
                </a>
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h3 class="fw-bold mb-0">Detail Siswa</h3>
                    <a href="edit_siswa.php?id=<?= $id; ?>" class="btn btn-warning btn-sm">Edit Data</a>
                </div>
                <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'edit'): ?><div class="alert alert-success mt-3">Data siswa berhasil diperbarui.</div><?php endif; ?>
                <p class="text-muted mb-0">Informasi akun dan aktivitas siswa Ruang Nada.</p>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Informasi Siswa</h5>
                    <div class="table-responsive">
                        <table class="table table-borderless align-middle mb-0">
                            <tr><th width="180">Nama</th><td><?= h($siswa['name']); ?></td></tr>
                            <tr><th>Email</th><td><?= h($siswa['email']); ?></td></tr>
                            <tr><th>Nomor HP</th><td><?= h($siswa['phone']); ?></td></tr>
                            <tr><th>Tanggal Lahir</th><td><?= h($siswa['birth_date']); ?></td></tr>
                            <tr><th>Alamat</th><td><?= nl2br(h($siswa['address'])); ?></td></tr>
                            <tr><th>Pendidikan</th><td><?= h($siswa['education']); ?></td></tr>
                            <tr>
                                <th>Status Akun</th>
                                <td>
                                    <?php if ($siswa['account_status'] == 'active'): ?>
                                        <span class="badge bg-success">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Tidak Aktif</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Password</th>
                                <td>
                                    <?= $siswa['must_change_password'] ? 'Menunggu penggantian password awal' : 'Sudah diperbarui'; ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Riwayat Jadwal</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr><th>No.</th><th>Hari</th><th>Jam</th><th>Mode</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($jadwal)): ?>
                                    <tr><td colspan="5" class="text-center text-muted py-3">Belum ada jadwal.</td></tr>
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

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Riwayat Tagihan</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr><th>No.</th><th>Nomor Tagihan</th><th>Bulan</th><th>Jumlah</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($tagihan)): ?>
                                    <tr><td colspan="5" class="text-center text-muted py-3">Belum ada tagihan.</td></tr>
                                <?php else: ?>
                                    <?php $no = 1; ?>
                                    <?php foreach ($tagihan as $t): ?>
                                        <tr>
                                            <td><?= $no++; ?></td>
                                            <td><?= h($t['invoice_number']); ?></td>
                                            <td><?= date('m-Y', strtotime($t['billing_month'])); ?></td>
                                            <td>Rp <?= number_format($t['total_amount'], 0, ',', '.'); ?></td>
                                            <td><?= h(ucfirst($t['status'])); ?></td>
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
