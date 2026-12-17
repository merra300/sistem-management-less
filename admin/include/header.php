
<?php
// Mengambil alamat dasar project secara otomatis
$posisiAdmin = strpos($_SERVER['SCRIPT_NAME'], '/admin/');
$baseUrl = ($posisiAdmin !== false)
    ? substr($_SERVER['SCRIPT_NAME'], 0, $posisiAdmin + 1)
    : '/';

// Judul halaman
$judulHalaman = $judulHalaman ?? 'Dashboard';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($judulHalaman); ?> | Ruang Nada</title>

    <link rel="stylesheet" href="<?= $baseUrl; ?>assets/css/bootstrap.min.css">
</head>

<body class="bg-light">
