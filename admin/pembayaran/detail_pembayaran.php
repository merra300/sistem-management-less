<?php
session_start();

// Memeriksa login admin
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit;
}

require_once '../../config.php';
$db = new Database();

// Mengambil ID tagihan
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Memproses verifikasi pembayaran
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $paymentId = isset($_POST['payment_id']) ? (int) $_POST['payment_id'] : 0;
    $aksi = $_POST['aksi'] ?? '';

    $payment = $db->get('payments', [
        'id' => $paymentId,
        'invoice_id' => $id
    ]);

    $invoice = $db->get('invoices', ['id' => $id]);

    if ($payment && $invoice && $invoice['status'] == 'unpaid' && $payment['status'] == 'pending') {
        if ($aksi == 'verifikasi' && (int) $payment['amount'] == (int) $invoice['total_amount']) {
            $hasil = $db->save('payments', [
                'status' => 'verified',
                'payment_date' => date('Y-m-d H:i:s'),
                'verified_at' => date('Y-m-d H:i:s')
            ], [
                'id' => $paymentId
            ]);

            if ($hasil) {
                // Mengubah status tagihan menjadi lunas
                $db->save('invoices', ['status' => 'paid'], ['id' => $id]);

                // Mengaktifkan jadwal siswa setelah pembayaran terverifikasi
                $db->save('schedules', ['status' => 'active'], [
                    'student_id' => $invoice['student_id'],
                    'status' => 'awaiting_payment'
                ]);

                header("Location: detail_pembayaran.php?id=$id&pesan=berhasil");
                exit;
            }
        } elseif ($aksi == 'tolak') {
            $alasan = trim($_POST['rejection_reason'] ?? '');
            $hasil = $db->save('payments', [
                'status' => 'rejected',
                'rejection_reason' => $alasan
            ], [
                'id' => $paymentId
            ]);

            if ($hasil) {
                header("Location: detail_pembayaran.php?id=$id&pesan=ditolak");
                exit;
            }
        }
    }

    header("Location: detail_pembayaran.php?id=$id&pesan=gagal");
    exit;
}

// Mengambil detail tagihan dan siswa
$data = $db->sql("
    SELECT
        invoices.*,
        students.id AS student_id,
        users.name,
        users.email
    FROM invoices
    JOIN students ON invoices.student_id = students.id
    JOIN users ON students.user_id = users.id
    WHERE invoices.id = $id
    LIMIT 1
");

if (empty($data)) {
    header("Location: pembayaran.php");
    exit;
}

$tagihan = $data[0];

// Mengambil seluruh pembayaran pada tagihan
$pembayaran = $db->getWhere('payments', ['invoice_id' => $id]);

function h($data) {
    return htmlspecialchars($data ?? '-', ENT_QUOTES, 'UTF-8');
}

$judulHalaman = 'Detail Pembayaran';
require_once '../include/header.php';
?>

<div class="container-fluid">
    <div class="row">

        <?php require_once '../include/sidebar.php'; ?>

        <div class="col-md-9 col-lg-10 p-4 p-md-5">

            <div class="mb-4">
                <a href="pembayaran.php" class="btn btn-outline-secondary btn-sm mb-3">&larr; Kembali</a>
                <h3 class="fw-bold">Detail Pembayaran</h3>
                <p class="text-muted mb-0">Periksa tagihan dan bukti pembayaran siswa.</p>
            </div>

            <?php if (isset($_GET['pesan'])): ?>
                <?php if ($_GET['pesan'] == 'berhasil'): ?>
                    <div class="alert alert-success">Pembayaran berhasil diverifikasi.</div>
                <?php elseif ($_GET['pesan'] == 'ditolak'): ?>
                    <div class="alert alert-warning">Pembayaran ditolak. Tagihan tetap belum dibayar.</div>
                <?php else: ?>
                    <div class="alert alert-danger">Pembayaran gagal diproses.</div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Informasi Tagihan</h5>
                    <div class="table-responsive">
                        <table class="table table-borderless mb-0">
                            <tr><th width="180">Nama Siswa</th><td><?= h($tagihan['name']); ?></td></tr>
                            <tr><th>Email</th><td><?= h($tagihan['email']); ?></td></tr>
                            <tr><th>Nomor Tagihan</th><td><?= h($tagihan['invoice_number']); ?></td></tr>
                            <tr><th>Bulan Tagihan</th><td><?= date('F Y', strtotime($tagihan['billing_month'])); ?></td></tr>
                            <tr><th>Jumlah Pertemuan</th><td><?= (int) $tagihan['total_sessions']; ?> kali</td></tr>
                            <tr><th>Biaya</th><td>Rp <?= number_format($tagihan['total_amount'], 0, ',', '.'); ?></td></tr>
                            <tr><th>Batas Pembayaran</th><td><?= h($tagihan['due_date']); ?></td></tr>
                            <tr><th>Status Tagihan</th><td><?= h(ucfirst($tagihan['status'])); ?></td></tr>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Riwayat Pembayaran</h5>

                    <?php if (empty($pembayaran)): ?>
                        <p class="text-muted mb-0">Belum ada pembayaran yang dikirim siswa.</p>
                    <?php else: ?>
                        <?php foreach ($pembayaran as $p): ?>
                            <div class="border rounded p-3 mb-3">
                                <div class="table-responsive">
                                    <table class="table table-borderless mb-2">
                                        <tr><th width="180">Tanggal Kirim</th><td><?= h($p['created_at']); ?></td></tr>
                                        <tr><th>Jumlah</th><td>Rp <?= number_format($p['amount'], 0, ',', '.'); ?></td></tr>
                                        <tr><th>Status</th><td><?= h(ucfirst($p['status'])); ?></td></tr>
                                        <?php if (!empty($p['rejection_reason'])): ?><tr><th>Alasan Penolakan</th><td><?= h($p['rejection_reason']); ?></td></tr><?php endif; ?>
                                    </table>
                                </div>

                                <p class="mb-2 fw-semibold">Bukti Pembayaran</p>
                                <?php if (!empty($p['proof_image'])): ?>
                                    <a href="../../<?= h($p['proof_image']); ?>" target="_blank" rel="noopener">
                                        <img src="../../<?= h($p['proof_image']); ?>" alt="Bukti pembayaran" class="img-fluid rounded border w-50">
                                    </a>
                                <?php else: ?>
                                    <p class="text-muted">Bukti pembayaran tidak tersedia.</p>
                                <?php endif; ?>

                                <?php if ($p['status'] == 'pending'): ?>
                                    <div class="d-flex gap-2 mt-3">
                                        <form method="POST" onsubmit="return confirm('Verifikasi pembayaran ini?');">
                                            <input type="hidden" name="payment_id" value="<?= (int) $p['id']; ?>">
                                            <input type="hidden" name="aksi" value="verifikasi">
                                            <button type="submit" class="btn btn-success btn-sm">Verifikasi</button>
                                        </form>
                                        <form method="POST" class="d-flex gap-2 align-items-center" onsubmit="return confirm('Tolak pembayaran ini?');">
                                            <input type="hidden" name="payment_id" value="<?= (int) $p['id']; ?>">
                                            <input type="hidden" name="aksi" value="tolak">
                                            <input type="text" name="rejection_reason" class="form-control form-control-sm" placeholder="Alasan penolakan" required>
                                            <button type="submit" class="btn btn-danger btn-sm">Tolak</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once '../include/footer.php'; ?>
