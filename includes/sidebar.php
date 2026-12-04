<?php
require_once __DIR__ . '/functions.php';
$currentPage = $_GET['page'] ?? 'dashboard';
$parentMap = [
    'products_create' => 'products',
    'products_edit' => 'products',
    'products_detail' => 'products',
    'inbound_create' => 'inbound',
    'inbound_realize' => 'inbound',
    'outbound_create' => 'outbound',
    'outbound_realize' => 'outbound',
    'opname_create' => 'opname',
    'opname_detail' => 'opname',
];
$effectivePage = $parentMap[$currentPage] ?? $currentPage;

$isSuperadmin = is_superadmin();
$isGudang = is_gudang();
$isPetugas = is_petugas();

$pendingOutCount = 0;
$unreadNotifCount = 0;
$pdoSidebar = db();
if ($pdoSidebar) {
    try {
        $pendingOutCount = (int)$pdoSidebar->query("SELECT COUNT(*) FROM transactions WHERE type = 'out' AND status = 'pending'")->fetchColumn();
        $roleKey = $isSuperadmin ? 'superadmin' : ($isGudang ? 'gudang' : 'petugas');
        $uid = (int)($_SESSION['user']['id'] ?? 0);
        if ($uid > 0) {
            $stmtN = $pdoSidebar->prepare("SELECT COUNT(*) FROM notifications WHERE is_read = 0 AND target_role = :r AND (target_user_id IS NULL OR target_user_id = :u)");
            $stmtN->execute(['r' => $roleKey, 'u' => $uid]);
            $unreadNotifCount = (int)$stmtN->fetchColumn();
        }
    } catch (Exception $e) {}
}

function nav_link_class(string $targetPage, string $effectivePage): string {
    return $effectivePage === $targetPage
        ? 'bg-gradient-to-r from-brand-500 to-crimson-600 text-white shadow-md shadow-brand-500/20'
        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900';
}

function nav_icon_class(string $targetPage, string $effectivePage, string $defaultColor = 'text-slate-400'): string {
    return $effectivePage === $targetPage
        ? 'text-white'
        : $defaultColor . ' group-hover:text-slate-600';
}
?>

<!-- Desktop Sidebar (Dikhususkan untuk 3 Role: Superadmin, Gudang, Petugas) -->
<aside id="desktop-sidebar" class="no-print hidden md:flex md:w-64 md:flex-col md:fixed md:inset-y-0 pt-16 border-r border-slate-200/80 bg-white z-20">
    <div class="flex flex-1 flex-col overflow-y-auto px-4 py-5 space-y-5">

        <!-- Role Mode Indicator -->
        <div class="rounded-2xl px-3 py-2 border <?= $isSuperadmin ? 'bg-orange-50/80 border-orange-200/80' : ($isGudang ? 'bg-emerald-50/80 border-emerald-200/80' : 'bg-blue-50/80 border-blue-200/80') ?> flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="h-2 w-2 rounded-full <?= $isSuperadmin ? 'bg-brand-600' : ($isGudang ? 'bg-emerald-600' : 'bg-blue-600') ?>"></span>
                <span class="text-[11px] font-bold <?= $isSuperadmin ? 'text-brand-800' : ($isGudang ? 'text-emerald-800' : 'text-blue-800') ?>">
                    <?= $isSuperadmin ? 'Mode Superadmin' : ($isGudang ? 'Mode Bagian Gudang' : 'Mode Petugas Agen') ?>
                </span>
            </div>
            <span class="text-[9px] font-black uppercase tracking-wider px-1.5 py-0.5 rounded <?= $isSuperadmin ? 'bg-brand-100 text-brand-700' : ($isGudang ? 'bg-emerald-100 text-emerald-700' : 'bg-blue-100 text-blue-700') ?>">
                <?= $isSuperadmin ? 'OWNER' : ($isGudang ? 'GUDANG' : 'AGEN') ?>
            </span>
        </div>

        <?php if ($isSuperadmin): ?>
            <!-- ==================== 1. MENU KHUSUS SUPERADMIN ==================== -->
            <div>
                <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Utama &amp; Laporan Gudang</p>
                <nav class="mt-2 space-y-1">
                    <a href="<?= BASE_URL ?>index.php?page=dashboard" data-nav-page="dashboard" data-icon-color="text-slate-400"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('dashboard', $effectivePage) ?>">
                        <i data-lucide="layout-dashboard" class="h-4 w-4 <?= nav_icon_class('dashboard', $effectivePage) ?>"></i>
                        <span>Dashboard Ringkasan</span>
                    </a>

                    <a href="<?= BASE_URL ?>index.php?page=notifications" data-nav-page="notifications" data-icon-color="text-brand-500"
                       class="group flex items-center justify-between rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('notifications', $effectivePage) ?>">
                        <span class="flex items-center gap-3">
                            <i data-lucide="file-text" class="h-4 w-4 <?= nav_icon_class('notifications', $effectivePage, 'text-brand-500') ?>"></i>
                            <span>Laporan Pengeluaran</span>
                        </span>
                        <?php if ($unreadNotifCount > 0): ?>
                            <span class="rounded-full bg-crimson-600 text-white px-1.5 py-0.5 text-[10px] font-bold"><?= $unreadNotifCount ?></span>
                        <?php endif; ?>
                    </a>
                </nav>
            </div>

            <div>
                <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Kontrol Transaksi</p>
                <nav class="mt-2 space-y-1">
                    <a href="<?= BASE_URL ?>index.php?page=inbound" data-nav-page="inbound" data-icon-color="text-emerald-500"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('inbound', $effectivePage) ?>">
                        <i data-lucide="arrow-down-left" class="h-4 w-4 <?= nav_icon_class('inbound', $effectivePage, 'text-emerald-500') ?>"></i>
                        <span>Barang Masuk (Supplier)</span>
                    </a>

                    <a href="<?= BASE_URL ?>index.php?page=outbound" data-nav-page="outbound" data-icon-color="text-crimson-500"
                       class="group flex items-center justify-between rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('outbound', $effectivePage) ?>">
                        <span class="flex items-center gap-3">
                            <i data-lucide="arrow-up-right" class="h-4 w-4 <?= nav_icon_class('outbound', $effectivePage, 'text-crimson-500') ?>"></i>
                            <span>Restock &amp; Barang Keluar</span>
                        </span>
                        <?php if ($pendingOutCount > 0): ?>
                            <span class="rounded-full bg-amber-100 text-amber-800 px-1.5 py-0.5 text-[10px] font-bold"><?= $pendingOutCount ?></span>
                        <?php endif; ?>
                    </a>

                    <a href="<?= BASE_URL ?>index.php?page=stock_cards" data-nav-page="stock_cards" data-icon-color="text-slate-400"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('stock_cards', $effectivePage) ?>">
                        <i data-lucide="history" class="h-4 w-4 <?= nav_icon_class('stock_cards', $effectivePage) ?>"></i>
                        <span>Kartu Mutasi Stok</span>
                    </a>
                </nav>
            </div>

            <div>
                <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Analitik &amp; Audit</p>
                <nav class="mt-2 space-y-1">
                    <a href="<?= BASE_URL ?>index.php?page=forecasting" data-nav-page="forecasting" data-icon-color="text-amber-500"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('forecasting', $effectivePage) ?>">
                        <i data-lucide="trending-down" class="h-4 w-4 <?= nav_icon_class('forecasting', $effectivePage, 'text-amber-500') ?>"></i>
                        <span>Perkiraan Habis &amp; Expired</span>
                    </a>

                    <a href="<?= BASE_URL ?>index.php?page=opname" data-nav-page="opname" data-icon-color="text-slate-400"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('opname', $effectivePage) ?>">
                        <i data-lucide="clipboard-check" class="h-4 w-4 <?= nav_icon_class('opname', $effectivePage) ?>"></i>
                        <span>Stock Opname (Audit)</span>
                    </a>

                    <a href="<?= BASE_URL ?>index.php?page=reports" data-nav-page="reports" data-icon-color="text-slate-400"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('reports', $effectivePage) ?>">
                        <i data-lucide="file-spreadsheet" class="h-4 w-4 <?= nav_icon_class('reports', $effectivePage) ?>"></i>
                        <span>Laporan &amp; Ekspor</span>
                    </a>
                </nav>
            </div>

            <div>
                <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Master Data</p>
                <nav class="mt-2 space-y-1">
                    <a href="<?= BASE_URL ?>index.php?page=products" data-nav-page="products" data-icon-color="text-slate-400"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('products', $effectivePage) ?>">
                        <i data-lucide="package" class="h-4 w-4 <?= nav_icon_class('products', $effectivePage) ?>"></i>
                        <span>Katalog Barang &amp; Rak</span>
                    </a>

                    <a href="<?= BASE_URL ?>index.php?page=categories" data-nav-page="categories" data-icon-color="text-slate-400"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('categories', $effectivePage) ?>">
                        <i data-lucide="folder" class="h-4 w-4 <?= nav_icon_class('categories', $effectivePage) ?>"></i>
                        <span>Kategori Barang</span>
                    </a>

                    <a href="<?= BASE_URL ?>index.php?page=suppliers" data-nav-page="suppliers" data-icon-color="text-slate-400"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('suppliers', $effectivePage) ?>">
                        <i data-lucide="truck" class="h-4 w-4 <?= nav_icon_class('suppliers', $effectivePage) ?>"></i>
                        <span>Data Supplier</span>
                    </a>

                    <a href="<?= BASE_URL ?>index.php?page=locations" data-nav-page="locations" data-icon-color="text-slate-400"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('locations', $effectivePage) ?>">
                        <i data-lucide="map-pin" class="h-4 w-4 <?= nav_icon_class('locations', $effectivePage) ?>"></i>
                        <span>Lokasi Gudang &amp; Rak</span>
                    </a>

                    <a href="<?= BASE_URL ?>index.php?page=users" data-nav-page="users" data-icon-color="text-slate-400"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('users', $effectivePage) ?>">
                        <i data-lucide="shield-check" class="h-4 w-4 <?= nav_icon_class('users', $effectivePage) ?>"></i>
                        <span>Hak Akses &amp; Pengguna</span>
                    </a>
                </nav>
            </div>

        <?php elseif ($isGudang): ?>
            <!-- ==================== 2. MENU KHUSUS BAGIAN GUDANG ==================== -->
            <div>
                <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Operasional Gudang</p>
                <nav class="mt-2 space-y-1">
                    <a href="<?= BASE_URL ?>index.php?page=dashboard" data-nav-page="dashboard" data-icon-color="text-slate-400"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('dashboard', $effectivePage) ?>">
                        <i data-lucide="layout-dashboard" class="h-4 w-4 <?= nav_icon_class('dashboard', $effectivePage) ?>"></i>
                        <span>Dashboard Gudang</span>
                    </a>

                    <a href="<?= BASE_URL ?>index.php?page=scanner" data-nav-page="scanner" data-icon-color="text-brand-500"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('scanner', $effectivePage) ?>">
                        <i data-lucide="scan" class="h-4 w-4 <?= nav_icon_class('scanner', $effectivePage, 'text-brand-500') ?>"></i>
                        <span>Scan Barcode Gudang</span>
                    </a>

                    <a href="<?= BASE_URL ?>index.php?page=notifications" data-nav-page="notifications" data-icon-color="text-amber-500"
                       class="group flex items-center justify-between rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('notifications', $effectivePage) ?>">
                        <span class="flex items-center gap-3">
                            <i data-lucide="bell" class="h-4 w-4 <?= nav_icon_class('notifications', $effectivePage, 'text-amber-500') ?>"></i>
                            <span>Notifikasi Permintaan</span>
                        </span>
                        <?php if ($unreadNotifCount > 0): ?>
                            <span class="rounded-full bg-amber-400 text-slate-900 px-1.5 py-0.5 text-[10px] font-black"><?= $unreadNotifCount ?></span>
                        <?php endif; ?>
                    </a>
                </nav>
            </div>

            <div>
                <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Keluar &amp; Masuk Barang</p>
                <nav class="mt-2 space-y-1">
                    <a href="<?= BASE_URL ?>index.php?page=outbound&status=pending" data-nav-page="outbound" data-icon-color="text-crimson-500"
                       class="group flex items-center justify-between rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('outbound', $effectivePage) ?>">
                        <span class="flex items-center gap-3">
                            <i data-lucide="arrow-up-right" class="h-4 w-4 <?= nav_icon_class('outbound', $effectivePage, 'text-crimson-500') ?>"></i>
                            <span>Proses Permintaan Keluar</span>
                        </span>
                        <?php if ($pendingOutCount > 0): ?>
                            <span class="rounded-full bg-amber-400 text-slate-900 px-1.5 py-0.5 text-[10px] font-black"><?= $pendingOutCount ?></span>
                        <?php endif; ?>
                    </a>

                    <a href="<?= BASE_URL ?>index.php?page=inbound" data-nav-page="inbound" data-icon-color="text-emerald-500"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('inbound', $effectivePage) ?>">
                        <i data-lucide="arrow-down-left" class="h-4 w-4 <?= nav_icon_class('inbound', $effectivePage, 'text-emerald-500') ?>"></i>
                        <span>Barang Masuk (Supplier)</span>
                    </a>

                    <a href="<?= BASE_URL ?>index.php?page=opname" data-nav-page="opname" data-icon-color="text-slate-400"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('opname', $effectivePage) ?>">
                        <i data-lucide="clipboard-check" class="h-4 w-4 <?= nav_icon_class('opname', $effectivePage) ?>"></i>
                        <span>Stock Opname Fisik</span>
                    </a>
                </nav>
            </div>

            <div>
                <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Stok &amp; Pemantauan</p>
                <nav class="mt-2 space-y-1">
                    <a href="<?= BASE_URL ?>index.php?page=products" data-nav-page="products" data-icon-color="text-slate-400"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('products', $effectivePage) ?>">
                        <i data-lucide="package" class="h-4 w-4 <?= nav_icon_class('products', $effectivePage) ?>"></i>
                        <span>Cek Stok &amp; Lokasi Rak</span>
                    </a>

                    <a href="<?= BASE_URL ?>index.php?page=forecasting" data-nav-page="forecasting" data-icon-color="text-amber-500"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('forecasting', $effectivePage) ?>">
                        <i data-lucide="alert-triangle" class="h-4 w-4 <?= nav_icon_class('forecasting', $effectivePage, 'text-amber-500') ?>"></i>
                        <span>Peringatan Stok &amp; Expired</span>
                    </a>

                    <a href="<?= BASE_URL ?>index.php?page=stock_cards" data-nav-page="stock_cards" data-icon-color="text-slate-400"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('stock_cards', $effectivePage) ?>">
                        <i data-lucide="history" class="h-4 w-4 <?= nav_icon_class('stock_cards', $effectivePage) ?>"></i>
                        <span>Kartu Mutasi Stok</span>
                    </a>
                </nav>
            </div>

        <?php else: ?>
            <!-- ==================== 3. MENU KHUSUS PETUGAS AGEN ==================== -->
            <div>
                <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Permintaan Restock</p>
                <nav class="mt-2 space-y-1">
                    <a href="<?= BASE_URL ?>index.php?page=dashboard" data-nav-page="dashboard" data-icon-color="text-slate-400"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('dashboard', $effectivePage) ?>">
                        <i data-lucide="layout-dashboard" class="h-4 w-4 <?= nav_icon_class('dashboard', $effectivePage) ?>"></i>
                        <span>Dashboard Petugas</span>
                    </a>

                    <a href="<?= BASE_URL ?>index.php?page=outbound_create" data-nav-page="outbound_create" data-icon-color="text-crimson-500"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('outbound_create', $currentPage) ?>">
                        <i data-lucide="plus-circle" class="h-4 w-4 <?= nav_icon_class('outbound_create', $currentPage, 'text-crimson-500') ?>"></i>
                        <span>Buat Permintaan Restock</span>
                    </a>

                    <a href="<?= BASE_URL ?>index.php?page=outbound" data-nav-page="outbound" data-icon-color="text-slate-400"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('outbound', $currentPage === 'outbound_create' ? '' : $effectivePage) ?>">
                        <i data-lucide="list-checks" class="h-4 w-4 <?= nav_icon_class('outbound', $currentPage === 'outbound_create' ? '' : $effectivePage) ?>"></i>
                        <span>Riwayat Permintaan Saya</span>
                    </a>

                    <a href="<?= BASE_URL ?>index.php?page=notifications" data-nav-page="notifications" data-icon-color="text-brand-500"
                       class="group flex items-center justify-between rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('notifications', $effectivePage) ?>">
                        <span class="flex items-center gap-3">
                            <i data-lucide="bell-ring" class="h-4 w-4 <?= nav_icon_class('notifications', $effectivePage, 'text-brand-500') ?>"></i>
                            <span>Notifikasi Lanjutan</span>
                        </span>
                        <?php if ($unreadNotifCount > 0): ?>
                            <span class="rounded-full bg-brand-600 text-white px-1.5 py-0.5 text-[10px] font-black"><?= $unreadNotifCount ?></span>
                        <?php endif; ?>
                    </a>
                </nav>
            </div>

            <div>
                <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Katalog Barang</p>
                <nav class="mt-2 space-y-1">
                    <a href="<?= BASE_URL ?>index.php?page=products" data-nav-page="products" data-icon-color="text-slate-400"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold transition-all <?= nav_link_class('products', $effectivePage) ?>">
                        <i data-lucide="package" class="h-4 w-4 <?= nav_icon_class('products', $effectivePage) ?>"></i>
                        <span>Cek Ketersediaan Barang</span>
                    </a>
                </nav>
            </div>
        <?php endif; ?>

    </div>

    <!-- PWA Install Prompt Banner in Desktop Sidebar -->
    <div class="p-3 border-t border-slate-100" id="pwa-install-container" style="display: none;">
        <div class="rounded-2xl bg-gradient-to-br from-brand-50 to-crimson-50 p-3 border border-brand-100/60 text-center">
            <i data-lucide="smartphone" class="mx-auto h-5 w-5 text-brand-600 mb-1"></i>
            <p class="text-xs font-bold text-slate-800">Pasang Aplikasi PWA</p>
            <p class="text-[10px] text-slate-500 mb-2">Akses instan seperti aplikasi desktop &amp; HP</p>
            <button id="pwa-install-btn" type="button" class="w-full rounded-xl bg-brand-600 py-1.5 text-xs font-semibold text-white shadow hover:bg-brand-700 transition">
                Install Sekarang
            </button>
        </div>
    </div>
</aside>

<!-- Mobile Slide-out Drawer Menu -->
<div 
    id="mobile-drawer"
    x-show="mobileMenuOpen" 
    x-cloak 
    class="no-print relative z-50 md:hidden" 
    role="dialog" 
    aria-modal="true"
>
    <div 
        x-show="mobileMenuOpen" 
        x-transition:enter="transition-opacity ease-linear duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"
        @click="mobileMenuOpen = false"
    ></div>

    <div class="fixed inset-0 flex z-50">
        <div 
            x-show="mobileMenuOpen" 
            x-transition:enter="transition ease-in-out duration-200 transform"
            x-transition:enter-start="-translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in-out duration-200 transform"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="-translate-x-full"
            class="relative flex w-full max-w-xs flex-1 flex-col bg-white pt-5 pb-4 shadow-xl"
        >
            <div class="flex items-center justify-between px-4 pb-4 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-tr from-brand-600 to-crimson-600 text-white font-bold">
                        <i data-lucide="boxes" class="h-5 w-5"></i>
                    </div>
                    <div>
                        <span class="text-base font-black text-slate-900 block leading-none">INVENTA<span class="text-brand-600">.</span>PRO</span>
                        <span class="text-[10px] font-bold <?= $isSuperadmin ? 'text-brand-600' : ($isGudang ? 'text-emerald-600' : 'text-blue-600') ?>">
                            <?= $isSuperadmin ? 'Mode Superadmin' : ($isGudang ? 'Mode Bagian Gudang' : 'Mode Petugas') ?>
                        </span>
                    </div>
                </div>
                <button type="button" @click="mobileMenuOpen = false" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>

            <div class="mt-4 flex-1 overflow-y-auto px-4 space-y-1.5 text-xs font-semibold">
                <a href="<?= BASE_URL ?>index.php?page=dashboard" data-nav-page="dashboard" data-icon-color="text-slate-400" class="flex items-center gap-3 rounded-xl p-2.5 <?= nav_link_class('dashboard', $effectivePage) ?>">
                    <i data-lucide="layout-dashboard" class="h-4 w-4 <?= nav_icon_class('dashboard', $effectivePage) ?>"></i> Dashboard
                </a>
                <a href="<?= BASE_URL ?>index.php?page=notifications" data-nav-page="notifications" data-icon-color="text-brand-500" class="flex items-center justify-between rounded-xl p-2.5 <?= nav_link_class('notifications', $effectivePage) ?>">
                    <span class="flex items-center gap-3"><i data-lucide="bell" class="h-4 w-4 <?= nav_icon_class('notifications', $effectivePage, 'text-brand-500') ?>"></i> <?= $isSuperadmin ? 'Laporan Gudang' : 'Notifikasi' ?></span>
                    <?php if ($unreadNotifCount > 0): ?><span class="rounded-full bg-brand-600 text-white px-1.5 py-0.5 text-[10px] font-black"><?= $unreadNotifCount ?></span><?php endif; ?>
                </a>

                <?php if ($isPetugas): ?>
                    <a href="<?= BASE_URL ?>index.php?page=outbound_create" data-nav-page="outbound_create" data-icon-color="text-crimson-500" class="flex items-center gap-3 rounded-xl p-2.5 <?= nav_link_class('outbound_create', $currentPage) ?>">
                        <i data-lucide="plus-circle" class="h-4 w-4 <?= nav_icon_class('outbound_create', $currentPage, 'text-crimson-500') ?>"></i> Buat Permintaan Restock
                    </a>
                    <a href="<?= BASE_URL ?>index.php?page=outbound" data-nav-page="outbound" data-icon-color="text-slate-400" class="flex items-center gap-3 rounded-xl p-2.5 <?= nav_link_class('outbound', $currentPage === 'outbound_create' ? '' : $effectivePage) ?>">
                        <i data-lucide="list-checks" class="h-4 w-4 <?= nav_icon_class('outbound', $currentPage === 'outbound_create' ? '' : $effectivePage) ?>"></i> Riwayat Permintaan
                    </a>
                    <a href="<?= BASE_URL ?>index.php?page=products" data-nav-page="products" data-icon-color="text-slate-400" class="flex items-center gap-3 rounded-xl p-2.5 <?= nav_link_class('products', $effectivePage) ?>">
                        <i data-lucide="package" class="h-4 w-4 <?= nav_icon_class('products', $effectivePage) ?>"></i> Cek Barang
                    </a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>index.php?page=scanner" data-nav-page="scanner" data-icon-color="text-brand-600" class="flex items-center gap-3 rounded-xl p-2.5 <?= nav_link_class('scanner', $effectivePage) ?>">
                        <i data-lucide="scan" class="h-4 w-4 <?= nav_icon_class('scanner', $effectivePage, 'text-brand-600') ?>"></i> Scan Barcode
                    </a>
                    <a href="<?= BASE_URL ?>index.php?page=outbound&status=pending" data-nav-page="outbound" data-icon-color="text-crimson-500" class="flex items-center justify-between rounded-xl p-2.5 <?= nav_link_class('outbound', $effectivePage) ?>">
                        <span class="flex items-center gap-3"><i data-lucide="arrow-up-right" class="h-4 w-4 <?= nav_icon_class('outbound', $effectivePage, 'text-crimson-500') ?>"></i> Permintaan Keluar</span>
                        <?php if ($pendingOutCount > 0): ?><span class="rounded-full bg-amber-400 text-slate-900 px-1.5 py-0.5 text-[10px] font-black"><?= $pendingOutCount ?></span><?php endif; ?>
                    </a>
                    <a href="<?= BASE_URL ?>index.php?page=inbound" data-nav-page="inbound" data-icon-color="text-emerald-500" class="flex items-center gap-3 rounded-xl p-2.5 <?= nav_link_class('inbound', $effectivePage) ?>">
                        <i data-lucide="arrow-down-left" class="h-4 w-4 <?= nav_icon_class('inbound', $effectivePage, 'text-emerald-500') ?>"></i> Barang Masuk
                    </a>
                    <a href="<?= BASE_URL ?>index.php?page=opname" data-nav-page="opname" data-icon-color="text-slate-400" class="flex items-center gap-3 rounded-xl p-2.5 <?= nav_link_class('opname', $effectivePage) ?>">
                        <i data-lucide="clipboard-check" class="h-4 w-4 <?= nav_icon_class('opname', $effectivePage) ?>"></i> Stock Opname
                    </a>
                    <a href="<?= BASE_URL ?>index.php?page=products" data-nav-page="products" data-icon-color="text-slate-400" class="flex items-center gap-3 rounded-xl p-2.5 <?= nav_link_class('products', $effectivePage) ?>">
                        <i data-lucide="package" class="h-4 w-4 <?= nav_icon_class('products', $effectivePage) ?>"></i> Katalog Barang &amp; Rak
                    </a>
                    <a href="<?= BASE_URL ?>index.php?page=forecasting" data-nav-page="forecasting" data-icon-color="text-amber-500" class="flex items-center gap-3 rounded-xl p-2.5 <?= nav_link_class('forecasting', $effectivePage) ?>">
                        <i data-lucide="trending-down" class="h-4 w-4 <?= nav_icon_class('forecasting', $effectivePage, 'text-amber-500') ?>"></i> Peringatan &amp; Expired
                    </a>
                    <a href="<?= BASE_URL ?>index.php?page=stock_cards" data-nav-page="stock_cards" data-icon-color="text-slate-400" class="flex items-center gap-3 rounded-xl p-2.5 <?= nav_link_class('stock_cards', $effectivePage) ?>">
                        <i data-lucide="history" class="h-4 w-4 <?= nav_icon_class('stock_cards', $effectivePage) ?>"></i> Kartu Mutasi Stok
                    </a>
                <?php endif; ?>

                <?php if ($isSuperadmin): ?>
                    <div class="pt-2 mt-2 border-t border-slate-100">
                        <p class="px-2.5 text-[10px] font-bold uppercase text-slate-400 mb-1">Khusus Superadmin</p>
                        <a href="<?= BASE_URL ?>index.php?page=reports" data-nav-page="reports" data-icon-color="text-slate-400" class="flex items-center gap-3 rounded-xl p-2.5 <?= nav_link_class('reports', $effectivePage) ?>">
                            <i data-lucide="file-spreadsheet" class="h-4 w-4 <?= nav_icon_class('reports', $effectivePage) ?>"></i> Laporan &amp; Ekspor
                        </a>
                        <a href="<?= BASE_URL ?>index.php?page=categories" data-nav-page="categories" data-icon-color="text-slate-400" class="flex items-center gap-3 rounded-xl p-2.5 <?= nav_link_class('categories', $effectivePage) ?>">
                            <i data-lucide="folder" class="h-4 w-4 <?= nav_icon_class('categories', $effectivePage) ?>"></i> Kategori Barang
                        </a>
                        <a href="<?= BASE_URL ?>index.php?page=suppliers" data-nav-page="suppliers" data-icon-color="text-slate-400" class="flex items-center gap-3 rounded-xl p-2.5 <?= nav_link_class('suppliers', $effectivePage) ?>">
                            <i data-lucide="truck" class="h-4 w-4 <?= nav_icon_class('suppliers', $effectivePage) ?>"></i> Supplier
                        </a>
                        <a href="<?= BASE_URL ?>index.php?page=locations" data-nav-page="locations" data-icon-color="text-slate-400" class="flex items-center gap-3 rounded-xl p-2.5 <?= nav_link_class('locations', $effectivePage) ?>">
                            <i data-lucide="map-pin" class="h-4 w-4 <?= nav_icon_class('locations', $effectivePage) ?>"></i> Lokasi Rak
                        </a>
                        <a href="<?= BASE_URL ?>index.php?page=users" data-nav-page="users" data-icon-color="text-slate-400" class="flex items-center gap-3 rounded-xl p-2.5 <?= nav_link_class('users', $effectivePage) ?>">
                            <i data-lucide="shield-check" class="h-4 w-4 <?= nav_icon_class('users', $effectivePage) ?>"></i> Pengguna
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Mobile Bottom Navigation Bar (Dikhususkan per Role) -->
<nav id="mobile-bottom-nav" class="no-print md:hidden fixed bottom-0 inset-x-0 bg-white/95 backdrop-blur border-t border-slate-200 z-30 flex items-center justify-around py-1.5 px-2">
    <a href="<?= BASE_URL ?>index.php?page=dashboard" data-nav-page="dashboard" class="flex flex-col items-center p-1 text-[10px] font-semibold <?= $effectivePage === 'dashboard' ? 'text-brand-600' : 'text-slate-400' ?>">
        <i data-lucide="layout-dashboard" class="h-5 w-5"></i>
        <span>Home</span>
    </a>

    <?php if ($isPetugas): ?>
        <a href="<?= BASE_URL ?>index.php?page=outbound" data-nav-page="outbound" class="flex flex-col items-center p-1 text-[10px] font-semibold <?= $effectivePage === 'outbound' ? 'text-brand-600' : 'text-slate-400' ?>">
            <i data-lucide="list-checks" class="h-5 w-5"></i>
            <span>Riwayat</span>
        </a>
        <a href="<?= BASE_URL ?>index.php?page=outbound_create" class="flex flex-col items-center -mt-5 bg-gradient-to-tr from-brand-500 to-crimson-600 text-white p-3 rounded-full shadow-lg shadow-brand-500/30" title="Minta Restock">
            <i data-lucide="plus" class="h-6 w-6"></i>
        </a>
        <a href="<?= BASE_URL ?>index.php?page=notifications" data-nav-page="notifications" class="relative flex flex-col items-center p-1 text-[10px] font-semibold <?= $effectivePage === 'notifications' ? 'text-brand-600' : 'text-slate-400' ?>">
            <i data-lucide="bell-ring" class="h-5 w-5"></i>
            <span>Notif</span>
            <?php if ($unreadNotifCount > 0): ?><span class="absolute top-0 right-0 h-3.5 w-3.5 rounded-full bg-brand-600 text-[9px] font-black text-white flex items-center justify-center"><?= $unreadNotifCount ?></span><?php endif; ?>
        </a>
        <a href="<?= BASE_URL ?>index.php?page=products" data-nav-page="products" class="flex flex-col items-center p-1 text-[10px] font-semibold <?= $effectivePage === 'products' ? 'text-brand-600' : 'text-slate-400' ?>">
            <i data-lucide="package" class="h-5 w-5"></i>
            <span>Barang</span>
        </a>
    <?php else: ?>
        <a href="<?= BASE_URL ?>index.php?page=outbound&status=pending" data-nav-page="outbound" class="relative flex flex-col items-center p-1 text-[10px] font-semibold <?= $effectivePage === 'outbound' ? 'text-brand-600' : 'text-slate-400' ?>">
            <i data-lucide="arrow-up-right" class="h-5 w-5"></i>
            <span>Keluar</span>
            <?php if ($pendingOutCount > 0): ?><span class="absolute top-0 right-0 h-3.5 w-3.5 rounded-full bg-amber-400 text-[9px] font-black text-slate-900 flex items-center justify-center"><?= $pendingOutCount ?></span><?php endif; ?>
        </a>
        <a href="<?= BASE_URL ?>index.php?page=scanner" class="flex flex-col items-center -mt-5 bg-gradient-to-tr from-brand-500 to-crimson-600 text-white p-3 rounded-full shadow-lg shadow-brand-500/30" title="Scan Barcode">
            <i data-lucide="scan" class="h-6 w-6"></i>
        </a>
        <a href="<?= BASE_URL ?>index.php?page=inbound" data-nav-page="inbound" class="flex flex-col items-center p-1 text-[10px] font-semibold <?= $effectivePage === 'inbound' ? 'text-brand-600' : 'text-slate-400' ?>">
            <i data-lucide="arrow-down-left" class="h-5 w-5"></i>
            <span>Masuk</span>
        </a>
        <a href="<?= BASE_URL ?>index.php?page=notifications" data-nav-page="notifications" class="relative flex flex-col items-center p-1 text-[10px] font-semibold <?= $effectivePage === 'notifications' ? 'text-brand-600' : 'text-slate-400' ?>">
            <i data-lucide="file-text" class="h-5 w-5"></i>
            <span><?= $isSuperadmin ? 'Laporan' : 'Notif' ?></span>
            <?php if ($unreadNotifCount > 0): ?><span class="absolute top-0 right-0 h-3.5 w-3.5 rounded-full bg-crimson-600 text-[9px] font-black text-white flex items-center justify-center"><?= $unreadNotifCount ?></span><?php endif; ?>
        </a>
    <?php endif; ?>
</nav>
