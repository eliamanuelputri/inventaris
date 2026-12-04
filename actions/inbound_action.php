<?php
/**
 * Inbound Transaction Action Controller
 * Alur: Bagian Gudang / Superadmin mencatat Barang Masuk (manual atau Import Excel/CSV).
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();
$pdo = db();
if (!$pdo) {
    flash_set('error', 'Koneksi database bermasalah.');
    header('Location: ' . BASE_URL . 'index.php?page=inbound');
    exit;
}

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

/**
 * Helper internal: eksekusi penambahan stok ke database saat realisasi
 */
function execute_inbound_stock_update(
    PDO $pdo,
    int $trxId,
    string $trxNo,
    int $productId,
    int $qty,
    float $price,
    ?int $locationId,
    string $batchNo,
    ?string $expiryDate,
    int $userId,
    ?int $existingItemId = null,
    string $itemNotes = ''
): void {
    $subtotal = $qty * $price;
    $batchId = null;

    if ($qty > 0 && (!empty($batchNo) || !empty($expiryDate))) {
        $bNo = !empty($batchNo) ? $batchNo : ('LOT-' . date('Ymd') . '-' . mt_rand(100, 999));
        $stmtBatch = $pdo->prepare("
            INSERT INTO product_batches (product_id, batch_no, expiry_date, initial_qty, current_qty, location_id)
            VALUES (:pid, :bno, :exp, :iqty, :cqty, :loc)
        ");
        $stmtBatch->execute([
            'pid' => $productId,
            'bno' => $bNo,
            'exp' => $expiryDate,
            'iqty' => $qty,
            'cqty' => $qty,
            'loc' => $locationId
        ]);
        $batchId = (int)$pdo->lastInsertId();
    }

    if ($existingItemId) {
        $stmtUpItem = $pdo->prepare("
            UPDATE transaction_items 
            SET qty = :qty, batch_id = :bid, location_id = :loc, unit_price = :price, subtotal = :sub, expiry_date = :exp, notes = :notes
            WHERE id = :id AND transaction_id = :tid
        ");
        $stmtUpItem->execute([
            'qty' => $qty,
            'bid' => $batchId,
            'loc' => $locationId,
            'price' => $price,
            'sub' => $subtotal,
            'exp' => $expiryDate,
            'notes' => $itemNotes,
            'id' => $existingItemId,
            'tid' => $trxId
        ]);
    } else {
        $stmtItem = $pdo->prepare("
            INSERT INTO transaction_items (transaction_id, product_id, batch_id, location_id, requested_qty, qty, unit_price, subtotal, expiry_date, notes)
            VALUES (:tid, :pid, :bid, :loc, :rqty, :qty, :price, :sub, :exp, :notes)
        ");
        $stmtItem->execute([
            'tid' => $trxId,
            'pid' => $productId,
            'bid' => $batchId,
            'loc' => $locationId,
            'rqty' => $qty,
            'qty' => $qty,
            'price' => $price,
            'sub' => $subtotal,
            'exp' => $expiryDate,
            'notes' => $itemNotes
        ]);
    }

    if ($qty > 0) {
        $stmtProd = $pdo->prepare("
            UPDATE products 
            SET current_stock = current_stock + :qty,
                purchase_price = CASE WHEN :new_price_cond > 0 THEN :new_price_val ELSE purchase_price END
            WHERE id = :pid
        ");
        $stmtProd->execute([
            'qty' => $qty,
            'new_price_cond' => $price,
            'new_price_val' => $price,
            'pid' => $productId
        ]);

        $stmtGetStock = $pdo->prepare("SELECT current_stock FROM products WHERE id = :pid");
        $stmtGetStock->execute(['pid' => $productId]);
        $newStock = (int)$stmtGetStock->fetchColumn();

        record_stock_mutation(
            $pdo,
            $productId,
            $batchId,
            $locationId,
            'barang_masuk',
            $trxNo,
            $qty,
            0,
            $newStock,
            "Realisasi Barang Masuk #{$trxNo}" . ($itemNotes ? " ({$itemNotes})" : ''),
            $userId
        );
    }
}

// 1. CREATE: Gudang / Superadmin membuat Barang Masuk ke Gudang
if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_gudang();

    $supplierId = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;
    $refNo = sanitize($_POST['reference_no'] ?? '');
    $trxDate = sanitize($_POST['transaction_date'] ?? date('Y-m-d'));
    $notes = sanitize($_POST['notes'] ?? '');
    $items = $_POST['items'] ?? [];
    $realizeNow = isset($_POST['realize_now']) && $_POST['realize_now'] === '1';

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
        header('Location: ' . BASE_URL . 'index.php?page=inbound_create');
        exit;
    }

    $trxNo = generate_trx_no('in');
    $userId = (int)$_SESSION['user']['id'];
    $status = $realizeNow ? 'completed' : 'pending';

    try {
        $pdo->beginTransaction();

        $totalItems = 0;
        $totalAmount = 0;
        foreach ($validItems as $item) {
            $qty = (int)$item['qty'];
            $price = (float)($item['unit_price'] ?? 0);
            $totalItems += $qty;
            $totalAmount += ($qty * $price);
        }

        $stmtTrx = $pdo->prepare("
            INSERT INTO transactions (transaction_no, type, status, reason, supplier_id, reference_no, transaction_date, user_id, requested_by, realized_by, realized_at, total_items, total_amount, notes)
            VALUES (:trx_no, 'in', :status, 'pembelian', :sup_id, :ref_no, :trx_date, :user_id, :req_by, :real_by, :real_at, :tot_items, :tot_amount, :notes)
        ");
        $stmtTrx->execute([
            'trx_no' => $trxNo,
            'status' => $status,
            'sup_id' => $supplierId,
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

        foreach ($validItems as $item) {
            $productId = (int)$item['product_id'];
            $qty = (int)$item['qty'];
            $price = (float)($item['unit_price'] ?? 0);
            $locationId = !empty($item['location_id']) ? (int)$item['location_id'] : null;
            $batchNo = sanitize($item['batch_no'] ?? '');
            $expiryDate = !empty($item['expiry_date']) ? $item['expiry_date'] : null;

            if ($realizeNow) {
                execute_inbound_stock_update($pdo, $trxId, $trxNo, $productId, $qty, $price, $locationId, $batchNo, $expiryDate, $userId);
            } else {
                $stmtItem = $pdo->prepare("
                    INSERT INTO transaction_items (transaction_id, product_id, location_id, requested_qty, qty, unit_price, subtotal, expiry_date)
                    VALUES (:tid, :pid, :loc, :rqty, 0, :price, :sub, :exp)
                ");
                $stmtItem->execute([
                    'tid' => $trxId,
                    'pid' => $productId,
                    'loc' => $locationId,
                    'rqty' => $qty,
                    'price' => $price,
                    'sub' => $qty * $price,
                    'exp' => $expiryDate
                ]);
            }
        }

        $pdo->commit();
        if ($realizeNow) {
            flash_set('success', "Barang Masuk #{$trxNo} berhasil direalisasikan langsung! Stok bertambah otomatis.");
        } else {
            flash_set('success', "Request Barang Masuk #{$trxNo} berhasil disimpan (status: Pending).");
        }
        header('Location: ' . BASE_URL . 'index.php?page=inbound');
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        flash_set('error', 'Gagal memproses barang masuk: ' . $e->getMessage());
        header('Location: ' . BASE_URL . 'index.php?page=inbound_create');
        exit;
    }
}

// 2. REALIZE: Bagian Gudang / Superadmin merealisasikan Request Barang Masuk
if ($action === 'realize' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_gudang();
    $trxId = (int)($_POST['transaction_id'] ?? 0);
    $realizationNotes = sanitize($_POST['realization_notes'] ?? '');
    $items = $_POST['items'] ?? [];
    $userId = (int)$_SESSION['user']['id'];

    try {
        $pdo->beginTransaction();

        $stmtCheck = $pdo->prepare("SELECT * FROM transactions WHERE id = :id AND type = 'in' AND status = 'pending' FOR UPDATE");
        $stmtCheck->execute(['id' => $trxId]);
        $trx = $stmtCheck->fetch();

        if (!$trx) {
            throw new Exception("Request barang masuk tidak ditemukan atau sudah direalisasikan.");
        }

        $totalActualQty = 0;
        $totalActualAmount = 0;

        foreach ($items as $itemId => $item) {
            $itemId = (int)$itemId;
            $productId = (int)($item['product_id'] ?? 0);
            $actualQty = max(0, (int)($item['qty'] ?? 0));
            $price = (float)($item['unit_price'] ?? 0);
            $locationId = !empty($item['location_id']) ? (int)$item['location_id'] : null;
            $batchNo = sanitize($item['batch_no'] ?? '');
            $expiryDate = !empty($item['expiry_date']) ? $item['expiry_date'] : null;
            $itemNotes = sanitize($item['notes'] ?? '');

            if ($productId <= 0) continue;

            execute_inbound_stock_update(
                $pdo,
                $trxId,
                $trx['transaction_no'],
                $productId,
                $actualQty,
                $price,
                $locationId,
                $batchNo,
                $expiryDate,
                $userId,
                $itemId,
                $itemNotes
            );

            $totalActualQty += $actualQty;
            $totalActualAmount += ($actualQty * $price);
        }

        $stmtUpdateTrx = $pdo->prepare("
            UPDATE transactions 
            SET status = 'completed', realized_by = :uid, realized_at = NOW(), 
                total_items = :tot_items, total_amount = :tot_amount, realization_notes = :rnotes
            WHERE id = :id
        ");
        $stmtUpdateTrx->execute([
            'uid' => $userId,
            'tot_items' => $totalActualQty,
            'tot_amount' => $totalActualAmount,
            'rnotes' => $realizationNotes,
            'id' => $trxId
        ]);

        $pdo->commit();
        flash_set('success', "Realisasi Barang Masuk #{$trx['transaction_no']} selesai! Stok fisik bertambah {$totalActualQty} unit.");
        header('Location: ' . BASE_URL . 'index.php?page=inbound');
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        flash_set('error', 'Gagal merealisasikan barang masuk: ' . $e->getMessage());
        header('Location: ' . BASE_URL . 'index.php?page=inbound_realize&id=' . $trxId);
        exit;
    }
}

// 3. CANCEL: Bagian Gudang / Superadmin membatalkan Request yang masih pending
if ($action === 'cancel') {
    require_gudang();
    $trxId = (int)($_GET['id'] ?? 0);

    $stmt = $pdo->prepare("UPDATE transactions SET status = 'cancelled' WHERE id = :id AND type = 'in' AND status = 'pending'");
    $stmt->execute(['id' => $trxId]);

    flash_set('info', 'Request barang masuk telah dibatalkan.');
    header('Location: ' . BASE_URL . 'index.php?page=inbound');
    exit;
}

// 4. IMPORT EXCEL / CSV: Bagian Gudang / Superadmin import massal barang masuk
if ($action === 'import' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_gudang();

    $supplierId = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;
    $refNo = sanitize($_POST['reference_no'] ?? ('IMP-' . date('Ymd')));
    $trxDate = sanitize($_POST['transaction_date'] ?? date('Y-m-d'));
    $notes = sanitize($_POST['notes'] ?? 'Import Massal Barang Masuk (Excel/CSV)');
    $rowsJson = (string)($_POST['import_rows'] ?? '[]');
    $rows = json_decode($rowsJson, true);

    if (!is_array($rows) || empty($rows)) {
        flash_set('error', 'Data import kosong atau format tidak valid.');
        header('Location: ' . BASE_URL . 'index.php?page=inbound');
        exit;
    }

    $userId = (int)$_SESSION['user']['id'];
    $trxNo = generate_trx_no('in');

    try {
        $pdo->beginTransaction();

        $prodMap = [];
        foreach ($pdo->query("SELECT id, sku, purchase_price, location_id FROM products")->fetchAll() as $p) {
            $prodMap[strtoupper(trim($p['sku']))] = $p;
        }
        $locMap = [];
        foreach ($pdo->query("SELECT id, rack_code FROM locations")->fetchAll() as $l) {
            $locMap[strtoupper(trim($l['rack_code']))] = (int)$l['id'];
        }

        $validatedItems = [];
        $totalItems = 0;
        $totalAmount = 0;

        foreach ($rows as $idx => $r) {
            $rowNum = $idx + 1;
            $sku = strtoupper(trim((string)($r['sku'] ?? '')));
            $qty = (int)($r['qty'] ?? 0);

            if (empty($sku) || $qty <= 0) {
                continue;
            }

            if (!isset($prodMap[$sku])) {
                throw new Exception("Baris #{$rowNum}: Kode SKU '{$sku}' tidak ditemukan di Katalog Barang.");
            }

            $prod = $prodMap[$sku];
            $price = isset($r['harga_beli']) && (float)$r['harga_beli'] > 0
                ? (float)$r['harga_beli']
                : (float)$prod['purchase_price'];
            $batchNo = sanitize($r['batch_no'] ?? '');
            $expiryDate = !empty($r['expiry_date']) ? date('Y-m-d', strtotime((string)$r['expiry_date'])) : null;
            if ($expiryDate === '1970-01-01') $expiryDate = null;

            $rackCode = strtoupper(trim((string)($r['lokasi_rak'] ?? '')));
            $locationId = ($rackCode && isset($locMap[$rackCode]))
                ? $locMap[$rackCode]
                : ($prod['location_id'] ? (int)$prod['location_id'] : null);

            $validatedItems[] = [
                'product_id' => (int)$prod['id'],
                'qty' => $qty,
                'price' => $price,
                'location_id' => $locationId,
                'batch_no' => $batchNo,
                'expiry_date' => $expiryDate
            ];

            $totalItems += $qty;
            $totalAmount += ($qty * $price);
        }

        if (empty($validatedItems)) {
            throw new Exception("Tidak ada baris valid (SKU & Qty > 0) untuk diimport.");
        }

        $stmtTrx = $pdo->prepare("
            INSERT INTO transactions (transaction_no, type, status, reason, supplier_id, reference_no, transaction_date, user_id, requested_by, realized_by, realized_at, total_items, total_amount, notes)
            VALUES (:trx_no, 'in', 'completed', 'pembelian', :sup_id, :ref_no, :trx_date, :uid, :req_by, :real_by, NOW(), :tot_items, :tot_amount, :notes)
        ");
        $stmtTrx->execute([
            'trx_no' => $trxNo,
            'sup_id' => $supplierId,
            'ref_no' => $refNo,
            'trx_date' => $trxDate,
            'uid' => $userId,
            'req_by' => $userId,
            'real_by' => $userId,
            'tot_items' => $totalItems,
            'tot_amount' => $totalAmount,
            'notes' => $notes
        ]);
        $trxId = (int)$pdo->lastInsertId();

        foreach ($validatedItems as $it) {
            execute_inbound_stock_update(
                $pdo,
                $trxId,
                $trxNo,
                $it['product_id'],
                $it['qty'],
                $it['price'],
                $it['location_id'],
                $it['batch_no'],
                $it['expiry_date'],
                $userId,
                null,
                'Import Excel/CSV'
            );
        }

        $pdo->commit();
        $countSku = count($validatedItems);
        flash_set('success', "Import Berhasil! Transaksi #{$trxNo} mencatat {$countSku} SKU ({$totalItems} unit masuk) dan stok bertambah otomatis.");
        header('Location: ' . BASE_URL . 'index.php?page=inbound');
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        flash_set('error', 'Gagal Import Barang Masuk: ' . $e->getMessage());
        header('Location: ' . BASE_URL . 'index.php?page=inbound');
        exit;
    }
}

header('Location: ' . BASE_URL . 'index.php?page=inbound');
exit;
