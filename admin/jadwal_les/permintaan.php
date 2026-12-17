<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header('Location: ../../login.php');
    exit;
}

require_once '../../config.php';
$db = new Database();

$permintaan = $db->sql("SELECT reschedule_requests.*, users.name, schedules.day, schedules.start_time FROM reschedule_requests JOIN schedules ON reschedule_requests.schedule_id = schedules.id JOIN students ON schedules.student_id = students.id JOIN users ON students.user_id = users.id ORDER BY CASE WHEN reschedule_requests.status = 'pending' THEN 0 ELSE 1 END, reschedule_requests.created_at DESC");

function h($data) {
    return htmlspecialchars($data ?? '-', ENT_QUOTES, 'UTF-8');
}

$judulHalaman = 'Permintaan Jadwal';
require_once '../include/header.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php require_once '../include/sidebar.php'; ?>
        <div class="col-md-9 col-lg-10 p-4 p-md-5">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
                <div>
                    <h3 class="fw-bold">Permintaan Perubahan Jadwal</h3>
                    <p class="text-muted mb-0">Periksa permintaan perubahan jadwal mingguan dan kelas pengganti.</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="jadwal_les.php" class="btn btn-outline-secondary btn-sm">Kalender</a>
                    <a href="waitlist.php" class="btn btn-outline-success btn-sm">Waitlist</a>
                </div>
            </div>
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light"><tr><th>Siswa</th><th>Jenis</th><th>Permintaan</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr></thead>
                            <tbody>
                            <?php if (empty($permintaan)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada permintaan perubahan jadwal.</td></tr>
                            <?php else: foreach ($permintaan as $p): ?>
                                <tr>
                                    <td><?= h($p['name']); ?></td>
                                    <td><?= h(ucfirst(str_replace('_', ' ', $p['request_type']))); ?></td>
                                    <td><?= h($p['requested_date'] ?: $p['requested_day']); ?> <?= h($p['requested_start_time'] ? substr($p['requested_start_time'], 0, 5) : ''); ?></td>
                                    <td><?= h($p['reason']); ?></td>
                                    <td><?= h(ucfirst($p['status'])); ?></td>
                                    <td><a href="detail_jadwal.php?id=<?= (int)$p['schedule_id']; ?>" class="btn btn-sm btn-outline-primary">Periksa</a></td>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once '../include/footer.php'; ?>
