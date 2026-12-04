<?php
/**
 * Outbound / Restock Request Action Controller
 * Alur 3 Role:
 * 1. Petugas membuat Permintaan Restock (status: pending) -> Notifikasi ke Gudang
 * 2. Bagian Gudang (atau Superadmin) memproses pengeluaran barang (status: completed)
 *    -> Otomatis membuat Laporan Lengkap ke Superadmin & Notifikasi Tindakan Lanjutan ke Petugas
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();
$pdo = db();
if (!$pdo) {
    flash_set('error', 'Koneksi database bermasalah.');
    header('Location: ' . BASE_URL . 'index.php?page=outbound');
    exit;
}

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

function validate_outbound_stock_aggregated(PDO $pdo, array $items): array {
    $qtyByProduct = [];
    foreach ($items as $item) {
        $pid = (int)($item['product_id'] ?? 0);
        $qty = (int)($item['qty'] ?? 0);
        if ($pid > 0 && $qty > 0) {
            $qtyByProduct[$pid] = ($qtyByProduct[$pid] ?? 0) + $qty;
        }
    }

    foreach ($qtyByProduct as $pid => $neededQty) {
        $stmtCheck = $pdo->prepare("SELECT name, current_stock FROM products WHERE id = :id FOR UPDATE");
        $stmtCheck->execute(['id' => $pid]);
        $prod = $stmtCheck->fetch();
        if (!$prod) {
            throw new Exception("Barang ID #{$pid} tidak ditemukan.");
        }
        if ((int)$prod['current_stock'] < $neededQty) {
            throw new Exception("Stok '{$prod['name']}' tidak mencukupi! Sisa stok: {$prod['current_stock']}, total diminta keluar: {$neededQty}.");
        }
    }

    return $qtyByProduct;
}

// 1. CREATE: Petugas buat Permintaan Restock (atau Superadmin/Gudang buat request/pengeluaran)
if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int)$_SESSION['user']['id'];
    $userName = $_SESSION['user']['name'] ?? 'Pengguna';

    $destination = sanitize($_POST['destination'] ?? '');
    if (empty($destination)) {
        $destination = $userName;
    }
    $reason = sanitize($_POST['reason'] ?? (is_petugas() ? 'restock_petugas' : 'penjualan'));
    $refNo = sanitize($_POST['reference_no'] ?? '');
    $trxDate = sanitize($_POST['transaction_date'] ?? date('Y-m-d'));
    $notes = sanitize($_POST['notes'] ?? '');
    $items = $_POST['items'] ?? [];

    // Hanya Superadmin atau Gudang yang boleh Realisasi Langsung
    $realizeNow = (!is_petugas() && isset($_POST['realize_now']) && $_POST['realize_now'] === '1');

    $validItems = [];
    if (is_array($items)) {
        foreach ($items as $item) {
            $pid = (int)($item['product_id'] ?? 0);
            $qty = (int)($item['qty'] ?? 0);
            if ($pid > 0 && $qty > 0) {
                $validItems[] = $item;
            }
        }
    }

    if (empty($validItems)) {
        flash_set('error', 'Silakan pilih minimal satu barang dengan kuantitas lebih dari 0.');
        header('Location: ' . BASE_URL . 'index.php?page=outbound_create');
        exit;
    }

    $trxNo = generate_trx_no('out');
    $status = $realizeNow ? 'completed' : 'pending';

    try {
        $pdo->beginTransaction();

        validate_outbound_stock_aggregated($pdo, $validItems);

        $totalItems = 0;
        $totalAmount = 0;
        foreach ($validItems as $item) {
            $qty = (int)$item['qty'];
            $price = (float)($item['unit_price'] ?? 0);
            $totalItems += $qty;
            $totalAmount += ($qty * $price);
        }

        $stmtTrx = $pdo->prepare("
            INSERT INTO transactions (transaction_no, type, status, reason, destination, reference_no, transaction_date, user_id, requested_by, realized_by, realized_at, total_items, total_amount, notes)
            VALUES (:trx_no, 'out', :status, :reason, :dest, :ref_no, :trx_date, :user_id, :req_by, :real_by, :real_at, :tot_items, :tot_amount, :notes)
        ");
        $stmtTrx->execute([
            'trx_no' => $trxNo,
            'status' => $status,
            'reason' => $reason,
            'dest' => $destination,
            'ref_no' => $refNo,
            'trx_date' => $trxDate,
            'user_id' => $userId,
            'req_by' => $userId,
            'real_by' => $realizeNow ? $userId : null,
            'real_at' => $realizeNow ? date('Y-m-d H:i:s') : null,
            'tot_items' => $totalItems,
            'tot_amount' => $totalAmount,
            'notes' => $notes
        ]);
        $trxId = (int)$pdo->lastInsertId();

        $reportItems = [];

        foreach ($validItems as $item) {
            $productId = (int)$item['product_id'];
            $qty = (int)$item['qty'];
            $price = (float)($item['unit_price'] ?? 0);
            $batchId = !empty($item['batch_id']) ? (int)$item['batch_id'] : null;
            $subtotal = $qty * $price;

            if ($realizeNow) {
                $usedBatchId = deduct_product_batches_fefo($pdo, $productId, $qty, $batchId);

                $pdo->prepare("
                    INSERT INTO transaction_items (transaction_id, product_id, batch_id, requested_qty, qty, unit_price, subtotal)
                    VALUES (:tid, :pid, :bid, :rqty, :qty, :price, :sub)
                ")->execute([
                    'tid' => $trxId, 'pid' => $productId, 'bid' => $usedBatchId,
                    'rqty' => $qty, 'qty' => $qty, 'price' => $price, 'sub' => $subtotal
                ]);

                $pdo->prepare("UPDATE products SET current_stock = current_stock - :qty WHERE id = :pid")
                    ->execute(['qty' => $qty, 'pid' => $productId]);

                $stmtP = $pdo->prepare("SELECT p.sku, p.name, p.current_stock, p.location_id, u.symbol as unit_symbol FROM products p LEFT JOIN units u ON p.unit_id = u.id WHERE p.id = :pid");
                $stmtP->execute(['pid' => $productId]);
                $prodRow = $stmtP->fetch();

                record_stock_mutation(
                    $pdo, $productId, $usedBatchId, $prodRow['location_id'],
                    'barang_keluar', $trxNo, 0, $qty, (int)$prodRow['current_stock'],
                    "Pengeluaran Langsung: {$reason} ({$destination})", $userId
                );

                $reportItems[] = [
                    'sku' => $prodRow['sku'],
                    'name' => $prodRow['name'],
                    'unit' => $prodRow['unit_symbol'] ?? 'Pcs',
                    'requested_qty' => $qty,
                    'actual_qty' => $qty,
                    'subtotal' => $subtotal
                ];
            } else {
                $pdo->prepare("
                    INSERT INTO transaction_items (transaction_id, product_id, batch_id, requested_qty, qty, unit_price, subtotal)
                    VALUES (:tid, :pid, :bid, :rqty, 0, :price, :sub)
                ")->execute([
                    'tid' => $trxId, 'pid' => $productId, 'bid' => $batchId,
                    'rqty' => $qty, 'price' => $price, 'sub' => $subtotal
                ]);
            }
        }

        if ($realizeNow) {
            create_notification(
                $pdo,
                'superadmin',
                null,
                $trxId,
                "Laporan Pengeluaran Langsung #{$trxNo}",
                "{$userName} mengeluarkan {$totalItems} unit barang (" . format_rupiah($totalAmount) . ") untuk {$destination}.",
                ['items' => $reportItems, 'destination' => $destination, 'realizer' => $userName, 'total_qty' => $totalItems, 'total_amount' => $totalAmount]
            );
        } else {
            // Kirim notifikasi ke Bagian Gudang bahwa ada permintaan restock baru dari Petugas
            create_notification(
                $pdo,
                'gudang',
                null,
                $trxId,
                "Permintaan Restock Baru #{$trxNo}",
                "{$userName} mengajukan permintaan restock {$totalItems} unit barang. Silakan proses pengeluaran di gudang.",
                ['destination' => $destination, 'requester' => $userName, 'total_qty' => $totalItems]
            );
        }

        $pdo->commit();
        if ($realizeNow) {
            flash_set('success', "Pengeluaran Barang #{$trxNo} berhasil direalisasikan langsung!");
        } else {
            flash_set('success', "Permintaan Restocking #{$trxNo} berhasil dikirim ke Bagian Gudang!");
        }
        header('Location: ' . BASE_URL . 'index.php?page=outbound');
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        flash_set('error', $e->getMessage());
        header('Location: ' . BASE_URL . 'index.php?page=outbound_create');
        exit;
    }
}

// 2. REALIZE: Bagian Gudang (atau Superadmin) memproses pengeluaran barang + buat Laporan ke Superadmin & Notifikasi ke Petugas
if ($action === 'realize' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_gudang();

    $trxId = (int)($_POST['transaction_id'] ?? 0);
    $realizationNotes = sanitize($_POST['realization_notes'] ?? '');
    $items = $_POST['items'] ?? [];
    $userId = (int)$_SESSION['user']['id'];
    $realizerName = $_SESSION['user']['name'] ?? 'Bagian Gudang';

    try {
        $pdo->beginTransaction();

        $stmtCheck = $pdo->prepare("
            SELECT t.*, u_req.name as requester_name 
            FROM transactions t 
            LEFT JOIN users u_req ON COALESCE(t.requested_by, t.user_id) = u_req.id
            WHERE t.id = :id AND t.type = 'out' AND t.status = 'pending' FOR UPDATE
        ");
        $stmtCheck->execute(['id' => $trxId]);
        $trx = $stmtCheck->fetch();

        if (!$trx) {
            throw new Exception("Permintaan barang keluar tidak ditemukan atau sudah diproses.");
        }

        validate_outbound_stock_aggregated($pdo, $items);

        $totalActualQty = 0;
        $totalActualAmount = 0;
        $reportItems = [];
        $allScanMatch = true;
        $anyScanned = false;

        foreach ($items as $itemId => $item) {
            $itemId = (int)$itemId;
            $productId = (int)($item['product_id'] ?? 0);
            $actualQty = max(0, (int)($item['qty'] ?? 0));
            $scannedQty = max(0, (int)($item['scanned_qty'] ?? 0));
            $price = (float)($item['unit_price'] ?? 0);
            $batchId = !empty($item['batch_id']) ? (int)$item['batch_id'] : null;
            $itemNotes = sanitize($item['notes'] ?? '');
            $subtotal = $actualQty * $price;

            if ($scannedQty > 0) $anyScanned = true;
            if ($scannedQty !== $actualQty) $allScanMatch = false;

            if ($productId <= 0) continue;

            // Ambil info requested_qty & produk untuk laporan
            $stmtOrig = $pdo->prepare("
                SELECT ti.requested_qty, p.sku, p.name, p.location_id, u.symbol as unit_symbol
                FROM transaction_items ti
                JOIN products p ON ti.product_id = p.id
                LEFT JOIN units u ON p.unit_id = u.id
                WHERE ti.id = :id
            ");
            $stmtOrig->execute(['id' => $itemId]);
            $origRow = $stmtOrig->fetch();

            $usedBatchId = null;
            if ($actualQty > 0) {
                $usedBatchId = deduct_product_batches_fefo($pdo, $productId, $actualQty, $batchId);

                $pdo->prepare("UPDATE products SET current_stock = current_stock - :qty WHERE id = :pid")
                    ->execute(['qty' => $actualQty, 'pid' => $productId]);

                $stmtGetStock = $pdo->prepare("SELECT current_stock FROM products WHERE id = :pid");
                $stmtGetStock->execute(['pid' => $productId]);
                $newStock = (int)$stmtGetStock->fetchColumn();

                record_stock_mutation(
                    $pdo,
                    $productId,
                    $usedBatchId,
                    $origRow['location_id'] ?? null,
                    'barang_keluar',
                    $trx['transaction_no'],
                    0,
                    $actualQty,
                    $newStock,
                    "Pengeluaran Gudang #{$trx['transaction_no']} ({$trx['destination']})" . ($itemNotes ? " - {$itemNotes}" : ''),
                    $userId
                );
            }

            $pdo->prepare("
                UPDATE transaction_items 
                SET qty = :qty, batch_id = :bid, unit_price = :price, subtotal = :sub, notes = :notes
                WHERE id = :id AND transaction_id = :tid
            ")->execute([
                'qty' => $actualQty,
                'bid' => $usedBatchId,
                'price' => $price,
                'sub' => $subtotal,
                'notes' => $itemNotes,
                'id' => $itemId,
                'tid' => $trxId
            ]);

            $totalActualQty += $actualQty;
            $totalActualAmount += $subtotal;

            $reportItems[] = [
                'product_id' => $productId,
                'sku' => $origRow['sku'] ?? '',
                'name' => $origRow['name'] ?? '',
                'unit' => $origRow['unit_symbol'] ?? 'Pcs',
                'requested_qty' => (int)($origRow['requested_qty'] ?? $actualQty),
                'actual_qty' => $actualQty,
                'scanned_qty' => $scannedQty,
                'scan_match' => ($scannedQty === $actualQty),
                'unit_price' => $price,
                'subtotal' => $subtotal,
                'notes' => $itemNotes
            ];
        }

        $pdo->prepare("
            UPDATE transactions 
            SET status = 'completed', realized_by = :uid, realized_at = NOW(), 
                total_items = :tot_items, total_amount = :tot_amount, realization_notes = :rnotes
            WHERE id = :id
        ")->execute([
            'uid' => $userId,
            'tot_items' => $totalActualQty,
            'tot_amount' => $totalActualAmount,
            'rnotes' => $realizationNotes,
            'id' => $trxId
        ]);

        $gudangScanStatus = ($anyScanned && $allScanMatch) ? 'verified_match' : ($anyScanned ? 'verified_mismatch' : 'unverified');

        // 1. Kirim Laporan Lengkap ke SUPERADMIN
        create_notification(
            $pdo,
            'superadmin',
            null,
            $trxId,
            "Laporan Pengeluaran Gudang #{$trx['transaction_no']}",
            "Bagian Gudang ({$realizerName}) telah mengeluarkan total {$totalActualQty} unit barang (" . format_rupiah($totalActualAmount) . ") untuk permintaan {$trx['requester_name']}.",
            [
                'transaction_no' => $trx['transaction_no'],
                'requester' => $trx['requester_name'],
                'realizer' => $realizerName,
                'destination' => $trx['destination'],
                'realized_at' => date('Y-m-d H:i:s'),
                'realization_notes' => $realizationNotes,
                'total_qty' => $totalActualQty,
                'total_amount' => $totalActualAmount,
                'gudang_scan_status' => $gudangScanStatus,
                'items' => $reportItems
            ]
        );

        // 2. Kirim Notifikasi Tindakan Lanjutan ke PETUGAS peminta
        $requesterId = (int)($trx['requested_by'] ?: $trx['user_id']);
        create_notification(
            $pdo,
            'petugas',
            $requesterId,
            $trxId,
            "Tindakan Lanjutan: Restock #{$trx['transaction_no']} Sudah Dikeluarkan",
            "Permintaan restock Anda telah diproses oleh Bagian Gudang ({$totalActualQty} unit barang keluar). Silakan lakukan pengambilan / penerimaan barang." . ($realizationNotes ? " Catatan Gudang: {$realizationNotes}" : ''),
            [
                'transaction_no' => $trx['transaction_no'],
                'total_qty' => $totalActualQty,
                'realizer' => $realizerName,
                'items' => $reportItems
            ]
        );

        $pdo->commit();
        flash_set('success', "Pengeluaran #{$trx['transaction_no']} selesai! Laporan otomatis terkirim ke Superadmin & notifikasi ke Petugas.");
        header('Location: ' . BASE_URL . 'index.php?page=outbound');
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        flash_set('error', $e->getMessage());
        header('Location: ' . BASE_URL . 'index.php?page=outbound_realize&id=' . $trxId);
        exit;
    }
}

// 3. CANCEL: Superadmin, Gudang, atau Petugas pemilik request membatalkan request pending
if ($action === 'cancel') {
    $trxId = (int)($_GET['id'] ?? 0);
    $uid = (int)$_SESSION['user']['id'];

    if (is_superadmin() || is_gudang()) {
        $pdo->prepare("UPDATE transactions SET status = 'cancelled' WHERE id = :id AND type = 'out' AND status = 'pending'")
            ->execute(['id' => $trxId]);
    } else {
        $pdo->prepare("UPDATE transactions SET status = 'cancelled' WHERE id = :id AND type = 'out' AND status = 'pending' AND requested_by = :uid")
            ->execute(['id' => $trxId, 'uid' => $uid]);
    }

    flash_set('info', 'Permintaan barang keluar telah dibatalkan.');
    header('Location: ' . BASE_URL . 'index.php?page=outbound');
    exit;
}

header('Location: ' . BASE_URL . 'index.php?page=outbound');
exit;
