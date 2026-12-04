<?php
$pageTitle = 'Barang Masuk (Request & Realisasi) - ' . APP_NAME;
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';

$pdo = db();
$search = sanitize($_GET['q'] ?? '');
$supplierFilter = !empty($_GET['sup']) ? (int)$_GET['sup'] : 0;
$statusFilter = sanitize($_GET['status'] ?? '');
$startDate = sanitize($_GET['start'] ?? '');
$endDate = sanitize($_GET['end'] ?? '');

$suppliers = $pdo ? $pdo->query("SELECT * FROM suppliers ORDER BY name ASC")->fetchAll() : [];

$where = ["t.type = 'in'"];
$params = [];

if (!empty($search)) {
    $where[] = "(t.transaction_no LIKE :q1 OR t.reference_no LIKE :q2 OR s.name LIKE :q3)";
    $likeQ = "%{$search}%";
    $params['q1'] = $likeQ;
    $params['q2'] = $likeQ;
    $params['q3'] = $likeQ;
}

if ($supplierFilter > 0) {
    $where[] = "t.supplier_id = :sup";
    $params['sup'] = $supplierFilter;
}

if (!empty($statusFilter)) {
    $where[] = "t.status = :status";
    $params['status'] = $statusFilter;
}

if (!empty($startDate)) {
    $where[] = "t.transaction_date >= :sdate";
    $params['sdate'] = $startDate;
}

if (!empty($endDate)) {
    $where[] = "t.transaction_date <= :edate";
    $params['edate'] = $endDate;
}

$sql = "
    SELECT t.*, s.name as supplier_name, s.phone as supplier_phone, 
           u_req.name as requester_name, u_real.name as realizer_name
    FROM transactions t
    LEFT JOIN suppliers s ON t.supplier_id = s.id
    LEFT JOIN users u_req ON COALESCE(t.requested_by, t.user_id) = u_req.id
    LEFT JOIN users u_real ON t.realized_by = u_real.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY FIELD(t.status, 'pending', 'completed', 'cancelled'), t.transaction_date DESC, t.id DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Hitung jumlah pending untuk badge
$pendingCount = (int)$pdo->query("SELECT COUNT(*) FROM transactions WHERE type = 'in' AND status = 'pending'")->fetchColumn();
?>

<div class="flex-1 flex overflow-hidden">
    <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

    <main class="flex-1 overflow-y-auto md:ml-64 p-4 sm:p-6 lg:p-8 pb-24 md:pb-8" x-data="{ importModalOpen: false }">
        
        <!-- Header -->
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-black tracking-tight text-slate-900">
                    Barang Masuk (Request &amp; Realisasi)
                </h1>
                <p class="text-xs text-slate-500 mt-1">
                    <strong>Admin</strong> membuat Request Pembelian, <strong>Petugas Lapangan</strong> melakukan cek fisik &amp; Realisasi agar stok bertambah.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button 
                    type="button" 
                    onclick="exportTableToExcel('inbound-table', 'Laporan_Barang_Masuk')" 
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition"
                >
                    <i data-lucide="file-spreadsheet" class="h-4 w-4 text-emerald-600"></i>
                    <span>Export Excel</span>
                </button>

                <?php if (is_gudang() || is_superadmin()): ?>
                    <button 
                        type="button" 
                        @click="importModalOpen = true"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-brand-200 bg-brand-50 px-3 py-1.5 text-xs font-bold text-brand-700 shadow-sm hover:bg-brand-100 transition"
                    >
                        <i data-lucide="upload" class="h-4 w-4"></i>
                        <span>Import Excel / CSV</span>
                    </button>

                    <a 
                        href="<?= BASE_URL ?>index.php?page=inbound_create" 
                        class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-700 px-3.5 py-1.5 text-xs font-bold text-white shadow-md shadow-emerald-500/20 hover:from-emerald-700 hover:to-teal-800 transition"
                    >
                        <i data-lucide="plus" class="h-4 w-4"></i>
                        <span>Catat Barang Masuk</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Status Tab Pills -->
        <div class="flex items-center gap-2 mb-4 overflow-x-auto pb-1">
            <a href="<?= BASE_URL ?>index.php?page=inbound" class="rounded-xl px-3.5 py-1.5 text-xs font-bold transition whitespace-nowrap <?= $statusFilter === '' ? 'bg-slate-900 text-white shadow' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' ?>">
                Semua
            </a>
            <a href="<?= BASE_URL ?>index.php?page=inbound&status=pending" class="rounded-xl px-3.5 py-1.5 text-xs font-bold transition whitespace-nowrap <?= $statusFilter === 'pending' ? 'bg-amber-500 text-white shadow' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' ?>">
                ⏳ Menunggu Realisasi (<?= $pendingCount ?>)
            </a>
            <a href="<?= BASE_URL ?>index.php?page=inbound&status=completed" class="rounded-xl px-3.5 py-1.5 text-xs font-bold transition whitespace-nowrap <?= $statusFilter === 'completed' ? 'bg-emerald-600 text-white shadow' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' ?>">
                ✅ Selesai
            </a>
            <a href="<?= BASE_URL ?>index.php?page=inbound&status=cancelled" class="rounded-xl px-3.5 py-1.5 text-xs font-bold transition whitespace-nowrap <?= $statusFilter === 'cancelled' ? 'bg-slate-500 text-white shadow' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' ?>">
                ❌ Dibatalkan
            </a>
        </div>

        <!-- Filter Card -->
        <div class="mb-6 rounded-2xl bg-white p-4 shadow-sm border border-slate-100">
            <form action="<?= BASE_URL ?>" method="GET" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
                <input type="hidden" name="page" value="inbound">
                <input type="hidden" name="status" value="<?= sanitize($statusFilter) ?>">

                <div class="relative">
                    <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-slate-400"></i>
                    <input 
                        type="text" 
                        name="q" 
                        value="<?= sanitize($search) ?>" 
                        placeholder="No. Transaksi / No. PO / Supplier..."
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/50 py-2 pl-9 pr-3 text-xs text-slate-800 placeholder-slate-400 focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-brand-500"
                    >
                </div>

                <div>
                    <select name="sup" onchange="this.form.submit()" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 py-2 px-3 text-xs text-slate-800 focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-brand-500">
                        <option value="0">Semua Supplier</option>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?= $s['id'] ?>" <?= $supplierFilter == $s['id'] ? 'selected' : '' ?>>
                                <?= sanitize($s['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <input type="date" name="start" value="<?= $startDate ?>" onchange="this.form.submit()" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 py-2 px-3 text-xs text-slate-800 focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-brand-500">
                </div>

                <div class="flex gap-2">
                    <input type="date" name="end" value="<?= $endDate ?>" onchange="this.form.submit()" class="flex-1 rounded-xl border border-slate-200 bg-slate-50/50 py-2 px-3 text-xs text-slate-800 focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-brand-500">
                    <?php if (!empty($search) || $supplierFilter > 0 || !empty($startDate) || !empty($endDate) || !empty($statusFilter)): ?>
                        <a href="<?= BASE_URL ?>index.php?page=inbound" class="rounded-xl border border-slate-200 p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100" title="Reset Filter">
                            <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Transactions Table -->
        <div class="overflow-hidden rounded-2xl bg-white shadow-sm border border-slate-100">
            <?php if (empty($transactions)): ?>
                <div class="py-12 text-center text-slate-400 text-xs">
                    <i data-lucide="inbox" class="mx-auto mb-2 h-8 w-8 text-slate-300"></i>
                    Belum ada transaksi barang masuk sesuai kriteria.
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table id="inbound-table" class="w-full text-left text-xs text-slate-600">
                        <thead class="bg-slate-50 text-[10px] uppercase font-bold text-slate-400 border-b border-slate-100">
                            <tr>
                                <th class="px-4 py-3">No. Transaksi</th>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3">Pemasok / Supplier</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3 text-right">Total Item</th>
                                <th class="px-4 py-3 text-right">Nilai Pembelian</th>
                                <th class="px-4 py-3">Request &amp; Realisasi</th>
                                <th class="px-4 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100" x-data="{ expanded: null }">
                            <?php foreach ($transactions as $tx): 
                                $stmtItems = $pdo->prepare("
                                    SELECT ti.*, p.name as product_name, p.sku, u.symbol as unit_symbol,
                                           pb.batch_no, pb.expiry_date, l.rack_code, l.warehouse_name
                                    FROM transaction_items ti
                                    JOIN products p ON ti.product_id = p.id
                                    LEFT JOIN units u ON p.unit_id = u.id
                                    LEFT JOIN product_batches pb ON ti.batch_id = pb.id
                                    LEFT JOIN locations l ON ti.location_id = l.id
                                    WHERE ti.transaction_id = :tid
                                ");
                                $stmtItems->execute(['tid' => $tx['id']]);
                                $tItems = $stmtItems->fetchAll();
                            ?>
                                <tr class="<?= $tx['status'] === 'pending' ? 'bg-amber-50/40' : '' ?> hover:bg-slate-50/80 transition">
                                    <td class="px-4 py-3 font-mono font-bold text-emerald-700">
                                        <?= sanitize($tx['transaction_no']) ?>
                                        <span class="block text-[10px] font-normal text-slate-400">Ref: <?= sanitize($tx['reference_no'] ?: '-') ?></span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap"><?= format_date($tx['transaction_date']) ?></td>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-slate-900"><?= sanitize($tx['supplier_name'] ?? 'Supplier Langsung') ?></div>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <?php if ($tx['status'] === 'pending'): ?>
                                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-bold text-amber-800">⏳ Menunggu Realisasi</span>
                                        <?php elseif ($tx['status'] === 'completed'): ?>
                                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold text-emerald-800">✅ Selesai</span>
                                        <?php else: ?>
                                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-bold text-slate-500">❌ Dibatalkan</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3 text-right font-black <?= $tx['status'] === 'pending' ? 'text-amber-700' : 'text-emerald-600' ?>">
                                        <?= $tx['status'] === 'completed' ? '+' : '' ?><?= number_format($tx['total_items']) ?>
                                    </td>
                                    <td class="px-4 py-3 text-right font-bold text-slate-900">
                                        <?= format_rupiah($tx['total_amount']) ?>
                                    </td>
                                    <td class="px-4 py-3 text-[11px]">
                                        <div>Req: <span class="font-semibold text-slate-800"><?= sanitize($tx['requester_name'] ?? '-') ?></span></div>
                                        <div>Real: <span class="font-semibold <?= $tx['realizer_name'] ? 'text-emerald-700' : 'text-amber-600' ?>"><?= sanitize($tx['realizer_name'] ?? 'Belum direalisasi') ?></span></div>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <div class="inline-flex items-center gap-1">
                                            <?php if ($tx['status'] === 'pending'): ?>
                                                <a 
                                                    href="<?= BASE_URL ?>index.php?page=inbound_realize&id=<?= $tx['id'] ?>" 
                                                    class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 px-2.5 py-1 text-[11px] font-bold text-white shadow-sm transition"
                                                >
                                                    <i data-lucide="check-circle-2" class="h-3.5 w-3.5"></i>
                                                    <span>Realisasi</span>
                                                </a>
                                                <?php if (is_admin()): ?>
                                                    <a 
                                                        href="<?= BASE_URL ?>actions/inbound_action.php?action=cancel&id=<?= $tx['id'] ?>" 
                                                        onclick="return confirm('Batalkan request barang masuk ini?')" 
                                                        class="rounded-lg p-1.5 text-slate-400 hover:text-crimson-600 hover:bg-slate-100" 
                                                        title="Batalkan Request"
                                                    >
                                                        <i data-lucide="x-circle" class="h-4 w-4"></i>
                                                    </a>
                                                <?php endif; ?>
                                            <?php endif; ?>

                                            <button 
                                                type="button" 
                                                @click="expanded === <?= $tx['id'] ?> ? expanded = null : expanded = <?= $tx['id'] ?>"
                                                class="inline-flex items-center gap-1 rounded-lg bg-slate-100 hover:bg-brand-50 hover:text-brand-600 px-2.5 py-1 text-[11px] font-semibold text-slate-700 transition"
                                            >
                                                <span x-text="expanded === <?= $tx['id'] ?> ? 'Tutup' : 'Item'"></span>
                                                <i data-lucide="chevron-down" class="h-3 w-3 transition-transform" :class="expanded === <?= $tx['id'] ?> ? 'rotate-180' : ''"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Expandable Details Row -->
                                <tr x-show="expanded === <?= $tx['id'] ?>" x-cloak class="bg-slate-50/70 border-b border-slate-200">
                                    <td colspan="8" class="p-4">
                                        <div class="rounded-xl bg-white p-3 border border-slate-200 shadow-sm space-y-2">
                                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 flex flex-wrap justify-between gap-2">
                                                <span>Item Barang Masuk: #<?= sanitize($tx['transaction_no']) ?></span>
                                                <?php if (!empty($tx['notes'])): ?>
                                                    <span class="text-slate-500 font-normal">Instruksi: <?= sanitize($tx['notes']) ?></span>
                                                <?php endif; ?>
                                            </div>

                                            <table class="w-full text-left text-xs">
                                                <thead class="bg-slate-50 text-[10px] text-slate-400 font-bold">
                                                    <tr>
                                                        <th class="p-2">SKU</th>
                                                        <th class="p-2">Nama Barang</th>
                                                        <th class="p-2">Batch &amp; Expiry</th>
                                                        <th class="p-2">Lokasi Rak</th>
                                                        <th class="p-2 text-right">Qty Request</th>
                                                        <th class="p-2 text-right">Qty Aktual</th>
                                                        <th class="p-2 text-right">Harga Beli</th>
                                                        <th class="p-2 text-right">Subtotal</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-100">
                                                    <?php foreach ($tItems as $it): ?>
                                                        <tr>
                                                            <td class="p-2 font-mono font-bold text-slate-700"><?= sanitize($it['sku']) ?></td>
                                                            <td class="p-2 font-semibold text-slate-900">
                                                                <?= sanitize($it['product_name']) ?>
                                                                <?php if (!empty($it['notes'])): ?>
                                                                    <span class="block text-[10px] text-amber-700">Cat: <?= sanitize($it['notes']) ?></span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td class="p-2">
                                                                <?php if (!empty($it['batch_no'])): ?>
                                                                    <span class="font-mono text-slate-700"><?= sanitize($it['batch_no']) ?></span>
                                                                    <?php if (!empty($it['expiry_date'])): ?>
                                                                        <span class="text-[10px] text-slate-400 block">Exp: <?= format_date($it['expiry_date']) ?></span>
                                                                    <?php endif; ?>
                                                                <?php else: ?>
                                                                    <span class="text-slate-400">-</span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td class="p-2 text-slate-600"><?= sanitize($it['rack_code'] ?? '-') ?></td>
                                                            <td class="p-2 text-right text-slate-500"><?= number_format($it['requested_qty'] ?: $it['qty']) ?> <?= sanitize($it['unit_symbol'] ?? '') ?></td>
                                                            <td class="p-2 text-right font-bold text-emerald-700">
                                                                <?= $tx['status'] === 'pending' ? '<span class="text-amber-600">Menunggu</span>' : ('+' . number_format($it['qty']) . ' ' . sanitize($it['unit_symbol'] ?? '')) ?>
                                                            </td>
                                                            <td class="p-2 text-right"><?= format_rupiah($it['unit_price']) ?></td>
                                                            <td class="p-2 text-right font-black text-slate-900"><?= format_rupiah($it['subtotal']) ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Modal Import Excel / CSV Barang Masuk -->
        <div x-show="importModalOpen" x-cloak class="relative z-50">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="importModalOpen = false"></div>
            <div class="fixed inset-0 flex items-center justify-center p-4 overflow-y-auto">
                <div class="relative w-full max-w-2xl rounded-3xl bg-white p-6 shadow-2xl my-8">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                        <div class="flex items-center gap-2.5">
                            <div class="h-9 w-9 rounded-xl bg-brand-100 text-brand-600 flex items-center justify-center">
                                <i data-lucide="file-up" class="h-5 w-5"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">Import Massal Barang Masuk (Excel / CSV)</h3>
                                <p class="text-[11px] text-slate-500">Unggah file .xlsx, .xls, atau .csv untuk menambah banyak stok sekaligus</p>
                            </div>
                        </div>
                        <button type="button" @click="importModalOpen = false" class="text-slate-400 hover:text-slate-600">
                            <i data-lucide="x" class="h-5 w-5"></i>
                        </button>
                    </div>

                    <div class="mb-4 rounded-2xl bg-slate-50 border border-slate-200 p-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs">
                        <div>
                            <span class="font-bold text-slate-800 block">Belum punya format file-nya?</span>
                            <span class="text-[11px] text-slate-500">Kolom: <code class="font-mono font-bold">sku, qty, harga_beli, batch_no, expiry_date, lokasi_rak</code></span>
                        </div>
                        <button type="button" onclick="downloadInboundTemplate()" class="shrink-0 inline-flex items-center gap-1.5 rounded-xl bg-white border border-slate-200 px-3 py-1.5 text-xs font-bold text-emerald-700 hover:bg-emerald-50 transition shadow-sm">
                            <i data-lucide="download" class="h-3.5 w-3.5"></i>
                            <span>Unduh Template .xlsx</span>
                        </button>
                    </div>

                    <form action="<?= BASE_URL ?>actions/inbound_action.php?action=import" method="POST" id="inbound-import-form" class="space-y-4 text-xs">
                        <input type="hidden" name="import_rows" id="import-rows-json" value="[]">

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Supplier (Opsional)</label>
                                <select name="supplier_id" class="w-full rounded-xl border border-slate-200 py-2 px-2.5 text-xs">
                                    <option value="">Umum / Tanpa Supplier</option>
                                    <?php foreach ($suppliers as $s): ?>
                                        <option value="<?= $s['id'] ?>"><?= sanitize($s['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">No. Faktur / PO</label>
                                <input type="text" name="reference_no" value="IMP-<?= date('Ymd') ?>" class="w-full rounded-xl border border-slate-200 py-2 px-2.5 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Tanggal Terima</label>
                                <input type="date" name="transaction_date" value="<?= date('Y-m-d') ?>" required class="w-full rounded-xl border border-slate-200 py-2 px-2.5 text-xs">
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Pilih File Excel / CSV <span class="text-crimson-600">*</span></label>
                            <input type="file" id="inbound-import-file" accept=".xlsx,.xls,.csv" onchange="parseInboundImportFile(event)" class="w-full rounded-xl border border-dashed border-slate-300 bg-slate-50 p-3 text-xs cursor-pointer">
                        </div>

                        <!-- Preview Table -->
                        <div id="import-preview-wrap" class="hidden space-y-2">
                            <div class="flex items-center justify-between text-[11px] font-bold text-slate-600">
                                <span>Preview Data Terbaca (<span id="import-preview-count">0</span> baris)</span>
                                <span class="text-emerald-600">Siap diimport</span>
                            </div>
                            <div class="max-h-44 overflow-y-auto rounded-xl border border-slate-200">
                                <table class="w-full text-left text-[11px]">
                                    <thead class="bg-slate-50 text-slate-400 font-bold uppercase sticky top-0">
                                        <tr>
                                            <th class="p-2">SKU</th>
                                            <th class="p-2 text-right">Qty</th>
                                            <th class="p-2 text-right">Harga Beli</th>
                                            <th class="p-2">Batch</th>
                                            <th class="p-2">Expired</th>
                                            <th class="p-2">Rak</th>
                                        </tr>
                                    </thead>
                                    <tbody id="import-preview-body" class="divide-y divide-slate-100"></tbody>
                                </table>
                            </div>
                        </div>

                        <div id="import-error-box" class="hidden rounded-xl bg-rose-50 border border-rose-200 p-2.5 text-xs font-bold text-crimson-700"></div>

                        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                            <button type="button" @click="importModalOpen = false" class="rounded-xl border border-slate-200 px-4 py-2 font-bold text-slate-600">Batal</button>
                            <button type="submit" id="import-submit-btn" disabled class="rounded-xl bg-gradient-to-r from-emerald-600 to-teal-700 px-5 py-2 font-bold text-white shadow disabled:opacity-40 disabled:cursor-not-allowed">
                                Proses Import &amp; Tambah Stok
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </main>
</div>

<script>
function exportTableToExcel(tableId, filename = 'Barang_Masuk') {
    const table = document.getElementById(tableId);
    if (!table) return;
    const wb = XLSX.utils.table_to_book(table, { sheet: "Barang Masuk" });
    XLSX.writeFile(wb, filename + "_" + new Date().toISOString().slice(0,10) + ".xlsx");
}

function downloadInboundTemplate() {
    const sampleRows = [
        { sku: 'BRG-001', qty: 10, harga_beli: 95000, batch_no: 'LOT-2026-A1', expiry_date: '2027-06-30', lokasi_rak: 'Rak A-01' },
        { sku: 'BRG-002', qty: 24, harga_beli: 18500, batch_no: 'LOT-2026-B2', expiry_date: '2027-03-15', lokasi_rak: 'Rak C-01' }
    ];
    const ws = XLSX.utils.json_to_sheet(sampleRows);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Template_Barang_Masuk');
    XLSX.writeFile(wb, 'Template_Import_Barang_Masuk.xlsx');
}

function parseInboundImportFile(event) {
    const file = event.target.files[0];
    const errBox = document.getElementById('import-error-box');
    const wrap = document.getElementById('import-preview-wrap');
    const tbody = document.getElementById('import-preview-body');
    const submitBtn = document.getElementById('import-submit-btn');

    errBox.classList.add('hidden');
    wrap.classList.add('hidden');
    submitBtn.disabled = true;

    if (!file) return;

    const reader = new FileReader();
    reader.onload = function(e) {
        try {
            const data = new Uint8Array(e.target.result);
            const workbook = XLSX.read(data, { type: 'array' });
            const firstSheet = workbook.Sheets[workbook.SheetNames[0]];
            const jsonRows = XLSX.utils.sheet_to_json(firstSheet, { defval: '' });

            if (!jsonRows || jsonRows.length === 0) {
                errBox.innerText = 'File kosong atau tidak memiliki baris data.';
                errBox.classList.remove('hidden');
                return;
            }

            const normalized = jsonRows.map(r => {
                // Dukung variasi nama kolom (case-insensitive)
                const lower = {};
                Object.keys(r).forEach(k => { lower[k.toLowerCase().trim()] = r[k]; });
                return {
                    sku: String(lower['sku'] || lower['kode_sku'] || lower['kode'] || '').trim(),
                    qty: parseInt(lower['qty'] || lower['jumlah'] || lower['kuantitas'] || 0) || 0,
                    harga_beli: parseFloat(lower['harga_beli'] || lower['harga'] || lower['price'] || 0) || 0,
                    batch_no: String(lower['batch_no'] || lower['batch'] || lower['lot'] || '').trim(),
                    expiry_date: String(lower['expiry_date'] || lower['expired'] || lower['kedaluwarsa'] || '').trim(),
                    lokasi_rak: String(lower['lokasi_rak'] || lower['rak'] || lower['lokasi'] || '').trim()
                };
            }).filter(r => r.sku !== '' && r.qty > 0);

            if (normalized.length === 0) {
                errBox.innerText = 'Tidak ditemukan baris valid dengan kolom "sku" dan "qty" > 0.';
                errBox.classList.remove('hidden');
                return;
            }

            tbody.innerHTML = '';
            normalized.slice(0, 20).forEach(r => {
                tbody.innerHTML += `<tr>
                    <td class="p-2 font-mono font-bold text-slate-800">${r.sku}</td>
                    <td class="p-2 text-right font-bold text-emerald-700">+${r.qty}</td>
                    <td class="p-2 text-right">${r.harga_beli > 0 ? 'Rp ' + r.harga_beli.toLocaleString('id-ID') : 'Default'}</td>
                    <td class="p-2 font-mono">${r.batch_no || '-'}</td>
                    <td class="p-2">${r.expiry_date || '-'}</td>
                    <td class="p-2">${r.lokasi_rak || 'Default'}</td>
                </tr>`;
            });

            document.getElementById('import-preview-count').innerText = normalized.length;
            document.getElementById('import-rows-json').value = JSON.stringify(normalized);
            wrap.classList.remove('hidden');
            submitBtn.disabled = false;
        } catch (err) {
            errBox.innerText = 'Gagal membaca file Excel/CSV: ' + err.message;
            errBox.classList.remove('hidden');
        }
    };
    reader.readAsArrayBuffer(file);
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
