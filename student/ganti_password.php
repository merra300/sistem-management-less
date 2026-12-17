<?php
session_start();

// Memeriksa login siswa
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'student') {
    header("Location: ../login.php");
    exit;
}

require_once '../config.php';
$db = new Database();

$user = $db->get('users', ['id' => $_SESSION['user_id']]);

if (!$user) {
    header("Location: ../logout.php");
    exit;
}

$pesan = '';
$berhasil = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $passwordLama = $_POST['password_lama'] ?? '';
    $passwordBaru = $_POST['password_baru'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';

    if (!password_verify($passwordLama, $user['password'])) {
        $pesan = 'Password saat ini tidak sesuai.';
    } elseif (strlen($passwordBaru) < 8) {
        $pesan = 'Password baru minimal 8 karakter.';
    } elseif ($passwordBaru != $konfirmasi) {
        $pesan = 'Konfirmasi password tidak sama.';
    } else {
        $hasil = $db->save('users', [
            'password' => password_hash($passwordBaru, PASSWORD_DEFAULT),
            'must_change_password' => 0
        ], [
            'id' => $user['id']
        ]);

        if ($hasil) {
            header("Location: index.php?pesan=password");
            exit;
        }

        $pesan = 'Password gagal diperbarui. Silakan coba kembali.';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ganti Password | Ruang Nada</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
    <div class="card border-0 shadow-sm w-100 col-md-6 col-lg-5">
        <div class="card-body p-4">
            <h3 class="fw-bold text-success mb-2">Ganti Password</h3>
            <p class="text-muted">Silakan ganti password awal sebelum melanjutkan ke dashboard.</p>

            <?php if ($pesan != ''): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Password Saat Ini</label>
                    <input type="password" name="password_lama" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password Baru</label>
                    <input type="password" name="password_baru" class="form-control" minlength="8" required>
                </div>
                <div class="mb-4">
                    <label class="form-label">Konfirmasi Password Baru</label>
                    <input type="password" name="konfirmasi_password" class="form-control" minlength="8" required>
                </div>
                <button type="submit" class="btn btn-success w-100">Simpan Password</button>
            </form>

            <?php if ($user['must_change_password'] != 1): ?>
                <a href="index.php" class="btn btn-link w-100 mt-2">Kembali ke Dashboard</a>
            <?php endif; ?>
        </div>
    </div>
</div>
<script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
