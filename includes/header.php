
<?php
// Memastikan koneksi database tersedia
if (!isset($db)) {
    require_once __DIR__ . '/../config.php';
    $db = new Database();
}

// Mengambil pengaturan website jika belum tersedia
if (!isset($settings)) {
    $settingsData = $db->sql("SELECT * FROM site_settings");
    $settings = [];

    if (is_array($settingsData)) {
        foreach ($settingsData as $item) {
            $settings[$item['setting_key']] = $item['setting_value'];
        }
    }
}

$siteName = $settings['site_name'] ?? 'Ruang Nada';
$siteLogo = $settings['logo'] ?? '';
$siteDescription = $settings['footer_description'] ??
    'Layanan les gitar privat secara offline dan online.';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="<?= htmlspecialchars($siteDescription, ENT_QUOTES, 'UTF-8'); ?>">

    <title><?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8'); ?> | Les Gitar Privat</title>

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="/ruangnada/assets/css/bootstrap.min.css">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="/ruangnada/assets/css/style.css">
</head>

<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-light bg-cream sticky-top">
    <div class="container">

        <a class="navbar-brand fw-bold" href="/ruangnada/index.php">
            <span class="brand-icon">
                <?php if (!empty($siteLogo)): ?>
                    <img src="/ruangnada/<?= htmlspecialchars($siteLogo, ENT_QUOTES, 'UTF-8'); ?>"
                         alt="Logo <?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8'); ?>"
                         style="width: 35px; height: 35px; object-fit: contain;">
                <?php else: ?>
                    <i class="bi bi-music-note-beamed"></i>
                <?php endif; ?>
            </span>

            <?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8'); ?>
        </a>

        <button class="navbar-toggler" type="button"
            data-bs-toggle="collapse" data-bs-target="#navbarNav"
            aria-controls="navbarNav" aria-expanded="false"
            aria-label="Buka navigasi">

            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-3">

                <li class="nav-item">
                    <a class="nav-link" href="/ruangnada/index.php#beranda">
                        Beranda
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="/ruangnada/index.php#tentang">
                        Tentang
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="/ruangnada/index.php#program">
                        Program
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="/ruangnada/index.php#harga">
                        Harga
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="/ruangnada/login.php">
                        Masuk
                    </a>
                </li>

                <li class="nav-item">
                    <a href="/ruangnada/register.php"
                       class="btn btn-main btn-sm px-4">
                        Daftar Sekarang
                    </a>
                </li>

            </ul>
        </div>
    </div>
</nav>
