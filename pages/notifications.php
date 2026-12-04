<?php
$pageTitle = (is_superadmin() ? 'Laporan Pengeluaran Gudang & Notifikasi' : 'Notifikasi & Tindakan Lanjutan') . ' - ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

$pdo = db();
$role = $_SESSION['user']['role'] ?? 'petugas';
if ($role === 'admin') $role = 'superadmin';
$userId = (int)$_SESSION['user']['id'];

$notifications = [];
if ($pdo) {
    $stmt = $pdo->prepare("
        SELECT n.*, t.transaction_no, t.status as trx_status
        FROM notifications n
        LEFT JOIN transactions t ON n.transaction_id = t.id
        WHERE n.target_role = :role AND (n.target_user_id IS NULL OR n.target_user_id = :uid)
        ORDER BY n.created_at DESC
        LIMIT 50
    ");
    $stmt->execute(['role' => $role, 'uid' => $userId]);
    $notifications = $stmt->fetchAll();
}
?>

<div class="flex-1 flex overflow-hidden">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="flex-1 overflow-y-auto md:ml-64 p-4 sm:p-6 lg:p-8 pb-24 md:pb-8">
        
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-black tracking-tight text-slate-900">
                    <?php if (is_superadmin()): ?>
                        Laporan Pengeluaran Gudang &amp; Notifikasi
                    <?php elseif (is_gudang()): ?>
                        Notifikasi Permintaan Restock Masuk
                    <?php else: ?>
                        Notifikasi Tindakan Lanjutan
                    <?php endif; ?>
                </h1>
                <p class="text-xs text-slate-500 mt-1">
                    <?php if (is_superadmin()): ?>
                        Rekap laporan lengkap dari Bagian Gudang: barang apa saja yang keluar, jumlah diminta vs aktual, dan nilai barang.
                    <?php elseif (is_gudang()): ?>
                        Daftar permintaan restocking terbaru dari Petugas yang harus segera diproses pengeluarannya.
                    <?php else: ?>
                        Pemberitahuan tindakan lanjutan saat permintaan restock Anda sudah dikeluarkan oleh Bagian Gudang.
                    <?php endif; ?>
                </p>
            </div>

            <?php if (!empty($notifications)): ?>
                <a href="<?= BASE_URL ?>actions/notification_action.php?action=mark_all_read" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                    <i data-lucide="check-check" class="h-4 w-4 text-emerald-600"></i>
                    <span>Tandai Semua Dibaca</span>
                </a>
            <?php endif; ?>
        </div>

        <?php if (empty($notifications)): ?>
            <div class="rounded-3xl bg-white p-12 text-center border border-slate-100 shadow-sm">
                <i data-lucide="bell-off" class="mx-auto mb-3 h-10 w-10 text-slate-300"></i>
                <h3 class="text-sm font-bold text-slate-800">Belum ada notifikasi atau laporan baru</h3>
                <p class="text-xs text-slate-400 mt-1">Notifikasi otomatis muncul saat ada permintaan restock atau laporan pengeluaran dari gudang.</p>
            </div>
        <?php else: ?>
            <div class="space-y-4 max-w-5xl">
                <?php foreach ($notifications as $n): 
                    $payload = !empty($n['detail_payload']) ? json_decode($n['detail_payload'], true) : null;
                ?>
                    <div class="rounded-3xl bg-white p-5 shadow-sm border <?= $n['is_read'] ? 'border-slate-100' : 'border-brand-300 ring-2 ring-brand-500/10' ?> transition">
                        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                            <div class="flex items-start gap-3">
                                <div class="h-10 w-10 rounded-2xl shrink-0 flex items-center justify-center <?= $n['is_read'] ? 'bg-slate-100 text-slate-500' : 'bg-brand-100 text-brand-600' ?>">
                                    <i data-lucide="<?= is_superadmin() ? 'file-text' : 'bell' ?>" class="h-5 w-5"></i>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h3 class="text-sm font-bold text-slate-900"><?= sanitize($n['title']) ?></h3>
                                        <?php if (!$n['is_read']): ?>
                                            <span class="rounded-full bg-brand-600 px-2 py-0.5 text-[9px] font-bold text-white uppercase">Baru</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-xs text-slate-600 mt-1"><?= sanitize($n['message']) ?></p>
                                    <span class="text-[10px] text-slate-400 block mt-1"><?= format_date($n['created_at'], true) ?></span>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <?php if (is_gudang() && !empty($n['transaction_id']) && ($n['trx_status'] ?? '') === 'pending'): ?>
                                    <a href="<?= BASE_URL ?>index.php?page=outbound_realize&id=<?= $n['transaction_id'] ?>" class="rounded-xl bg-crimson-600 hover:bg-crimson-700 px-3 py-1.5 text-xs font-bold text-white shadow-sm">
                                        Proses Keluar &rarr;
                                    </a>
                                <?php endif; ?>
                                <?php if ((is_superadmin() || is_petugas()) && !empty($payload['items'])): ?>
                                    <a href="<?= BASE_URL ?>index.php?page=verify_report&id=<?= $n['id'] ?>" class="inline-flex items-center gap-1 rounded-xl bg-brand-600 hover:bg-brand-700 px-3 py-1.5 text-xs font-bold text-white shadow-sm transition">
                                        <i data-lucide="scan" class="h-3.5 w-3.5"></i>
                                        <span>Verifikasi Scan Barang</span>
                                    </a>
                                <?php endif; ?>
                                <?php if (!$n['is_read']): ?>
                                    <a href="<?= BASE_URL ?>actions/notification_action.php?action=mark_read&id=<?= $n['id'] ?>" class="rounded-xl border border-slate-200 px-3 py-1.5 text-[11px] font-semibold text-slate-600 hover:bg-slate-50">
                                        Tandai Dibaca
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (!empty($payload['gudang_scan_status']) || !empty($payload['recipient_verification'])): ?>
                            <div class="mt-3 flex flex-wrap gap-2 text-[10px] font-bold">
                                <?php if (!empty($payload['gudang_scan_status'])): 
                                    $gs = $payload['gudang_scan_status'];
                                ?>
                                    <span class="rounded-full px-2.5 py-0.5 <?= $gs === 'verified_match' ? 'bg-emerald-100 text-emerald-800' : ($gs === 'verified_mismatch' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-500') ?>">
                                        <?= $gs === 'verified_match' ? '✅ Scan Gudang: Sesuai 100%' : ($gs === 'verified_mismatch' ? '⚠️ Scan Gudang: Ada Selisih' : '⚪ Gudang: Tanpa Scan') ?>
                                    </span>
                                <?php endif; ?>

                                <?php if (!empty($payload['recipient_verification'])): 
                                    $rv = $payload['recipient_verification'];
                                    $rvOk = ($rv['status'] ?? '') === 'matched';
                                ?>
                                    <span class="rounded-full px-2.5 py-0.5 <?= $rvOk ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-crimson-700' ?>">
                                        <?= $rvOk ? '✅ Verifikasi Cek (' . sanitize($rv['verified_by'] ?? '') . '): Sesuai' : '❌ Verifikasi Cek (' . sanitize($rv['verified_by'] ?? '') . '): TIDAK SESUAI' ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if (is_superadmin() && !empty($payload['items'])): ?>
                            <!-- Detail Laporan Lengkap Barang Keluar untuk Superadmin -->
                            <div class="mt-4 pt-4 border-t border-slate-100">
                                <div class="flex flex-wrap gap-4 text-[11px] text-slate-500 mb-2">
                                    <span>Peminta: <strong class="text-slate-800"><?= sanitize($payload['requester'] ?? '-') ?></strong></span>
                                    <span>Petugas Gudang: <strong class="text-emerald-700"><?= sanitize($payload['realizer'] ?? '-') ?></strong></span>
                                    <span>Tujuan: <strong class="text-slate-800"><?= sanitize($payload['destination'] ?? '-') ?></strong></span>
                                    <?php if (!empty($payload['realization_notes'])): ?>
                                        <span>Catatan: <strong class="text-slate-700"><?= sanitize($payload['realization_notes']) ?></strong></span>
                                    <?php endif; ?>
                                </div>
                                <div class="overflow-x-auto rounded-xl border border-slate-200">
                                    <table class="w-full text-left text-xs">
                                        <thead class="bg-slate-50 text-[10px] uppercase font-bold text-slate-400">
                                            <tr>
                                                <th class="p-2.5">SKU</th>
                                                <th class="p-2.5">Nama Barang</th>
                                                <th class="p-2.5 text-right">Diminta</th>
                                                <th class="p-2.5 text-right">Dikeluarkan</th>
                                                <th class="p-2.5 text-center">Scan Gudang</th>
                                                <th class="p-2.5 text-center">Verifikasi Cek</th>
                                                <th class="p-2.5 text-right">Subtotal</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            <?php foreach ($payload['items'] as $it): ?>
                                                <tr>
                                                    <td class="p-2.5 font-mono font-bold text-slate-700"><?= sanitize($it['sku'] ?? '-') ?></td>
                                                    <td class="p-2.5 font-semibold text-slate-900"><?= sanitize($it['name'] ?? '-') ?></td>
                                                    <td class="p-2.5 text-right text-slate-500"><?= number_format($it['requested_qty'] ?? 0) ?> <?= sanitize($it['unit'] ?? 'Pcs') ?></td>
                                                    <td class="p-2.5 text-right font-black text-crimson-600">-<?= number_format($it['actual_qty'] ?? 0) ?> <?= sanitize($it['unit'] ?? 'Pcs') ?></td>
                                                    <td class="p-2.5 text-center">
                                                        <?php if (isset($it['scanned_qty'])): ?>
                                                            <span class="font-bold <?= !empty($it['scan_match']) ? 'text-emerald-700' : 'text-amber-600' ?>">
                                                                <?= (int)$it['scanned_qty'] ?>/<?= (int)($it['actual_qty'] ?? 0) ?>
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="text-slate-400">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="p-2.5 text-center">
                                                        <?php if (isset($it['recipient_scanned_qty'])): ?>
                                                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold <?= !empty($it['recipient_match']) ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-crimson-700' ?>">
                                                                <?= !empty($it['recipient_match']) ? 'Sesuai' : 'Selisih (' . (int)$it['recipient_scanned_qty'] . ')' ?>
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="text-slate-400 text-[10px]">Belum dicek</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="p-2.5 text-right font-bold text-slate-900"><?= format_rupiah($it['subtotal'] ?? 0) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
