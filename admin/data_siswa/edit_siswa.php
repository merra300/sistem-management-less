<?php
session_start();

// Memeriksa login admin.
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header('Location: ../../login.php');
    exit;
}

require_once '../../config.php';
$db = new Database();

$id = (int) ($_GET['id'] ?? 0);
$data = $db->sql("
    SELECT students.*, users.name, users.email
    FROM students
    JOIN users ON students.user_id = users.id
    WHERE students.id = $id
    LIMIT 1
");

if (empty($data)) {
    header('Location: data_siswa.php');
    exit;
}

$siswa = $data[0];
$pesan = '';

// Memproses perubahan data pribadi siswa tanpa mengubah email atau password.
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $birthDate = !empty($_POST['birth_date']) ? $_POST['birth_date'] : null;
    $address = trim($_POST['address'] ?? '');
    $education = $_POST['education'] ?? null;
    $pendidikanValid = ['SD', 'SMP', 'SMA/SMK', 'Mahasiswa', 'Bekerja', 'Tidak bekerja'];

    if ($nama == '' || $phone == '' || ($education && !in_array($education, $pendidikanValid, true))) {
        $pesan = 'Periksa kembali data yang dimasukkan.';
    } else {
        $db->save('users', ['name' => $nama], ['id' => $siswa['user_id']]);
        $db->save('students', [
            'phone' => $phone,
            'birth_date' => $birthDate,
            'address' => $address,
            'education' => $education ?: null
        ], ['id' => $id]);

        header("Location: detail_siswa.php?id=$id&pesan=edit");
        exit;
    }
}

function h($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

$judulHalaman = 'Edit Data Siswa';
require_once '../include/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../include/sidebar.php'; ?>

        <div class="col-md-9 col-lg-10 p-4 p-md-5">
            <a href="detail_siswa.php?id=<?= $id; ?>" class="btn btn-outline-secondary btn-sm mb-3">
                &larr; Kembali
            </a>
            <h3 class="fw-bold mb-4">Edit Data Siswa</h3>

            <?php if ($pesan != ''): ?>
                <div class="alert alert-danger"><?= h($pesan); ?></div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Nama</label>
                            <input type="text" name="name" class="form-control"
                                   value="<?= h($_POST['name'] ?? $siswa['name']); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" value="<?= h($siswa['email']); ?>" disabled>
                            <small class="text-muted">Email tidak diubah dari menu ini.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nomor HP</label>
                            <input type="text" name="phone" class="form-control"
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
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../include/footer.php'; ?>
