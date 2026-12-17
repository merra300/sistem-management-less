<?php
session_start();

// Memeriksa login admin
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit;
}

require_once '../../config.php';
$db = new Database();

// Memproses penyimpanan pengeluaran
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $kategori = trim($_POST['category'] ?? '');
    $keterangan = trim($_POST['description'] ?? '');
    $jumlah = (int) ($_POST['amount'] ?? 0);
    $tanggal = $_POST['expense_date'] ?? '';

    // Memeriksa data yang wajib diisi
    if ($kategori == '' || $jumlah <= 0 || $tanggal == '') {
        header("Location: tambah_pengeluaran.php?pesan=gagal");
        exit;
    }

    // Menyimpan pengeluaran
    $hasil = $db->insert('expenses', [
        'category' => $kategori,
        'description' => $keterangan,
        'amount' => $jumlah,
        'expense_date' => $tanggal
    ]);

    if ($hasil) {
        header("Location: pembukuan.php?pesan=berhasil");
    } else {
        header("Location: tambah_pengeluaran.php?pesan=gagal");
    }

    exit;
}

function h($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

$judulHalaman = 'Tambah Pengeluaran';
require_once '../include/header.php';
?>

<div class="container-fluid">
    <div class="row">

        <?php require_once '../include/sidebar.php'; ?>

        <div class="col-md-9 col-lg-10 p-4 p-md-5">

            <div class="mb-4">
                <a href="pembukuan.php" class="btn btn-outline-secondary btn-sm mb-3">&larr; Kembali</a>
                <h3 class="fw-bold">Tambah Pengeluaran</h3>
                <p class="text-muted mb-0">Catat pengeluaran operasional Ruang Nada.</p>
            </div>

            <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'gagal'): ?>
                <div class="alert alert-danger">Data belum lengkap atau gagal disimpan. Periksa kembali isian.</div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Kategori Pengeluaran</label>
                            <input type="text" name="category" class="form-control" placeholder="Contoh: Peralatan, Transportasi" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Keterangan</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Keterangan pengeluaran"></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Jumlah (Rp)</label>
                            <input type="number" name="amount" class="form-control" min="1" step="1" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Tanggal Pengeluaran</label>
                            <input type="date" name="expense_date" class="form-control" value="<?= date('Y-m-d'); ?>" required>
                        </div>

                        <button type="submit" class="btn btn-success">Simpan Pengeluaran</button>
                        <a href="pembukuan.php" class="btn btn-secondary">Batal</a>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once '../include/footer.php'; ?>
