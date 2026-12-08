<?php
$pageTitle = 'Masuk ke ' . APP_NAME . ' - Kontrol Stok & Inventarisasi Cerdas';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="min-h-full flex items-center justify-center p-4 sm:p-6 lg:p-10 bg-slate-100 relative overflow-hidden">
    <!-- Ambient Background Glow -->
    <div class="absolute -top-40 -left-40 w-[28rem] h-[28rem] bg-brand-400/20 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-40 -right-40 w-[28rem] h-[28rem] bg-crimson-500/20 rounded-full blur-3xl pointer-events-none"></div>

    <!-- Split Card Container -->
    <div class="relative z-10 w-full max-w-4xl grid grid-cols-1 lg:grid-cols-12 rounded-3xl bg-white shadow-2xl shadow-slate-300/60 border border-slate-200/80 overflow-hidden">
        
        <!-- Left Branded Showcase Panel (Desktop) -->
        <div class="hidden lg:flex lg:col-span-5 flex-col justify-between p-9 bg-gradient-to-br from-slate-900 via-slate-900 to-brand-950 text-white relative overflow-hidden">
            <!-- Subtle Glow inside dark panel -->
            <div class="absolute -top-20 -right-20 w-64 h-64 bg-brand-500/25 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-20 -left-20 w-64 h-64 bg-crimson-600/25 rounded-full blur-3xl pointer-events-none"></div>

            <div class="relative z-10">
                <div class="inline-flex items-center gap-3 mb-8">
                    <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-tr from-brand-500 to-crimson-600 text-white shadow-lg shadow-brand-500/30">
                        <i data-lucide="boxes" class="h-6 w-6"></i>
                    </div>
                    <div>
                        <span class="text-xl font-black tracking-tight text-white">INVENTA<span class="text-brand-400">.</span>PRO</span>
                        <span class="block text-[10px] font-semibold uppercase tracking-widest text-slate-400">Warehouse &amp; Agency Control</span>
                    </div>
                </div>

                <h1 class="text-2xl font-black leading-snug tracking-tight text-white">
                    Kelola Stok Gudang &amp; Distribusi Agen Lebih Presisi.
                </h1>
                <p class="mt-3 text-xs leading-relaxed text-slate-300">
                    Pantau keluar-masuk barang, permintaan restock, verifikasi barcode, hingga cetak faktur mutasi dalam satu platform terpadu.
                </p>
            </div>

            <div class="relative z-10 space-y-2.5 pt-8">
                <div class="flex items-center gap-3 rounded-2xl bg-white/5 border border-white/10 px-3.5 py-2.5 backdrop-blur-sm">
                    <div class="h-8 w-8 rounded-xl bg-brand-500/20 text-brand-400 flex items-center justify-center shrink-0">
                        <i data-lucide="scan" class="h-4 w-4"></i>
                    </div>
                    <div class="text-xs">
                        <p class="font-bold text-white">Verifikasi Scan Barcode</p>
                        <p class="text-[11px] text-slate-400">Cegah salah kirim &amp; selisih stok</p>
                    </div>
                </div>

                <div class="flex items-center gap-3 rounded-2xl bg-white/5 border border-white/10 px-3.5 py-2.5 backdrop-blur-sm">
                    <div class="h-8 w-8 rounded-xl bg-crimson-500/20 text-crimson-400 flex items-center justify-center shrink-0">
                        <i data-lucide="trending-down" class="h-4 w-4"></i>
                    </div>
                    <div class="text-xs">
                        <p class="font-bold text-white">Forecasting &amp; Expiry Alert</p>
                        <p class="text-[11px] text-slate-400">Prediksi stok habis 30 hari &amp; FEFO</p>
                    </div>
                </div>

                <div class="flex items-center gap-3 rounded-2xl bg-white/5 border border-white/10 px-3.5 py-2.5 backdrop-blur-sm">
                    <div class="h-8 w-8 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center shrink-0">
                        <i data-lucide="printer" class="h-4 w-4"></i>
                    </div>
                    <div class="text-xs">
                        <p class="font-bold text-white">Faktur Mutasi &amp; Laporan PDF</p>
                        <p class="text-[11px] text-slate-400">Siap cetak A4 &amp; ekspor Excel</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Login Form Panel -->
        <div class="lg:col-span-7 p-7 sm:p-10 lg:p-12 flex flex-col justify-center">
            <!-- Mobile Brand Header -->
            <div class="flex items-center gap-2.5 mb-6 lg:hidden">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-tr from-brand-600 to-crimson-600 text-white shadow-md shadow-brand-500/25">
                    <i data-lucide="boxes" class="h-5 w-5"></i>
                </div>
                <div>
                    <span class="text-lg font-black tracking-tight text-slate-900">INVENTA<span class="text-brand-600">.</span>PRO</span>
                    <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">Smart Inventory</span>
                </div>
            </div>

            <div class="mb-7">
                <h2 class="text-2xl font-black tracking-tight text-slate-900">
                    Masuk ke Akun Anda
                </h2>
                <p class="mt-1 text-xs text-slate-500">
                    Silakan masukkan username atau email serta kata sandi yang terdaftar.
                </p>
            </div>

            <form action="<?= BASE_URL ?>actions/auth_action.php?action=login" method="POST" class="space-y-5" x-data="{ showPwd: false }">
                <div>
                    <label for="username" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        Username atau Email
                    </label>
                    <div class="relative">
                        <i data-lucide="user" class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400"></i>
                        <input 
                            id="username" 
                            name="username" 
                            type="text" 
                            required 
                            autocomplete="username"
                            placeholder="Masukkan username atau email"
                            class="block w-full rounded-xl border border-slate-200 bg-slate-50/50 py-3 pl-10 pr-3.5 text-sm text-slate-900 placeholder-slate-400 focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20 transition"
                        >
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        Password
                    </label>
                    <div class="relative">
                        <i data-lucide="lock" class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400"></i>
                        <input 
                            id="password" 
                            name="password" 
                            :type="showPwd ? 'text' : 'password'" 
                            required 
                            autocomplete="current-password"
                            placeholder="••••••••"
                            class="block w-full rounded-xl border border-slate-200 bg-slate-50/50 py-3 pl-10 pr-11 text-sm text-slate-900 placeholder-slate-400 focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20 transition"
                        >
                        <button 
                            type="button" 
                            @click="showPwd = !showPwd" 
                            class="absolute right-3 top-1/2 -translate-y-1/2 rounded-lg p-1 text-slate-400 hover:text-slate-600 focus:outline-none"
                            title="Tampilkan / Sembunyikan Password"
                        >
                            <i data-lucide="eye" class="h-4 w-4" x-show="!showPwd"></i>
                            <i data-lucide="eye-off" class="h-4 w-4" x-show="showPwd" x-cloak></i>
                        </button>
                    </div>
                </div>

                <div class="pt-1">
                    <button 
                        type="submit" 
                        class="w-full flex justify-center items-center gap-2 rounded-xl bg-gradient-to-r from-brand-600 to-crimson-600 py-3.5 px-4 text-sm font-bold text-white shadow-lg shadow-brand-500/25 hover:from-brand-700 hover:to-crimson-700 focus:outline-none transition active:scale-[0.99]"
                    >
                        <span>Masuk ke Sistem</span>
                        <i data-lucide="arrow-right" class="h-4 w-4"></i>
                    </button>
                </div>
            </form>

            <div class="mt-8 pt-5 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                <span>&copy; <?= date('Y') ?> <?= APP_NAME ?> PRO</span>
                <span>Akses Terproteksi Role</span>
            </div>
        </div>

    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
