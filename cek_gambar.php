<?php

$daftarGambar = [
    'assets/images/landing/about/about_20261218173452_6b256ebce86b4.jpg',
    'assets/images/landing/about/about_20261218173509_6b256ecd55ea5.jpg'
];

foreach ($daftarGambar as $gambar) {
    $lokasi = __DIR__ . '/' . $gambar;

    echo htmlspecialchars($gambar) . ' : ';

    echo is_file($lokasi) ? 'ADA' : 'TIDAK ADA';

    echo '<br>';
}