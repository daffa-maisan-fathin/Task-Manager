<?php
// ============================================
// HAPUS.PHP
// Proses penghapusan tugas dari database
// ============================================

require_once 'config/database.php';
requireLogin();

$id = (int) ($_GET['id'] ?? 0);

if ($id > 0) {
    // Hapus tugas (pastikan milik user yang sedang login)
    $stmt = $pdo->prepare('DELETE FROM tasks WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $_SESSION['user_id']]);
}

// Redirect kembali ke dashboard
header('Location: index.php?pesan=hapus');
exit;
