<?php
$pageTitle = 'Realisasi Barang Masuk Gudang - ' . APP_NAME;
require_once __DIR__ . '/../../includes/header.php';
require_gudang();
require_once __DIR__ . '/../../includes/navbar.php';

$pdo = db();
$trxId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT t.*, s.name as supplier_name, u_req.name as requester_name
    FROM transactions t
    LEFT JOIN suppliers s ON t.supplier_id = s.id
    LEFT JOIN users u_req ON t.requested_by = u_req.id
    WHERE t.id = :id AND t.type = 'in'
");
$stmt->execute(['id' => $trxId]);
$trx = $stmt->fetch();

if (!$trx) {
    flash_set('error', 'Request barang masuk tidak ditemukan.');
    header('Location: ' . BASE_URL . 'index.php?page=inbound');
    exit;
}

if ($trx['status'] !== 'pending') {
    flash_set('warning', 'Transaksi ini sudah berstatus ' . strtoupper($trx['status']) . ' dan tidak dapat direalisasikan lagi.');
    header('Location: ' . BASE_URL . 'index.php?page=inbound');
    exit;
}

$stmtItems = $pdo->prepare("
    SELECT ti.*, p.sku, p.name as product_name, p.track_expiry, u.symbol as unit_symbol
    FROM transaction_items ti
    JOIN products p ON ti.product_id = p.id
    LEFT JOIN units u ON p.unit_id = u.id
    WHERE ti.transaction_id = :tid
");
$stmtItems->execute(['tid' => $trxId]);
$items = $stmtItems->fetchAll();

$locations = $pdo->query("SELECT * FROM locations ORDER BY warehouse_name ASC, rack_code ASC")->fetchAll();
?>

<div class="flex-1 flex overflow-hidden">
    <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

    <main class="flex-1 overflow-y-auto md:ml-64 p-4 sm:p-6 lg:p-8 pb-24 md:pb-8">
        <div class="mb-6">
            <div class="flex items-center gap-2 text-xs text-slate-400 mb-2">
                <a href="<?= BASE_URL ?>index.php?page=inbound" class="hover:text-brand-600">Barang Masuk</a>
                <i data-lucide="chevron-right" class="h-3 w-3"></i>
                <span class="text-slate-600 font-semibold">Realisasi Lapangan #<?= sanitize($trx['transaction_no']) ?></span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900">
                Realisasi Penerimaan Barang #<?= sanitize($trx['transaction_no']) ?>
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Periksa fisik barang yang datang dari supplier, sesuaikan jumlah aktual jika ada selisih, dan masukkan batch/kedaluwarsa.
            </p>
        </div>

        <!-- Info Request Admin -->
        <div class="rounded-3xl bg-white p-6 shadow-sm border border-slate-100 mb-6">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                <div>
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Pembuat Request (Admin)</span>
                    <span class="font-bold text-slate-900"><?= sanitize($trx['requester_name'] ?? 'Admin') ?></span>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Supplier</span>
                    <span class="font-bold text-slate-900"><?= sanitize($trx['supplier_name'] ?? 'Umum') ?></span>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">No. PO / Surat Jalan</span>
                    <span class="font-mono font-bold text-slate-700"><?= sanitize($trx['reference_no'] ?: '-') ?></span>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Tanggal Request</span>
                    <span class="font-bold text-slate-700"><?= format_date($trx['transaction_date']) ?></span>
                </div>
            </div>
            <?php if (!empty($trx['notes'])): ?>
                <div class="mt-4 pt-3 border-t border-slate-100 text-xs text-slate-600">
                    <span class="font-bold text-slate-800">Instruksi Admin:</span> <?= sanitize($trx['notes']) ?>
                </div>
            <?php endif; ?>
        </div>

        <form action="<?= BASE_URL ?>actions/inbound_action.php?action=realize" method="POST" class="space-y-6 max-w-6xl">
            <input type="hidden" name="transaction_id" value="<?= $trx['id'] ?>">

            <div class="rounded-3xl bg-white p-6 shadow-sm border border-slate-100 space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">Verifikasi Fisik Barang Masuk</h3>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="bg-slate-50 text-[10px] uppercase font-bold text-slate-400 border-b border-slate-100">
                            <tr>
                                <th class="p-3">SKU & Barang</th>
                                <th class="p-3 text-right">Qty Request</th>
                                <th class="p-3 text-right w-28">Qty Aktual</th>
                                <th class="p-3 w-32">Batch / Lot No</th>
                                <th class="p-3 w-36">Tgl Kedaluwarsa</th>
                                <th class="p-3 w-40">Lokasi Rak</th>
                                <th class="p-3 w-40">Catatan Selisih</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($items as $it): ?>
                                <tr>
                                    <input type="hidden" name="items[<?= $it['id'] ?>][product_id]" value="<?= $it['product_id'] ?>">
                                    <input type="hidden" name="items[<?= $it['id'] ?>][unit_price]" value="<?= $it['unit_price'] ?>">

                                    <td class="p-3">
                                        <div class="font-bold text-slate-900"><?= sanitize($it['product_name']) ?></div>
                                        <div class="font-mono text-[10px] text-brand-700 font-bold"><?= sanitize($it['sku']) ?></div>
                                    </td>
                                    <td class="p-3 text-right font-bold text-slate-500">
                                        <?= number_format($it['requested_qty']) ?> <?= sanitize($it['unit_symbol'] ?? 'Pcs') ?>
                                    </td>
                                    <td class="p-3">
                                        <input 
                                            type="number" 
                                            name="items[<?= $it['id'] ?>][qty]" 
                                            value="<?= (int)$it['requested_qty'] ?>" 
                                            min="0" 
                                            required 
                                            class="w-full rounded-xl border border-emerald-300 bg-emerald-50/40 py-2 px-2 text-xs font-black text-right text-emerald-800 focus:border-emerald-500 focus:outline-none"
                                        >
                                    </td>
                                    <td class="p-3">
                                        <input type="text" name="items[<?= $it['id'] ?>][batch_no]" placeholder="LOT-..." class="w-full rounded-xl border border-slate-200 py-2 px-2 text-xs font-mono text-slate-900">
                                    </td>
                                    <td class="p-3">
                                        <input type="date" name="items[<?= $it['id'] ?>][expiry_date]" value="<?= sanitize($it['expiry_date'] ?? '') ?>" class="w-full rounded-xl border border-slate-200 py-2 px-2 text-xs text-slate-900">
                                    </td>
                                    <td class="p-3">
                                        <select name="items[<?= $it['id'] ?>][location_id]" class="w-full rounded-xl border border-slate-200 py-2 px-2 text-xs text-slate-900">
                                            <option value="">Pilih Rak...</option>
                                            <?php foreach ($locations as $loc): ?>
                                                <option value="<?= $loc['id'] ?>" <?= $it['location_id'] == $loc['id'] ? 'selected' : '' ?>>
                                                    <?= sanitize($loc['warehouse_name']) ?> - <?= sanitize($loc['rack_code']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td class="p-3">
                                        <input type="text" name="items[<?= $it['id'] ?>][notes]" placeholder="Jika qty berbeda..." class="w-full rounded-xl border border-slate-200 py-2 px-2 text-xs text-slate-900">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Realisasi Lapangan</label>
                    <input type="text" name="realization_notes" placeholder="Contoh: Barang diterima lengkap, kondisi kemasan baik." class="w-full rounded-xl border border-slate-200 py-2.5 px-3 text-xs text-slate-900">
                </div>
            </div>

            <div class="flex items-center justify-end gap-3">
                <a href="<?= BASE_URL ?>index.php?page=inbound" class="rounded-xl border border-slate-200 bg-white py-2.5 px-5 text-xs font-bold text-slate-600 hover:bg-slate-50">
                    Kembali
                </a>
                <button type="submit" onclick="return confirm('Konfirmasi realisasi barang masuk? Stok gudang akan langsung bertambah sesuai Qty Aktual.')" class="rounded-xl bg-gradient-to-r from-emerald-600 to-teal-700 py-2.5 px-7 text-xs font-bold text-white shadow-lg shadow-emerald-500/25 hover:from-emerald-700 hover:to-teal-800 transition">
                    Selesaikan Realisasi &amp; Tambah Stok
                </button>
            </div>
        </form>
    </main>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
