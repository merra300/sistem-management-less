<?php
session_start();

// Memeriksa login siswa.
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'student') {
    header('Location: ../login.php');
    exit;
}

require_once '../config.php';
$db = new Database();

$user = $db->get('users', ['id' => $_SESSION['user_id']]);
$siswa = $db->get('students', ['user_id' => $_SESSION['user_id']]);

if (!$user || !$siswa) {
    header('Location: ../logout.php');
    exit;
}

if ($user['must_change_password'] == 1) {
    header('Location: ganti_password.php');
    exit;
}

$pesan = '';

// Memproses perubahan data pribadi siswa.
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $birthDate = !empty($_POST['birth_date']) ? $_POST['birth_date'] : null;
    $address = trim($_POST['address'] ?? '');
    $education = $_POST['education'] ?? null;
    $pendidikanValid = ['SD', 'SMP', 'SMA/SMK', 'Mahasiswa', 'Bekerja', 'Tidak bekerja'];

    if ($nama == '' || $phone == '' || ($education && !in_array($education, $pendidikanValid, true))) {
        $pesan = 'Periksa kembali data yang diisi.';
    } else {
        $db->save('users', ['name' => $nama], ['id' => $user['id']]);
        $db->save('students', [
            'phone' => $phone,
            'birth_date' => $birthDate,
            'address' => $address,
            'education' => $education ?: null
        ], ['id' => $siswa['id']]);

        header('Location: profil.php?pesan=berhasil');
        exit;
    }
}

if (isset($_GET['pesan']) && $_GET['pesan'] == 'berhasil') {
    $pesan = 'Profil berhasil diperbarui.';
}

function h($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil | Ruang Nada</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-success">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">Ruang Nada</a>
        <a href="../logout.php" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
</nav>

<div class="container py-4">
    <a href="index.php" class="btn btn-outline-secondary btn-sm mb-3">&larr; Kembali</a>
    <h3 class="fw-bold mb-4">Profil Saya</h3>

    <?php if ($pesan != ''): ?>
        <div class="alert alert-info"><?= h($pesan); ?></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="name" class="form-control"
                           value="<?= h($_POST['name'] ?? $user['name']); ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" value="<?= h($user['email']); ?>" disabled>
                    <small class="text-muted">Email tidak dapat diubah.</small>
                </div>

                <div class="mb-3">
                    <label class="form-label">Nomor HP</label>
                    <input type="tel" name="phone" class="form-control"
                           value="<?= h($_POST['phone'] ?? $siswa['phone']); ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Tanggal Lahir</label>
                    <input type="date" name="birth_date" class="form-control"
                           value="<?= h($_POST['birth_date'] ?? $siswa['birth_date']); ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea name="address" class="form-control" rows="3"><?= h($_POST['address'] ?? $siswa['address']); ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Pendidikan / Pekerjaan</label>
                    <select name="education" class="form-select">
                        <option value="">Pilih</option>
                        <?php foreach (['SD', 'SMP', 'SMA/SMK', 'Mahasiswa', 'Bekerja', 'Tidak bekerja'] as $item): ?>
                            <option value="<?= h($item); ?>"
                                <?= (($_POST['education'] ?? $siswa['education']) == $item) ? 'selected' : ''; ?>>
                                <?= h($item); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-success">Simpan Perubahan</button>
            </form>

            <a href="ganti_password.php" class="btn btn-outline-secondary mt-3">Ganti Password</a>
        </div>
    </div>
</div>

<script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
