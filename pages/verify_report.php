<?php
$pageTitle = 'Verifikasi Scan Laporan Barang - ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

$pdo = db();
$notifId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT n.*, t.transaction_no
    FROM notifications n
    LEFT JOIN transactions t ON n.transaction_id = t.id
    WHERE n.id = :id
    LIMIT 1
");
$stmt->execute(['id' => $notifId]);
$notif = $stmt->fetch();

if (!$notif) {
    flash_set('error', 'Laporan / notifikasi tidak ditemukan.');
    header('Location: ' . BASE_URL . 'index.php?page=notifications');
    exit;
}

$payload = !empty($notif['detail_payload']) ? json_decode($notif['detail_payload'], true) : [];
$items = $payload['items'] ?? [];
$trxNo = $payload['transaction_no'] ?? $notif['transaction_no'] ?? ('#' . $notif['transaction_id']);

// Ambil barcode tiap SKU dari tabel products agar scan barcode pabrik juga dikenali
$skuBarcodes = [];
if (!empty($items) && $pdo) {
    $skus = array_filter(array_column($items, 'sku'));
    if (!empty($skus)) {
        $placeholders = implode(',', array_fill(0, count($skus), '?'));
        $stmtB = $pdo->prepare("SELECT sku, barcode FROM products WHERE sku IN ($placeholders)");
        $stmtB->execute(array_values($skus));
        foreach ($stmtB->fetchAll() as $row) {
            $skuBarcodes[$row['sku']] = $row['barcode'] ?: $row['sku'];
        }
    }
}
?>

<div class="flex-1 flex overflow-hidden">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="flex-1 overflow-y-auto md:ml-64 p-4 sm:p-6 lg:p-8 pb-24 md:pb-8">
        <div class="mb-6">
            <div class="flex items-center gap-2 text-xs text-slate-400 mb-2">
                <a href="<?= BASE_URL ?>index.php?page=notifications" class="hover:text-brand-600">Laporan &amp; Notifikasi</a>
                <i data-lucide="chevron-right" class="h-3 w-3"></i>
                <span class="text-slate-600 font-semibold">Verifikasi Scan <?= sanitize($trxNo) ?></span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900">
                Verifikasi Scan Barcode Laporan <?= sanitize($trxNo) ?>
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Scan fisik barang yang diterima/dilaporkan untuk mengecek apakah jenis &amp; jumlahnya <strong>Sesuai</strong> atau <strong>Tidak Sesuai</strong>.
            </p>
        </div>

        <!-- Scanner Box -->
        <div class="rounded-3xl bg-white p-5 shadow-sm border border-slate-100 mb-6 max-w-5xl space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="h-9 w-9 rounded-xl bg-brand-100 text-brand-600 flex items-center justify-center shrink-0">
                        <i data-lucide="scan" class="h-5 w-5"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">Pemindai Verifikasi Barang</h3>
                        <p class="text-[11px] text-slate-500">Gunakan kamera HP/laptop atau alat barcode scanner gun</p>
                    </div>
                </div>
                <button type="button" onclick="toggleRepCam()" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 px-3.5 py-2 text-xs font-bold text-white transition">
                    <i data-lucide="camera" class="h-4 w-4"></i>
                    <span id="rep-cam-btn-text">Buka Kamera Scan</span>
                </button>
            </div>

            <div id="rep-cam-box" class="hidden rounded-2xl bg-black overflow-hidden max-w-md mx-auto">
                <div id="rep-reader" class="w-full"></div>
            </div>

            <div class="flex flex-col sm:flex-row gap-2">
                <input 
                    type="text" 
                    id="rep-scan-input" 
                    placeholder="Scan barcode atau ketik SKU lalu tekan Enter..." 
                    class="flex-1 rounded-xl border border-slate-200 py-2.5 px-3 text-xs font-mono font-bold text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                    onkeypress="if(event.key === 'Enter'){ event.preventDefault(); handleRepScan(); }"
                >
                <button type="button" onclick="handleRepScan()" class="rounded-xl bg-brand-600 hover:bg-brand-700 px-4 py-2.5 text-xs font-bold text-white transition">
                    Cek Barang
                </button>
            </div>

            <div id="rep-scan-alert" class="hidden rounded-xl p-3 text-xs font-bold"></div>

            <!-- Simulasi Scan Cepat -->
            <?php if (!empty($items)): ?>
                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="text-slate-400 font-semibold">Simulasi Scan:</span>
                    <?php foreach ($items as $it): ?>
                        <button type="button" onclick="checkRepCode('<?= sanitize($it['sku']) ?>')" class="rounded-lg border border-slate-200 bg-slate-50 hover:bg-brand-50 hover:border-brand-300 px-2 py-0.5 font-mono font-bold text-slate-700 transition">
                            +1 <?= sanitize($it['sku']) ?>
                        </button>
                    <?php endforeach; ?>
                    <button type="button" onclick="checkRepCode('BARANG-SALAH-999')" class="rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 px-2 py-0.5 font-mono font-bold text-crimson-700 transition">
                        Tes Barang Salah
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <!-- Form Simpan Hasil Verifikasi -->
        <form action="<?= BASE_URL ?>actions/verify_report_action.php" method="POST" class="space-y-6 max-w-5xl">
            <input type="hidden" name="notification_id" value="<?= $notif['id'] ?>">
            <input type="hidden" name="transaction_id" value="<?= (int)$notif['transaction_id'] ?>">
            <input type="hidden" name="unexpected_scans" id="unexpected-scans-input" value="">

            <div class="rounded-3xl bg-white p-6 shadow-sm border border-slate-100 space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">Daftar Barang pada Laporan <?= sanitize($trxNo) ?></h3>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="bg-slate-50 text-[10px] uppercase font-bold text-slate-400 border-b border-slate-100">
                            <tr>
                                <th class="p-3">SKU &amp; Nama Barang</th>
                                <th class="p-3 text-right">Qty Dilaporkan Gudang</th>
                                <th class="p-3 text-right w-32">Qty Hasil Scan</th>
                                <th class="p-3 text-center">Status Kecocokan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($items as $it): 
                                $sku = $it['sku'] ?? '';
                                $barcode = $skuBarcodes[$sku] ?? $sku;
                                $expected = (int)($it['actual_qty'] ?? 0);
                            ?>
                                <tr id="rep-row-<?= sanitize($sku) ?>" data-rep-sku="<?= sanitize($sku) ?>" data-rep-barcode="<?= sanitize($barcode) ?>" data-expected="<?= $expected ?>">
                                    <td class="p-3">
                                        <div class="font-bold text-slate-900"><?= sanitize($it['name'] ?? '-') ?></div>
                                        <div class="font-mono text-[10px] text-brand-700 font-bold"><?= sanitize($sku) ?></div>
                                    </td>
                                    <td class="p-3 text-right font-black text-slate-800">
                                        <?= number_format($expected) ?> <?= sanitize($it['unit'] ?? 'Pcs') ?>
                                    </td>
                                    <td class="p-3">
                                        <input 
                                            type="number" 
                                            name="scanned[<?= sanitize($sku) ?>]" 
                                            id="rep-qty-<?= sanitize($sku) ?>" 
                                            value="0" 
                                            min="0" 
                                            oninput="updateRepRowStatus('<?= sanitize($sku) ?>')"
                                            class="w-full rounded-xl border border-slate-200 py-1.5 px-2 text-xs font-black text-right text-slate-900"
                                        >
                                    </td>
                                    <td class="p-3 text-center" id="rep-status-<?= sanitize($sku) ?>">
                                        <span class="rounded-full bg-slate-100 text-slate-500 px-2.5 py-0.5 text-[10px] font-bold">Belum Discan</span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div id="unexpected-list-box" class="hidden rounded-2xl bg-rose-50 border border-rose-200 p-3 text-xs text-crimson-800">
                    <span class="font-bold">⚠️ Barang Tidak Sesuai / Tidak Terdaftar di Laporan:</span>
                    <span id="unexpected-list-text" class="font-mono ml-1"></span>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3">
                <a href="<?= BASE_URL ?>index.php?page=notifications" class="rounded-xl border border-slate-200 bg-white py-2.5 px-5 text-xs font-bold text-slate-600 hover:bg-slate-50">
                    Kembali
                </a>
                <button type="submit" class="rounded-xl bg-gradient-to-r from-brand-600 to-crimson-600 py-2.5 px-7 text-xs font-bold text-white shadow-lg shadow-brand-500/25 hover:from-brand-700 hover:to-crimson-700 transition">
                    Simpan Hasil Verifikasi Scan
                </button>
            </div>
        </form>
    </main>
</div>

<script>
var repCam = null;
var unexpectedCodes = [];

function playRepBeep(ok = true) {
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

function toggleRepCam() {
    const box = document.getElementById('rep-cam-box');
    const txt = document.getElementById('rep-cam-btn-text');
    if (repCam) {
        repCam.stop().then(() => { repCam.clear(); repCam = null; });
        box.classList.add('hidden');
        txt.innerText = 'Buka Kamera Scan';
    } else {
        box.classList.remove('hidden');
        txt.innerText = 'Tutup Kamera';
        repCam = new Html5Qrcode("rep-reader");
        repCam.start({ facingMode: "environment" }, { fps: 10, qrbox: { width: 220, height: 140 } }, (code) => {
            checkRepCode(code);
        }).catch(() => {
            showRepAlert(false, 'Kamera tidak tersedia atau izin ditolak.');
        });
    }
}

function handleRepScan() {
    const input = document.getElementById('rep-scan-input');
    const code = input.value.trim();
    if (code) {
        checkRepCode(code);
        input.value = '';
        input.focus();
    }
}

function checkRepCode(code) {
    const clean = code.trim().toUpperCase();
    const rows = document.querySelectorAll('tr[data-rep-sku]');
    let matchedSku = null;

    rows.forEach(tr => {
        const sku = (tr.getAttribute('data-rep-sku') || '').toUpperCase();
        const bc = (tr.getAttribute('data-rep-barcode') || '').toUpperCase();
        if (sku === clean || bc === clean) {
            matchedSku = tr.getAttribute('data-rep-sku');
        }
    });

    if (!matchedSku) {
        playRepBeep(false);
        unexpectedCodes.push(code);
        document.getElementById('unexpected-scans-input').value = unexpectedCodes.join(', ');
        document.getElementById('unexpected-list-box').classList.remove('hidden');
        document.getElementById('unexpected-list-text').innerText = unexpectedCodes.join(', ');
        showRepAlert(false, `❌ TIDAK SESUAI! Barang "${code}" tidak ada di laporan ini!`);
        return;
    }

    const qtyInput = document.getElementById('rep-qty-' + matchedSku);
    const newQty = (parseInt(qtyInput.value) || 0) + 1;
    qtyInput.value = newQty;
    playRepBeep(true);
    updateRepRowStatus(matchedSku);
    showRepAlert(true, `✅ Cocok: ${matchedSku} (Jumlah scan: ${newQty})`);
}

function updateRepRowStatus(sku) {
    const row = document.getElementById('rep-row-' + sku);
    const expected = parseInt(row.getAttribute('data-expected') || 0);
    const scanned = parseInt(document.getElementById('rep-qty-' + sku)?.value || 0);
    const cell = document.getElementById('rep-status-' + sku);

    row.classList.remove('bg-emerald-50/50', 'bg-amber-50/50', 'bg-rose-50/50');
    if (scanned === 0) {
        cell.innerHTML = '<span class="rounded-full bg-slate-100 text-slate-500 px-2.5 py-0.5 text-[10px] font-bold">Belum Discan</span>';
    } else if (scanned === expected) {
        cell.innerHTML = `<span class="rounded-full bg-emerald-100 text-emerald-800 px-2.5 py-0.5 text-[10px] font-bold">✅ Sesuai (${scanned}/${expected})</span>`;
        row.classList.add('bg-emerald-50/50');
    } else if (scanned < expected) {
        cell.innerHTML = `<span class="rounded-full bg-amber-100 text-amber-800 px-2.5 py-0.5 text-[10px] font-bold">⏳ Kurang (${scanned}/${expected})</span>`;
        row.classList.add('bg-amber-50/50');
    } else {
        cell.innerHTML = `<span class="rounded-full bg-red-100 text-crimson-700 px-2.5 py-0.5 text-[10px] font-bold">⚠️ Tidak Sesuai / Lebih (${scanned}/${expected})</span>`;
        row.classList.add('bg-rose-50/50');
    }
}

function showRepAlert(ok, msg) {
    const box = document.getElementById('rep-scan-alert');
    box.classList.remove('hidden', 'bg-emerald-100', 'text-emerald-800', 'bg-rose-100', 'text-crimson-800');
    box.classList.add(ok ? 'bg-emerald-100' : 'bg-rose-100', ok ? 'text-emerald-800' : 'text-crimson-800');
    box.innerText = msg;
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
