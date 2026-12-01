<?php
// ============================================
// ADMIN.PHP - PANEL KELOLA USER (ROLE ADMIN ONLY)
// ============================================

require_once 'config/database.php';
requireAdmin(); // Wajib Role Admin!

$pesan = $_GET['pesan'] ?? '';
$error = $_GET['error'] ?? '';

// Proses Hapus User
if (isset($_GET['action']) && $_GET['action'] === 'hapus_user') {
    $targetId = (int)($_GET['id'] ?? 0);
    // Cegah admin menghapus dirinya sendiri
    if ($targetId === (int)$_SESSION['user_id']) {
        header('Location: admin.php?error=self_delete');
        exit;
    }

    $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
    $stmt->execute([$targetId]);

    header('Location: admin.php?pesan=user_dihapus');
    exit;
}

// Proses Ubah Role User
if (isset($_GET['action']) && $_GET['action'] === 'toggle_role') {
    $targetId = (int)($_GET['id'] ?? 0);
    if ($targetId === (int)$_SESSION['user_id']) {
        header('Location: admin.php?error=self_role');
        exit;
    }

    $stmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
    $stmt->execute([$targetId]);
    $curr = $stmt->fetch();

    if ($curr) {
        $newRole = ($curr['role'] === 'admin') ? 'user' : 'admin';
        $update = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
        $update->execute([$newRole, $targetId]);
    }

    header('Location: admin.php?pesan=role_diubah');
    exit;
}

// Ambil semua daftar user dan hitung jumlah tugasnya
$sql = 
 SELECT u.id, u.nama, u.email, u.role, u.created_at,
 COUNT(t.id) AS total_tugas,
 SUM(CASE WHEN t.status = 'Selesai' THEN 1 ELSE 0 END) AS selesai
 FROM users u
 LEFT JOIN tasks t ON u.id = t.user_id
 GROUP BY u.id
 ORDER BY u.id ASC
;
$users = $pdo->query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang=id>
<head>
    <meta charset=UTF-8>
    <meta name=viewport content=width=device-width, initial-scale=1.0>
    <title>Admin Panel - Kelola User</title>
    <link href=https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css rel=stylesheet>
    <link href=https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css rel=stylesheet>
    <link href=assets/css/style.css rel=stylesheet>
</head>
<body>

    <!-- NAVBAR -->
    <nav class=navbar navbar-expand-lg navbar-custom py-3>
        <div class=container>
            <a class=navbar-brand d-flex align-items-center gap-2 href=index.php>
                <i class=bi bi-shield-lock-fill></i>
                <span>Admin Panel</span>
            </a>
            <div class=navbar-nav ms-auto gap-2>
                <a class=nav-link href=index.php>
                    <i class=bi bi-arrow-left me-1></i> Kembali ke Dashboard
                </a>
            </div>
        </div>
    </nav>

    <div class=container py-4>
        <div class=d-flex justify-content-between align-items-center mb-4>
            <div>
                <h4 class=fw-bold mb-1><i class=bi bi-people-fill text-primary me-2></i>Manajemen Pengguna</h4>
                <p class=text-muted mb-0>Kelola daftar akun, hak akses role, dan pantau aktivitas pengguna.</p>
            </div>
        </div>

        <?php if ($pesan === 'user_dihapus'): ?>
            <div class=alert alert-warning alert-dismissible fade show>
                <i class=bi bi-check-circle me-1></i> User dan seluruh tugasnya berhasil dihapus!
                <button type=button class=btn-close data-bs-dismiss=alert></button>
            </div>
        <?php elseif ($pesan === 'role_diubah'): ?>
            <div class=alert alert-success alert-dismissible fade show>
                <i class=bi bi-check-circle me-1></i> Role pengguna berhasil diperbarui!
                <button type=button class=btn-close data-bs-dismiss=alert></button>
            </div>
        <?php elseif ($error === 'self_delete'): ?>
            <div class=alert alert-danger alert-dismissible fade show>
                <i class=bi bi-x-circle me-1></i> Anda tidak dapat menghapus akun Anda sendiri!
                <button type=button class=btn-close data-bs-dismiss=alert></button>
            </div>
        <?php elseif ($error === 'self_role'): ?>
            <div class=alert alert-danger alert-dismissible fade show>
                <i class=bi bi-x-circle me-1></i> Anda tidak dapat mengubah role Anda sendiri!
                <button type=button class=btn-close data-bs-dismiss=alert></button>
            </div>
        <?php endif; ?>

        <div class=card form-card>
            <div class=table-responsive>
                <table class=table table-hover align-middle mb-0>
                    <thead class=table-light>
                        <tr>
                            <th>#</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Total Tugas</th>
                            <th>Terdaftar Pada</th>
                            <th class=text-center>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $idx => $u): ?>
                            <tr>
                                <td><?= $idx + 1 ?></td>
                                <td class=fw-bold><?= htmlspecialchars($u['nama']) ?></td>
                                <td><?= htmlspecialchars($u['email']) ?></td>
                                <td>
                                    <?php if ($u['role'] === 'admin'): ?>
                                        <span class=badge bg-warning text-dark text-uppercase px-2 py-1>
                                            <i class=bi bi-shield-fill-check me-1></i> Admin
                                        </span>
                                    <?php else: ?>
                                        <span class=badge bg-secondary text-uppercase px-2 py-1>
                                            <i class=bi bi-person me-1></i> User
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class=badge bg-info text-dark>
                                        <?= $u['total_tugas'] ?> tugas (<?= $u['selesai'] ?? 0 ?> selesai)
                                    </span>
                                </td>
                                <td class=text-muted style=font-size:0.85rem;>
                                    <?= date('d M Y H:i', strtotime($u['created_at'])) ?>
                                </td>
                                <td class=text-center>
                                    <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                        <div class=btn-group btn-group-sm>
                                            <a href=admin.php?action=toggle_role&id=<?= $u['id'] ?>
                                               class=btn btn-outline-warning
                                               title=Ubah Role (Admin / User)>
                                                <i class=bi bi-arrow-repeat me-1></i> Ubah Role
                                            </a>
                                            <a href=admin.php?action=hapus_user&id=<?= $u['id'] ?>
                                               class=btn btn-outline-danger
                                               onclick=return confirm('Apakah Anda yakin ingin menghapus user ini beserta semua tugasnya?')
                                               title=Hapus User>
                                                <i class=bi bi-trash></i>
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <span class=badge bg-light text-muted border>Akun Anda</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src=https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js></script>
</body>
</html>
