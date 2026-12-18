
<?php
require_once 'config.php';

$db = new Database();

// Fungsi keamanan output
function h($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Mengambil pengaturan website
$settingsData = $db->sql("
    SELECT *
    FROM site_settings
");

$settings = [];

if (is_array($settingsData)) {
    foreach ($settingsData as $item) {
        $settings[$item['setting_key']] = $item['setting_value'];
    }
}

// Mengambil semua konten landing page aktif
$contentsData = $db->sql("
    SELECT *
    FROM landing_contents
    WHERE is_active = 1
    ORDER BY sort_order ASC, id ASC
");

// Menyiapkan data setiap section
$sections = [];
$aboutContents = [];

if (is_array($contentsData)) {

    foreach ($contentsData as $item) {

        if ($item['section_key'] == 'about') {

            // Menampung semua blok Tentang Kami
            $aboutContents[] = $item;

        } else {

            // Section lainnya tetap menggunakan satu konten
            $sections[$item['section_key']] = $item;
        }
    }
}

// Mengambil harga aktif
$pricingData = $db->sql("
    SELECT *
    FROM lesson_pricing
    WHERE is_active = 1
    ORDER BY id DESC
    LIMIT 1
");

$pricing = $pricingData[0] ?? null;

// Mengambil setiap bagian landing page
$hero = $sections['hero'] ?? null;
$program = $sections['program'] ?? null;
$offline = $sections['offline'] ?? null;
$online = $sections['online'] ?? null;
$priceSection = $sections['pricing'] ?? null;

// Nama website
$siteName = $settings['site_name'] ?? 'Ruang Nada';

include 'includes/header.php';
?>

<!-- HERO SECTION -->
<?php if ($hero): ?>

<section class="hero-section" id="beranda">
    <div class="container">
        <div class="row align-items-center min-vh-75">

            <div class="col-lg-6 py-5">

                <?php if (!empty($hero['subtitle'])): ?>
                    <span class="hero-label">
                        <i class="bi bi-music-note"></i>
                        <?= h($hero['subtitle']); ?>
                    </span>
                <?php endif; ?>

                <h1 class="hero-title mt-3">
                    <?= nl2br(h($hero['title'])); ?>
                </h1>

                <p class="hero-description mt-3">
                    <?= nl2br(h($hero['content'])); ?>
                </p>

                <div class="d-flex flex-wrap gap-3 mt-4">

                    <?php if (!empty($hero['button_text'])): ?>

                        <a href="<?= h($hero['button_link'] ?: 'register.php'); ?>"
                           class="btn btn-main btn-lg">
                            <?= h($hero['button_text']); ?>
                            <i class="bi bi-arrow-right ms-2"></i>
                        </a>

                    <?php endif; ?>

                    <?php if (!empty($hero['secondary_button_text'])): ?>

                        <a href="<?= h($hero['secondary_button_link'] ?: '#tentang'); ?>"
                           class="btn btn-outline-main btn-lg">
                            <?= h($hero['secondary_button_text']); ?>
                        </a>

                    <?php endif; ?>

                </div>

            </div>

            <div class="col-lg-6 text-center py-5">
                <div class="hero-visual">

                    <?php if (!empty($hero['image_path'])): ?>

                        <img src="<?= h($hero['image_path']); ?>"
                             alt="<?= h($hero['title']); ?>"
                             class="img-fluid rounded-4"
                             style="width: 100%; aspect-ratio: 16 / 9; object-fit: cover;">

                    <?php else: ?>

                        <div class="hero-circle">
                            <i class="bi bi-music-note-list"></i>
                        </div>

                        <div class="floating-note note-one">
                            <i class="bi bi-music-note"></i>
                        </div>

                        <div class="floating-note note-two">
                            <i class="bi bi-music-note-beamed"></i>
                        </div>

                        <div class="hero-caption">
                            <span>LEARN</span>
                            <span> • </span>
                            <span>PLAY</span>
                            <span> • </span>
                            <span>GROW</span>
                        </div>

                    <?php endif; ?>

                </div>
            </div>

        </div>
    </div>
</section>

<?php endif; ?>


<!-- TENTANG KAMI SECTION -->
<?php foreach ($aboutContents as $index => $about): ?>

<section class="section-padding" <?= $index == 0 ? 'id="tentang"' : ''; ?>>
    <div class="container">
        <div class="row align-items-center g-5">

            <div class="col-lg-6">
                <div class="about-visual">

                    <?php if (!empty($about['image_path'])): ?>

                        <img src="<?= h($about['image_path']); ?>"
                             alt="<?= h($about['title']); ?>"
                             class="img-fluid rounded-4"
                             style="width: 100%; height: 350px; object-fit: cover;">

                    <?php else: ?>

                        <i class="bi bi-guitar"></i>

                        <span class="about-decoration">
                            <?= h($siteName); ?>
                        </span>

                    <?php endif; ?>

                </div>
            </div>

            <div class="col-lg-6">

                <?php if (!empty($about['subtitle'])): ?>

                    <span class="section-label">
                        <?= h($about['subtitle']); ?>
                    </span>

                <?php endif; ?>

                <h2 class="section-title mt-2">
                    <?= h($about['title']); ?>
                </h2>

                <p class="section-description mt-3">
                    <?= nl2br(h($about['content'])); ?>
                </p>

                <?php if (!empty($about['button_text'])): ?>

                    <a href="<?= h($about['button_link'] ?: 'register.php'); ?>"
                       class="btn btn-main mt-3">
                        <?= h($about['button_text']); ?>
                    </a>

                <?php endif; ?>

            </div>

        </div>
    </div>
</section>

<?php endforeach; ?>


<!-- PROGRAM SECTION -->
<?php if ($program || $offline || $online): ?>

<section class="section-padding program-section" id="program">
    <div class="container">

        <?php if ($program): ?>

            <div class="text-center mb-5">

                <?php if (!empty($program['subtitle'])): ?>

                    <span class="section-label">
                        <?= h($program['subtitle']); ?>
                    </span>

                <?php endif; ?>

                <h2 class="section-title mt-2">
                    <?= h($program['title']); ?>
                </h2>

                <p class="section-description">
                    <?= h($program['content']); ?>
                </p>

            </div>

        <?php endif; ?>

        <div class="row g-4">

            <?php if ($offline): ?>

                <div class="col-md-6">
                    <div class="program-card h-100">

                        <?php if (!empty($offline['image_path'])): ?>

                            <img src="<?= h($offline['image_path']); ?>"
                                 alt="<?= h($offline['title']); ?>"
                                 class="img-fluid rounded-4 mb-3"
                                 style="width: 100%; aspect-ratio: 16 / 9; object-fit: cover;">

                        <?php else: ?>

                            <div class="program-icon">
                                <i class="bi bi-house-door"></i>
                            </div>

                        <?php endif; ?>

                        <h4><?= h($offline['title']); ?></h4>

                        <p><?= nl2br(h($offline['content'])); ?></p>

                        <?php if (!empty($offline['subtitle'])): ?>

                            <span class="program-tag">
                                <?= h($offline['subtitle']); ?>
                            </span>

                        <?php endif; ?>

                    </div>
                </div>

            <?php endif; ?>


            <?php if ($online): ?>

                <div class="col-md-6">
                    <div class="program-card h-100">

                        <?php if (!empty($online['image_path'])): ?>

                            <img src="<?= h($online['image_path']); ?>"
                                 alt="<?= h($online['title']); ?>"
                                 class="img-fluid rounded-4 mb-3"
                                 style="width: 100%; aspect-ratio: 16 / 9; object-fit: cover;">

                        <?php else: ?>

                            <div class="program-icon">
                                <i class="bi bi-camera-video"></i>
                            </div>

                        <?php endif; ?>

                        <h4><?= h($online['title']); ?></h4>

                        <p><?= nl2br(h($online['content'])); ?></p>

                        <?php if (!empty($online['subtitle'])): ?>

                            <span class="program-tag">
                                <?= h($online['subtitle']); ?>
                            </span>

                        <?php endif; ?>

                    </div>
                </div>

            <?php endif; ?>

        </div>
    </div>
</section>

<?php endif; ?>


<!-- HARGA SECTION -->
<?php if ($priceSection && $pricing): ?>

<section class="section-padding" id="harga">
    <div class="container">

        <div class="text-center mb-5">

            <?php if (!empty($priceSection['subtitle'])): ?>

                <span class="section-label">
                    <?= h($priceSection['subtitle']); ?>
                </span>

            <?php endif; ?>

            <h2 class="section-title mt-2">
                <?= h($priceSection['title']); ?>
            </h2>

            <p class="section-description">
                <?= h($priceSection['content']); ?>
            </p>

        </div>

        <div class="row justify-content-center">
            <div class="col-lg-5 col-md-7">

                <div class="price-card text-center">

                    <span class="price-label">
                        <?= h($pricing['package_name']); ?>
                    </span>

                    <h3 class="price-amount mt-3">
                        Rp<?= number_format($pricing['total_price'], 0, ',', '.'); ?>
                    </h3>

                    <p class="price-period">/ bulan</p>

                    <div class="price-divider"></div>

                    <p class="section-description">
                        <?= nl2br(h($pricing['description'])); ?>
                    </p>

                    <ul class="list-unstyled price-features text-start">

                        <li>
                            <i class="bi bi-check-circle-fill"></i>
                            <?= h($pricing['total_sessions']); ?>
                            kali pertemuan setiap bulan
                        </li>

                        <li>
                            <i class="bi bi-check-circle-fill"></i>
                            Durasi 60 menit setiap pertemuan
                        </li>

                        <li>
                            <i class="bi bi-check-circle-fill"></i>
                            Pembelajaran privat satu lawan satu
                        </li>

                        <li>
                            <i class="bi bi-check-circle-fill"></i>
                            Pilihan offline atau online
                        </li>

                    </ul>

                    <a href="register.php" class="btn btn-main w-100 mt-3">
                        Daftar Sekarang
                        <i class="bi bi-arrow-right ms-2"></i>
                    </a>

                    <small class="d-block mt-3 text-muted">
                        Tagihan pertama dapat disesuaikan dengan
                        jumlah pertemuan tersisa jika mulai les
                        di tengah bulan.
                    </small>

                </div>

            </div>
        </div>

    </div>
</section>

<?php endif; ?>


<?php include 'includes/footer.php'; ?>
