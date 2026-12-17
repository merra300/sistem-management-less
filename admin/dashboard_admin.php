
<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once '../config.php';
$db = new Database();

// Mengambil jumlah data
$dataSiswa = $db->sql("SELECT COUNT(*) AS total FROM students");
$dataJadwalMenunggu = $db->sql("SELECT COUNT(*) AS total FROM schedules WHERE status = 'pending'");
$dataJadwal = $db->sql("SELECT COUNT(*) AS total FROM schedules WHERE status = 'active'");
$dataPembayaran = $db->sql("SELECT COUNT(*) AS total FROM payments WHERE status = 'pending'");

// Mengambil 5 siswa terbaru
$siswaTerbaru = $db->sql("
    SELECT users.name, users.email, students.phone, users.created_at
    FROM students
    JOIN users ON students.user_id = users.id
    ORDER BY users.created_at DESC
    LIMIT 5
");

$totalSiswa = $dataSiswa[0]['total'] ?? 0;
$totalJadwalMenunggu = $dataJadwalMenunggu[0]['total'] ?? 0;
$totalJadwal = $dataJadwal[0]['total'] ?? 0;
$totalPembayaran = $dataPembayaran[0]['total'] ?? 0;

// Memanggil header
$judulHalaman = 'Dashboard';
require_once 'include/header.php';
?>

<div class="container-fluid">
    <div class="row">

        <?php require_once 'include/sidebar.php'; ?>

        <!-- Konten Utama -->
        <div class="col-md-9 col-lg-10 p-4 p-md-5">

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="fw-bold mb-1">Dashboard</h3>
                    <p class="text-muted mb-0">
                        Selamat datang di halaman admin Ruang Nada.
                    </p>
                </div>

                <span class="badge bg-success p-2">
                    Administrator
                </span>
            </div>

            <!-- Ringkasan Data -->
            <div class="row g-3 mb-4">

                <div class="col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <p class="text-muted mb-2">Total Siswa</p>
                            <h2 class="fw-bold text-success">
                                <?= $totalSiswa; ?>
                            </h2>
                            <small class="text-muted">Siswa terdaftar</small>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <p class="text-muted mb-2">Permintaan Jadwal</p>
                            <h2 class="fw-bold text-warning">
                                <?= $totalJadwalMenunggu; ?>
                            </h2>
                            <small class="text-muted">Menunggu konfirmasi</small>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <p class="text-muted mb-2">Jadwal Aktif</p>
                            <h2 class="fw-bold text-primary">
                                <?= $totalJadwal; ?>
                            </h2>
                            <small class="text-muted">Jadwal les berjalan</small>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <p class="text-muted mb-2">Pembayaran</p>
                            <h2 class="fw-bold text-danger">
                                <?= $totalPembayaran; ?>
                            </h2>
                            <small class="text-muted">Menunggu verifikasi</small>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Siswa Terbaru -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">

                    <h5 class="fw-bold mb-3">Siswa Terbaru</h5>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">

                            <thead class="table-light">
                                <tr>
                                    <th>Nama</th>
                                    <th>Email</th>
                                    <th>Nomor HP</th>
                                    <th>Jenis Akun</th>
                                    <th>Tanggal Bergabung</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (!empty($siswaTerbaru)): ?>

                                    <?php foreach ($siswaTerbaru as $p): ?>

                                        <tr>
                                            <td><?= htmlspecialchars($p['name']); ?></td>
                                            <td><?= htmlspecialchars($p['email']); ?></td>
                                            <td><?= htmlspecialchars($p['phone']); ?></td>

                                            <td>
                                                <span class="badge bg-success">Siswa</span>
                                            </td>

                                            <td>
                                                <?= date('d-m-Y', strtotime($p['created_at'])); ?>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            Belum ada siswa.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>
                        </table>
                    </div>

                </div>
            </div>

        </div>

    </div>
</div>

<?php require_once 'include/footer.php'; ?>
