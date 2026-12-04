<?php
$pageTitle = 'Proses Pengeluaran Gudang & Laporan - ' . APP_NAME;
require_once __DIR__ . '/../../includes/header.php';
require_gudang();
require_once __DIR__ . '/../../includes/navbar.php';

$pdo = db();
$trxId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT t.*, u_req.name as requester_name
    FROM transactions t
    LEFT JOIN users u_req ON t.requested_by = u_req.id
    WHERE t.id = :id AND t.type = 'out'
");
$stmt->execute(['id' => $trxId]);
$trx = $stmt->fetch();

if (!$trx) {
    flash_set('error', 'Request barang keluar tidak ditemukan.');
    header('Location: ' . BASE_URL . 'index.php?page=outbound');
    exit;
}

if ($trx['status'] !== 'pending') {
    flash_set('warning', 'Transaksi ini sudah berstatus ' . strtoupper($trx['status']) . ' dan tidak dapat direalisasikan lagi.');
    header('Location: ' . BASE_URL . 'index.php?page=outbound');
    exit;
}

$stmtItems = $pdo->prepare("
    SELECT ti.*, p.sku, p.barcode, p.name as product_name, p.current_stock, u.symbol as unit_symbol,
           l.warehouse_name, l.rack_code
    FROM transaction_items ti
    JOIN products p ON ti.product_id = p.id
    LEFT JOIN units u ON p.unit_id = u.id
    LEFT JOIN locations l ON p.location_id = l.id
    WHERE ti.transaction_id = :tid
");
$stmtItems->execute(['tid' => $trxId]);
$items = $stmtItems->fetchAll();
?>

<div class="flex-1 flex overflow-hidden">
    <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

    <main class="flex-1 overflow-y-auto md:ml-64 p-4 sm:p-6 lg:p-8 pb-24 md:pb-8">
        <div class="mb-6">
            <div class="flex items-center gap-2 text-xs text-slate-400 mb-2">
                <a href="<?= BASE_URL ?>index.php?page=outbound" class="hover:text-brand-600">Barang Keluar</a>
                <i data-lucide="chevron-right" class="h-3 w-3"></i>
                <span class="text-slate-600 font-semibold">Realisasi Lapangan #<?= sanitize($trx['transaction_no']) ?></span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900">
                Realisasi Pengeluaran Barang #<?= sanitize($trx['transaction_no']) ?>
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Siapkan barang dari rak gudang sesuai permintaan Admin, masukkan Qty Aktual yang dikeluarkan.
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
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Tujuan / Penerima</span>
                    <span class="font-bold text-slate-900"><?= sanitize($trx['destination'] ?: 'Internal') ?></span>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Peruntukan</span>
                    <span class="font-bold text-brand-700 uppercase"><?= sanitize(str_replace('_', ' ', $trx['reason'])) ?></span>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">No. Referensi / DO</span>
                    <span class="font-mono font-bold text-slate-700"><?= sanitize($trx['reference_no'] ?: '-') ?></span>
                </div>
            </div>
            <?php if (!empty($trx['notes'])): ?>
                <div class="mt-4 pt-3 border-t border-slate-100 text-xs text-slate-600">
                    <span class="font-bold text-slate-800">Instruksi Admin:</span> <?= sanitize($trx['notes']) ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Panel Verifikasi Scan Barcode Sebelum Laporan Dibuat -->
        <div class="rounded-3xl bg-white p-5 shadow-sm border border-slate-100 mb-6 max-w-6xl space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="h-9 w-9 rounded-xl bg-brand-100 text-brand-600 flex items-center justify-center shrink-0">
                        <i data-lucide="scan" class="h-5 w-5"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">Verifikasi Scan Barcode Barang</h3>
                        <p class="text-[11px] text-slate-500">Scan barang fisik yang diambil untuk memastikan jenis &amp; jumlahnya sesuai sebelum laporan dikirim.</p>
                    </div>
                </div>
                <button type="button" id="toggle-realize-cam-btn" onclick="toggleRealizeCam()" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 px-3.5 py-2 text-xs font-bold text-white transition">
                    <i data-lucide="camera" class="h-4 w-4"></i>
                    <span id="toggle-cam-text">Buka Kamera Scan</span>
                </button>
            </div>

            <div id="realize-cam-box" class="hidden rounded-2xl bg-black overflow-hidden max-w-md mx-auto">
                <div id="realize-reader" class="w-full"></div>
            </div>

            <div class="flex flex-col sm:flex-row gap-2">
                <input 
                    type="text" 
                    id="verify-scan-input" 
                    placeholder="Scan barcode dengan scanner gun atau ketik SKU lalu tekan Enter..." 
                    class="flex-1 rounded-xl border border-slate-200 py-2.5 px-3 text-xs font-mono font-bold text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                    onkeypress="if(event.key === 'Enter'){ event.preventDefault(); processVerifyScan(); }"
                >
                <button type="button" onclick="processVerifyScan()" class="rounded-xl bg-brand-600 hover:bg-brand-700 px-4 py-2.5 text-xs font-bold text-white transition">
                    Verifikasi Kode
                </button>
            </div>

            <div id="verify-scan-alert" class="hidden rounded-xl p-3 text-xs font-bold"></div>

            <!-- Tombol Uji Scan Cepat -->
            <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                <span class="text-slate-400 font-semibold">Simulasi Scan:</span>
                <?php foreach ($items as $it): ?>
                    <button type="button" onclick="verifyCode('<?= sanitize($it['sku']) ?>')" class="rounded-lg border border-slate-200 bg-slate-50 hover:bg-brand-50 hover:border-brand-300 px-2 py-0.5 font-mono font-bold text-slate-700 transition">
                        +1 <?= sanitize($it['sku']) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <form action="<?= BASE_URL ?>actions/outbound_action.php?action=realize" method="POST" class="space-y-6 max-w-6xl">
            <input type="hidden" name="transaction_id" value="<?= $trx['id'] ?>">

            <div class="rounded-3xl bg-white p-6 shadow-sm border border-slate-100 space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">Verifikasi Pengambilan Barang di Rak</h3>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="bg-slate-50 text-[10px] uppercase font-bold text-slate-400 border-b border-slate-100">
                            <tr>
                                <th class="p-3">SKU & Barang</th>
                                <th class="p-3">Lokasi Rak</th>
                                <th class="p-3 text-right">Stok Tersedia</th>
                                <th class="p-3 text-right">Qty Request</th>
                                <th class="p-3 text-right w-28">Qty Aktual Keluar</th>
                                <th class="p-3 text-center">Hasil Scan</th>
                                <th class="p-3 w-44">Catatan Selisih</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($items as $it): 
                                $defaultQty = min((int)$it['requested_qty'], (int)$it['current_stock']);
                            ?>
                                <tr id="verify-row-<?= $it['id'] ?>" data-item-id="<?= $it['id'] ?>" data-sku="<?= sanitize($it['sku']) ?>" data-barcode="<?= sanitize($it['barcode'] ?? $it['sku']) ?>">
                                    <input type="hidden" name="items[<?= $it['id'] ?>][product_id]" value="<?= $it['product_id'] ?>">
                                    <input type="hidden" name="items[<?= $it['id'] ?>][unit_price]" value="<?= $it['unit_price'] ?>">
                                    <input type="hidden" name="items[<?= $it['id'] ?>][scanned_qty]" id="scanned-input-<?= $it['id'] ?>" value="0">

                                    <td class="p-3">
                                        <div class="font-bold text-slate-900"><?= sanitize($it['product_name']) ?></div>
                                        <div class="font-mono text-[10px] text-brand-700 font-bold"><?= sanitize($it['sku']) ?></div>
                                    </td>
                                    <td class="p-3 font-semibold text-slate-700">
                                        <?= sanitize($it['rack_code'] ?? '-') ?>
                                        <span class="block text-[10px] text-slate-400"><?= sanitize($it['warehouse_name'] ?? '') ?></span>
                                    </td>
                                    <td class="p-3 text-right font-bold text-slate-700">
                                        <?= number_format($it['current_stock']) ?> <?= sanitize($it['unit_symbol'] ?? 'Pcs') ?>
                                    </td>
                                    <td class="p-3 text-right font-bold text-slate-500">
                                        <?= number_format($it['requested_qty']) ?> <?= sanitize($it['unit_symbol'] ?? 'Pcs') ?>
                                    </td>
                                    <td class="p-3">
                                        <input 
                                            type="number" 
                                            name="items[<?= $it['id'] ?>][qty]" 
                                            id="actual-qty-<?= $it['id'] ?>"
                                            value="<?= $defaultQty ?>" 
                                            min="0" 
                                            max="<?= (int)$it['current_stock'] ?>"
                                            required 
                                            oninput="refreshScanBadge(<?= $it['id'] ?>)"
                                            class="w-full rounded-xl border border-crimson-300 bg-rose-50/40 py-2 px-2 text-xs font-black text-right text-crimson-700 focus:border-crimson-500 focus:outline-none"
                                        >
                                    </td>
                                    <td class="p-3 text-center" id="scan-badge-<?= $it['id'] ?>">
                                        <span class="rounded-full bg-slate-100 text-slate-500 px-2.5 py-0.5 text-[10px] font-bold">0 / <?= $defaultQty ?> Scan</span>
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
                    <input type="text" name="realization_notes" placeholder="Contoh: Barang sudah diserahkan ke kurir pengiriman." class="w-full rounded-xl border border-slate-200 py-2.5 px-3 text-xs text-slate-900">
                </div>
            </div>

            <div class="flex items-center justify-end gap-3">
                <a href="<?= BASE_URL ?>index.php?page=outbound" class="rounded-xl border border-slate-200 bg-white py-2.5 px-5 text-xs font-bold text-slate-600 hover:bg-slate-50">
                    Kembali
                </a>
                <button type="submit" onclick="return confirm('Keluarkan barang dari gudang? Laporan lengkap akan otomatis terkirim ke Superadmin dan notifikasi ke Petugas.')" class="rounded-xl bg-gradient-to-r from-crimson-600 to-rose-700 py-2.5 px-7 text-xs font-bold text-white shadow-lg shadow-crimson-500/25 hover:from-crimson-700 hover:to-rose-800 transition">
                    Keluarkan Barang &amp; Kirim Laporan
                </button>
            </div>
        </form>
    </main>
</div>

<script>
var realizeCam = null;

function playVerifyBeep(ok = true) {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain); gain.connect(ctx.destination);
        osc.frequency.value = ok ? 920 : 280;
        gain.gain.value = 0.1;
        osc.start();
        setTimeout(() => { osc.stop(); ctx.close(); }, ok ? 100 : 250);
    } catch(e) {}
}

function toggleRealizeCam() {
    const box = document.getElementById('realize-cam-box');
    const txt = document.getElementById('toggle-cam-text');
    if (realizeCam) {
        realizeCam.stop().then(() => { realizeCam.clear(); realizeCam = null; });
        box.classList.add('hidden');
        txt.innerText = 'Buka Kamera Scan';
    } else {
        box.classList.remove('hidden');
        txt.innerText = 'Tutup Kamera';
        realizeCam = new Html5Qrcode("realize-reader");
        realizeCam.start({ facingMode: "environment" }, { fps: 10, qrbox: { width: 220, height: 140 } }, (code) => {
            verifyCode(code);
        }).catch(() => {
            showScanAlert(false, 'Kamera tidak tersedia atau izin ditolak.');
        });
    }
}

function processVerifyScan() {
    const input = document.getElementById('verify-scan-input');
    const code = input.value.trim();
    if (code) {
        verifyCode(code);
        input.value = '';
        input.focus();
    }
}

function verifyCode(code) {
    const clean = code.trim().toUpperCase();
    const rows = document.querySelectorAll('tr[data-item-id]');
    let matchedRow = null;

    rows.forEach(tr => {
        const sku = (tr.getAttribute('data-sku') || '').toUpperCase();
        const bc = (tr.getAttribute('data-barcode') || '').toUpperCase();
        if (sku === clean || bc === clean) {
            matchedRow = tr;
        }
    });

    if (!matchedRow) {
        playVerifyBeep(false);
        showScanAlert(false, `❌ BARANG TIDAK SESUAI! Kode "${code}" tidak ada dalam daftar permintaan ini.`);
        return;
    }

    const itemId = matchedRow.getAttribute('data-item-id');
    const scanInput = document.getElementById('scanned-input-' + itemId);
    const newCount = (parseInt(scanInput.value) || 0) + 1;
    scanInput.value = newCount;

    playVerifyBeep(true);
    refreshScanBadge(itemId);
    showScanAlert(true, `✅ Terverifikasi: ${matchedRow.getAttribute('data-sku')} (Total scan: ${newCount})`);
}

function refreshScanBadge(itemId) {
    const scanCount = parseInt(document.getElementById('scanned-input-' + itemId)?.value || 0);
    const actualQty = parseInt(document.getElementById('actual-qty-' + itemId)?.value || 0);
    const badge = document.getElementById('scan-badge-' + itemId);
    const row = document.getElementById('verify-row-' + itemId);
    if (!badge) return;

    row.classList.remove('bg-emerald-50/50', 'bg-amber-50/50', 'bg-rose-50/50');
    if (scanCount === 0) {
        badge.innerHTML = `<span class="rounded-full bg-slate-100 text-slate-500 px-2.5 py-0.5 text-[10px] font-bold">0 / ${actualQty} Scan</span>`;
    } else if (scanCount === actualQty) {
        badge.innerHTML = `<span class="rounded-full bg-emerald-100 text-emerald-800 px-2.5 py-0.5 text-[10px] font-bold">✅ Sesuai (${scanCount}/${actualQty})</span>`;
        row.classList.add('bg-emerald-50/50');
    } else if (scanCount < actualQty) {
        badge.innerHTML = `<span class="rounded-full bg-amber-100 text-amber-800 px-2.5 py-0.5 text-[10px] font-bold">⏳ Kurang (${scanCount}/${actualQty})</span>`;
        row.classList.add('bg-amber-50/50');
    } else {
        badge.innerHTML = `<span class="rounded-full bg-red-100 text-crimson-700 px-2.5 py-0.5 text-[10px] font-bold">⚠️ Lebih (${scanCount}/${actualQty})</span>`;
        row.classList.add('bg-rose-50/50');
    }
}

function showScanAlert(ok, msg) {
    const box = document.getElementById('verify-scan-alert');
    box.classList.remove('hidden', 'bg-emerald-100', 'text-emerald-800', 'bg-rose-100', 'text-crimson-800');
    box.classList.add(ok ? 'bg-emerald-100' : 'bg-rose-100', ok ? 'text-emerald-800' : 'text-crimson-800');
    box.innerText = msg;
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
