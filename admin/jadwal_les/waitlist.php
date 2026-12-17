<?php
session_start();

// Memeriksa login admin.
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header('Location: ../../login.php');
    exit;
}

require_once '../../config.php';
$db = new Database();
$pesan = '';

// Memproses penawaran slot kepada siswa dalam daftar tunggu.
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = (int) ($_POST['waitlist_id'] ?? 0);
    $hari = $_POST['offered_day'] ?? '';
    $jam = $_POST['offered_start_time'] ?? '';
    $mode = $_POST['offered_mode'] ?? '';

    $hariValid = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
    $jamValid = ['16:00:00', '17:30:00', '19:00:00', '20:30:00'];

    if ($id > 0 && in_array($hari, $hariValid, true) && in_array($jam, $jamValid, true) && in_array($mode, ['offline', 'online'], true)) {
        $slot = $db->sql("SELECT id FROM schedules WHERE day = '$hari' AND start_time = '$jam' AND status IN ('pending','awaiting_payment','active') AND (end_date IS NULL OR end_date >= CURDATE()) LIMIT 1");

        if (empty($slot)) {
            $db->save('waitlists', [
                'offered_day' => $hari,
                'offered_start_time' => $jam,
                'offered_mode' => $mode,
                'offered_at' => date('Y-m-d H:i:s'),
                'response_deadline' => date('Y-m-d H:i:s', strtotime('+24 hours')),
                'status' => 'offered'
            ], [
                'id' => $id,
                'status' => 'waiting'
            ]);
        } else {
            $pesan = 'Slot tersebut sudah terisi.';
        }
    } else {
        $pesan = 'Data penawaran tidak valid.';
    }
}

// Mengambil waitlist berdasarkan urutan permintaan.
$waitlist = $db->sql("
    SELECT
        waitlists.*,
        users.name,
        users.email,
        students.phone
    FROM waitlists
    JOIN students ON waitlists.student_id = students.id
    JOIN users ON students.user_id = users.id
    ORDER BY
        CASE WHEN waitlists.status = 'waiting' THEN 0 ELSE 1 END,
        waitlists.created_at ASC
");

function h($data) {
    return htmlspecialchars($data ?? '-', ENT_QUOTES, 'UTF-8');
}

$judulHalaman = 'Waitlist';
require_once '../include/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../include/sidebar.php'; ?>

        <div class="col-md-9 col-lg-10 p-4 p-md-5">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
                <div>
                    <h3 class="fw-bold">Waitlist</h3>
                    <p class="text-muted mb-0">Daftar tunggu siswa berdasarkan urutan permintaan.</p>
                </div>
                <a href="jadwal_les.php" class="btn btn-outline-secondary btn-sm">Kembali ke Jadwal</a>
            </div>

            <?php if ($pesan != ''): ?>
                <div class="alert alert-warning"><?= h($pesan); ?></div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Siswa</th>
                                    <th>Pilihan</th>
                                    <th>Status</th>
                                    <th>Slot Ditawarkan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($waitlist)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">Belum ada waitlist.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($waitlist as $w): ?>
                                        <tr>
                                            <td>
                                                <?= h($w['name']); ?><br>
                                                <small class="text-muted"><?= h($w['phone']); ?></small>
                                            </td>
                                            <td>
                                                <?= h($w['preferred_day']); ?><br>
                                                <?= h(substr($w['preferred_start_time'], 0, 5)); ?><br>
                                                <?= h($w['preferred_mode']); ?>
                                            </td>
                                            <td>
                                                <?= h(ucfirst($w['status'])); ?><br>
                                                <small class="text-muted"><?= h($w['created_at']); ?></small>
                                            </td>
                                            <td>
                                                <?php if (!empty($w['offered_day'])): ?>
                                                    <?= h($w['offered_day']); ?>
                                                    <?= h(substr($w['offered_start_time'], 0, 5)); ?>
                                                    (<?= h($w['offered_mode']); ?>)<br>
                                                    <small class="text-muted">Respons: <?= h($w['response_deadline']); ?></small>
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($w['status'] == 'waiting'): ?>
                                                    <form method="POST" class="d-flex flex-column gap-1">
                                                        <input type="hidden" name="waitlist_id" value="<?= (int) $w['id']; ?>">

                                                        <select name="offered_day" class="form-select form-select-sm" required>
                                                            <?php foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'] as $day): ?>
                                                                <option value="<?= $day; ?>" <?= $w['preferred_day'] == $day ? 'selected' : ''; ?>>
                                                                    <?= $day; ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>

                                                        <select name="offered_start_time" class="form-select form-select-sm" required>
                                                            <?php foreach (['16:00:00', '17:30:00', '19:00:00', '20:30:00'] as $time): ?>
                                                                <option value="<?= $time; ?>" <?= $w['preferred_start_time'] == $time ? 'selected' : ''; ?>>
                                                                    <?= substr($time, 0, 5); ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>

                                                        <select name="offered_mode" class="form-select form-select-sm" required>
                                                            <option value="offline" <?= $w['preferred_mode'] == 'offline' ? 'selected' : ''; ?>>Offline</option>
                                                            <option value="online" <?= $w['preferred_mode'] == 'online' ? 'selected' : ''; ?>>Online</option>
                                                        </select>

                                                        <button type="submit" class="btn btn-sm btn-success">Tawarkan Slot</button>
                                                    </form>
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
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
