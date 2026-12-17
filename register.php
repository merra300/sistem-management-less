<?php
require_once 'config.php';
$db = new Database();

$pesan = '';
$berhasil = false;

if (isset($_POST['daftar'])) {
    $nama = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $birth_date = !empty($_POST['birth_date']) ? $_POST['birth_date'] : null;
    $address = !empty($_POST['address']) ? trim($_POST['address']) : null;
    $education = !empty($_POST['education']) ? $_POST['education'] : null;

    if ($nama == '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone == '' || strlen($password) < 8) {
        $pesan = 'Lengkapi data dengan benar. Password minimal 8 karakter.';
    } elseif ($db->countWhere('users', ['email' => $email]) > 0) {
        $pesan = 'Email sudah terdaftar. Silakan gunakan email lain.';
    } else {
        $simpanUser = $db->insert('users', [
            'name' => $nama,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'student',
            'status' => 'active',
            'must_change_password' => 0
        ]);

        if ($simpanUser) {
            $dataUser = $db->sql('SELECT LAST_INSERT_ID() AS id');
            $userId = (int) ($dataUser[0]['id'] ?? 0);

            $simpanSiswa = $userId ? $db->insert('students', [
                'user_id' => $userId,
                'phone' => $phone,
                'birth_date' => $birth_date,
                'address' => $address,
                'education' => $education
            ]) : 0;

            if ($simpanSiswa) {
                $berhasil = true;
                $pesan = 'Akun berhasil dibuat. Silakan masuk dan ajukan jadwal les.';
            } else {
                if ($userId) {
                    $db->del('users', ['id' => $userId]);
                }
                $pesan = 'Pembuatan akun gagal. Silakan periksa kembali data yang dimasukkan.';
            }
        } else {
            $pesan = 'Pembuatan akun gagal. Silakan coba kembali.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Daftar | Ruang Nada</title>

    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
</head>

<body class="bg-light">

    <div class="container py-5">

        <div class="row justify-content-center">

            <div class="col-md-7 col-lg-6">

                <div class="card shadow border-0 rounded-4">

                    <div class="card-body p-4 p-md-5">

                        <div class="text-center mb-4">

                            <h2 class="fw-bold text-success">Ruang Nada</h2>

                            <p class="text-muted small">
                                PRIVATE GUITAR LESSON
                            </p>

                        </div>

                        <h4 class="text-center fw-bold mb-2">
                            Buat Akun Siswa
                        </h4>

                        <p class="text-center text-muted mb-3">
                            Lengkapi data berikut untuk mendaftar les gitar.
                        </p>

                        <p class="small text-muted">
                            <span class="text-danger">*</span> Wajib diisi.
                            Kolom tanpa tanda bintang tidak wajib diisi.
                        </p>

                        <?php if ($pesan != '') { ?>

                            <div class="alert <?php echo $berhasil ? 'alert-success' : 'alert-danger'; ?>">
                                <?php echo htmlspecialchars($pesan); ?>
                            </div>

                        <?php } ?>

                        <?php if (!$berhasil) { ?>

                            <form method="POST" action="">

                                <div class="mb-3">

                                    <label class="form-label">
                                        Nama Lengkap <span class="text-danger">*</span>
                                    </label>

                                    <input
                                        type="text"
                                        name="name"
                                        class="form-control"
                                        placeholder="Masukkan nama lengkap"
                                        value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                                        required
                                    >

                                </div>

                                <div class="mb-3">

                                    <label class="form-label">
                                        Email <span class="text-danger">*</span>
                                    </label>

                                    <input
                                        type="email"
                                        name="email"
                                        class="form-control"
                                        placeholder="contoh@email.com"
                                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                        required
                                    >

                                </div>

                                <div class="mb-3">

                                    <label class="form-label">
                                        Nomor HP / WhatsApp <span class="text-danger">*</span>
                                    </label>

                                    <input
                                        type="tel"
                                        name="phone"
                                        class="form-control"
                                        placeholder="Contoh: 081234567890"
                                        value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                                        required
                                    >

                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Password <span class="text-danger">*</span></label>
                                    <input type="password" name="password" class="form-control" minlength="8" required>
                                    <small class="text-muted">Minimal 8 karakter.</small>
                                </div>

                                <div class="mb-3">

                                    <label class="form-label">
                                        Tanggal Lahir
                                    </label>

                                    <input
                                        type="date"
                                        name="birth_date"
                                        class="form-control"
                                        value="<?php echo htmlspecialchars($_POST['birth_date'] ?? ''); ?>"
                                    >

                                </div>

                                <div class="mb-3">

                                    <label class="form-label">
                                        Alamat
                                    </label>

                                    <textarea
                                        name="address"
                                        class="form-control"
                                        rows="3"
                                        placeholder="Masukkan alamat lengkap"
                                    ><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>

                                </div>

                                <div class="mb-4">

                                    <label class="form-label">
                                        Pendidikan / Pekerjaan
                                    </label>

                                    <select name="education" class="form-select">

                                        <option value="">Pilih pendidikan / pekerjaan</option>

                                        <option value="SD">SD</option>
                                        <option value="SMP">SMP</option>
                                        <option value="SMA/SMK">SMA/SMK</option>
                                        <option value="Mahasiswa">Mahasiswa</option>
                                        <option value="Bekerja">Bekerja</option>
                                        <option value="Tidak bekerja">Tidak bekerja</option>

                                    </select>

                                </div>

                                <button
                                    type="submit"
                                    name="daftar"
                                    class="btn btn-success w-100"
                                >
                                    Buat Akun
                                </button>

                            </form>

                        <?php } ?>

                        <div class="text-center mt-4">

                            <p class="text-muted small">
                                Sudah memiliki akun?

                                <a href="login.php" class="text-success text-decoration-none">
                                    Masuk di sini
                                </a>
                            </p>

                            <a href="index.php" class="text-muted small text-decoration-none">
                                Kembali ke Beranda
                            </a>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <script src="assets/js/bootstrap.bundle.min.js"></script>

</body>
</html>