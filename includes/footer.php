
<?php
// Mengambil konten CTA
$cta = $sections['cta'] ?? null;

if (!$cta) {
    $ctaData = $db->sql("
        SELECT * FROM landing_contents
        WHERE section_key = 'cta' AND is_active = 1
        LIMIT 1
    ");

    $cta = $ctaData[0] ?? null;
}

// Mengambil deskripsi footer
$footerDescription = $settings['footer_description'] ??
    'Ruang belajar musik untuk menemukan potensi, mengembangkan kemampuan, dan menikmati setiap proses bermusik.';

$siteName = $settings['site_name'] ?? 'Ruang Nada';
?>

<!-- CTA SECTION -->
<?php if ($cta): ?>
<section class="cta-section">
    <div class="container text-center">

        <h2>
            <?= htmlspecialchars($cta['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
        </h2>

        <p>
            <?= nl2br(htmlspecialchars($cta['content'] ?? '', ENT_QUOTES, 'UTF-8')); ?>
        </p>

        <?php if (!empty($cta['button_text'])): ?>
            <a href="<?= htmlspecialchars($cta['button_link'] ?: 'register.php', ENT_QUOTES, 'UTF-8'); ?>"
               class="btn btn-light btn-lg mt-3">

                <?= htmlspecialchars($cta['button_text'], ENT_QUOTES, 'UTF-8'); ?>

                <i class="bi bi-arrow-right ms-2"></i>
            </a>
        <?php endif; ?>

    </div>
</section>
<?php endif; ?>


<!-- FOOTER -->
<footer class="footer">
    <div class="container">
        <div class="row gy-4">

            <!-- Identitas Website -->
            <div class="col-lg-6">
                <h4 class="fw-bold">
                    <i class="bi bi-music-note-beamed"></i>
                    <?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8'); ?>
                </h4>

                <p class="footer-description">
                    <?= nl2br(htmlspecialchars($footerDescription, ENT_QUOTES, 'UTF-8')); ?>
                </p>
            </div>

            <!-- Navigasi -->
            <div class="col-lg-3 col-6">
                <h6>Navigasi</h6>

                <ul class="list-unstyled footer-links">
                    <li><a href="/ruangnada/index.php#beranda">Beranda</a></li>
                    <li><a href="/ruangnada/index.php#tentang">Tentang</a></li>
                    <li><a href="/ruangnada/index.php#program">Program</a></li>
                    <li><a href="/ruangnada/index.php#harga">Harga</a></li>
                </ul>
            </div>

            <!-- Akun -->
            <div class="col-lg-3 col-6">
                <h6>Akun</h6>

                <ul class="list-unstyled footer-links">
                    <li><a href="/ruangnada/login.php">Masuk</a></li>
                    <li><a href="/ruangnada/register.php">Daftar</a></li>
                </ul>
            </div>

        </div>

        <hr class="footer-divider">

        <div class="text-center">
            <small>
                &copy; <?= date('Y'); ?>
                <?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8'); ?>.
                Semua hak dilindungi.
            </small>
        </div>
    </div>
</footer>

<!-- Bootstrap JavaScript -->
<script src="/ruangnada/assets/js/bootstrap.bundle.min.js"></script>

<!-- Custom JavaScript -->
<script src="/ruangnada/assets/js/script.js"></script>

</body>
</html>
