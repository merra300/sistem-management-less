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
$progres = $db->get('learning_progress', ['id' => $id]);

if (!$progres) {
    header('Location: progres_belajar.php');
    exit;
}

// Memproses perubahan catatan progres.
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $material = trim($_POST['material'] ?? '');

    if ($material != '') {
        $db->save('learning_progress', [
            'material' => $material,
            'progress_notes' => trim($_POST['progress_notes'] ?? ''),
            'improvements' => trim($_POST['improvements'] ?? ''),
            'teacher_notes' => trim($_POST['teacher_notes'] ?? '')
        ], ['id' => $id]);

        header("Location: detail_progres.php?id=$id&pesan=edit");
        exit;
    }
}

function h($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

$judulHalaman = 'Edit Progres Belajar';
require_once '../include/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../include/sidebar.php'; ?>

        <div class="col-md-9 col-lg-10 p-4 p-md-5">
            <a href="detail_progres.php?id=<?= $id; ?>" class="btn btn-outline-secondary btn-sm mb-3">
                &larr; Kembali
            </a>
            <h3 class="fw-bold mb-4">Edit Progres Belajar</h3>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Materi</label>
                            <input type="text" name="material" class="form-control"
                                   value="<?= h($progres['material']); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Catatan Perkembangan</label>
                            <textarea name="progress_notes" class="form-control" rows="3"><?= h($progres['progress_notes']); ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Hal yang Perlu Ditingkatkan</label>
                            <textarea name="improvements" class="form-control" rows="3"><?= h($progres['improvements']); ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Catatan Pengajar</label>
                            <textarea name="teacher_notes" class="form-control" rows="3"><?= h($progres['teacher_notes']); ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-success">Simpan Perubahan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../include/footer.php'; ?>
