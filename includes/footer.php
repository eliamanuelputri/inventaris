<?php
$flash = flash_get();
?>
    <!-- Barcode & QR Code Camera Scanner Modal -->
    <div 
        x-show="scannerOpen" 
        x-cloak 
        class="no-print relative z-50" 
        aria-labelledby="modal-title" 
        role="dialog" 
        aria-modal="true"
    >
        <div 
            x-show="scannerOpen"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-slate-900/75 backdrop-blur-sm"
            @click="stopScanner()"
        ></div>

        <div class="fixed inset-0 z-10 overflow-y-auto">
            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                <div 
                    x-show="scannerOpen"
                    x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative transform overflow-hidden rounded-3xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-lg p-6"
                >
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                        <div class="flex items-center gap-2">
                            <div class="rounded-xl bg-brand-100 p-2 text-brand-600">
                                <i data-lucide="scan" class="h-5 w-5"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">Pemindai Barcode / QR Code</h3>
                                <p class="text-xs text-slate-500">Arahkan kamera smartphone atau webcam ke kode barang</p>
                            </div>
                        </div>
                        <button type="button" @click="stopScanner()" class="rounded-xl p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                            <i data-lucide="x" class="h-5 w-5"></i>
                        </button>
                    </div>

                    <!-- Video Viewfinder Container -->
                    <div class="relative overflow-hidden rounded-2xl bg-black aspect-video flex items-center justify-center">
                        <div id="reader" class="w-full h-full"></div>
                    </div>

                    <!-- Scanner Status / Result Box -->
                    <div id="scanner-result" class="mt-4 p-3 rounded-2xl bg-slate-50 border border-slate-200 text-xs text-slate-600 flex items-center justify-between">
                        <span id="scanner-status-text">Menyiapkan kamera...</span>
                        <div id="scanner-spinner" class="animate-spin h-4 w-4 border-2 border-brand-500 border-t-transparent rounded-full"></div>
                    </div>

                    <div class="mt-4 flex gap-2">
                        <button type="button" @click="stopScanner()" class="w-full rounded-xl border border-slate-200 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Global Floating Flash Notification Toast -->
    <?php if ($flash): ?>
        <div 
            x-data="{ show: true }" 
            x-show="show" 
            x-init="setTimeout(() => show = false, 4500)" 
            x-transition:enter="transform ease-out duration-300 transition"
            x-transition:enter-start="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-2"
            x-transition:enter-end="translate-y-0 opacity-100 sm:translate-x-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="no-print fixed bottom-20 right-4 sm:bottom-6 sm:right-6 z-50 max-w-sm rounded-2xl bg-white p-4 shadow-2xl ring-1 ring-slate-900/10 flex items-start gap-3 border-l-4 <?= $flash['type'] === 'success' ? 'border-emerald-500' : ($flash['type'] === 'error' ? 'border-crimson-600' : 'border-brand-500') ?>"
        >
            <div class="shrink-0 mt-0.5">
                <?php if ($flash['type'] === 'success'): ?>
                    <i data-lucide="check-circle-2" class="h-5 w-5 text-emerald-500"></i>
                <?php elseif ($flash['type'] === 'error'): ?>
                    <i data-lucide="alert-octagon" class="h-5 w-5 text-crimson-600"></i>
                <?php else: ?>
                    <i data-lucide="alert-triangle" class="h-5 w-5 text-brand-500"></i>
                <?php endif; ?>
            </div>
            <div class="flex-1 text-xs">
                <p class="font-bold text-slate-900 capitalize"><?= sanitize($flash['type']) ?></p>
                <p class="text-slate-600 mt-0.5"><?= sanitize($flash['message']) ?></p>
            </div>
            <button type="button" @click="show = false" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
        </div>
    <?php endif; ?>

    <!-- Top SPA Progress Bar -->
    <div id="spa-progress-bar" class="no-print fixed top-0 left-0 h-0.5 bg-gradient-to-r from-brand-500 to-crimson-600 z-50 transition-all duration-200 pointer-events-none" style="width: 0%; opacity: 0;"></div>

    <!-- Scripts: PWA, Barcode, Lucide, SPA Navigation -->
    <script data-global-script="true">
        // Inisialisasi Lucide Icons
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) {
                lucide.createIcons();
            }
        });

        // PWA Service Worker Registration
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('<?= BASE_URL ?>sw.js')
                    .then(reg => console.log('INVENTA PWA Service Worker terdaftar:', reg.scope))
                    .catch(err => console.log('Gagal daftar SW:', err));
            });
        }

        // PWA Install Prompt Handler
        let deferredPrompt;
        const installContainer = document.getElementById('pwa-install-container');
        const installBtn = document.getElementById('pwa-install-btn');

        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            if (installContainer) {
                installContainer.style.display = 'block';
            }
        });

        if (installBtn) {
            installBtn.addEventListener('click', async () => {
                if (!deferredPrompt) return;
                deferredPrompt.prompt();
                const { outcome } = await deferredPrompt.userChoice;
                if (outcome === 'accepted') {
                    console.log('User menginstall PWA INVENTA');
                }
                deferredPrompt = null;
                if (installContainer) {
                    installContainer.style.display = 'none';
                }
            });
        }

        // HTML5 QR / Barcode Scanner Logic
        let html5QrCode = null;

        function startScanner() {
            const resultBox = document.getElementById('scanner-result');
            const statusText = document.getElementById('scanner-status-text');
            const spinner = document.getElementById('scanner-spinner');

            statusText.innerText = 'Membuka kamera...';
            spinner.style.display = 'block';

            html5QrCode = new Html5Qrcode("reader");
            const config = { fps: 10, qrbox: { width: 250, height: 180 } };

            html5QrCode.start(
                { facingMode: "environment" },
                config,
                (decodedText) => {
                    // Berhasil scan!
                    statusText.innerText = 'Kode ditemukan: ' + decodedText;
                    spinner.style.display = 'none';
                    if (navigator.vibrate) navigator.vibrate(100);

                    // Arahkan ke pencarian barang / aksi otomatis
                    setTimeout(() => {
                        window.location.href = '<?= BASE_URL ?>index.php?page=products&q=' + encodeURIComponent(decodedText);
                    }, 500);
                },
                (errorMessage) => {
                    // Scanning berlangsung...
                    statusText.innerText = 'Mencari barcode/QR...';
                }
            ).catch(err => {
                statusText.innerText = 'Izin kamera ditolak atau tidak ada kamera.';
                spinner.style.display = 'none';
                console.error(err);
            });
        }

        function stopScanner() {
            if (html5QrCode) {
                html5QrCode.stop().then(() => {
                    html5QrCode.clear();
                    html5QrCode = null;
                }).catch(err => console.error(err));
            }
            if (window.Alpine) {
                const el = document.querySelector('[x-data]');
                if (el && el._x_dataStack) {
                    el._x_dataStack[0].scannerOpen = false;
                }
            }
        }

        // ============================================================
        // SPA Smooth Navigation (Tanpa Reload & Sidebar Tetap Stabil)
        // ============================================================
        (function() {
            const progressBar = document.getElementById('spa-progress-bar');

            function getPageFromUrl(urlStr) {
                try {
                    const u = new URL(urlStr, window.location.origin);
                    return u.searchParams.get('page') || 'dashboard';
                } catch (e) {
                    return 'dashboard';
                }
            }

            function updateSidebarActiveState(targetUrl) {
                const activePage = getPageFromUrl(targetUrl);
                // Map sub-pages to parent menu key
                const parentMap = {
                    'products_create': 'products',
                    'products_edit': 'products',
                    'products_detail': 'products',
                    'inbound_create': 'inbound',
                    'inbound_realize': 'inbound',
                    'outbound_create': 'outbound',
                    'outbound_realize': 'outbound',
                    'mutation_invoice': 'stock_cards',
                    'opname_create': 'opname',
                    'opname_detail': 'opname'
                };
                const hasExactMenu = document.querySelector(`#desktop-sidebar a[data-nav-page="${activePage}"]`) !== null;
                const effectivePage = hasExactMenu ? activePage : (parentMap[activePage] || activePage);

                // Desktop Sidebar & Mobile Drawer
                document.querySelectorAll('#desktop-sidebar a[data-nav-page], #mobile-drawer a[data-nav-page]').forEach(link => {
                    const navPage = link.getAttribute('data-nav-page');
                    const isActive = (navPage === effectivePage);
                    const icon = link.querySelector('svg, i[data-lucide]');

                    if (isActive) {
                        link.classList.remove('text-slate-600', 'text-slate-700', 'hover:bg-slate-100', 'hover:text-slate-900');
                        link.classList.add('bg-gradient-to-r', 'from-brand-500', 'to-crimson-600', 'text-white', 'shadow-md', 'shadow-brand-500/20');
                        if (icon) {
                            icon.classList.remove('text-slate-400', 'text-emerald-500', 'text-crimson-500', 'text-amber-500', 'text-brand-500', 'text-brand-600', 'group-hover:text-slate-600');
                            icon.classList.add('text-white');
                        }
                    } else {
                        link.classList.remove('bg-gradient-to-r', 'from-brand-500', 'to-crimson-600', 'text-white', 'shadow-md', 'shadow-brand-500/20', 'bg-brand-500');
                        link.classList.add('text-slate-600', 'hover:bg-slate-100', 'hover:text-slate-900');
                        if (icon) {
                            icon.classList.remove('text-white');
                            const defaultIconColor = link.getAttribute('data-icon-color') || 'text-slate-400';
                            icon.classList.add(defaultIconColor);
                        }
                    }
                });

                // Mobile Bottom Nav
                document.querySelectorAll('#mobile-bottom-nav a[data-nav-page]').forEach(link => {
                    const navPage = link.getAttribute('data-nav-page');
                    if (navPage === effectivePage) {
                        link.classList.remove('text-slate-400');
                        link.classList.add('text-brand-600');
                    } else {
                        link.classList.remove('text-brand-600');
                        link.classList.add('text-slate-400');
                    }
                });
            }

            async function navigateSpa(url, pushHistory = true) {
                if (!document.querySelector('main')) {
                    window.location.href = url;
                    return;
                }

                // Matikan kamera scanner jika sebelumnya sedang di halaman scanner
                if (typeof stopCamera === 'function') {
                    try { stopCamera(); } catch (e) {}
                }

                // Tutup mobile drawer jika terbuka
                if (window.Alpine && document.body._x_dataStack) {
                    document.body._x_dataStack[0].mobileMenuOpen = false;
                }

                if (progressBar) {
                    progressBar.style.opacity = '1';
                    progressBar.style.width = '65%';
                }

                try {
                    const response = await fetch(url, {
                        headers: { 'X-Requested-With': 'SPA-Nav' },
                        credentials: 'same-origin'
                    });

                    if (response.redirected && response.url.includes('page=login')) {
                        window.location.href = response.url;
                        return;
                    }

                    const html = await response.text();
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');

                    const newMain = doc.querySelector('main');
                    const curMain = document.querySelector('main');

                    if (!newMain || !curMain) {
                        window.location.href = url;
                        return;
                    }

                    // Ganti konten <main> tanpa menyentuh <aside> sidebar
                    curMain.replaceWith(newMain);
                    newMain.scrollTop = 0;

                    if (doc.title) {
                        document.title = doc.title;
                    }

                    const finalUrl = response.url || url;
                    if (pushHistory) {
                        history.pushState({ spaUrl: finalUrl }, '', finalUrl);
                    }

                    updateSidebarActiveState(finalUrl);

                    // Jalankan ulang inline script milik halaman tujuan (kecuali global script)
                    const pageScripts = Array.from(doc.body.querySelectorAll('script')).filter(s => !s.hasAttribute('data-global-script'));
                    pageScripts.forEach(oldScript => {
                        const newScript = document.createElement('script');
                        if (oldScript.src) {
                            newScript.src = oldScript.src;
                        } else {
                            newScript.textContent = oldScript.textContent;
                        }
                        document.body.appendChild(newScript);
                        newScript.remove();
                    });

                    if (window.Alpine) {
                        Alpine.initTree(newMain);
                    }
                    if (window.lucide) {
                        lucide.createIcons();
                    }
                } catch (err) {
                    console.error('SPA navigation fallback:', err);
                    window.location.href = url;
                } finally {
                    if (progressBar) {
                        progressBar.style.width = '100%';
                        setTimeout(() => {
                            progressBar.style.opacity = '0';
                            setTimeout(() => { progressBar.style.width = '0%'; }, 200);
                        }, 150);
                    }
                }
            }

            // Intercept klik link internal
            document.addEventListener('click', (e) => {
                const link = e.target.closest('a');
                if (!link) return;
                if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button !== 0) return;
                if (link.target === '_blank' || link.hasAttribute('download') || link.hasAttribute('data-no-spa')) return;

                const href = link.getAttribute('href');
                if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;
                if (href.includes('actions/') || href.includes('logout')) return;

                // Hanya intercept URL internal aplikasi (index.php atau BASE_URL)
                try {
                    const targetUrl = new URL(link.href, window.location.origin);
                    if (targetUrl.origin !== window.location.origin) return;
                    if (!targetUrl.pathname.endsWith('index.php') && !targetUrl.pathname.endsWith('/')) return;
                    if (targetUrl.searchParams.get('page') === 'login') return;

                    e.preventDefault();
                    navigateSpa(targetUrl.href, true);
                } catch (err) {
                    return;
                }
            });

            // Handle tombol Back / Forward browser
            window.addEventListener('popstate', () => {
                navigateSpa(window.location.href, false);
            });
        })();
    </script>
</body>
</html>

