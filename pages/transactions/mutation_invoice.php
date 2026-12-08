<?php
$pageTitle = 'Faktur Mutasi Barang - ' . APP_NAME;
require_once __DIR__ . '/../../includes/header.php';
require_gudang(); // Hak akses sama dengan fitur Mutasi (Superadmin & Gudang)
require_once __DIR__ . '/../../includes/navbar.php';

$pdo = db();
$mutationId = (int)($_GET['id'] ?? 0);
$refParam = sanitize($_GET['ref'] ?? '');

if (!$pdo || ($mutationId <= 0 && empty($refParam))) {
    flash_set('error', 'Data mutasi tidak ditemukan.');
    header('Location: ' . BASE_URL . 'index.php?page=stock_cards');
    exit;
}

// 1. Ambil baris mutasi acuan
if ($mutationId > 0) {
    $stmtBase = $pdo->prepare("SELECT * FROM stock_mutations WHERE id = :id LIMIT 1");
    $stmtBase->execute(['id' => $mutationId]);
    $baseMutation = $stmtBase->fetch();
} else {
    $stmtBase = $pdo->prepare("SELECT * FROM stock_mutations WHERE reference_no = :ref ORDER BY id ASC LIMIT 1");
    $stmtBase->execute(['ref' => $refParam]);
    $baseMutation = $stmtBase->fetch();
}

if (!$baseMutation) {
    flash_set('error', 'Data mutasi tidak ditemukan.');
    header('Location: ' . BASE_URL . 'index.php?page=stock_cards');
    exit;
}

$refNo = $baseMutation['reference_no'] ?? '';
$refType = $baseMutation['reference_type'] ?? '';

// 2. Pastikan Nomor Faktur permanen (MTS/YYYY/MM/0001) tersedia dan tidak berubah saat dicetak ulang
$invoiceNo = $baseMutation['invoice_no'] ?? '';
if (empty($invoiceNo)) {
    try {
        $pdo->beginTransaction();

        // Cek ulang dengan FOR UPDATE jika satu reference_no sudah punya invoice_no
        if (!empty($refNo)) {
            $stmtExisting = $pdo->prepare("SELECT invoice_no FROM stock_mutations WHERE reference_no = :ref AND invoice_no IS NOT NULL AND invoice_no != '' LIMIT 1 FOR UPDATE");
            $stmtExisting->execute(['ref' => $refNo]);
            $existingInv = $stmtExisting->fetchColumn();
        } else {
            $stmtExisting = $pdo->prepare("SELECT invoice_no FROM stock_mutations WHERE id = :id FOR UPDATE");
            $stmtExisting->execute(['id' => $baseMutation['id']]);
            $existingInv = $stmtExisting->fetchColumn();
        }

        if (!empty($existingInv)) {
            $invoiceNo = $existingInv;
        } else {
            $mutDate = !empty($baseMutation['date']) ? strtotime($baseMutation['date']) : time();
            $yearMonth = date('Y/m', $mutDate);
            $prefix = "MTS/{$yearMonth}/";

            $stmtMax = $pdo->prepare("
                SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(invoice_no, '/', -1) AS UNSIGNED)), 0)
                FROM stock_mutations
                WHERE invoice_no LIKE :prefix
                FOR UPDATE
            ");
            $stmtMax->execute(['prefix' => $prefix . '%']);
            $nextSeq = (int)$stmtMax->fetchColumn() + 1;
            $invoiceNo = $prefix . str_pad((string)$nextSeq, 4, '0', STR_PAD_LEFT);

            if (!empty($refNo)) {
                $pdo->prepare("UPDATE stock_mutations SET invoice_no = :inv WHERE reference_no = :ref")
                    ->execute(['inv' => $invoiceNo, 'ref' => $refNo]);
            } else {
                $pdo->prepare("UPDATE stock_mutations SET invoice_no = :inv WHERE id = :id")
                    ->execute(['inv' => $invoiceNo, 'id' => $baseMutation['id']]);
            }
        }

        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $invoiceNo = 'MTS/' . date('Y/m') . '/' . str_pad((string)$baseMutation['id'], 4, '0', STR_PAD_LEFT);
    }
}

// 3. Ambil seluruh item mutasi untuk dokumen ini (1 barang maupun banyak barang)
if (!empty($refNo)) {
    $stmtItems = $pdo->prepare("
        SELECT m.*, p.sku, p.name as product_name, u.symbol as unit_symbol, u.name as unit_name,
               l.warehouse_name, l.rack_code, usr.name as user_name
        FROM stock_mutations m
        JOIN products p ON m.product_id = p.id
        LEFT JOIN units u ON p.unit_id = u.id
        LEFT JOIN locations l ON m.location_id = l.id
        LEFT JOIN users usr ON m.user_id = usr.id
        WHERE m.reference_no = :ref
        ORDER BY m.id ASC
    ");
    $stmtItems->execute(['ref' => $refNo]);
    $items = $stmtItems->fetchAll();
} else {
    $stmtItems = $pdo->prepare("
        SELECT m.*, p.sku, p.name as product_name, u.symbol as unit_symbol, u.name as unit_name,
               l.warehouse_name, l.rack_code, usr.name as user_name
        FROM stock_mutations m
        JOIN products p ON m.product_id = p.id
        LEFT JOIN units u ON p.unit_id = u.id
        LEFT JOIN locations l ON m.location_id = l.id
        LEFT JOIN users usr ON m.user_id = usr.id
        WHERE m.id = :id
    ");
    $stmtItems->execute(['id' => $baseMutation['id']]);
    $items = $stmtItems->fetchAll();
}

// 4. Ambil data perusahaan dari settings
$settings = [];
foreach ($pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll() as $s) {
    $settings[$s['setting_key']] = $s['setting_value'];
}
$companyName = $settings['company_name'] ?? 'Inventa Logistik Mandiri';
$companyAddress = $settings['company_address'] ?? 'Jl. Raya Logistik Industri No. 88, Jakarta';
$companyContact = $settings['company_contact'] ?? 'Telp: (021) 555-0199 | Email: gudang@inventaris.com';

// 5. Ambil info transaksi terkait untuk Lokasi Asal, Lokasi Tujuan, & Catatan Mutasi
$trxInfo = null;
$opnameInfo = null;
if (!empty($refNo)) {
    $stmtTrx = $pdo->prepare("
        SELECT t.*, s.name as supplier_name, u_req.name as requester_name, u_real.name as realizer_name
        FROM transactions t
        LEFT JOIN suppliers s ON t.supplier_id = s.id
        LEFT JOIN users u_req ON COALESCE(t.requested_by, t.user_id) = u_req.id
        LEFT JOIN users u_real ON t.realized_by = u_real.id
        WHERE t.transaction_no = :ref
        LIMIT 1
    ");
    $stmtTrx->execute(['ref' => $refNo]);
    $trxInfo = $stmtTrx->fetch();

    if (!$trxInfo && strpos($refNo, 'SOP-') === 0) {
        $stmtOp = $pdo->prepare("
            SELECT o.*, u.name as auditor_name
            FROM stock_opnames o
            LEFT JOIN users u ON o.user_id = u.id
            WHERE o.opname_no = :ref
            LIMIT 1
        ");
        $stmtOp->execute(['ref' => $refNo]);
        $opnameInfo = $stmtOp->fetch();
    }
}

// Tentukan Lokasi Asal & Tujuan
$firstItem = $items[0] ?? $baseMutation;
$warehouseLabel = trim(($firstItem['warehouse_name'] ?? 'Gudang Utama') . (!empty($firstItem['rack_code']) ? ' (' . $firstItem['rack_code'] . ')' : ''));

if ($refType === 'barang_masuk') {
    $asalLokasi = !empty($trxInfo['supplier_name']) ? 'Supplier: ' . $trxInfo['supplier_name'] : 'Pemasok / Supplier Eksternal';
    $tujuanLokasi = $warehouseLabel;
    $pengirimNama = $trxInfo['supplier_name'] ?? 'Pihak Supplier';
    $penerimaNama = $trxInfo['realizer_name'] ?? ($firstItem['user_name'] ?? 'Bagian Gudang');
} elseif ($refType === 'barang_keluar') {
    $asalLokasi = $warehouseLabel;
    $tujuanLokasi = !empty($trxInfo['destination']) ? $trxInfo['destination'] : 'Tujuan Internal / Agen';
    $pengirimNama = $trxInfo['realizer_name'] ?? ($firstItem['user_name'] ?? 'Bagian Gudang');
    $penerimaNama = !empty($trxInfo['destination']) ? $trxInfo['destination'] : ($trxInfo['requester_name'] ?? 'Penerima');
} elseif ($refType === 'opname_penyesuaian') {
    $asalLokasi = $warehouseLabel;
    $tujuanLokasi = 'Penyesuaian Audit Opname (' . $warehouseLabel . ')';
    $pengirimNama = $opnameInfo['auditor_name'] ?? ($firstItem['user_name'] ?? 'Auditor');
    $penerimaNama = 'Sistem Inventaris';
} else {
    $asalLokasi = 'Saldo Awal Inventaris';
    $tujuanLokasi = $warehouseLabel;
    $pengirimNama = $firstItem['user_name'] ?? 'Admin';
    $penerimaNama = 'Bagian Gudang';
}

// Catatan Mutasi (gabungkan dari transaksi/opname jika ada, fallback ke catatan item)
$mutationNotes = '';
if (!empty($trxInfo['notes'])) {
    $mutationNotes = $trxInfo['notes'];
    if (!empty($trxInfo['realization_notes'])) {
        $mutationNotes .= ' | Realisasi: ' . $trxInfo['realization_notes'];
    }
} elseif (!empty($opnameInfo['notes'])) {
    $mutationNotes = $opnameInfo['notes'];
} elseif (!empty($firstItem['notes'])) {
    $mutationNotes = $firstItem['notes'];
}

// Hitung Total Jenis Barang & Total Jumlah per Satuan (TIDAK menjumlahkan satuan berbeda)
$uniqueProducts = [];
$totalsByUnit = [];
foreach ($items as $it) {
    $uniqueProducts[$it['product_id']] = true;
    $unit = !empty($it['unit_symbol']) ? $it['unit_symbol'] : 'Unit';
    $qty = ($it['qty_in'] > 0) ? (int)$it['qty_in'] : (int)$it['qty_out'];
    $totalsByUnit[$unit] = ($totalsByUnit[$unit] ?? 0) + $qty;
}
$totalJenisBarang = count($uniqueProducts);

$backUrl = BASE_URL . 'index.php?page=stock_cards';
if (!empty($_GET['from']) && $_GET['from'] === 'product' && !empty($firstItem['product_id'])) {
    $backUrl = BASE_URL . 'index.php?page=products_detail&id=' . (int)$firstItem['product_id'];
}
?>

<style>
@media print {
    @page {
        size: A4 portrait;
        margin: 12mm;
    }
    body {
        background: #ffffff !important;
        color: #000000 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    main {
        margin-left: 0 !important;
        padding: 0 !important;
        overflow: visible !important;
    }
    .invoice-paper {
        box-shadow: none !important;
        border: none !important;
        padding: 0 !important;
        margin: 0 !important;
        max-width: 100% !important;
        width: 100% !important;
        color: #000000 !important;
    }
    .invoice-table thead {
        display: table-header-group;
    }
    .invoice-table tr {
        break-inside: avoid;
        page-break-inside: avoid;
    }
    .signature-block {
        break-inside: avoid;
        page-break-inside: avoid;
    }
    .bw-border {
        border-color: #000000 !important;
    }
    .bw-text {
        color: #000000 !important;
    }
}
</style>

<div class="flex-1 flex overflow-hidden">
    <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

    <main class="flex-1 overflow-y-auto md:ml-64 p-4 sm:p-6 lg:p-8 pb-24 md:pb-8">
        
        <!-- Action Toolbar (Disembunyikan saat cetak) -->
        <div class="no-print mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between max-w-4xl mx-auto">
            <div>
                <h1 class="text-xl font-black text-slate-900">Pratinjau Faktur Mutasi Barang</h1>
                <p class="text-xs text-slate-500">Nomor Faktur: <span class="font-mono font-bold text-slate-800"><?= sanitize($invoiceNo) ?></span></p>
            </div>

            <div class="flex items-center gap-2">
                <a href="<?= $backUrl ?>" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                    <i data-lucide="arrow-left" class="h-4 w-4"></i>
                    <span>Kembali</span>
                </a>
                <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-brand-600 to-crimson-600 px-5 py-2 text-xs font-bold text-white shadow-md hover:from-brand-700 hover:to-crimson-700 transition">
                    <i data-lucide="printer" class="h-4 w-4"></i>
                    <span>Cetak / Simpan PDF</span>
                </button>
            </div>
        </div>

        <!-- Kertas Faktur A4 -->
        <div class="invoice-paper max-w-4xl mx-auto bg-white p-8 sm:p-10 rounded-2xl shadow-sm border border-slate-200 text-slate-900">
            
            <!-- 1. KOP INSTANSI / PERUSAHAAN -->
            <div class="flex items-start justify-between gap-4 border-b-2 border-slate-900 bw-border pb-4 mb-5">
                <div class="flex items-center gap-4">
                    <img src="<?= BASE_URL ?>assets/icons/icon-192.png" alt="Logo" class="h-14 w-14 object-contain rounded-lg border border-slate-300 bw-border">
                    <div>
                        <h2 class="text-lg font-black uppercase tracking-wide text-slate-900 bw-text"><?= sanitize($companyName) ?></h2>
                        <p class="text-xs text-slate-700 bw-text"><?= sanitize($companyAddress) ?></p>
                        <p class="text-xs text-slate-700 bw-text"><?= sanitize($companyContact) ?></p>
                    </div>
                </div>
                <div class="text-right text-[11px] text-slate-600 bw-text shrink-0">
                    <p class="font-bold uppercase">Dokumen Gudang</p>
                    <p>Ref: <span class="font-mono font-bold"><?= sanitize($refNo ?: '-') ?></span></p>
                </div>
            </div>

            <!-- 2. JUDUL FAKTUR -->
            <div class="text-center mb-6">
                <h1 class="text-lg font-black uppercase tracking-widest underline underline-offset-4 text-slate-900 bw-text">
                    FAKTUR MUTASI BARANG
                </h1>
            </div>

            <!-- 3. META DATA FAKTUR & LOKASI ASAL / TUJUAN -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 border border-slate-300 bw-border rounded-lg p-3.5 mb-5 text-xs">
                <div class="space-y-1">
                    <div class="flex">
                        <span class="w-32 font-bold text-slate-700 bw-text">Nomor Faktur</span>
                        <span class="font-mono font-black text-slate-900 bw-text">: <?= sanitize($invoiceNo) ?></span>
                    </div>
                    <div class="flex">
                        <span class="w-32 font-bold text-slate-700 bw-text">Tanggal Mutasi</span>
                        <span class="bw-text">: <?= format_date($baseMutation['date']) ?></span>
                    </div>
                    <div class="flex">
                        <span class="w-32 font-bold text-slate-700 bw-text">Tanggal Cetak</span>
                        <span class="bw-text">: <?= format_date(date('Y-m-d')) ?>, <?= date('H:i') ?> WIB</span>
                    </div>
                </div>

                <div class="space-y-1">
                    <div class="flex">
                        <span class="w-32 font-bold text-slate-700 bw-text">Jenis Mutasi</span>
                        <span class="uppercase font-bold bw-text">: <?= sanitize(str_replace('_', ' ', $refType)) ?></span>
                    </div>
                    <div class="flex">
                        <span class="w-32 font-bold text-slate-700 bw-text">Lokasi Asal</span>
                        <span class="font-semibold bw-text">: <?= sanitize($asalLokasi) ?></span>
                    </div>
                    <div class="flex">
                        <span class="w-32 font-bold text-slate-700 bw-text">Lokasi Tujuan</span>
                        <span class="font-semibold bw-text">: <?= sanitize($tujuanLokasi) ?></span>
                    </div>
                </div>
            </div>

            <!-- 4. TABEL BARANG (Header berulang tiap halaman saat cetak) -->
            <table class="invoice-table w-full border-collapse border border-slate-900 bw-border text-xs mb-5">
                <thead>
                    <tr class="bg-slate-100 text-slate-900 bw-text border-b border-slate-900 bw-border">
                        <th class="border border-slate-400 bw-border px-2.5 py-2 text-center w-10">No</th>
                        <th class="border border-slate-400 bw-border px-2.5 py-2 text-left w-28">Kode</th>
                        <th class="border border-slate-400 bw-border px-2.5 py-2 text-left">Nama Barang</th>
                        <th class="border border-slate-400 bw-border px-2.5 py-2 text-right w-24">Jumlah</th>
                        <th class="border border-slate-400 bw-border px-2.5 py-2 text-center w-20">Satuan</th>
                        <th class="border border-slate-400 bw-border px-2.5 py-2 text-left">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $idx => $it): 
                        $qty = ($it['qty_in'] > 0) ? (int)$it['qty_in'] : (int)$it['qty_out'];
                        $directionPrefix = ($it['qty_in'] > 0) ? '+' : '-';
                    ?>
                        <tr>
                            <td class="border border-slate-300 bw-border px-2.5 py-1.5 text-center"><?= $idx + 1 ?></td>
                            <td class="border border-slate-300 bw-border px-2.5 py-1.5 font-mono font-bold"><?= sanitize($it['sku']) ?></td>
                            <td class="border border-slate-300 bw-border px-2.5 py-1.5 font-semibold"><?= sanitize($it['product_name']) ?></td>
                            <td class="border border-slate-300 bw-border px-2.5 py-1.5 text-right font-bold"><?= $directionPrefix . number_format($qty) ?></td>
                            <td class="border border-slate-300 bw-border px-2.5 py-1.5 text-center"><?= sanitize($it['unit_symbol'] ?? 'Unit') ?></td>
                            <td class="border border-slate-300 bw-border px-2.5 py-1.5"><?= sanitize($it['notes'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- 5. RINGKASAN TOTAL & CATATAN MUTASI -->
            <div class="signature-block space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 border border-slate-300 bw-border rounded-lg p-3.5 text-xs">
                    <div class="space-y-1">
                        <div class="flex justify-between sm:justify-start sm:gap-4">
                            <span class="font-bold text-slate-700 bw-text">Total Jenis Barang:</span>
                            <span class="font-black text-slate-900 bw-text"><?= number_format($totalJenisBarang) ?> Jenis</span>
                        </div>
                        <div class="flex justify-between sm:justify-start sm:gap-4">
                            <span class="font-bold text-slate-700 bw-text">Total Jumlah:</span>
                            <span class="font-black text-slate-900 bw-text">
                                <?php
                                $parts = [];
                                foreach ($totalsByUnit as $u => $sum) {
                                    $parts[] = number_format($sum) . ' ' . sanitize($u);
                                }
                                echo implode(', ', $parts);
                                ?>
                            </span>
                        </div>
                    </div>
                    <div>
                        <span class="font-bold text-slate-700 bw-text block mb-0.5">Catatan Mutasi:</span>
                        <p class="text-slate-800 bw-text"><?= !empty(trim($mutationNotes)) ? sanitize($mutationNotes) : '-' ?></p>
                    </div>
                </div>

                <!-- 6. BLOK TANDA TANGAN (Pengirim, Penerima, Mengetahui) -->
                <div class="grid grid-cols-3 gap-6 pt-4 text-center text-xs">
                    <div>
                        <p class="font-bold text-slate-800 bw-text mb-16">Pengirim,</p>
                        <div class="border-t border-slate-800 bw-border pt-1 mx-4">
                            <p class="font-bold text-slate-900 bw-text"><?= sanitize($pengirimNama) ?></p>
                        </div>
                    </div>
                    <div>
                        <p class="font-bold text-slate-800 bw-text mb-16">Penerima,</p>
                        <div class="border-t border-slate-800 bw-border pt-1 mx-4">
                            <p class="font-bold text-slate-900 bw-text"><?= sanitize($penerimaNama) ?></p>
                        </div>
                    </div>
                    <div>
                        <p class="font-bold text-slate-800 bw-text mb-16">Mengetahui,</p>
                        <div class="border-t border-slate-800 bw-border pt-1 mx-4">
                            <p class="font-bold text-slate-900 bw-text">Pimpinan / Superadmin</p>
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </main>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
