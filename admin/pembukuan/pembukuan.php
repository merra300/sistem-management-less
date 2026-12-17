
<?php
session_start();

// Memeriksa login admin
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit;
}

require_once '../../config.php';
$db = new Database();

// Mengambil pemasukan dari pembayaran yang sudah diverifikasi
$pemasukan = $db->sql("
    SELECT
        payments.id,
        payments.payment_date AS tanggal,
        payments.amount AS jumlah,
        users.name AS nama_siswa,
        invoices.invoice_number
    FROM payments
    JOIN invoices ON payments.invoice_id = invoices.id
    JOIN students ON invoices.student_id = students.id
    JOIN users ON students.user_id = users.id
    WHERE payments.status = 'verified'
");

// Mengambil seluruh pengeluaran
$pengeluaran = $db->sql("
    SELECT *
    FROM expenses
");

// Menyiapkan riwayat transaksi
$transaksi = [];

$totalPemasukan = 0;
$totalPengeluaran = 0;

// Memasukkan data pemasukan
foreach ($pemasukan as $p) {
    $totalPemasukan += $p['jumlah'];

    $transaksi[] = [
        'tanggal' => $p['tanggal'],
        'keterangan' => 'Pembayaran ' . $p['nama_siswa'],
        'jenis' => 'Pemasukan',
        'jumlah' => $p['jumlah']
    ];
}

// Memasukkan data pengeluaran
foreach ($pengeluaran as $p) {
    $totalPengeluaran += $p['amount'];

    $transaksi[] = [
        'tanggal' => $p['expense_date'],
        'keterangan' => $p['category'] . ' - ' . $p['description'],
        'jenis' => 'Pengeluaran',
        'jumlah' => $p['amount']
    ];
}

// Mengurutkan transaksi berdasarkan tanggal terbaru
usort($transaksi, function ($a, $b) {
    return strtotime($b['tanggal']) - strtotime($a['tanggal']);
});

// Menghitung saldo
$saldo = $totalPemasukan - $totalPengeluaran;

// Fungsi keamanan output
function h($data) {
    return htmlspecialchars($data ?? '-', ENT_QUOTES, 'UTF-8');
}

$judulHalaman = 'Pembukuan';
require_once '../include/header.php';
?>

<div class="container-fluid">
    <div class="row">

        <?php require_once '../include/sidebar.php'; ?>

        <div class="col-md-9 col-lg-10 p-4 p-md-5">

            <!-- Judul -->
            <div class="mb-4">
                <h3 class="fw-bold">Pembukuan</h3>
                <p class="text-muted mb-0">
                    Pantau pemasukan dan pengeluaran Ruang Nada.
                </p>
            </div>

            <!-- Ringkasan Keuangan -->
            <div class="row mb-4">

                <div class="col-md-4 mb-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <p class="text-muted mb-1">Total Pemasukan</p>
                            <h4 class="fw-bold text-success">
                                Rp <?= number_format($totalPemasukan, 0, ',', '.'); ?>
                            </h4>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 mb-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <p class="text-muted mb-1">Total Pengeluaran</p>
                            <h4 class="fw-bold text-danger">
                                Rp <?= number_format($totalPengeluaran, 0, ',', '.'); ?>
                            </h4>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 mb-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <p class="text-muted mb-1">Saldo</p>
                            <h4 class="fw-bold">
                                Rp <?= number_format($saldo, 0, ',', '.'); ?>
                            </h4>
                        </div>
                    </div>
                </div>

            </div>

            <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'berhasil'): ?>
                <div class="alert alert-success">
                    Pengeluaran berhasil ditambahkan.
                </div>
            <?php endif; ?>

            <!-- Riwayat Transaksi -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h5 class="fw-bold mb-1">Riwayat Transaksi</h5>
                            <p class="text-muted small mb-0">
                                Daftar seluruh pemasukan dan pengeluaran.
                            </p>
                        </div>

                        <a href="tambah_pengeluaran.php"
                           class="btn btn-success btn-sm">
                            + Tambah Pengeluaran
                        </a>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">

                            <thead class="table-light">
                                <tr>
                                    <th>No.</th>
                                    <th>Tanggal</th>
                                    <th>Keterangan</th>
                                    <th>Jenis</th>
                                    <th>Jumlah</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (empty($transaksi)): ?>

                                    <tr>
                                        <td colspan="5"
                                            class="text-center text-muted py-4">
                                            Belum ada transaksi.
                                        </td>
                                    </tr>

                                <?php else: ?>

                                    <?php $no = 1; ?>

                                    <?php foreach ($transaksi as $t): ?>

                                        <tr>
                                            <td><?= $no++; ?></td>

                                            <td>
                                                <?= date('d-m-Y', strtotime($t['tanggal'])); ?>
                                            </td>

                                            <td><?= h($t['keterangan']); ?></td>

                                            <td>
                                                <?php if ($t['jenis'] == 'Pemasukan'): ?>
                                                    <span class="badge bg-success">
                                                        Pemasukan
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">
                                                        Pengeluaran
                                                    </span>
                                                <?php endif; ?>
                                            </td>

                                            <td>
                                                Rp <?= number_format($t['jumlah'], 0, ',', '.'); ?>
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
