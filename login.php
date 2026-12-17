<?php
session_start();
require_once 'config.php';

$db = new Database();
$pesan = '';

if (isset($_POST['clogin'])) {

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Mencari akun berdasarkan email
    $ada = $db->countWhere("users", [
        'email' => $email,
        'status' => 'active'
    ]);

    if ($ada > 0) {

        $d = $db->get("users", [
            'email' => $email,
            'status' => 'active'
        ]);

        // Memeriksa password
        if (password_verify($password, $d['password'])) {

            $role = $d['role'];

            session_regenerate_id(true);

            $_SESSION[$role] = true;
            $_SESSION['login'] = true;
            $_SESSION['role'] = $role;
            $_SESSION['user'] = $email;
            $_SESSION['user_id'] = $d['id'];

            // Mengarahkan sesuai role
            if ($role == 'admin') {
                header("Location: admin/dashboard_admin.php");
            } else {
                header("Location: student/");
            }

            exit;

        } else {
            $pesan = "Email atau password salah.";
        }

    } else {
        $pesan = "Email atau password salah.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Ruang Nada</title>

    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
</head>

<body class="bg-light">

    <div class="container min-vh-100 d-flex align-items-center justify-content-center">

        <div class="card shadow border-0 rounded-4" style="max-width: 420px; width: 100%;">

            <div class="card-body p-4 p-md-5">

                <div class="text-center mb-4">
                    <h2 class="fw-bold text-success">Ruang Nada</h2>
                    <p class="text-muted small">PRIVATE GUITAR LESSON</p>
                </div>

                <h5 class="text-center fw-bold mb-2">Selamat Datang</h5>

                <p class="text-center text-muted mb-4">
                    Silakan masuk ke akun Ruang Nada.
                </p>

                <?php if ($pesan != '') { ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($pesan); ?>
                    </div>
                <?php } ?>

                <form method="POST" action="">

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            placeholder="Masukkan email"
                            required
                        >
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Password</label>
                        <input
                            type="password"
                            name="password"
                            class="form-control"
                            placeholder="Masukkan password"
                            required
                        >
                    </div>

                    <button type="submit" name="clogin" class="btn btn-success w-100">
                        Masuk
                    </button>

                </form>

                <div class="text-center mt-4">
                    <p class="text-muted small">
                        Belum memiliki akun?
                        <a href="register.php" class="text-success text-decoration-none">
                            Daftar sekarang
                        </a>
                    </p>

                    <a href="index.php" class="text-muted small text-decoration-none">
                        Kembali ke Beranda
                    </a>
                </div>

                <hr>

                <p class="text-center text-muted small mb-0">
                    &copy; 2026 Ruang Nada
                </p>

            </div>

        </div>

    </div>

    <script src="assets/js/bootstrap.bundle.min.js"></script>

</body>
</html>