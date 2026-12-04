<?php
/**
 * Notification & Gudang Report Action Controller
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();
$pdo = db();
if (!$pdo) {
    header('Location: ' . BASE_URL . 'index.php?page=notifications');
    exit;
}

$action = $_GET['action'] ?? '';
$role = $_SESSION['user']['role'] ?? 'petugas';
if ($role === 'admin') $role = 'superadmin';
$userId = (int)$_SESSION['user']['id'];

if ($action === 'mark_read') {
    $id = (int)($_GET['id'] ?? 0);
    $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = :id")->execute(['id' => $id]);
    header('Location: ' . BASE_URL . 'index.php?page=notifications');
    exit;
}

if ($action === 'mark_all_read') {
    $stmt = $pdo->prepare("
        UPDATE notifications 
        SET is_read = 1 
        WHERE target_role = :role AND (target_user_id IS NULL OR target_user_id = :uid)
    ");
    $stmt->execute(['role' => $role, 'uid' => $userId]);
    flash_set('success', 'Semua notifikasi & laporan ditandai sudah dibaca.');
    header('Location: ' . BASE_URL . 'index.php?page=notifications');
    exit;
}

header('Location: ' . BASE_URL . 'index.php?page=notifications');
exit;
