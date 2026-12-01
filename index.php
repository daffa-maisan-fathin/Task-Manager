<?php
// ============================================
// INDEX.PHP - DASHBOARD UTAMA
// ============================================

require_once 'config/database.php';
requireLogin();

$userId   = $_SESSION['user_id'];
$userRole = $_SESSION['user_role'] ?? 'user';

// JIKA ADMIN: Tampilkan Mode Monitoring Saja (Read-Only)
if (isAdmin()) {
    // Statistik global
    $totalUsers  = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
    $totalTasks  = $pdo->query("SELECT COUNT(*) FROM tasks")->fetchColumn();
    $tasksDone   = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'Selesai'")->fetchColumn();
    $tasksUndone = $totalTasks - $tasksDone;

    // Filter & Search untuk admin memantau
    $search = trim($_GET['search'] ?? '');
    $filter = $_GET['filter'] ?? '';

    $sql = "SELECT t.*, u.nama AS user_nama, u.email AS user_email 
            FROM tasks t 
            JOIN users u ON t.user_id = u.id 
            WHERE 1=1";
    $params = [];

    if (!empty($search)) {
        $sql .= " AND (t.judul LIKE ? OR t.kategori LIKE ? OR u.nama LIKE ? OR u.email LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    if ($filter === 'selesai') {
        $sql .= " AND t.status = 'Selesai'";
    } elseif ($filter === 'belum') {
        $sql .= " AND t.status = 'Belum Selesai'";
    }

    $sql .= " ORDER BY t.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $tasks = $stmt->fetchAll();

    // Ambil ringkasan daftar pengguna web
    $usersList = $pdo->query("
        SELECT u.id, u.nama, u.email, u.created_at, COUNT(t.id) AS total_tugas
        FROM users u
        LEFT JOIN tasks t ON u.id = t.user_id
        WHERE u.role = 'user'
        GROUP BY u.id
        ORDER BY u.created_at DESC
    ")->fetchAll();
} else {
    // JIKA USER BIASA: Kelola tugas pribadi
    $stmtTotal = $pdo->prepare('SELECT COUNT(*) FROM tasks WHERE user_id = ?');
    $stmtTotal->execute([$userId]);
    $totalTasks = $stmtTotal->fetchColumn();

    $stmtDone = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = ? AND status = 'Selesai'");
    $stmtDone->execute([$userId]);
    $tasksDone = $stmtDone->fetchColumn();
    $tasksUndone = $totalTasks - $tasksDone;

    $search = trim($_GET['search'] ?? '');
    $filter = $_GET['filter'] ?? '';
    $sort   = $_GET['sort'] ?? 'deadline';

    $sql = "SELECT * FROM tasks WHERE user_id = ?";
    $params = [$userId];

    if (!empty($search)) {
        $sql .= " AND (judul LIKE ? OR kategori LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    if ($filter === 'selesai') {
        $sql .= " AND status = 'Selesai'";
    } elseif ($filter === 'belum') {
        $sql .= " AND status = 'Belum Selesai'";
    }

    switch ($sort) {
        case 'terbaru':
            $sql .= " ORDER BY created_at DESC";
            break;
        default:
            $sql .= " ORDER BY deadline ASC, created_at DESC";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $tasks = $stmt->fetchAll();
}

$pesan = $_GET['pesan'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isAdmin() ? 'Monitoring Admin' : 'Dashboard' ?> - Task Planner</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>

    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-custom py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
                <i class="bi <?= isAdmin() ? 'bi-shield-check' : 'bi-clipboard2-check' ?>"></i>
                <span>Task Planner <?= isAdmin() ? '<span class="badge bg-warning text-dark ms-1">Admin Panel</span>' : '' ?></span>
            </a>
            <div class="navbar-nav ms-auto align-items-center gap-2 text-white">
                <span class="d-flex align-items-center gap-2">
                    <i class="bi bi-person-circle"></i>
                    <span><?= htmlspecialchars($_SESSION['user_nama']) ?></span>
                    <span class="badge <?= isAdmin() ? 'bg-warning text-dark' : 'bg-light text-dark' ?> text-uppercase" style="font-size:0.7rem;">
                        <?= htmlspecialchars($userRole) ?>
                    </span>
                </span>
                <a class="nav-link text-white ms-3" href="logout.php">
                    <i class="bi bi-box-arrow-right me-1"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-4">

        <!-- ==================== TAMPILAN ADMIN (MONITORING ONLY) ==================== -->
        <?php if (isAdmin()): ?>
            <div class="mb-4">
                <h4 class="fw-bold mb-1"><i class="bi bi-speedometer2 text-primary me-2"></i>Dashboard Monitoring Sistem</h4>
                <p class="text-muted mb-0">Pantau aktivitas pengguna dan tugas yang dibuat di website.</p>
            </div>

            <!-- STATISTIK MONITORING -->
            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="card stat-card stat-total p-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="stat-icon"><i class="bi bi-people"></i></div>
                            <div>
                                <div class="stat-number"><?= $totalUsers ?></div>
                                <div class="stat-label">Total Pengguna Terdaftar</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card stat-card stat-done p-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="stat-icon"><i class="bi bi-check2-circle"></i></div>
                            <div>
                                <div class="stat-number"><?= $tasksDone ?></div>
                                <div class="stat-label">Tugas Selesai (Semua User)</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card stat-card stat-undone p-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="stat-icon"><i class="bi bi-clock-history"></i></div>
                            <div>
                                <div class="stat-number"><?= $tasksUndone ?></div>
                                <div class="stat-label">Tugas Belum Selesai</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- BAGIAN 1: DAFTAR PENGGUNA TERDAFTAR -->
            <div class="card form-card mb-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-people-fill text-primary me-2"></i>Daftar Pengguna Web</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Nama Pengguna</th>
                                <th>Email</th>
                                <th>Total Tugas Dibuat</th>
                                <th>Tanggal Mendaftar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($usersList)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-3">Belum ada pengguna terdaftar.</td></tr>
                            <?php else: ?>
                                <?php foreach ($usersList as $idx => $u): ?>
                                    <tr>
                                        <td><?= $idx + 1 ?></td>
                                        <td class="fw-bold"><?= htmlspecialchars($u['nama']) ?></td>
                                        <td><?= htmlspecialchars($u['email']) ?></td>
                                        <td><span class="badge bg-primary px-2 py-1"><?= $u['total_tugas'] ?> Tugas</span></td>
                                        <td class="text-muted"><?= date('d M Y H:i', strtotime($u['created_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- BAGIAN 2: DAFTAR TUGAS USER (MONITORING / READ-ONLY) -->
            <div class="card form-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-card-checklist text-primary me-2"></i>Aktivitas Tugas Pengguna (Read-Only)</h5>
                    <span class="badge bg-light text-muted border">Mode Pantau</span>
                </div>

                <form method="GET" class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input type="text" class="form-control" name="search" placeholder="Cari nama user, judul tugas..." value="<?= htmlspecialchars($search) ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <select name="filter" class="form-select">
                            <option value="">Semua Status</option>
                            <option value="belum" <?= $filter === 'belum' ? 'selected' : '' ?>>Belum Selesai</option>
                            <option value="selesai" <?= $filter === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary-custom flex-fill"><i class="bi bi-funnel"></i></button>
                        <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Pemilik Tugas</th>
                                <th>Judul Tugas</th>
                                <th>Kategori</th>
                                <th>Prioritas</th>
                                <th>Deadline</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($tasks)): ?>
                                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada aktivitas tugas.</td></tr>
                            <?php else: ?>
                                <?php foreach ($tasks as $i => $task): ?>
                                    <tr>
                                        <td><?= $i + 1 ?></td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                <i class="bi bi-person me-1"></i><?= htmlspecialchars($task['user_nama']) ?>
                                            </span>
                                        </td>
                                        <td class="fw-semibold"><?= htmlspecialchars($task['judul']) ?></td>
                                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($task['kategori']) ?></span></td>
                                        <td>
                                            <?php
                                            $pClass = match ($task['prioritas']) {
                                                'Tinggi' => 'badge-tinggi',
                                                'Sedang' => 'badge-sedang',
                                                'Rendah' => 'badge-rendah',
                                                default  => '',
                                            };
                                            ?>
                                            <span class="badge-prioritas <?= $pClass ?>"><?= $task['prioritas'] ?></span>
                                        </td>
                                        <td><?= $task['deadline'] ? date('d M Y', strtotime($task['deadline'])) : '-' ?></td>
                                        <td>
                                            <?php if ($task['status'] === 'Selesai'): ?>
                                                <span class="badge-status badge-selesai"><i class="bi bi-check-circle me-1"></i>Selesai</span>
                                            <?php else: ?>
                                                <span class="badge-status badge-belum"><i class="bi bi-clock me-1"></i>Belum Selesai</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <!-- ==================== TAMPILAN USER BIASA ==================== -->
        <?php else: ?>
            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="card stat-card stat-total p-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="stat-icon"><i class="bi bi-list-task"></i></div>
                            <div>
                                <div class="stat-number"><?= $totalTasks ?></div>
                                <div class="stat-label">Total Tugas Saya</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card stat-card stat-done p-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="stat-icon"><i class="bi bi-check-circle"></i></div>
                            <div>
                                <div class="stat-number"><?= $tasksDone ?></div>
                                <div class="stat-label">Selesai</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card stat-card stat-undone p-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="stat-icon"><i class="bi bi-clock-history"></i></div>
                            <div>
                                <div class="stat-number"><?= $tasksUndone ?></div>
                                <div class="stat-label">Belum Selesai</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-journal-text me-1"></i>Daftar Tugas Saya</h5>
                <a href="tambah.php" class="btn btn-primary-custom">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Tugas
                </a>
            </div>

            <div class="card form-card">
                <?php if (empty($tasks)): ?>
                    <div class="empty-state">
                        <i class="bi bi-inbox"></i>
                        <h5>Belum ada tugas</h5>
                        <p>Klik tombol "Tambah Tugas" untuk memulai.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Judul</th>
                                    <th>Kategori</th>
                                    <th>Prioritas</th>
                                    <th>Deadline</th>
                                    <th>Status</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tasks as $i => $task): ?>
                                    <tr>
                                        <td><?= $i + 1 ?></td>
                                        <td class="fw-semibold"><?= htmlspecialchars($task['judul']) ?></td>
                                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($task['kategori']) ?></span></td>
                                        <td>
                                            <?php
                                            $pClass = match ($task['prioritas']) {
                                                'Tinggi' => 'badge-tinggi',
                                                'Sedang' => 'badge-sedang',
                                                'Rendah' => 'badge-rendah',
                                                default  => '',
                                            };
                                            ?>
                                            <span class="badge-prioritas <?= $pClass ?>"><?= $task['prioritas'] ?></span>
                                        </td>
                                        <td><?= $task['deadline'] ? date('d M Y', strtotime($task['deadline'])) : '-' ?></td>
                                        <td>
                                            <?php if ($task['status'] === 'Selesai'): ?>
                                                <span class="badge-status badge-selesai"><i class="bi bi-check-circle me-1"></i>Selesai</span>
                                            <?php else: ?>
                                                <span class="badge-status badge-belum"><i class="bi bi-clock me-1"></i>Belum Selesai</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group btn-group-sm">
                                                <a href="ubah_status.php?id=<?= $task['id'] ?>" class="btn btn-outline-success" title="Ubah Status">
                                                    <i class="bi bi-check-lg"></i>
                                                </a>
                                                <a href="edit.php?id=<?= $task['id'] ?>" class="btn btn-outline-primary" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="hapus.php?id=<?= $task['id'] ?>" class="btn btn-outline-danger" onclick="return confirm('Hapus tugas ini?')" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>

    <footer class="text-center py-4 mt-4" style="color:#94a3b8; font-size:.85rem;">
        &copy; <?= date('Y') ?> Personal Task Planner &mdash; Dibuat dengan <i class="bi bi-heart-fill text-danger"></i> PHP & MySQL
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
