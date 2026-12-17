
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

// Melepaskan jadwal yang menunggu pembayaran jika tagihan terakhir sudah kedaluwarsa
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

// Memproses pembuatan tagihan bulanan untuk siswa aktif
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['buat_tagihan'])) {
    $hargaAktif = $db->sql("SELECT total_sessions, price_per_session FROM lesson_pricing WHERE is_active = 1 ORDER BY id DESC LIMIT 1");
    if (empty($hargaAktif)) {
        header('Location: pembayaran.php?pesan=harga');
        exit;
    }
    $jumlahPaket = (int) $hargaAktif[0]['total_sessions'];
    $hargaPerPertemuan = (int) $hargaAktif[0]['price_per_session'];
    $bulanTagihan = date('Y-m-01');
    $jadwalAktif = $db->sql("
        SELECT student_id
        FROM schedules
        WHERE status = 'active'
        GROUP BY student_id
    ");

    $jumlahDibuat = 0;

    foreach ($jadwalAktif as $j) {
        $invoiceData = $db->sql("SELECT * FROM invoices WHERE student_id = {$j['student_id']} AND billing_month = '$bulanTagihan' ORDER BY id DESC LIMIT 1");
        $invoiceAda = $invoiceData[0] ?? null;

        if (!$invoiceAda || in_array($invoiceAda['status'], ['expired', 'cancelled'], true)) {
            $nomorTagihan = 'RN-' . $j['student_id'] . '-' . date('Ym') . '-' . bin2hex(random_bytes(3));
            $hasil = $db->insert('invoices', [
                'student_id' => $j['student_id'],
                'invoice_number' => $nomorTagihan,
                'billing_month' => $bulanTagihan,
                'total_sessions' => $jumlahPaket,
                'price_per_session' => $hargaPerPertemuan,
                'total_amount' => $jumlahPaket * $hargaPerPertemuan,
                'status' => 'unpaid',
                'due_date' => date('Y-m-d H:i:s', strtotime('+24 hours'))
            ]);

            if ($hasil) {
                $jumlahDibuat++;
            }
        }
    }

    header("Location: pembayaran.php?pesan=tagihan&jumlah=$jumlahDibuat");
    exit;
}

// Mengambil data tagihan dan siswa
$pembayaran = $db->sql("
    SELECT
        invoices.*,
        users.name,
        users.email,
        (
            SELECT payments.status
            FROM payments
            WHERE payments.invoice_id = invoices.id
            ORDER BY payments.id DESC
            LIMIT 1
        ) AS payment_status
    FROM invoices
    JOIN students ON invoices.student_id = students.id
    JOIN users ON students.user_id = users.id
    ORDER BY invoices.id DESC
");

// Menghitung ringkasan
$totalTagihan = count($pembayaran);
$belumDibayar = 0;
$menungguVerifikasi = 0;
$terbayar = 0;

foreach ($pembayaran as $p) {
    if ($p['status'] == 'paid') {
        $terbayar++;
    } elseif ($p['payment_status'] == 'pending') {
        $menungguVerifikasi++;
    } elseif ($p['status'] == 'unpaid') {
        $belumDibayar++;
    }
}

// Fungsi keamanan output
function h($data) {
    return htmlspecialchars($data ?? '-', ENT_QUOTES, 'UTF-8');
}

// Judul halaman
$judulHalaman = 'Pembayaran';
require_once '../include/header.php';
?>

<div class="container-fluid">
    <div class="row">

        <?php require_once '../include/sidebar.php'; ?>

        <div class="col-md-9 col-lg-10 p-4 p-md-5">

            <!-- Judul halaman -->
            <div class="mb-4">
                <h3 class="fw-bold">Pembayaran</h3>
                <p class="text-muted mb-0">
                    Kelola tagihan dan pembayaran siswa Ruang Nada.
                </p>
            </div>

            <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'harga'): ?>
                <div class="alert alert-danger">Belum ada paket harga aktif. Atur harga melalui menu Landing Page.</div>
            <?php elseif (isset($_GET['pesan']) && $_GET['pesan'] == 'tagihan'): ?>
                <div class="alert alert-success">
                    <?= (int) ($_GET['jumlah'] ?? 0); ?> tagihan bulan ini berhasil dibuat.
                </div>
            <?php endif; ?>

            <!-- Ringkasan -->
            <div class="row mb-4">

                <div class="col-md-3 mb-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <p class="text-muted mb-1">Total Tagihan</p>
                            <h3 class="fw-bold mb-0">
                                <?= $totalTagihan; ?>
                            </h3>
                        </div>
                    </div>
                </div>

                <div class="col-md-3 mb-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <p class="text-muted mb-1">Belum Dibayar</p>
                            <h3 class="fw-bold text-danger mb-0">
                                <?= $belumDibayar; ?>
                            </h3>
                        </div>
                    </div>
                </div>

                <div class="col-md-3 mb-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <p class="text-muted mb-1">Menunggu Verifikasi</p>
                            <h3 class="fw-bold text-warning mb-0">
                                <?= $menungguVerifikasi; ?>
                            </h3>
                        </div>
                    </div>
                </div>

                <div class="col-md-3 mb-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <p class="text-muted mb-1">Terbayar</p>
                            <h3 class="fw-bold text-success mb-0">
                                <?= $terbayar; ?>
                            </h3>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Tabel Pembayaran -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="fw-bold mb-0">Daftar Tagihan</h5>
                        <form method="POST" onsubmit="return confirm('Buat tagihan bulanan untuk semua siswa dengan jadwal aktif yang belum memiliki tagihan bulan ini?');">
                            <button type="submit" name="buat_tagihan" value="1" class="btn btn-success btn-sm">Buat Tagihan Bulan Ini</button>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">

                            <thead class="table-light">
                                <tr>
                                    <th>No.</th>
                                    <th>Nama Siswa</th>
                                    <th>No. Tagihan</th>
                                    <th>Bulan</th>
                                    <th>Total</th>
                                    <th>Status Tagihan</th>
                                    <th>Status Pembayaran</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (empty($pembayaran)): ?>

                                    <tr>
                                        <td colspan="8"
                                            class="text-center text-muted py-4">
                                            Belum ada data pembayaran.
                                        </td>
                                    </tr>

                                <?php else: ?>

                                    <?php $no = 1; ?>

                                    <?php foreach ($pembayaran as $p): ?>

                                        <tr>
                                            <td><?= $no++; ?></td>

                                            <td><?= h($p['name']); ?></td>

                                            <td><?= h($p['invoice_number']); ?></td>

                                            <td><?= h($p['billing_month']); ?></td>

                                            <td>
                                                Rp <?= number_format((float) $p['total_amount'], 0, ',', '.'); ?>
                                            </td>

                                            <td>
                                                <?php if ($p['status'] == 'paid'): ?>

                                                    <span class="badge bg-success">
                                                        Lunas
                                                    </span>

                                                <?php elseif ($p['status'] == 'expired'): ?>

                                                    <span class="badge bg-secondary">
                                                        Kedaluwarsa
                                                    </span>

                                                <?php elseif ($p['status'] == 'cancelled'): ?>

                                                    <span class="badge bg-dark">
                                                        Dibatalkan
                                                    </span>

                                                <?php else: ?>

                                                    <span class="badge bg-danger">
                                                        Belum Dibayar
                                                    </span>

                                                <?php endif; ?>
                                            </td>

                                            <td>
                                                <?php if ($p['payment_status'] == 'pending'): ?>

                                                    <span class="badge bg-warning text-dark">
                                                        Menunggu Verifikasi
                                                    </span>

                                                <?php elseif ($p['payment_status'] == 'verified'): ?>

                                                    <span class="badge bg-success">
                                                        Terverifikasi
                                                    </span>

                                                <?php elseif ($p['payment_status'] == 'rejected'): ?>

                                                    <span class="badge bg-danger">
                                                        Ditolak
                                                    </span>

                                                <?php else: ?>

                                                    <span class="badge bg-secondary">
                                                        Belum Ada Pembayaran
                                                    </span>

                                                <?php endif; ?>
                                            </td>

                                            <td>
                                                <a href="detail_pembayaran.php?id=<?= (int) $p['id']; ?>"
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
