<?php
// ============================================
// UBAH_STATUS.PHP
// Toggle status tugas: Selesai <-> Belum Selesai
// ============================================

require_once 'config/database.php';
requireLogin();

$id = (int) ($_GET['id'] ?? 0);

if ($id > 0) {
    // Ambil status saat ini
    $stmt = $pdo->prepare('SELECT status FROM tasks WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $_SESSION['user_id']]);
    $task = $stmt->fetch();

    if ($task) {
        // Toggle status
        $newStatus = ($task['status'] === 'Selesai') ? 'Belum Selesai' : 'Selesai';

        $stmt = $pdo->prepare('UPDATE tasks SET status = ? WHERE id = ? AND user_id = ?');
        $stmt->execute([$newStatus, $id, $_SESSION['user_id']]);
    }
}

header('Location: index.php?pesan=status');
exit;
