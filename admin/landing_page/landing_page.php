
<?php
session_start();

// Memeriksa login admin
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit;
}

require_once '../../config.php';
$db = new Database();

// Fungsi keamanan output
function h($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

// Folder gambar berdasarkan section
$folderSection = [
    'hero' => 'hero',
    'about' => 'about',
    'offline' => 'offline',
    'online' => 'online'
];

// Menghapus foto lama
function hapusFotoLama($pathLama, $folderSection) {

    if (empty($pathLama)) {
        return;
    }

    $folderRelatif = 'assets/images/landing/' . $folderSection . '/';

    if (strpos($pathLama, $folderRelatif) !== 0) {
        return;
    }

    $namaFile = basename($pathLama);
    $lokasiFile = __DIR__ . '/../../' . $folderRelatif . $namaFile;

    if (is_file($lokasiFile)) {
        unlink($lokasiFile);
    }
}

// Upload foto Tentang Kami
function uploadFotoAbout($file) {

    if (!isset($file) || $file['error'] == UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] != UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024) {
        return false;
    }

    $fileTmp = $file['tmp_name'];

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $fileTmp);
    finfo_close($finfo);

    $daftarMime = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    $ukuranGambar = getimagesize($fileTmp);

    if (!isset($daftarMime[$mimeType]) || $ukuranGambar === false) {
        return false;
    }

    $folderUpload = __DIR__ . '/../../assets/images/landing/about/';

    if (!is_dir($folderUpload) && !mkdir($folderUpload, 0755, true)) {
        return false;
    }

    $namaFile = 'about_' . date('YmdHis') . '_' . uniqid() . '.' . $daftarMime[$mimeType];
    $lokasiUpload = $folderUpload . $namaFile;

    if (!move_uploaded_file($fileTmp, $lokasiUpload)) {
        return false;
    }

    return [
        'path' => 'assets/images/landing/about/' . $namaFile,
        'lokasi' => $lokasiUpload
    ];
}

// Mengambil data konten landing page
// Urutan: Hero, Tentang Kami, kemudian section lainnya
$konten = $db->sql("
    SELECT *
    FROM landing_contents
    ORDER BY
        CASE
            WHEN section_key = 'hero' THEN 0
            WHEN section_key = 'about' THEN 1
            ELSE 2
        END,
        sort_order ASC,
        id ASC
");

// Mengambil pengaturan website
$pengaturan = $db->sql("
    SELECT *
    FROM site_settings
    ORDER BY id ASC
");

// Mengambil harga aktif
$hargaAktif = $db->sql("
    SELECT *
    FROM lesson_pricing
    WHERE is_active = 1
    ORDER BY id DESC
    LIMIT 1
");

// Memproses form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Menghapus blok Tentang Kami
    if (isset($_POST['hapus_about'])) {

        $id = (int) $_POST['hapus_about'];
        $dataAbout = $db->get('landing_contents', ['id' => $id]);

        if ($dataAbout && $dataAbout['section_key'] == 'about') {

            $hasilHapus = $db->del('landing_contents', ['id' => $id]);

            if ($hasilHapus) {
                hapusFotoLama($dataAbout['image_path'], 'about');
                header("Location: landing_page.php?pesan=berhasil");
            } else {
                header("Location: landing_page.php?pesan=gagal");
            }

        } else {
            header("Location: landing_page.php?pesan=gagal");
        }

        exit;
    }

    // Menambahkan blok Tentang Kami
    if (isset($_POST['aksi']) && $_POST['aksi'] == 'tambah_about') {

        $dataBaru = $_POST['about_baru'] ?? [];

        if (
            trim($dataBaru['title'] ?? '') == '' ||
            trim($dataBaru['content'] ?? '') == ''
        ) {
            header("Location: landing_page.php?pesan=gagal");
            exit;
        }

        $fotoBaru = uploadFotoAbout($_FILES['foto_about'] ?? null);

        if ($fotoBaru === false) {
            header("Location: landing_page.php?pesan=gagal");
            exit;
        }

        $imagePath = $fotoBaru['path'] ?? null;

        // Menentukan urutan berikutnya
        $urutanData = $db->sql("
            SELECT COALESCE(MAX(sort_order), 0) AS urutan
            FROM landing_contents
            WHERE section_key = 'about'
        ");

        $urutan = (int) ($urutanData[0]['urutan'] ?? 0) + 1;

        // Menyimpan blok baru
        $hasilTambah = $db->insert('landing_contents', [
            'section_key' => 'about',
            'section_name' => 'Tentang Kami',
            'title' => trim($dataBaru['title']),
            'subtitle' => trim($dataBaru['subtitle'] ?? ''),
            'content' => trim($dataBaru['content']),
            'image_path' => $imagePath,
            'is_active' => isset($dataBaru['is_active']) ? 1 : 0,
            'sort_order' => $urutan
        ]);

        if ($hasilTambah) {
            header("Location: landing_page.php?pesan=berhasil");
        } else {

            if ($fotoBaru && is_file($fotoBaru['lokasi'])) {
                unlink($fotoBaru['lokasi']);
            }

            header("Location: landing_page.php?pesan=gagal");
        }

        exit;
    }

    $gagal = false;

    // Menyimpan konten landing page
    foreach ($konten as $k) {

        $id = $k['id'];
        $data = $_POST['konten'][$id] ?? [];

        $imagePath = $k['image_path'];
        $lokasiUpload = null;
        $sectionKey = $k['section_key'];

        // Mengatur urutan khusus Tentang Kami
        $sortOrder = (int) $k['sort_order'];

        if ($sectionKey == 'about' && isset($data['sort_order'])) {
            $sortOrder = max(1, (int) $data['sort_order']);
        }

        // Upload foto section
        if (isset($folderSection[$sectionKey])) {

            $namaFolder = $folderSection[$sectionKey];
            $errorUpload = $_FILES['foto']['error'][$id] ?? UPLOAD_ERR_NO_FILE;

            if ($errorUpload != UPLOAD_ERR_NO_FILE) {

                if ($errorUpload != UPLOAD_ERR_OK) {
                    $gagal = true;

                } else {

                    $fileTmp = $_FILES['foto']['tmp_name'][$id];
                    $fileSize = $_FILES['foto']['size'][$id];

                    if ($fileSize > 2 * 1024 * 1024) {
                        $gagal = true;

                    } else {

                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        $mimeType = finfo_file($finfo, $fileTmp);
                        finfo_close($finfo);

                        $daftarMime = [
                            'image/jpeg' => 'jpg',
                            'image/png' => 'png',
                            'image/webp' => 'webp'
                        ];

                        $ukuranGambar = getimagesize($fileTmp);

                        if (
                            !isset($daftarMime[$mimeType]) ||
                            $ukuranGambar === false
                        ) {
                            $gagal = true;

                        } else {

                            $folderUpload = __DIR__ . '/../../assets/images/landing/' . $namaFolder . '/';

                            if (
                                !is_dir($folderUpload) &&
                                !mkdir($folderUpload, 0755, true)
                            ) {
                                $gagal = true;

                            } else {

                                $namaFile = $namaFolder . '_' .
                                    date('YmdHis') . '_' .
                                    uniqid() . '.' .
                                    $daftarMime[$mimeType];

                                $lokasiUpload = $folderUpload . $namaFile;

                                if (move_uploaded_file($fileTmp, $lokasiUpload)) {

                                    $imagePath = 'assets/images/landing/' .
                                        $namaFolder . '/' . $namaFile;

                                } else {
                                    $lokasiUpload = null;
                                    $gagal = true;
                                }
                            }
                        }
                    }
                }
            }
        }

        // Menyimpan perubahan konten
        $hasilSimpan = $db->save('landing_contents', [
            'title' => $data['title'] ?? $k['title'],
            'subtitle' => $data['subtitle'] ?? $k['subtitle'],
            'content' => $data['content'] ?? $k['content'],
            'image_path' => $imagePath,
            'is_active' => isset($data['is_active']) && $data['is_active'] == '1' ? 1 : 0,
            'sort_order' => $sortOrder
        ], [
            'id' => $id
        ]);

        if (!$hasilSimpan) {

            if ($lokasiUpload !== null && is_file($lokasiUpload)) {
                unlink($lokasiUpload);
            }

            $gagal = true;
            continue;
        }

        // Menghapus foto lama setelah foto baru berhasil disimpan
        if (
            $imagePath != $k['image_path'] &&
            isset($folderSection[$sectionKey])
        ) {
            hapusFotoLama(
                $k['image_path'],
                $folderSection[$sectionKey]
            );
        }
    }

    // Menyimpan pengaturan website
    foreach ($pengaturan as $p) {

        $id = $p['id'];
        $data = $_POST['pengaturan'][$id] ?? [];

        $hasilSimpan = $db->save('site_settings', [
            'setting_value' => $data['setting_value'] ?? $p['setting_value']
        ], [
            'id' => $id
        ]);

        if (!$hasilSimpan) {
            $gagal = true;
        }
    }

    // Memperbarui harga aktif
    // Tagihan lama tidak ikut berubah
    if (!empty($hargaAktif)) {

        $hargaId = (int) $hargaAktif[0]['id'];

        $jumlahPertemuan = filter_var(
            $_POST['harga']['total_sessions'] ?? null,
            FILTER_VALIDATE_INT
        );

        $hargaPerPertemuan = filter_var(
            $_POST['harga']['price_per_session'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $jumlahPertemuan === false || $jumlahPertemuan < 1 ||
            $hargaPerPertemuan === false || $hargaPerPertemuan < 1
        ) {
            $gagal = true;

        } else {

            $hasilSimpan = $db->save('lesson_pricing', [
                'total_sessions' => $jumlahPertemuan,
                'price_per_session' => $hargaPerPertemuan,
                'total_price' => $jumlahPertemuan * $hargaPerPertemuan
            ], [
                'id' => $hargaId
            ]);

            if (!$hasilSimpan) {
                $gagal = true;

            } else {

                $db->execute(
                    "UPDATE lesson_pricing SET is_active = 0 WHERE id <> $hargaId"
                );

                $cekHargaAktif = $db->sql("
                    SELECT COUNT(*) AS total
                    FROM lesson_pricing
                    WHERE is_active = 1
                ");

                if ((int) ($cekHargaAktif[0]['total'] ?? 0) != 1) {
                    $gagal = true;
                }
            }
        }
    }

    if ($gagal) {
        header("Location: landing_page.php?pesan=gagal");
    } else {
        header("Location: landing_page.php?pesan=berhasil");
    }

    exit;
}

$judulHalaman = 'Landing Page';
require_once '../include/header.php';
?>

<div class="container-fluid">
    <div class="row">

        <?php require_once '../include/sidebar.php'; ?>

        <div class="col-md-9 col-lg-10 p-4 p-md-5">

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

            <?php elseif (isset($_GET['pesan']) && $_GET['pesan'] == 'gagal'): ?>

                <div class="alert alert-danger">
                    Sebagian perubahan gagal disimpan. Periksa kembali foto dan data yang dimasukkan.
                </div>

            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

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

                                        <div class="d-flex align-items-center gap-2">

                                            <span class="badge bg-secondary">
                                                <?= h($k['section_key']); ?>
                                            </span>

                                            <?php if ($k['section_key'] == 'about'): ?>

                                                <button type="submit"
                                                        name="hapus_about"
                                                        value="<?= (int) $k['id']; ?>"
                                                        class="btn btn-sm btn-outline-danger"
                                                        onclick="return confirm('Yakin ingin menghapus blok Tentang Kami ini?');">
                                                    Hapus
                                                </button>

                                            <?php endif; ?>

                                        </div>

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

                                        <textarea name="konten[<?= $k['id']; ?>][content]"
                                                  class="form-control"
                                                  rows="4"><?= h($k['content']); ?></textarea>
                                    </div>

                                    <?php if ($k['section_key'] == 'about'): ?>

                                        <div class="mb-3">
                                            <label class="form-label">
                                                Urutan Tampilan
                                            </label>

                                            <input type="number"
                                                   name="konten[<?= $k['id']; ?>][sort_order]"
                                                   class="form-control"
                                                   min="1"
                                                   value="<?= (int) $k['sort_order']; ?>">

                                            <small class="text-muted">
                                                Angka lebih kecil ditampilkan lebih dahulu.
                                            </small>
                                        </div>

                                    <?php endif; ?>

                                    <?php if (isset($folderSection[$k['section_key']])): ?>

                                        <div class="mb-3">

                                            <label class="form-label">Foto Section</label>

                                            <?php if (!empty($k['image_path'])): ?>

                                                <div class="mb-2">
                                                    <img src="../../<?= h($k['image_path']); ?>"
                                                         alt="Foto <?= h($k['section_name']); ?>"
                                                         class="img-thumbnail"
                                                         style="width: 250px; height: 150px; object-fit: cover;">
                                                </div>

                                            <?php endif; ?>

                                            <input type="file"
                                                   name="foto[<?= $k['id']; ?>]"
                                                   class="form-control"
                                                   accept=".jpg,.jpeg,.png,.webp">

                                            <small class="text-muted">
                                                Format JPG, PNG, atau WEBP. Maksimal 2 MB.
                                                Foto disimpan di folder
                                                <?= h($folderSection[$k['section_key']]); ?>.
                                            </small>

                                        </div>

                                    <?php endif; ?>

                                    <div class="form-check form-switch">

                                        <input type="hidden"
                                               name="konten[<?= $k['id']; ?>][is_active]"
                                               value="0">

                                        <input class="form-check-input"
                                               type="checkbox"
                                               name="konten[<?= $k['id']; ?>][is_active]"
                                               value="1"
                                               <?= $k['is_active'] == 1 ? 'checked' : ''; ?>>

                                        <label class="form-check-label">
                                            Section Aktif
                                        </label>

                                    </div>

                                </div>

                                <?php if ($k['section_key'] == 'hero'): ?>

                                    <!-- Tambah Tentang Kami: setelah Hero -->
                                    <details class="mb-4">

                                        <summary class="btn btn-outline-success">
                                            <i class="bi bi-plus-lg me-1"></i>
                                            Tambah Tentang Kami
                                        </summary>

                                        <div class="border rounded p-3 mt-3">

                                            <h6 class="fw-bold mb-3">
                                                Konten Tentang Kami Baru
                                            </h6>

                                            <div class="mb-3">
                                                <label class="form-label">Judul</label>
                                                <input type="text"
                                                       name="about_baru[title]"
                                                       class="form-control"
                                                       placeholder="Masukkan judul"
                                                       required>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label">Subtitle</label>
                                                <input type="text"
                                                       name="about_baru[subtitle]"
                                                       class="form-control"
                                                       placeholder="Masukkan subtitle">
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label">Konten</label>
                                                <textarea name="about_baru[content]"
                                                          class="form-control"
                                                          rows="4"
                                                          placeholder="Masukkan deskripsi"
                                                          required></textarea>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label">Foto Section</label>
                                                <input type="file"
                                                       name="foto_about"
                                                       class="form-control"
                                                       accept=".jpg,.jpeg,.png,.webp">

                                                <small class="text-muted">
                                                    Format JPG, PNG, atau WEBP. Maksimal 2 MB.
                                                    Foto boleh dikosongkan.
                                                </small>
                                            </div>

                                            <div class="form-check form-switch mb-3">
                                                <input type="checkbox"
                                                       name="about_baru[is_active]"
                                                       value="1"
                                                       class="form-check-input"
                                                       id="aboutAktif"
                                                       checked>

                                                <label class="form-check-label" for="aboutAktif">
                                                    Section Aktif
                                                </label>
                                            </div>

                                            <button type="submit"
                                                    name="aksi"
                                                    value="tambah_about"
                                                    class="btn btn-success">
                                                Simpan Tentang Kami
                                            </button>

                                        </div>
                                    </details>

                                <?php endif; ?>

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

                                    <textarea name="pengaturan[<?= $p['id']; ?>][setting_value]"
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

                            <p class="text-danger mb-0">
                                Belum ada paket harga aktif pada database.
                            </p>

                        <?php else: $harga = $hargaAktif[0]; ?>

                            <div class="row g-3">

                                <div class="col-md-4">
                                    <label class="form-label">Nama Paket</label>

                                    <input class="form-control"
                                           value="<?= h($harga['package_name']); ?>"
                                           disabled>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">
                                        Jumlah Pertemuan per Bulan
                                    </label>

                                    <input type="number"
                                           name="harga[total_sessions]"
                                           class="form-control"
                                           min="1"
                                           value="<?= (int) $harga['total_sessions']; ?>"
                                           required>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">
                                        Harga per Pertemuan (Rp)
                                    </label>

                                    <input type="number"
                                           name="harga[price_per_session]"
                                           class="form-control"
                                           min="1000"
                                           step="1000"
                                           value="<?= (int) $harga['price_per_session']; ?>"
                                           required>
                                </div>

                            </div>

                            <small class="text-muted">
                                Total harga dihitung otomatis dari jumlah pertemuan
                                × harga per pertemuan. Harga baru hanya berlaku
                                untuk tagihan yang dibuat setelah perubahan.
                            </small>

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
