
<?php
session_start();

// Memeriksa login admin
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit;
}

require_once '../../config.php';
$db = new Database();

// Mengaktifkan atau menonaktifkan akun siswa.
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ubah_status'])) {
    $userId = (int) ($_POST['user_id'] ?? 0);
    $statusBaru = $_POST['status'] ?? '';
    if ($userId > 0 && in_array($statusBaru, ['active', 'inactive'], true)) {
        $db->save('users', ['status' => $statusBaru], ['id' => $userId, 'role' => 'student']);
    }
    header('Location: data_siswa.php');
    exit;
}

// Mengambil seluruh data siswa
$siswa = $db->sql("
    SELECT
        s.id,
        u.id AS user_id,
        u.name,
        u.email,
        s.phone,
        s.education,
        u.status
    FROM students s
    JOIN users u ON s.user_id = u.id
    ORDER BY s.id DESC
");

// Menghitung jumlah siswa
$totalSiswa = count($siswa);

// Menghitung siswa aktif
$siswaAktif = 0;
$siswaTidakAktif = 0;

foreach ($siswa as $s) {
    if ($s['status'] == 'active') {
        $siswaAktif++;
    } else {
        $siswaTidakAktif++;
    }
}

// Fungsi keamanan output
function h($data) {
    return htmlspecialchars($data ?? '-', ENT_QUOTES, 'UTF-8');
}

// Judul halaman
$judulHalaman = 'Data Siswa';
require_once '../include/header.php';
?>

<div class="container-fluid">
    <div class="row">

        <?php require_once '../include/sidebar.php'; ?>

        <div class="col-md-9 col-lg-10 p-4 p-md-5">

            <!-- Judul halaman -->
            <div class="mb-4">
                <h3 class="fw-bold">Data Siswa</h3>
                <p class="text-muted mb-0">
                    Kelola informasi seluruh siswa Ruang Nada.
                </p>
            </div>

            <!-- Ringkasan -->
            <div class="row mb-4">

                <div class="col-md-4 mb-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <p class="text-muted mb-1">Total Siswa</p>
                            <h3 class="fw-bold mb-0">
                                <?= $totalSiswa; ?>
                            </h3>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 mb-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <p class="text-muted mb-1">Siswa Aktif</p>
                            <h3 class="fw-bold text-success mb-0">
                                <?= $siswaAktif; ?>
                            </h3>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 mb-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <p class="text-muted mb-1">Siswa Tidak Aktif</p>
                            <h3 class="fw-bold text-secondary mb-0">
                                <?= $siswaTidakAktif; ?>
                            </h3>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Tabel Data Siswa -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">Daftar Siswa</h5>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">

                            <thead class="table-light">
                                <tr>
                                    <th>No.</th>
                                    <th>Nama Siswa</th>
                                    <th>Email</th>
                                    <th>No. HP</th>
                                    <th>Pendidikan</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (empty($siswa)): ?>

                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">
                                            Belum ada data siswa.
                                        </td>
                                    </tr>

                                <?php else: ?>

                                    <?php $no = 1; ?>

                                    <?php foreach ($siswa as $s): ?>

                                        <tr>
                                            <td><?= $no++; ?></td>

                                            <td><?= h($s['name']); ?></td>

                                            <td><?= h($s['email']); ?></td>

                                            <td><?= h($s['phone']); ?></td>

                                            <td><?= h($s['education']); ?></td>

                                            <td>
                                                <?php if ($s['status'] == 'active'): ?>
                                                    <span class="badge bg-success">
                                                        Aktif
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">
                                                        Tidak Aktif
                                                    </span>
                                                <?php endif; ?>
                                            </td>

                                            <td>
                                                <div class="d-flex gap-1">
                                                    <a href="detail_siswa.php?id=<?= (int) $s['id']; ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                                                    <a href="edit_siswa.php?id=<?= (int) $s['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                                    <form method="POST" onsubmit="return confirm('Ubah status akun siswa ini?');">
                                                        <input type="hidden" name="user_id" value="<?= (int) $s['user_id']; ?>">
                                                        <input type="hidden" name="status" value="<?= $s['status'] == 'active' ? 'inactive' : 'active'; ?>">
                                                        <button type="submit" name="ubah_status" value="1" class="btn btn-sm <?= $s['status'] == 'active' ? 'btn-outline-danger' : 'btn-outline-success'; ?>"><?= $s['status'] == 'active' ? 'Nonaktifkan' : 'Aktifkan'; ?></button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php endif; ?>

                            </tbody>

                        </table>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once '../include/footer.php'; ?>
