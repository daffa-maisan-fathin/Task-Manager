<?php
// ============================================
// EDIT.PHP
// Form untuk mengedit tugas yang sudah ada
// ============================================

require_once 'config/database.php';
requireLogin();

$error = '';
$id    = (int) ($_GET['id'] ?? 0);

// Ambil data tugas dari database
$stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $_SESSION['user_id']]);
$task = $stmt->fetch();

// Jika tugas tidak ditemukan, redirect
if (!$task) {
    header('Location: index.php');
    exit;
}

// Proses form edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul     = trim($_POST['judul'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $kategori  = trim($_POST['kategori'] ?? 'Umum');
    $prioritas = $_POST['prioritas'] ?? 'Sedang';
    $deadline  = $_POST['deadline'] ?? null;
    $status    = $_POST['status'] ?? 'Belum Selesai';

    if (empty($judul)) {
        $error = 'Judul tugas wajib diisi.';
    } else {
        $stmt = $pdo->prepare(
            'UPDATE tasks
             SET judul = ?, deskripsi = ?, kategori = ?, prioritas = ?, deadline = ?, status = ?
             WHERE id = ? AND user_id = ?'
        );
        $stmt->execute([
            $judul,
            $deskripsi,
            $kategori,
            $prioritas,
            $deadline ?: null,
            $status,
            $id,
            $_SESSION['user_id'],
        ]);

        header('Location: index.php?pesan=edit');
        exit;
    }

    // Jika ada error, update $task dengan nilai POST agar form tetap terisi
    $task['judul']     = $judul;
    $task['deskripsi'] = $deskripsi;
    $task['kategori']  = $kategori;
    $task['prioritas'] = $prioritas;
    $task['deadline']  = $deadline;
    $task['status']    = $status;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Tugas - Task Planner</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-custom py-3">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-clipboard2-check me-2"></i>Task Planner
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-lg-7">

                <h4 class="fw-bold mb-4">
                    <i class="bi bi-pencil-square me-2 text-primary"></i>Edit Tugas
                </h4>

                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-circle me-1"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <div class="card form-card">
                    <form method="POST" action="">
                        <!-- Judul -->
                        <div class="mb-3">
                            <label for="judul" class="form-label">Judul Tugas <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="judul" name="judul"
                                   value="<?= htmlspecialchars($task['judul']) ?>" required>
                        </div>

                        <!-- Deskripsi -->
                        <div class="mb-3">
                            <label for="deskripsi" class="form-label">Deskripsi</label>
                            <textarea class="form-control" id="deskripsi" name="deskripsi"
                                      rows="3"><?= htmlspecialchars($task['deskripsi'] ?? '') ?></textarea>
                        </div>

                        <!-- Kategori & Prioritas -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="kategori" class="form-label">Kategori</label>
                                <select class="form-select" id="kategori" name="kategori">
                                    <?php
                                    $kategoriList = ['Umum', 'Kuliah', 'Pekerjaan', 'Pribadi', 'Proyek', 'Lainnya'];
                                    foreach ($kategoriList as $kat):
                                    ?>
                                        <option value="<?= $kat ?>"
                                            <?= $task['kategori'] === $kat ? 'selected' : '' ?>>
                                            <?= $kat ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="prioritas" class="form-label">Prioritas</label>
                                <select class="form-select" id="prioritas" name="prioritas">
                                    <option value="Rendah" <?= $task['prioritas'] === 'Rendah' ? 'selected' : '' ?>>
                                        🟢 Rendah
                                    </option>
                                    <option value="Sedang" <?= $task['prioritas'] === 'Sedang' ? 'selected' : '' ?>>
                                        🟡 Sedang
                                    </option>
                                    <option value="Tinggi" <?= $task['prioritas'] === 'Tinggi' ? 'selected' : '' ?>>
                                        🔴 Tinggi
                                    </option>
                                </select>
                            </div>
                        </div>

                        <!-- Deadline -->
                        <div class="mb-3">
                            <label for="deadline" class="form-label">Tanggal Deadline</label>
                            <input type="date" class="form-control" id="deadline" name="deadline"
                                   value="<?= htmlspecialchars($task['deadline'] ?? '') ?>">
                        </div>

                        <!-- Status -->
                        <div class="mb-4">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="Belum Selesai"
                                    <?= $task['status'] === 'Belum Selesai' ? 'selected' : '' ?>>
                                    ⏳ Belum Selesai
                                </option>
                                <option value="Selesai"
                                    <?= $task['status'] === 'Selesai' ? 'selected' : '' ?>>
                                    ✅ Selesai
                                </option>
                            </select>
                        </div>

                        <!-- Tombol Submit -->
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary-custom">
                                <i class="bi bi-save me-1"></i> Simpan Perubahan
                            </button>
                            <a href="index.php" class="btn btn-outline-secondary">Batal</a>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
