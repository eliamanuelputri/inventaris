<?php
/**
 * Report Scan Verification Action Controller
 * Menyimpan hasil verifikasi scan barcode atas Laporan Pengeluaran Gudang (oleh Superadmin atau Petugas)
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();
$pdo = db();
if (!$pdo) {
    flash_set('error', 'Koneksi database gagal.');
    header('Location: ' . BASE_URL . 'index.php?page=notifications');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $notifId = (int)($_POST['notification_id'] ?? 0);
    $trxId = (int)($_POST['transaction_id'] ?? 0);
    $scannedData = $_POST['scanned'] ?? [];
    $unexpectedScans = sanitize($_POST['unexpected_scans'] ?? '');
    $verifierName = $_SESSION['user']['name'] ?? 'Pengguna';
    $verifierRole = $_SESSION['user']['role'] ?? 'petugas';

    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $notifId]);
    $notif = $stmt->fetch();

    if (!$notif) {
        flash_set('error', 'Laporan / notifikasi tidak ditemukan.');
        header('Location: ' . BASE_URL . 'index.php?page=notifications');
        exit;
    }

    $payload = !empty($notif['detail_payload']) ? json_decode($notif['detail_payload'], true) : [];
    $items = $payload['items'] ?? [];

    $allMatch = empty($unexpectedScans);
    $verifiedItems = [];

    foreach ($items as $idx => $it) {
        $sku = $it['sku'] ?? '';
        $expectedQty = (int)($it['actual_qty'] ?? 0);
        $verifiedQty = max(0, (int)($scannedData[$sku] ?? 0));
        $isMatch = ($verifiedQty === $expectedQty);
        if (!$isMatch) {
            $allMatch = false;
        }
        $it['recipient_scanned_qty'] = $verifiedQty;
        $it['recipient_match'] = $isMatch;
        $verifiedItems[] = $it;
    }

    $status = $allMatch ? 'matched' : 'mismatch';
    $payload['items'] = $verifiedItems;
    $payload['recipient_verification'] = [
        'status' => $status,
        'verified_by' => $verifierName,
        'verified_role' => $verifierRole,
        'verified_at' => date('Y-m-d H:i:s'),
        'unexpected_scans' => $unexpectedScans
    ];

    // Update notifikasi ini dan notifikasi terkait transaksi yang sama (agar Superadmin juga melihat hasil cek Petugas!)
    $pdo->prepare("UPDATE notifications SET detail_payload = :pl, is_read = 1 WHERE id = :id")
        ->execute(['pl' => json_encode($payload), 'id' => $notifId]);

    if ($trxId > 0 && !is_superadmin()) {
        // Sinkronkan status verifikasi penerimaan ke laporan Superadmin
        $stmtSup = $pdo->prepare("SELECT id, detail_payload FROM notifications WHERE transaction_id = :tid AND target_role = 'superadmin' LIMIT 1");
        $stmtSup->execute(['tid' => $trxId]);
        $supNotif = $stmtSup->fetch();
        if ($supNotif) {
            $supPayload = !empty($supNotif['detail_payload']) ? json_decode($supNotif['detail_payload'], true) : [];
            $supPayload['recipient_verification'] = $payload['recipient_verification'];
            $supPayload['items'] = $verifiedItems;
            $pdo->prepare("UPDATE notifications SET detail_payload = :pl WHERE id = :id")
                ->execute(['pl' => json_encode($supPayload), 'id' => $supNotif['id']]);
        }

        // Jika tidak sesuai, kirim notifikasi peringatan ke Superadmin!
        if (!$allMatch) {
            $trxNo = $payload['transaction_no'] ?? ('#' . $trxId);
            create_notification(
                $pdo,
                'superadmin',
                null,
                $trxId,
                "⚠️ Peringatan Ketidaksesuaian Scan #{$trxNo}",
                "{$verifierName} melakukan verifikasi scan barang pada laporan #{$trxNo} dan menemukan KETIDAKSESUAIAN." . ($unexpectedScans ? " Kode tak dikenal: {$unexpectedScans}." : ''),
                $payload
            );
        }
    }

    if ($allMatch) {
        flash_set('success', 'Verifikasi Scan Selesai: Semua barang SESUAI 100% dengan laporan!');
    } else {
        flash_set('warning', 'Verifikasi Scan Selesai: Ditemukan KETIDAKSESUAIAN barang/jumlah! Status telah dicatat di laporan.');
    }

    header('Location: ' . BASE_URL . 'index.php?page=notifications');
    exit;
}

header('Location: ' . BASE_URL . 'index.php?page=notifications');
exit;
