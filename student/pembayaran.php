<?php
session_start();

// Memeriksa login siswa
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'student') {
    header("Location: ../login.php");
    exit;
}

require_once '../config.php';
$db = new Database();

// Memperbarui tagihan yang sudah melewati batas pembayaran
$db->execute("UPDATE invoices SET status = 'expired' WHERE status = 'unpaid' AND due_date < NOW() AND NOT EXISTS (SELECT 1 FROM payments WHERE payments.invoice_id = invoices.id AND payments.status = 'pending')");

// Membatalkan jadwal yang menunggu pembayaran pada tagihan terakhir yang kedaluwarsa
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
$pengaturanRekening = $db->sql("SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ('bank_account_name', 'bank_account_number')");
$rekening = [];
foreach ($pengaturanRekening as $item) {
    $rekening[$item['setting_key']] = $item['setting_value'];
}

// Memproses pengiriman bukti pembayaran
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $invoiceId = (int) ($_POST['invoice_id'] ?? 0);
    $invoice = $db->get('invoices', [
        'id' => $invoiceId,
        'student_id' => $idSiswa,
        'status' => 'unpaid'
    ]);

    if (!$invoice) {
        $pesan = 'Tagihan tidak valid.';
    } elseif (strtotime($invoice['due_date']) < time()) {
        $pesan = 'Batas pembayaran sudah lewat. Silakan hubungi pengajar.';
    } else {
        $pembayaranSebelumnya = $db->getWhere('payments', ['invoice_id' => $invoiceId]);
        $menunggu = false;
        foreach ($pembayaranSebelumnya as $p) {
            if ($p['status'] == 'pending' || $p['status'] == 'verified') {
                $menunggu = true;
            }
        }

        if ($menunggu) {
            $pesan = 'Bukti pembayaran untuk tagihan ini sudah dikirim atau sudah diverifikasi.';
        } elseif (!isset($_FILES['proof_image']) || $_FILES['proof_image']['error'] != UPLOAD_ERR_OK) {
            $pesan = 'Silakan pilih file bukti pembayaran.';
        } elseif ($_FILES['proof_image']['size'] > 2 * 1024 * 1024) {
            $pesan = 'Ukuran file maksimal 2 MB.';
        } else {
            $infoGambar = getimagesize($_FILES['proof_image']['tmp_name']);
            $tipeGambar = $infoGambar['mime'] ?? '';
            $ekstensi = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!$infoGambar || !isset($ekstensi[$tipeGambar])) {
                $pesan = 'File harus berupa gambar JPG, PNG, atau WEBP.';
            } else {
                $folder = '../uploads/pembayaran/';

                if (!is_dir($folder)) {
                    mkdir($folder, 0755, true);
                }

                $namaFile = 'bukti_' . $invoiceId . '_' . bin2hex(random_bytes(5)) . '.' . $ekstensi[$tipeGambar];
                $tujuan = $folder . $namaFile;

                if (move_uploaded_file($_FILES['proof_image']['tmp_name'], $tujuan)) {
                    $hasil = $db->insert('payments', [
                        'invoice_id' => $invoiceId,
                        'amount' => $invoice['total_amount'],
                        'proof_image' => 'uploads/pembayaran/' . $namaFile,
                        'status' => 'pending'
                    ]);

                    if ($hasil) {
                        header("Location: pembayaran.php?pesan=berhasil");
                        exit;
                    }

                    unlink($tujuan);
                    $pesan = 'Bukti pembayaran gagal disimpan.';
                } else {
                    $pesan = 'File bukti pembayaran gagal diunggah.';
                }
            }
        }
    }
}

// Mengambil tagihan siswa
$tagihan = $db->sql("
    SELECT
        invoices.*,
        (
            SELECT payments.status
            FROM payments
            WHERE payments.invoice_id = invoices.id
            ORDER BY payments.id DESC
            LIMIT 1
        ) AS payment_status
    FROM invoices
    WHERE student_id = $idSiswa
    ORDER BY billing_month DESC
");

// Mengambil riwayat pembayaran siswa
$pembayaran = $db->sql("
    SELECT payments.*, invoices.invoice_number
    FROM payments
    JOIN invoices ON payments.invoice_id = invoices.id
    WHERE invoices.student_id = $idSiswa
    ORDER BY payments.id DESC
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
    <title>Pembayaran | Ruang Nada</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-success"><div class="container"><a href="index.php" class="navbar-brand fw-bold">Ruang Nada</a><a href="../logout.php" class="btn btn-outline-light btn-sm">Logout</a></div></nav>

<div class="container py-4">
    <div class="mb-4">
        <a href="index.php" class="btn btn-outline-secondary btn-sm mb-3">&larr; Kembali</a>
        <h3 class="fw-bold">Tagihan & Pembayaran</h3>
        <p class="text-muted mb-0">Lihat tagihan dan kirim bukti pembayaran.</p>
    </div>

    <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'berhasil'): ?>
        <div class="alert alert-success">Bukti pembayaran berhasil dikirim dan menunggu verifikasi pengajar.</div>
    <?php endif; ?>
    <?php if ($pesan != ''): ?>
        <div class="alert alert-danger"><?= h($pesan); ?></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">Informasi Transfer Bank</h5>
            <p class="mb-1">Atas nama: <strong><?= h(!empty($rekening['bank_account_name']) ? $rekening['bank_account_name'] : 'Belum diatur'); ?></strong></p>
            <p class="mb-3">Nomor rekening: <strong><?= h(!empty($rekening['bank_account_number']) ? $rekening['bank_account_number'] : 'Belum diatur'); ?></strong></p>
            <hr>
            <h5 class="fw-bold mb-3">Daftar Tagihan</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light"><tr><th>No.</th><th>Nomor Tagihan</th><th>Bulan</th><th>Jumlah</th><th>Batas Bayar</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php if (empty($tagihan)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-3">Belum ada tagihan.</td></tr>
                        <?php else: ?>
                            <?php $no = 1; ?>
                            <?php foreach ($tagihan as $t): ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= h($t['invoice_number']); ?></td>
                                    <td><?= date('m-Y', strtotime($t['billing_month'])); ?></td>
                                    <td>Rp <?= number_format($t['total_amount'], 0, ',', '.'); ?></td>
                                    <td><?= date('d-m-Y H:i', strtotime($t['due_date'])); ?></td>
                                    <td><?= h(ucfirst($t['status'])); ?></td>
                                    <td>
                                        <?php if ($t['status'] == 'unpaid' && $t['payment_status'] != 'pending' && strtotime($t['due_date']) >= time()): ?>
                                            <button type="button" class="btn btn-sm btn-success" data-bs-toggle="collapse" data-bs-target="#form<?= (int) $t['id']; ?>">Bayar</button>
                                        <?php elseif ($t['payment_status'] == 'pending'): ?>
                                            <span class="badge bg-warning text-dark">Menunggu Verifikasi</span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php if ($t['status'] == 'unpaid' && $t['payment_status'] != 'pending' && strtotime($t['due_date']) >= time()): ?>
                                    <tr class="collapse" id="form<?= (int) $t['id']; ?>">
                                        <td colspan="7">
                                            <form method="POST" enctype="multipart/form-data" class="border rounded p-3">
                                                <input type="hidden" name="invoice_id" value="<?= (int) $t['id']; ?>">
                                                <div class="row g-3">
                                                    <div class="col-md-8">
                                                        <label class="form-label">Bukti Pembayaran</label>
                                                        <input type="file" name="proof_image" class="form-control" accept="image/jpeg,image/png,image/webp" required>
                                                        <small class="text-muted">JPG, PNG, atau WEBP. Maksimal 2 MB.</small>
                                                    </div>
                                                    <div class="col-md-4 d-flex align-items-end">
                                                        <button type="submit" class="btn btn-success">Kirim Bukti</button>
                                                    </div>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">Riwayat Pembayaran</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>No.</th><th>Tagihan</th><th>Tanggal Kirim</th><th>Jumlah</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php if (empty($pembayaran)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">Belum ada pembayaran.</td></tr>
                        <?php else: ?>
                            <?php $no = 1; ?>
                            <?php foreach ($pembayaran as $p): ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= h($p['invoice_number']); ?></td>
                                    <td><?= h($p['created_at']); ?></td>
                                    <td>Rp <?= number_format($p['amount'], 0, ',', '.'); ?></td>
                                    <td><?= h(ucfirst($p['status'])); ?><?php if (!empty($p['rejection_reason'])): ?><br><small class="text-danger">Alasan: <?= h($p['rejection_reason']); ?></small><?php endif; ?></td>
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
