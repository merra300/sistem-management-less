
<?php
session_start();

// Memeriksa login admin
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit;
}

require_once '../../config.php';
$db = new Database();

// Mengambil data progres belajar
$progres = $db->sql("
    SELECT
        learning_progress.*,
        attendances.meeting_date,
        attendances.session_type,
        users.name
    FROM learning_progress
    JOIN attendances
        ON learning_progress.attendance_id = attendances.id
    JOIN schedules
        ON attendances.schedule_id = schedules.id
    JOIN students
        ON schedules.student_id = students.id
    JOIN users
        ON students.user_id = users.id
    ORDER BY attendances.meeting_date DESC
");

// Menghitung ringkasan
$totalProgres = count($progres);
$totalSiswa = [];

foreach ($progres as $p) {
    $totalSiswa[$p['name']] = true;
}

$jumlahSiswa = count($totalSiswa);

// Fungsi keamanan output
function h($data) {
    return htmlspecialchars($data ?? '-', ENT_QUOTES, 'UTF-8');
}

// Judul halaman
$judulHalaman = 'Progres Belajar';
require_once '../include/header.php';
?>

<div class="container-fluid">
    <div class="row">

        <?php require_once '../include/sidebar.php'; ?>

        <div class="col-md-9 col-lg-10 p-4 p-md-5">

            <!-- Judul halaman -->
            <div class="mb-4">
                <h3 class="fw-bold">Progres Belajar</h3>
                <p class="text-muted mb-0">
                    Pantau perkembangan belajar siswa Ruang Nada.
                </p>
            </div>

            <!-- Ringkasan -->
            <div class="row mb-4">

                <div class="col-md-6 mb-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <p class="text-muted mb-1">Total Catatan Progres</p>
                            <h3 class="fw-bold mb-0">
                                <?= $totalProgres; ?>
                            </h3>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 mb-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <p class="text-muted mb-1">Siswa dengan Catatan Progres</p>
                            <h3 class="fw-bold text-success mb-0">
                                <?= $jumlahSiswa; ?>
                            </h3>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Tabel Progres Belajar -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="fw-bold mb-0">Daftar Progres Belajar</h5>
                        <a href="tambah_progres.php" class="btn btn-success btn-sm">+ Tambah Progres</a>
                    </div>

                    <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'berhasil'): ?>
                        <div class="alert alert-success">Catatan progres berhasil ditambahkan.</div>
                    <?php endif; ?>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">

                            <thead class="table-light">
                                <tr>
                                    <th>No.</th>
                                    <th>Nama Siswa</th>
                                    <th>Tanggal Les</th>
                                    <th>Jenis Pertemuan</th>
                                    <th>Materi</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (empty($progres)): ?>

                                    <tr>
                                        <td colspan="6"
                                            class="text-center text-muted py-4">
                                            Belum ada catatan progres belajar.
                                        </td>
                                    </tr>

                                <?php else: ?>

                                    <?php $no = 1; ?>

                                    <?php foreach ($progres as $p): ?>

                                        <tr>
                                            <td><?= $no++; ?></td>

                                            <td><?= h($p['name']); ?></td>

                                            <td>
                                                <?= h($p['meeting_date']); ?>
                                            </td>

                                            <td>
                                                <?php if ($p['session_type'] == 'makeup'): ?>
                                                    <span class="badge bg-info text-dark">
                                                        Pengganti
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-primary">
                                                        Reguler
                                                    </span>
                                                <?php endif; ?>
                                            </td>

                                            <td><?= h($p['material']); ?></td>


                                            <td>
                                                <a href="detail_progres.php?id=<?= (int) $p['id']; ?>"
                                                   class="btn btn-sm btn-outline-primary">
                                                    Detail
                                                </a>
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
