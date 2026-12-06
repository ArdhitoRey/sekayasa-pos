<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tandha by SEKA GROUP — Aplikasi Kasir & Kontrol Cabang')</title>
    <link rel="icon" type="image/png" sizes="192x192" href="/tandha-icon-192.png?v=5">
    <link rel="icon" type="image/svg+xml" href="/assets/Logo%20Tandha.svg?v=5">
    <link rel="shortcut icon" href="/favicon.ico?v=5">

    @php
        $isCsAppContext = request()->query('app') === 'cs'
            || request()->query('tab') === 'cs_inbox'
            || request()->is('cs')
            || str_contains((string) request()->query('redirect', ''), 'tab=cs_inbox');
    @endphp
    <!-- PWA WebAPK Meta Tags -->
    <link id="tandha-pwa-manifest" rel="manifest" href="{{ $isCsAppContext ? '/manifest-cs.json?v=1' : '/manifest.json?v=5' }}">
    <meta name="theme-color" content="#0D2620">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta id="tandha-apple-app-title" name="apple-mobile-web-app-title" content="{{ $isCsAppContext ? 'TANDHA CS' : 'Tandha Kasir' }}">
    <link rel="apple-touch-icon" href="/tandha-maskable-192.png?v=5">

    <!-- Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        display: ['"Manrope"', '"Plus Jakarta Sans"', 'ui-sans-serif', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        [x-cloak] { display: none !important; }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F7FAF9;
            color: #0D2620;
        }

        .custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(100, 116, 139, 0.28); border-radius: 9999px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(100, 116, 139, 0.5); }
        aside .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.25); }
        aside .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(148, 163, 184, 0.45); }

        @keyframes tandhaIndeterminate {
            0% { transform: translateX(-100%); width: 35%; }
            50% { transform: translateX(65%); width: 55%; }
            100% { transform: translateX(220%); width: 35%; }
        }
        .tandha-progress-bar {
            animation: tandhaIndeterminate 1.25s cubic-bezier(0.4, 0, 0.2, 1) infinite;
        }
        .font-tabular { font-variant-numeric: tabular-nums; }

        /* Refined Borderless Modals & SweetAlert2 (Eliminates All White/Pale Outlines on Dark Backdrops) */
        .tandha-modal-card {
            border: 0 !important;
            box-shadow: 0 24px 54px -12px rgba(6, 20, 16, 0.5) !important;
            outline: none !important;
        }
        .tandha-modal-card:has(> [class*="bg-[#0F1F1B]"]) {
            background: linear-gradient(180deg, #0F1F1B 0, #0F1F1B 36px, #F7FAF9 36px, #F7FAF9 100%) !important;
        }
        .tandha-modal-card:has(> [class*="bg-[#0D2620]"]) {
            background: linear-gradient(180deg, #0D2620 0, #0D2620 36px, #F7FAF9 36px, #F7FAF9 100%) !important;
        }
        @keyframes tandhaSheetUp {
            from { opacity: 0.7; transform: translateY(18px); }
            to { opacity: 1; transform: translateY(0); }
        }
        /* Mobile Bottom Sheet System: Consistent native app sheet for all input/action modals on phones */
        @media screen and (max-width: 639px) {
            .fixed.inset-0:has(> .tandha-modal-card):not(.tandha-print-overlay):not(.tandha-keep-centered) {
                align-items: flex-end !important;
                justify-content: center !important;
                padding: 0 !important;
                background: rgba(6, 24, 19, 0.54) !important;
                backdrop-filter: blur(3px) !important;
            }
            .fixed.inset-0:not(.tandha-print-overlay):not(.tandha-keep-centered) > .tandha-modal-card {
                width: 100% !important;
                max-width: 100% !important;
                max-height: 90dvh !important;
                border-radius: 22px 22px 0 0 !important;
                border: 0 !important;
                overscroll-behavior: contain;
                box-shadow: 0 -18px 48px -12px rgba(6, 26, 21, 0.48) !important;
                padding-bottom: max(1.25rem, env(safe-area-inset-bottom)) !important;
                animation: tandhaSheetUp 0.2s cubic-bezier(0.22, 1, 0.36, 1) both;
            }
            .fixed.inset-0:not(.tandha-print-overlay):not(.tandha-keep-centered) > .tandha-modal-card:not(.flex-col) {
                overflow-y: auto !important;
            }
            .fixed.inset-0:not(.tandha-print-overlay):not(.tandha-keep-centered) > .tandha-modal-card.flex-col {
                padding-bottom: env(safe-area-inset-bottom) !important;
            }
            .tandha-action-sheet {
                top: auto !important;
                right: 0 !important;
                left: 0 !important;
                bottom: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                max-height: 75dvh !important;
                overflow-y: auto !important;
                border-radius: 22px 22px 0 0 !important;
                padding-top: 0.65rem !important;
                padding-bottom: max(1.1rem, env(safe-area-inset-bottom)) !important;
                box-shadow: 0 -18px 48px -12px rgba(6, 26, 21, 0.45) !important;
                animation: tandhaSheetUp 0.18s cubic-bezier(0.22, 1, 0.36, 1) both;
            }
            .tandha-action-sheet button {
                padding-top: 0.72rem !important;
                padding-bottom: 0.72rem !important;
                padding-left: 1rem !important;
                padding-right: 1rem !important;
                font-size: 0.8125rem !important;
            }
        }
        .swal2-container {
            backdrop-filter: blur(4px);
            background: rgba(13, 38, 32, 0.62) !important;
        }
        .swal2-popup {
            border: 0 !important;
            border-radius: 16px !important;
            padding: 1.5rem 1.5rem 1.35rem !important;
            background: #FFFFFF !important;
            color: #0D2620 !important;
            box-shadow: 0 24px 56px -12px rgba(6, 20, 16, 0.5) !important;
            font-family: 'Plus Jakarta Sans', sans-serif !important;
            outline: none !important;
        }
        .swal2-popup:focus,
        .swal2-popup *:focus {
            outline: none !important;
        }
        .swal2-title {
            font-size: 1.05rem !important;
            font-weight: 700 !important;
            color: #0D2620 !important;
            padding-top: 0.35rem !important;
        }
        .swal2-html-container {
            font-size: 0.8125rem !important;
            line-height: 1.6 !important;
            color: #475569 !important;
            margin-top: 0.55rem !important;
        }
        .swal2-actions {
            gap: 0.5rem !important;
            margin-top: 1.25rem !important;
        }
        .swal2-styled {
            border-radius: 8px !important;
            font-size: 0.78rem !important;
            font-weight: 600 !important;
            padding: 0.58rem 1.15rem !important;
            box-shadow: none !important;
        }
        .swal2-styled:focus {
            box-shadow: 0 0 0 3px rgba(13, 122, 95, 0.24) !important;
        }

        /* Prevent iOS Safari / WebAPK auto-zoom on form field focus (triggered below 16px) without enlarging desktop/Android or placeholder text */
        a, button, input, textarea, select {
            touch-action: manipulation;
        }
        button svg, a svg {
            flex-shrink: 0;
        }
        @supports (-webkit-touch-callout: none) {
            @media screen {
                input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="file"]):not([type="button"]):not([type="submit"]),
                textarea,
                select {
                    font-size: 16px !important;
                    line-height: 1.25 !important;
                }
                input::placeholder,
                textarea::placeholder {
                    font-size: 0.75rem !important;
                    font-weight: 400 !important;
                }
            }
        }

        @media print {
            html, body {
                height: auto !important;
                overflow: visible !important;
                background: #ffffff !important;
            }
            body * { visibility: hidden; }
            #printable-receipt, #printable-receipt *,
            #printable-sub-receipt, #printable-sub-receipt * { visibility: visible; }
            .tandha-print-overlay {
                position: static !important;
                inset: auto !important;
                padding: 0 !important;
                background: transparent !important;
                display: block !important;
                height: auto !important;
                overflow: visible !important;
            }
            .tandha-print-overlay .tandha-modal-card,
            .tandha-print-scroll-reset {
                max-height: none !important;
                max-width: none !important;
                height: auto !important;
                overflow: visible !important;
                border: none !important;
                box-shadow: none !important;
                background: #ffffff !important;
                padding: 0 !important;
            }
            #printable-receipt {
                position: absolute;
                left: 0;
                top: 0;
                width: 80mm;
                margin: 0;
                padding: 8px;
                border: none !important;
                background: #ffffff !important;
                font-family: 'Courier New', Courier, monospace;
            }
            #printable-receipt, #printable-receipt * {
                color: #000000 !important;
                border-color: #000000 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            #printable-receipt .tandha-receipt-order-box {
                background-color: #ffffff !important;
                border-color: #000000 !important;
            }
            #printable-receipt .tandha-receipt-queue-badge {
                background-color: #ffffff !important;
                color: #000000 !important;
                border-color: #000000 !important;
            }
            #printable-receipt img {
                filter: grayscale(100%) contrast(185%) brightness(95%) !important;
            }
            #printable-sub-receipt {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                max-width: 720px;
                margin: 0 auto;
                padding: 24px;
                background: #ffffff;
            }
        }

        /* Subtle Neutral Page Transitions (No View-Transition Wash; Auth /login uses dedicated form entrance) */
        @if(!request()->is('login'))
        @keyframes tandhaAppFadeIn {
            from { opacity: 0.94; }
            to { opacity: 1; }
        }
        body {
            animation: tandhaAppFadeIn 160ms ease-out both;
        }
        @else
        @keyframes tandhaAuthFormEnter {
            from { opacity: 0.9; transform: translateY(6px) scale(0.992); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .tandha-auth-form-stage {
            animation: tandhaAuthFormEnter 220ms cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        @endif
        @media (prefers-reduced-motion: reduce), print {
            body, .tandha-auth-form-stage { animation: none !important; opacity: 1 !important; transform: none !important; }
        }
    </style>
    @stack('styles')
</head>
<body class="antialiased font-sans bg-[#F7FAF9] text-[#0D2620]">
    @yield('content')

    <script>
        window.__tandhaHasPhysicalApk = @json(is_file(public_path('downloads/tandha-kasir.apk')) || !empty(config('app.kasir_apk_download_url')));
        window.__tandhaCanInstallApk = false;

        window.tandhaEscapeHtml = function (value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        };

        window.tandhaFormatDots = function (num, allowZero = false, maxDecimals = 0) {
            if (num === null || num === undefined || num === '') return allowZero ? '0' : '';
            const parsed = Number(num);
            if (!Number.isFinite(parsed) || parsed === 0) return allowZero ? '0' : '';
            const neg = parsed < 0 ? '-' : '';
            const abs = Math.abs(parsed);
            const fixed = maxDecimals > 0 ? Number(abs.toFixed(maxDecimals)) : Math.round(abs);
            const parts = String(fixed).split('.');
            const intPart = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            return neg + intPart + (parts[1] ? ',' + parts[1] : '');
        };

        window.tandhaFormatRupiah = function (num) {
            return 'Rp ' + window.tandhaFormatDots(Number(num || 0), true, 2);
        };

        window.tandhaHandleMoneyInput = function (ev, applyFn) {
            const el = ev && ev.target;
            if (!el) return;
            const raw = String(el.value || '');
            const sel = typeof el.selectionStart === 'number' ? el.selectionStart : raw.length;
            const digitsBefore = raw.slice(0, sel).replace(/\D+/g, '').length;
            const digits = raw.replace(/\D+/g, '');
            const num = digits === '' ? 0 : parseInt(digits, 10);
            if (typeof applyFn === 'function') applyFn(num);
            const formatted = digits === '' ? '' : window.tandhaFormatDots(num, false, 0);
            el.value = formatted;
            if (typeof el.setSelectionRange === 'function') {
                let pos = 0;
                let seen = 0;
                while (pos < formatted.length && seen < digitsBefore) {
                    if (/\d/.test(formatted[pos])) seen++;
                    pos++;
                }
                el.setSelectionRange(pos, pos);
            }
        };

        window.tandhaHandleDecimalMoneyInput = function (ev, applyFn) {
            const el = ev && ev.target;
            if (!el) return;
            const raw = String(el.value || '').replace(/[^\d,]/g, '');
            const commaIdx = raw.indexOf(',');
            const intDigits = (commaIdx >= 0 ? raw.slice(0, commaIdx) : raw).replace(/\D+/g, '');
            const decDigits = commaIdx >= 0 ? raw.slice(commaIdx + 1).replace(/\D+/g, '').slice(0, 4) : '';
            const hasComma = commaIdx >= 0;
            const num = intDigits === '' && decDigits === '' ? 0 : parseFloat((intDigits || '0') + (decDigits ? '.' + decDigits : ''));
            if (typeof applyFn === 'function') applyFn(Number.isFinite(num) ? num : 0);
            const formattedInt = intDigits === '' ? (hasComma ? '0' : '') : intDigits.replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            el.value = formattedInt + (hasComma ? ',' + decDigits : '');
        };

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
        }

        window.__tandhaDeferredInstallPrompt = null;
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            window.__tandhaDeferredInstallPrompt = e;
        });

        window.syncTandhaCsWebApkMeta = function (enableCs = true) {
            const manifestEl = document.getElementById('tandha-pwa-manifest');
            if (manifestEl) {
                manifestEl.setAttribute('href', enableCs ? '/manifest-cs.json?v=1' : '/manifest.json?v=5');
            }
            const titleEl = document.getElementById('tandha-apple-app-title');
            if (titleEl) {
                titleEl.setAttribute('content', enableCs ? 'TANDHA CS' : 'Tandha Kasir');
            }
        };

        window.triggerTandhaInstallCsWebApk = async function () {
            window.syncTandhaCsWebApkMeta(true);
            if (window.location && window.location.pathname === '/dashboard' && window.history && typeof window.history.replaceState === 'function') {
                const sp = new URLSearchParams(window.location.search);
                if (sp.get('tab') !== 'cs_inbox' || sp.get('app') !== 'cs') {
                    sp.set('tab', 'cs_inbox');
                    sp.set('app', 'cs');
                    sp.delete('webapk');
                    window.history.replaceState({}, document.title, window.location.pathname + '?' + sp.toString());
                }
            }

            const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
            if (isStandalone) {
                await Swal.fire({
                    icon: 'success',
                    title: 'WebAPK TANDHA CS Sudah Aktif',
                    html: '<p class="text-sm text-slate-600 leading-relaxed">Anda sedang membuka <b>TANDHA CS</b> langsung dari layar utama perangkat (mode WebAPK). Pastikan tombol <b>Aktifkan Notifikasi</b> di halaman inbox sudah aktif agar pesan pelanggan langsung muncul.</p>',
                    confirmButtonText: 'Mengerti',
                    confirmButtonColor: '#0D7A5F',
                });
                return;
            }

            if (window.__tandhaDeferredInstallPrompt) {
                const res = await Swal.fire({
                    icon: 'info',
                    title: 'Pasang TANDHA CS (WebAPK)',
                    html: '<p class="text-sm text-slate-600 leading-relaxed">Pasang aplikasi <b>TANDHA CS</b> langsung ke layar utama perangkat Anda tanpa perlu file <code>.apk</code> agar inbox live chat lebih cepat diakses.</p>',
                    showCancelButton: true,
                    confirmButtonText: 'Pasang Sekarang',
                    cancelButtonText: 'Lihat Panduan iPhone',
                    confirmButtonColor: '#0D7A5F',
                });
                if (res.isConfirmed && window.__tandhaDeferredInstallPrompt) {
                    const promptEvt = window.__tandhaDeferredInstallPrompt;
                    window.__tandhaDeferredInstallPrompt = null;
                    await promptEvt.prompt().catch(() => {});
                    return;
                }
            }

            await Swal.fire({
                icon: 'info',
                title: 'Panduan Pasang WebAPK TANDHA CS',
                html: `<div style="text-align:left;font-size:13px;line-height:1.65">
                    Pasang <b>TANDHA CS</b> ke layar utama iPhone atau HP Anda tanpa perlu file <code>.apk</code>:<br><br>
                    <b>1. iPhone / iPad (Safari):</b><br>
                    &bull; Pastikan membuka halaman ini di <b>Safari</b> (bukan browser dalam WhatsApp/Instagram).<br>
                    &bull; Ketuk ikon <b>Bagikan</b> (kotak dengan panah ke atas &#8593;) di bilah bawah Safari.<br>
                    &bull; Pilih <b>Tambahkan ke Layar Utama (Add to Home Screen)</b> &rarr; ketuk <b>Tambah</b> (nama otomatis <b>TANDHA CS</b>).<br>
                    &bull; Buka dari ikon Home Screen lalu ketuk <b>Aktifkan Notifikasi</b> <i>(notifikasi WebAPK didukung di iOS 16.4+)</i>.<br><br>
                    <b>2. Android (Chrome) / Desktop (Chrome/Edge):</b><br>
                    &bull; Ketuk menu browser (<b>&#8942;</b>) &rarr; pilih <b>Tambahkan ke Layar Utama / Install App</b>.
                </div>`,
                confirmButtonText: 'Mengerti',
                confirmButtonColor: '#0D7A5F',
            });
        };

        window.triggerTandhaInstallApk = async function (mode = 'webapk') {
            if (!window.__tandhaCanInstallApk) {
                await Swal.fire({
                    icon: 'info',
                    title: 'Paket Langganan Belum Aktif',
                    text: 'Aktifkan paket langganan terlebih dahulu di menu Langganan & Tagihan untuk memasang aplikasi kasir pada perangkat outlet Anda.',
                    confirmButtonText: 'Mengerti',
                    confirmButtonColor: '#0D7A5F',
                });
                return;
            }

            if (mode === 'apk') {
                if (window.__tandhaHasPhysicalApk) {
                    window.location.href = '/download/kasir-apk';
                    return;
                }
                const apkMissingRes = await Swal.fire({
                    icon: 'info',
                    title: 'File .APK Android Belum Tersedia',
                    html: '<p class="text-sm text-slate-600 leading-relaxed">File biner Android (<code>public/downloads/tandha-kasir.apk</code>) belum diunggah ke server. Anda tetap bisa melihat panduan pemasangan <b>WebAPK / PWA</b> di perangkat kasir.</p>',
                    showCancelButton: true,
                    confirmButtonText: 'Lihat Panduan WebAPK',
                    cancelButtonText: 'Tutup',
                    confirmButtonColor: '#0D7A5F',
                });
                if (apkMissingRes.isConfirmed) {
                    return window.triggerTandhaInstallApk('webapk');
                }
                return;
            }

            await Swal.fire({
                icon: 'info',
                title: 'Panduan Pasang Aplikasi Kasir (WebAPK)',
                html: `<div style="text-align:left;font-size:13px;line-height:1.65">
                    Pasang pintasan <b>Tandha Kasir</b> ke layar utama perangkat agar kasir dapat membuka layar transaksi secara langsung:<br><br>
                    1. <b>Android (Chrome):</b> Ketuk menu titik tiga (<b>&#8942;</b>) di kanan atas &rarr; pilih <b>Tambahkan ke Layar Utama / Install App</b>.<br>
                    2. <b>iPhone / iPad (Safari):</b> Ketuk ikon <b>Bagikan</b> &rarr; pilih <b>Add to Home Screen</b>.<br>
                    3. <b>Komputer (Chrome/Edge):</b> Klik ikon <b>Pasang (+)</b> di bilah alamat browser.<br><br>
                    <span style="color:#0D7A5F;font-size:12px;font-weight:600">Catatan Akses:</span> <span style="color:#475569;font-size:12px">Aplikasi kasir terpasang dikhususkan untuk login akun Kasir cabang.</span>
                </div>`,
                confirmButtonText: 'Mengerti',
                confirmButtonColor: '#0D7A5F',
            });
        };

        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) {
                window.lucide.createIcons();
            }
        });
    </script>
    @if(!request()->is('pos*') && !\Illuminate\Support\Facades\View::hasSection('hideChatbot'))
        @include('partials.tandha-chatbot')
    @endif
    @stack('scripts')
</body>
</html>