
<?php
session_start();

// Memeriksa login admin
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit;
}

require_once '../../config.php';
$db = new Database();

// Mengambil data dari database
$konten = $db->sql("
    SELECT *
    FROM landing_contents
    ORDER BY sort_order ASC, id ASC
");

$pengaturan = $db->sql("
    SELECT *
    FROM site_settings
    ORDER BY id ASC
");

$hargaAktif = $db->sql("SELECT * FROM lesson_pricing WHERE is_active = 1 ORDER BY id DESC LIMIT 1");

// Memproses penyimpanan form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Menyimpan konten landing page
    foreach ($konten as $k) {

        $id = $k['id'];
        $data = $_POST['konten'][$id] ?? [];

        $db->save('landing_contents', [
            'title' => $data['title'] ?? '',
            'subtitle' => $data['subtitle'] ?? '',
            'content' => $data['content'] ?? '',
            'image_path' => $data['image_path'] ?? '',
            'button_text' => $data['button_text'] ?? '',
            'button_link' => $data['button_link'] ?? '',
            'secondary_button_text' => $data['secondary_button_text'] ?? '',
            'secondary_button_link' => $data['secondary_button_link'] ?? '',
            'is_active' => isset($data['is_active']) && $data['is_active'] == '1' ? 1 : 0,
            'sort_order' => (int) ($data['sort_order'] ?? 0)
        ], [
            'id' => $id
        ]);
    }

    // Menyimpan pengaturan website
    foreach ($pengaturan as $p) {

        $id = $p['id'];
        $data = $_POST['pengaturan'][$id] ?? [];

        $db->save('site_settings', [
            'setting_value' => $data['setting_value'] ?? ''
        ], [
            'id' => $id
        ]);
    }

    // Memperbarui paket harga aktif. Tagihan yang sudah dibuat tidak ikut berubah.
    if (!empty($hargaAktif)) {
        $hargaId = (int) $hargaAktif[0]['id'];
        $jumlahPertemuan = (int) ($_POST['harga']['total_sessions'] ?? 0);
        $hargaPerPertemuan = (float) ($_POST['harga']['price_per_session'] ?? 0);

        if ($jumlahPertemuan > 0 && $hargaPerPertemuan > 0) {
            $db->save('lesson_pricing', [
                'total_sessions' => $jumlahPertemuan,
                'price_per_session' => $hargaPerPertemuan,
                'total_price' => $jumlahPertemuan * $hargaPerPertemuan
            ], ['id' => $hargaId]);
            $db->execute("UPDATE lesson_pricing SET is_active = 0 WHERE id <> $hargaId");
        }
    }

    // Menghindari pengiriman ulang form
    header("Location: landing_page.php?pesan=berhasil");
    exit;
}

// Fungsi keamanan output
function h($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

$judulHalaman = 'Landing Page';
require_once '../include/header.php';
?>

<div class="container-fluid">
    <div class="row">

        <?php require_once '../include/sidebar.php'; ?>

        <div class="col-md-9 col-lg-10 p-4 p-md-5">

            <!-- Judul halaman -->
            <div class="mb-4">
                <h3 class="fw-bold">Landing Page</h3>
                <p class="text-muted mb-0">
                    Atur konten dan informasi website Ruang Nada.
                </p>
            </div>

            <!-- Notifikasi -->
            <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'berhasil'): ?>
                <div class="alert alert-success">
                    Perubahan berhasil disimpan.
                </div>
            <?php endif; ?>

            <form method="POST">

                <!-- Konten Landing Page -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-4">Konten Landing Page</h5>

                        <?php if (empty($konten)): ?>

                            <p class="text-muted">
                                Belum ada konten landing page.
                            </p>

                        <?php else: ?>

                            <?php foreach ($konten as $k): ?>

                                <div class="border rounded p-3 mb-4">

                                    <div class="d-flex justify-content-between align-items-center mb-3">

                                        <h6 class="fw-bold mb-0">
                                            <?= h($k['section_name']); ?>
                                        </h6>

                                        <span class="badge bg-secondary">
                                            <?= h($k['section_key']); ?>
                                        </span>

                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Judul</label>

                                        <input type="text"
                                               name="konten[<?= $k['id']; ?>][title]"
                                               class="form-control"
                                               value="<?= h($k['title']); ?>">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Subtitle</label>

                                        <input type="text"
                                               name="konten[<?= $k['id']; ?>][subtitle]"
                                               class="form-control"
                                               value="<?= h($k['subtitle']); ?>">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Konten</label>

                                        <textarea
                                            name="konten[<?= $k['id']; ?>][content]"
                                            class="form-control"
                                            rows="4"><?= h($k['content']); ?></textarea>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Path Gambar</label>

                                        <input type="text"
                                               name="konten[<?= $k['id']; ?>][image_path]"
                                               class="form-control"
                                               value="<?= h($k['image_path']); ?>"
                                               placeholder="assets/img/nama-gambar.jpg">

                                        <small class="text-muted">
                                            Isi dengan lokasi file gambar jika section menggunakan gambar.
                                        </small>
                                    </div>

                                    <div class="row">

                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Teks Tombol</label>

                                            <input type="text"
                                                   name="konten[<?= $k['id']; ?>][button_text]"
                                                   class="form-control"
                                                   value="<?= h($k['button_text']); ?>">
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Link Tombol</label>

                                            <input type="text"
                                                   name="konten[<?= $k['id']; ?>][button_link]"
                                                   class="form-control"
                                                   value="<?= h($k['button_link']); ?>">
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Teks Tombol Kedua</label>

                                            <input type="text"
                                                   name="konten[<?= $k['id']; ?>][secondary_button_text]"
                                                   class="form-control"
                                                   value="<?= h($k['secondary_button_text']); ?>">
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Link Tombol Kedua</label>

                                            <input type="text"
                                                   name="konten[<?= $k['id']; ?>][secondary_button_link]"
                                                   class="form-control"
                                                   value="<?= h($k['secondary_button_link']); ?>">
                                        </div>

                                    </div>

                                    <div class="row align-items-center">

                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Urutan Section</label>

                                            <input type="number"
                                                   name="konten[<?= $k['id']; ?>][sort_order]"
                                                   class="form-control"
                                                   value="<?= (int) $k['sort_order']; ?>">
                                        </div>

                                        <div class="col-md-6 mb-3">

                                            <label class="form-label d-block">
                                                Status Section
                                            </label>

                                            <input type="hidden"
                                                   name="konten[<?= $k['id']; ?>][is_active]"
                                                   value="0">

                                            <div class="form-check form-switch">

                                                <input class="form-check-input"
                                                       type="checkbox"
                                                       name="konten[<?= $k['id']; ?>][is_active]"
                                                       value="1"
                                                       <?= $k['is_active'] == 1 ? 'checked' : ''; ?>>

                                                <label class="form-check-label">
                                                    Aktif
                                                </label>

                                            </div>

                                        </div>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>
                </div>

                <!-- Pengaturan Website -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-4">Pengaturan Website</h5>

                        <?php if (empty($pengaturan)): ?>

                            <p class="text-muted">
                                Belum ada pengaturan website.
                            </p>

                        <?php else: ?>

                            <?php foreach ($pengaturan as $p): ?>

                                <div class="mb-3">

                                    <label class="form-label fw-semibold">
                                        <?= h($p['setting_key']); ?>
                                    </label>

                                    <textarea
                                        name="pengaturan[<?= $p['id']; ?>][setting_value]"
                                        class="form-control"
                                        rows="2"><?= h($p['setting_value']); ?></textarea>

                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>
                </div>

                <!-- Pengaturan Harga Les -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3">Harga Les Privat</h5>
                        <?php if (empty($hargaAktif)): ?>
                            <p class="text-danger mb-0">Belum ada paket harga aktif pada database.</p>
                        <?php else: $harga = $hargaAktif[0]; ?>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Nama Paket</label>
                                    <input class="form-control" value="<?= h($harga['package_name']); ?>" disabled>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Jumlah Pertemuan per Bulan</label>
                                    <input type="number" name="harga[total_sessions]" class="form-control" min="1" value="<?= (int)$harga['total_sessions']; ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Harga per Pertemuan (Rp)</label>
                                    <input type="number" name="harga[price_per_session]" class="form-control" min="1" step="1000" value="<?= (int)$harga['price_per_session']; ?>" required>
                                </div>
                            </div>
                            <small class="text-muted">Total harga dihitung otomatis dari jumlah pertemuan × harga per pertemuan. Harga baru hanya berlaku untuk tagihan yang dibuat setelah perubahan.</small>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Tombol Simpan -->
                <div class="text-end mb-4">

                    <button type="submit" class="btn btn-success px-4">
                        Simpan Perubahan
                    </button>

                </div>

            </form>

        </div>
    </div>
</div>

<?php require_once '../include/footer.php'; ?>
