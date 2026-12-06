@extends('layouts.app')

@section('title', 'Dashboard Pemilik & Admin — TANDHA by SEKA GROUP')

@section('content')
<style>
    .custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(100, 116, 139, 0.28); border-radius: 9999px; }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(100, 116, 139, 0.5); }
    aside .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.25); }
    aside .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(148, 163, 184, 0.45); }
</style>
<div class="h-[100dvh] overflow-hidden flex bg-slate-50 text-slate-900 relative" x-data="dashboardApp()" x-init="initDashboard()">

    <!-- Global Slim Progress Bar -->
    <div x-show="isFetching > 0 || isSaving" x-cloak class="fixed top-0 left-0 right-0 z-[95] h-0.5 bg-emerald-950/10 overflow-hidden pointer-events-none">
        <div class="h-full bg-[#0D7A5F] tandha-progress-bar"></div>
    </div>

    <!-- Branded Initial Boot Loader -->
    <div x-show="isBooting" x-transition.opacity.duration.200ms class="fixed inset-0 z-[90] bg-slate-50/95 backdrop-blur-xs flex flex-col items-center justify-center gap-3">
        <div class="w-12 h-12 rounded-xl bg-[#0D2620] border border-emerald-500/30 flex items-center justify-center p-2.5 shadow-sm">
            <img src="/assets/Logo%20Tandha.svg" alt="TANDHA" class="w-full h-full object-contain animate-pulse">
        </div>
        <div class="flex items-center gap-2 text-xs font-semibold text-[#0D2620]">
            <svg class="w-4 h-4 animate-spin text-[#0D7A5F]" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"/></svg>
            <span>Memuat Panel Manajemen TANDHA...</span>
        </div>
    </div>

    <!-- Mobile Sidebar Backdrop -->
    <div x-show="mobileMenuOpen" x-transition.opacity.duration.150ms @click="mobileMenuOpen = false"
        class="fixed inset-0 bg-[#0D2620]/60 backdrop-blur-[1px] z-40 lg:hidden" x-cloak></div>

    <!-- Sidebar Navigation (Slide-over Drawer on Mobile/Tablet + Persistent Sidebar on Desktop) -->
    <aside :class="mobileMenuOpen ? 'translate-x-0 shadow-2xl' : '-translate-x-full lg:translate-x-0'"
        class="fixed inset-y-0 left-0 z-50 w-64 max-w-[85vw] h-[100dvh] bg-[#0F1F1B] text-slate-300 flex flex-col shrink-0 border-r border-slate-800 transform transition-transform duration-200 ease-out lg:static lg:z-20">
        <!-- Brand (Sticky Top with safe-area padding for notched WebAPK) -->
        <div class="px-4 pb-4 pt-[max(1rem,env(safe-area-inset-top))] sm:p-5 border-b border-slate-800/90 shrink-0 flex items-center justify-between gap-2">
            <a href="/" class="flex items-center gap-3 min-w-0 flex-1">
                <div class="w-8 h-8 rounded-lg bg-[#143B32] border border-emerald-500/25 flex items-center justify-center p-1.5 shrink-0">
                    <img src="/assets/Logo%20Tandha.svg" alt="TANDHA" class="w-full h-full object-contain">
                </div>
                <div class="min-w-0 leading-none">
                    <span class="text-[11px] font-extrabold text-white tracking-[0.08em] uppercase block">TANDHA</span>
                    <span class="text-[9px] font-bold text-emerald-400 tracking-[0.08em] block mt-0.5">by SEKA GROUP</span>
                    <h1 class="text-xs font-semibold text-slate-300 mt-1 truncate" x-text="user.role === 'superadmin' ? 'Platform Monitoring Pusat' : (user.role === 'customer_service' ? 'Layanan Customer Service' : (business.name || 'Manajemen Bisnis'))"></h1>
                </div>
            </a>
            <button type="button" @click="mobileMenuOpen = false" aria-label="Tutup menu"
                class="lg:hidden w-7 h-7 rounded-md bg-white/5 hover:bg-white/10 text-slate-300 flex items-center justify-center shrink-0 transition">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </button>
        </div>

        <!-- Custom Designed Outlet Switcher Dropdown (Unlocked workspaces only) -->
        <div x-show="user.role !== 'superadmin' && user.role !== 'customer_service' && hasUnlockedWorkspace" class="p-4 border-b border-slate-800/90 shrink-0 relative" @click.outside="if (openDropdown === 'outlet') openDropdown = null">
            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Outlet Aktif</label>
            <button type="button" @click="toggleDropdown('outlet')"
                class="w-full px-3 py-2 bg-[#162B25] border border-slate-700 hover:border-emerald-500/60 rounded-md text-xs font-medium text-white flex items-center justify-between gap-2 transition">
                <span class="truncate" x-text="selectedOutletLabel"></span>
                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="openDropdown === 'outlet' ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <div x-show="openDropdown === 'outlet'" x-transition class="absolute left-4 right-4 mt-1.5 bg-[#162B25] border border-slate-700 rounded-md shadow-xl z-40 py-1 max-h-52 overflow-y-auto custom-scrollbar">
                <button type="button" @click="selectedOutletId = ''; openDropdown = null; onOutletChange()"
                    class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-white/5 transition"
                    :class="!selectedOutletId ? 'text-emerald-400 font-semibold bg-white/5' : 'text-slate-300'">
                    <span>Semua Outlet</span>
                    <span x-show="!selectedOutletId" class="text-emerald-400">✓</span>
                </button>
                <template x-for="out in outlets" :key="out.id">
                    <button type="button" @click="selectedOutletId = out.id; openDropdown = null; onOutletChange()"
                        class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-white/5 transition"
                        :class="String(selectedOutletId) === String(out.id) ? 'text-emerald-400 font-semibold bg-white/5' : 'text-slate-300'">
                        <span class="truncate" x-text="out.name"></span>
                        <span x-show="String(selectedOutletId) === String(out.id)" class="text-emerald-400">✓</span>
                    </button>
                </template>
            </div>
        </div>

        <!-- Scrollable Menu Items -->
        <nav class="flex-1 min-h-0 overflow-y-auto custom-scrollbar p-3 space-y-1 text-xs font-medium">
            <template x-if="user.role !== 'superadmin' && user.role !== 'customer_service'">
                <div class="space-y-1">
                    <!-- Operasional & Laporan (Terbuka setelah berlangganan aktif) -->
                    <div x-show="hasUnlockedWorkspace" class="space-y-1">
                        <div class="px-3 pt-1 pb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Operasional &amp; Laporan</div>
                        <button x-show="user.role === 'owner' || hasFeature('admin_view_dashboard')" @click="setTab('overview')" :class="tab === 'overview' ? 'bg-[#1B332C] text-white font-semibold border-l-2 border-emerald-400' : 'text-slate-300 hover:bg-white/5 hover:text-white'" class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded transition">
                            <i data-lucide="layout-dashboard" class="w-4 h-4 shrink-0"></i> <span class="truncate">Ringkasan Bisnis</span>
                        </button>
                        <button x-show="user.role === 'owner' || hasFeature('admin_manage_products') || hasFeature('admin_manage_categories') || canManageIngredients" @click="setTab('products')" :class="tab === 'products' ? 'bg-[#1B332C] text-white font-semibold border-l-2 border-emerald-400' : 'text-slate-300 hover:bg-white/5 hover:text-white'" class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded transition">
                            <i data-lucide="package" class="w-4 h-4 shrink-0"></i> <span class="truncate" x-text="businessFocusMode === 'service' ? 'Jasa &amp; Kategori' : (businessFocusMode === 'product' ? 'Produk &amp; Kategori' : 'Produk, Jasa &amp; Kategori')">Produk &amp; Kategori</span>
                        </button>
                        <button x-show="businessFocusMode !== 'service' && (user.role === 'owner' || hasFeature('admin_manage_inventory'))" @click="setTab('inventory')" :class="tab === 'inventory' ? 'bg-[#1B332C] text-white font-semibold border-l-2 border-emerald-400' : 'text-slate-300 hover:bg-white/5 hover:text-white'" class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded transition">
                            <i data-lucide="boxes" class="w-4 h-4 shrink-0"></i> <span class="truncate">Inventori &amp; Stok</span>
                        </button>
                        <button x-show="user.role === 'owner' || hasFeature('admin_view_sales_report') || hasFeature('admin_view_shift_history')" @click="setTab('reports')" :class="tab === 'reports' ? 'bg-[#1B332C] text-white font-semibold border-l-2 border-emerald-400' : 'text-slate-300 hover:bg-white/5 hover:text-white'" class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded transition">
                            <i data-lucide="bar-chart-3" class="w-4 h-4 shrink-0"></i> <span class="truncate" x-text="user.role === 'owner' ? 'Laporan &amp; Laba' : 'Laporan Penjualan'"></span>
                        </button>
                        <button x-show="isOptInFeatureActive('feature_expenses_cashflow') && (user.role === 'owner' || user.role === 'admin')" @click="setTab('expenses')" :class="tab === 'expenses' ? 'bg-[#1B332C] text-white font-semibold border-l-2 border-emerald-400' : 'text-slate-300 hover:bg-white/5 hover:text-white'" class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded transition" x-cloak>
                            <i data-lucide="wallet" class="w-4 h-4 shrink-0"></i> <span class="truncate">Kas &amp; Pengeluaran</span>
                        </button>
                        <button x-show="businessFocusMode !== 'service' && isOptInFeatureActive('feature_supplier_purchases') && (user.role === 'owner' || user.role === 'admin')" @click="setTab('purchases')" :class="tab === 'purchases' ? 'bg-[#1B332C] text-white font-semibold border-l-2 border-emerald-400' : 'text-slate-300 hover:bg-white/5 hover:text-white'" class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded transition" x-cloak>
                            <i data-lucide="truck" class="w-4 h-4 shrink-0"></i> <span class="truncate">Supplier &amp; Kulakan</span>
                        </button>
                    </div>

                    <!-- Pengaturan Bisnis (Terbuka setelah berlangganan aktif) -->
                    <template x-if="user.role === 'owner' && hasUnlockedWorkspace">
                        <div class="space-y-1 pt-2 mt-2 border-t border-slate-800/90">
                            <div class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Pengaturan Bisnis</div>
                            <button @click="setTab('staff')" :class="tab === 'staff' ? 'bg-[#1B332C] text-white font-semibold border-l-2 border-emerald-400' : 'text-slate-300 hover:bg-white/5 hover:text-white'" class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded transition">
                                <span class="flex items-center gap-2.5 truncate"><i data-lucide="users" class="w-4 h-4 shrink-0"></i> Tim &amp; Staf</span>
                                <span x-show="staffLimits.max_users" class="text-[10px] font-tabular px-1.5 py-0.5 rounded bg-white/10 text-emerald-300" x-text="staffLimits.used_users + '/' + staffLimits.max_users"></span>
                            </button>
                            <button @click="setTab('outlets')" :class="tab === 'outlets' ? 'bg-[#1B332C] text-white font-semibold border-l-2 border-emerald-400' : 'text-slate-300 hover:bg-white/5 hover:text-white'" class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded transition">
                                <i data-lucide="store" class="w-4 h-4 shrink-0"></i> <span class="truncate">Outlet &amp; Profil</span>
                            </button>
                            <button @click="setTab('settings')" :class="tab === 'settings' ? 'bg-[#1B332C] text-white font-semibold border-l-2 border-emerald-400' : 'text-slate-300 hover:bg-white/5 hover:text-white'" class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded transition">
                                <i data-lucide="sliders-horizontal" class="w-4 h-4 shrink-0"></i> <span class="truncate">Pengaturan Fitur</span>
                            </button>
                        </div>
                    </template>

                    <!-- Paket & Dukungan (Selalu tersedia untuk akun pemilik sebelum & sesudah berlangganan) -->
                    <template x-if="user.role === 'owner'">
                        <div class="space-y-1" :class="hasUnlockedWorkspace ? 'pt-2 mt-2 border-t border-slate-800/90' : 'pt-1'">
                            <div class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Paket &amp; Dukungan</div>
                            <button @click="setTab('billing')" :class="tab === 'billing' ? 'bg-[#1B332C] text-white font-semibold border-l-2 border-emerald-400' : 'text-slate-300 hover:bg-white/5 hover:text-white'" class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded transition">
                                <span class="flex items-center gap-2.5 truncate"><i data-lucide="credit-card" class="w-4 h-4 shrink-0"></i> Langganan &amp; Tagihan</span>
                                <span x-show="business.subscription_summary && ['expired', 'none'].includes(business.subscription_summary.lifecycle_status)" class="w-2 h-2 rounded-full bg-rose-400 shrink-0"></span>
                            </button>
                            <button @click="setTab('consultation')" :class="tab === 'consultation' ? 'bg-[#1B332C] text-white font-semibold border-l-2 border-emerald-400' : 'text-slate-300 hover:bg-white/5 hover:text-white'" class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded transition">
                                <i data-lucide="message-square-plus" class="w-4 h-4 shrink-0"></i> <span class="truncate">Konsultasi Fitur</span>
                            </button>
                            <div x-show="!hasUnlockedWorkspace" class="mx-1 mt-3 p-3 rounded-md bg-[#143B32]/80 border border-emerald-500/20 text-[11px] leading-relaxed text-slate-300">
                                Modul kasir, produk, stok, laporan, staf, dan outlet otomatis terbuka setelah paket langganan diaktifkan.
                            </div>
                        </div>
                    </template>
                </div>
            </template>

            <template x-if="user.role === 'superadmin'">
                <div class="space-y-1">
                    <div class="px-3 pt-1 pb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Menu Platform</div>
                    <button @click="setAdminSubTab('clients')" :class="tab === 'admin_platform' && adminSubTab === 'clients' ? 'bg-[#1B332C] text-white font-semibold' : 'text-slate-300 hover:bg-white/5 hover:text-white'" class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-md transition">
                        <span class="flex items-center gap-2.5 truncate"><i data-lucide="building-2" class="w-4 h-4 shrink-0 text-emerald-400"></i> Semua Klien</span>
                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-white/10 text-slate-200 font-tabular" x-text="adminBusinesses.length"></span>
                    </button>
                    <button @click="setAdminSubTab('billing')" :class="tab === 'admin_platform' && adminSubTab === 'billing' ? 'bg-[#1B332C] text-white font-semibold' : 'text-slate-300 hover:bg-white/5 hover:text-white'" class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-md transition">
                        <span class="flex items-center gap-2.5 truncate"><i data-lucide="message-square-plus" class="w-4 h-4 shrink-0 text-emerald-400"></i> Konsultasi Fitur</span>
                        <span x-show="adminConsultations.length > 0" class="text-[10px] px-1.5 py-0.5 rounded bg-white/10 text-slate-200 font-tabular" x-text="adminConsultations.length"></span>
                    </button>
                    <button @click="setAdminSubTab('logs')" :class="tab === 'admin_platform' && adminSubTab === 'logs' ? 'bg-[#1B332C] text-white font-semibold' : 'text-slate-300 hover:bg-white/5 hover:text-white'" class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-md transition">
                        <span class="flex items-center gap-2.5 truncate"><i data-lucide="bug" class="w-4 h-4 shrink-0 text-emerald-400"></i> Error &amp; Aktivitas</span>
                        <span x-show="(adminMetrics.error_log_count || 0) > 0" class="text-[10px] px-1.5 py-0.5 rounded font-tabular bg-rose-500/20 text-rose-300" x-text="adminMetrics.error_log_count"></span>
                    </button>
                    <button @click="setTab('cs_inbox')" :class="tab === 'cs_inbox' ? 'bg-[#1B332C] text-white font-semibold border-l-2 border-emerald-400' : 'text-slate-300 hover:bg-white/5 hover:text-white'" class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-md transition">
                        <span class="flex items-center gap-2.5 truncate"><i data-lucide="headphones" class="w-4 h-4 shrink-0 text-emerald-400"></i> Live Chat CS</span>
                        <span x-show="(csCounts.waiting || 0) > 0" class="text-[10px] px-1.5 py-0.5 rounded font-tabular bg-amber-400/20 text-amber-300" x-text="csCounts.waiting"></span>
                    </button>

                    <!-- Quick Jump Klien di Sidebar (Scrollable saat klien banyak) -->
                    <div x-show="adminBusinesses.length > 0" class="pt-4 mt-3 border-t border-slate-800 space-y-1">
                        <div class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Akses Cepat Klien</div>
                        <template x-for="sbBiz in adminBusinesses" :key="'sb-' + sbBiz.id">
                            <button type="button" @click="openClientDetail(sbBiz.id)"
                                class="w-full px-3 py-1.5 rounded text-left hover:bg-white/5 transition flex items-center justify-between gap-2 group">
                                <span class="truncate text-[11px] text-slate-300 group-hover:text-white" x-text="sbBiz.name"></span>
                                <span class="w-1.5 h-1.5 rounded-full shrink-0"
                                    :class="!sbBiz.is_active ? 'bg-rose-400' : (sbBiz.subscription_summary && sbBiz.subscription_summary.is_active ? 'bg-emerald-400' : 'bg-amber-400')"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </template>

            <!-- Dedicated Customer Service Sidebar Menu -->
            <template x-if="user.role === 'customer_service'">
                <div class="space-y-1">
                    <div class="px-3 pt-1 pb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Meja Bantuan Live</div>
                    <button @click="setCsFilter('open')" :class="tab === 'cs_inbox' && csFilter === 'open' ? 'bg-[#1B332C] text-white font-semibold border-l-2 border-emerald-400' : 'text-slate-300 hover:bg-white/5 hover:text-white'" class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-md transition">
                        <span class="flex items-center gap-2.5 truncate"><i data-lucide="inbox" class="w-4 h-4 shrink-0 text-emerald-400"></i> Chat Aktif &amp; Antrean</span>
                        <span x-show="(csCounts.open || 0) > 0" class="text-[10px] px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300 font-tabular" x-text="csCounts.open"></span>
                    </button>
                    <button @click="setCsFilter('waiting_cs')" :class="tab === 'cs_inbox' && csFilter === 'waiting_cs' ? 'bg-[#1B332C] text-white font-semibold border-l-2 border-amber-400' : 'text-slate-300 hover:bg-white/5 hover:text-white'" class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-md transition">
                        <span class="flex items-center gap-2.5 truncate"><i data-lucide="clock" class="w-4 h-4 shrink-0 text-amber-400"></i> Menunggu Balasan</span>
                        <span x-show="(csCounts.waiting || 0) > 0" class="text-[10px] px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-300 font-tabular" x-text="csCounts.waiting"></span>
                    </button>
                    <button @click="setCsFilter('resolved')" :class="tab === 'cs_inbox' && csFilter === 'resolved' ? 'bg-[#1B332C] text-white font-semibold border-l-2 border-emerald-400' : 'text-slate-300 hover:bg-white/5 hover:text-white'" class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-md transition">
                        <span class="flex items-center gap-2.5 truncate"><i data-lucide="check-circle-2" class="w-4 h-4 shrink-0 text-slate-400"></i> Riwayat Selesai</span>
                        <span x-show="(csCounts.resolved || 0) > 0" class="text-[10px] px-1.5 py-0.5 rounded bg-white/10 text-slate-200 font-tabular" x-text="csCounts.resolved"></span>
                    </button>
                </div>
            </template>
        </nav>

        <!-- Sidebar Bottom (Sticky Bottom) -->
        <div class="p-4 pb-[max(1rem,env(safe-area-inset-bottom))] border-t border-[rgba(51,65,85,0.75)] space-y-2.5 shrink-0">
            <!-- Quick Kasir Installers on Mobile (Offloaded from top header so page titles never truncate) -->
            <div x-show="user.role === 'owner' && hasUnlockedWorkspace" class="sm:hidden grid grid-cols-2 gap-1.5">
                <button type="button" @click="mobileMenuOpen = false; installKasirApk('webapk')"
                    class="flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-md bg-[#143B32]/85 hover:bg-[#1B4D41] border border-emerald-500/25 text-[11px] font-semibold text-white transition">
                    <i data-lucide="smartphone" class="w-3.5 h-3.5 text-[#34D399] shrink-0"></i>
                    <span>WebAPK</span>
                </button>
                <button type="button" @click="mobileMenuOpen = false; installKasirApk('apk')"
                    class="flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-md bg-[#0D7A5F] hover:bg-[#095C47] text-[11px] font-semibold text-white transition">
                    <i data-lucide="download" class="w-3.5 h-3.5 shrink-0"></i>
                    <span>.APK Kasir</span>
                </button>
            </div>

            <!-- Bantuan Asisten & Live CS Trigger (Replaces bottom-right floating pill so pagination is never obscured) -->
            <button x-show="user.role !== 'customer_service'" type="button"
                @click="mobileMenuOpen = false; window.dispatchEvent(new CustomEvent('tandha-open-chatbot'))"
                class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-md bg-[#143B32]/85 hover:bg-[#1B4D41] border border-emerald-500/25 text-xs font-semibold text-white transition">
                <span class="flex items-center gap-2 truncate">
                    <i data-lucide="message-circle" class="w-4 h-4 text-[#34D399] shrink-0"></i>
                    <span>TANYA TANDHA</span>
                </span>
                <span class="text-[10px] font-bold text-[#34D399] shrink-0">FAQ &amp; CS</span>
            </button>

            <!-- Subscription Status Widget (Owner Exclusive) -->
            <template x-if="user.role === 'owner' && business.subscription_summary">
                <button type="button" @click="setTab('billing')" class="w-full text-left block p-3 rounded-md bg-[#143B32] border border-[rgba(52,211,153,0.28)] hover:border-[#34D399] transition">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#34D399]" x-text="business.subscription_summary.plan_name"></span>
                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded"
                            :class="business.subscription_summary.lifecycle_status === 'expired' ? 'bg-rose-500/20 text-rose-300' : (business.subscription_summary.lifecycle_status === 'none' ? 'bg-white/10 text-slate-300' : (business.subscription_summary.is_expiring_soon ? 'bg-amber-400/20 text-amber-300' : 'bg-[#0D7A5F]/40 text-[#34D399]'))"
                            x-text="business.subscription_summary.lifecycle_status === 'expired' ? 'Kedaluwarsa' : (business.subscription_summary.is_expiring_soon ? 'Segera Habis' : (business.subscription_summary.lifecycle_status === 'none' ? 'Belum Aktif' : 'Aktif'))"></span>
                    </div>
                    <div class="text-[11px] text-[#E2E8F0] mt-1 font-tabular" x-text="business.subscription_summary.expires_at ? ('s.d. ' + (business.subscription_summary.expires_at_formatted || '-')) : (business.subscription_summary.expires_at_formatted || 'Belum ada paket aktif')"></div>
                    <div class="text-[10px] text-[#CBD5E1] mt-0.5 flex items-center justify-between">
                        <span x-text="business.subscription_summary.countdown_label"></span>
                        <span class="text-[#34D399] font-semibold" x-text="business.subscription_summary.lifecycle_status === 'none' ? 'Pilih Paket →' : 'Kelola →'"></span>
                    </div>
                </button>
            </template>

            <div class="flex items-center justify-between gap-2 pt-1">
                <div class="leading-tight min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs font-bold text-[#FFFFFF] truncate max-w-[110px]" x-text="user.name"></span>
                        <span class="text-[8px] font-bold uppercase px-1 py-0.5 bg-[#34D399] text-[#0D2620] rounded shrink-0">Login</span>
                    </div>
                    <span class="text-[10px] text-[#CBD5E1] uppercase font-semibold" x-text="user.role"></span>
                </div>
                <button type="button" @click="logout()" class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-md bg-[#184439] border-0 hover:bg-rose-500/20 text-[#CBD5E1] hover:text-rose-200 text-[11px] font-semibold shrink-0 transition" title="Logout / Keluar Akun">
                    <i data-lucide="log-out" class="w-3.5 h-3.5 shrink-0"></i>
                    <span>Keluar</span>
                </button>
            </div>
        </div>
    </aside>

    <!-- Main Content Area (Fixed Viewport Shell on Desktop, Responsive Drawer Shell on Mobile) -->
    <main class="flex-1 flex flex-col min-w-0 h-[100dvh] overflow-hidden">

        <!-- Header Bar -->
        <header class="shrink-0 bg-[#FFFFFF] border-b border-[rgba(15,23,42,0.12)] px-4 sm:px-6 lg:px-8 pb-3 pt-[max(0.75rem,env(safe-area-inset-top))] sm:py-4 flex items-center justify-between gap-2 z-10">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <button type="button" @click="mobileMenuOpen = !mobileMenuOpen" aria-label="Buka menu navigasi"
                    class="lg:hidden w-9 h-9 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[#0D2620] flex items-center justify-center shrink-0 transition">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <div class="min-w-0">
                    <div class="text-[10px] sm:text-[11px] font-semibold text-[#0D7A5F] uppercase tracking-wider truncate" x-text="user.role === 'superadmin' ? 'Platform Super Admin' : (user.role === 'customer_service' ? 'Customer Service TANDHA' : 'Panel Manajemen')"></div>
                    <h2 class="text-sm sm:text-lg font-bold text-[#0D2620] truncate" x-text="activeHeaderTitle"></h2>
                </div>
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                <button x-show="user.role === 'owner' && hasUnlockedWorkspace" type="button" @click="openPosPreviewModal()"
                    class="hidden md:inline-flex items-center justify-center gap-1.5 h-8 px-3 bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300 text-slate-700 rounded-md text-xs font-medium transition"
                    title="Tinjau tampilan menu, pajak, dan struk cabang langsung di halaman ini">
                    <i data-lucide="eye" class="w-3.5 h-3.5 text-slate-500 shrink-0"></i> Preview Kasir
                </button>
                <div x-show="user.role === 'owner' && hasUnlockedWorkspace" class="hidden sm:inline-flex items-center gap-1.5">
                    <button type="button" @click="installKasirApk('webapk')"
                        class="inline-flex items-center justify-center gap-1.5 h-8 px-2.5 bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300 text-slate-700 rounded-md text-xs font-semibold transition"
                        title="Lihat panduan pemasangan WebAPK / PWA di perangkat kasir">
                        <i data-lucide="smartphone" class="w-3.5 h-3.5 shrink-0 text-[#0D7A5F]"></i>
                        <span>Cara WebAPK</span>
                    </button>
                    <button type="button" @click="installKasirApk('apk')"
                        class="inline-flex items-center justify-center gap-1.5 h-8 px-2.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-xs font-semibold transition"
                        title="Unduh file installer Android (.apk)">
                        <i data-lucide="download" class="w-3.5 h-3.5 shrink-0"></i>
                        <span>Download .APK</span>
                    </button>
                </div>
                <button type="button" x-show="user.role === 'owner' && business.subscription_summary" @click="setTab('billing')"
                    class="hidden md:inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-md text-xs font-semibold border transition"
                    :class="business.subscription_summary && business.subscription_summary.lifecycle_status === 'expired'
                        ? 'bg-rose-50 border-rose-300 text-rose-700'
                        : (business.subscription_summary && business.subscription_summary.lifecycle_status === 'none'
                            ? 'bg-slate-100 border-slate-300 text-slate-700 hover:border-slate-400'
                            : (business.subscription_summary && business.subscription_summary.is_expiring_soon
                                ? 'bg-amber-50 border-amber-300 text-amber-800'
                                : 'bg-[#E6F4EF] border-[#0D7A5F]/25 text-[#0D7A5F] hover:border-[#0D7A5F]'))"
                    title="Kelola paket &amp; masa aktif langganan">
                    <i data-lucide="calendar-clock" class="w-3.5 h-3.5 shrink-0"></i>
                    <span x-text="business.subscription_summary ? (business.subscription_summary.plan_name + ' • ' + business.subscription_summary.countdown_label) : ''"></span>
                </button>
                <button @click="refreshData()" :disabled="isRefreshing" class="inline-flex items-center justify-center gap-1.5 w-8 h-8 px-0 sm:w-auto sm:px-3 bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300 text-slate-700 rounded-md text-xs font-medium transition disabled:opacity-60" title="Muat Ulang Data">
                    <svg class="w-3.5 h-3.5 text-slate-500 transition-transform shrink-0" :class="isRefreshing ? 'animate-spin' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
                    <span class="hidden sm:inline" x-text="isRefreshing ? 'Memuat...' : 'Muat Ulang'"></span>
                </button>
                <button type="button" @click="logout()" class="lg:hidden inline-flex items-center justify-center w-8 h-8 px-0 bg-white border border-slate-200 hover:bg-rose-50 hover:border-rose-300 text-slate-600 hover:text-rose-600 rounded-md text-xs font-semibold transition shrink-0" title="Keluar Akun" aria-label="Keluar Akun">
                    <i data-lucide="log-out" class="w-3.5 h-3.5 shrink-0"></i>
                </button>
            </div>
        </header>

        <div class="flex-1 min-h-0 flex flex-col p-3.5 sm:p-6 gap-3 sm:gap-4 overflow-hidden">

            <!-- Store Owner / Admin Area (Fixed viewport shell so tables scroll inside cards only) -->
            <div x-show="tab !== 'admin_platform' && tab !== 'cs_inbox'" class="flex-1 min-h-0 flex flex-col gap-4 overflow-hidden" x-cloak>

            <!-- Client Subscription Expiry / Activation Notice (Refined Architectural Alert Card) -->
            <template x-if="user.role === 'owner' && business.subscription_summary && ['expiring_soon', 'expired', 'none'].includes(business.subscription_summary.lifecycle_status) && tab !== 'billing'">
                <div class="shrink-0 relative overflow-hidden bg-white rounded-xl border shadow-xs pl-5 pr-4 py-3.5 flex flex-wrap items-center justify-between gap-4 text-xs"
                    :class="business.subscription_summary.lifecycle_status === 'expiring_soon' ? 'border-amber-200/90' : (business.subscription_summary.lifecycle_status === 'none' ? 'border-[#0D7A5F]/25' : 'border-rose-200/90')">
                    <div class="absolute inset-y-0 left-0 w-1"
                        :class="business.subscription_summary.lifecycle_status === 'expiring_soon' ? 'bg-amber-500' : (business.subscription_summary.lifecycle_status === 'none' ? 'bg-[#0D7A5F]' : 'bg-rose-500')"></div>
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-lg border flex items-center justify-center shrink-0"
                            :class="business.subscription_summary.lifecycle_status === 'expiring_soon' ? 'bg-amber-50 border-amber-200 text-amber-700' : (business.subscription_summary.lifecycle_status === 'none' ? 'bg-[#E6F4EF] border-[#0D7A5F]/20 text-[#0D7A5F]' : 'bg-rose-50 border-rose-200 text-rose-700')">
                            <i data-lucide="calendar-clock" class="w-4 h-4"></i>
                        </div>
                        <div class="min-w-0 space-y-0.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-[#0D2620]"
                                    x-text="business.subscription_summary.lifecycle_status === 'none'
                                        ? 'Paket Langganan Belum Aktif'
                                        : (business.subscription_summary.lifecycle_status === 'expired'
                                            ? 'Masa Aktif Langganan Telah Berakhir'
                                            : ('Paket ' + business.subscription_summary.plan_name + ' Segera Berakhir'))"></span>
                                <span x-show="business.subscription_summary.lifecycle_status !== 'none'"
                                    class="px-2 py-0.5 rounded-full text-[10px] font-semibold font-tabular"
                                    :class="business.subscription_summary.lifecycle_status === 'expiring_soon' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-rose-50 text-rose-700 border border-rose-200'"
                                    x-text="business.subscription_summary.countdown_label"></span>
                            </div>
                            <p class="text-[11px] text-slate-600 leading-relaxed"
                                x-text="business.subscription_summary.lifecycle_status === 'none'
                                    ? 'Aktifkan paket TANDHA POS untuk membuka modul kasir cabang, stok, laporan laba, staf, dan pemasangan aplikasi kasir.'
                                    : (business.subscription_summary.lifecycle_status === 'expired'
                                        ? 'Perpanjang paket langganan Anda untuk membuka kembali seluruh modul operasional cabang.'
                                        : ('Berlaku s.d. ' + business.subscription_summary.expires_at_formatted + '. Perpanjang lebih awal agar operasional kasir tetap berjalan lancar.'))"></p>
                        </div>
                    </div>
                    <button type="button" @click="setTab('billing')"
                        class="px-4 py-2 rounded-lg text-xs font-bold transition shrink-0 shadow-xs"
                        :class="business.subscription_summary.lifecycle_status === 'expiring_soon' ? 'bg-amber-600 hover:bg-amber-700 text-white' : 'bg-[#0D7A5F] hover:bg-[#095C47] text-white'"
                        x-text="business.subscription_summary.lifecycle_status === 'none' ? 'Pilih Paket Langganan →' : 'Perpanjang Sekarang →'"></button>
                </div>
            </template>

            <!-- Workspace Locked Notice for Admin whose Business is Unsubscribed/Expired -->
            <div x-show="tab === 'locked'" class="flex-1 min-h-0 flex items-center justify-center p-6" x-cloak>
                <div class="max-w-md w-full bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden relative p-6 pl-7 space-y-3">
                    <div class="absolute inset-y-0 left-0 w-1 bg-amber-500"></div>
                    <div class="w-11 h-11 rounded-xl bg-amber-50 border border-amber-200 text-amber-700 flex items-center justify-center">
                        <i data-lucide="lock" class="w-5 h-5"></i>
                    </div>
                    <h3 class="text-sm font-bold text-[#0D2620]">Akses Modul Operasional Terkunci</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Paket langganan bisnis ini belum aktif atau telah berakhir. Hubungi Pemilik bisnis untuk mengaktifkan kembali langganan pada menu <b>Langganan &amp; Tagihan</b>.
                    </p>
                </div>
            </div>

            <!-- Workspace Locked Notice for Admin with all Admin permissions disabled -->
            <div x-show="tab === 'locked_permissions'" class="flex-1 min-h-0 flex items-center justify-center p-6" x-cloak>
                <div class="max-w-md w-full bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden relative p-6 pl-7 space-y-3">
                    <div class="absolute inset-y-0 left-0 w-1 bg-slate-500"></div>
                    <div class="w-11 h-11 rounded-xl bg-slate-100 border border-slate-200 text-slate-700 flex items-center justify-center">
                        <i data-lucide="shield-off" class="w-5 h-5"></i>
                    </div>
                    <h3 class="text-sm font-bold text-[#0D2620]">Tidak Ada Modul Admin yang Diaktifkan</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Pemilik bisnis saat ini menonaktifkan seluruh modul backoffice untuk peran <b>Admin</b>. Hubungi Pemilik bisnis untuk mengaktifkan hak akses yang Anda butuhkan.
                    </p>
                </div>
            </div>

            <!-- TAB 1: OVERVIEW -->
            <div x-show="tab === 'overview'" class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden custom-scrollbar space-y-5 sm:space-y-6 sm:pr-1" x-cloak>
                <!-- Structured Metric Strip (2x2 Hairline Grid on Mobile, 4x1 on Desktop) -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-px bg-[rgba(15,23,42,0.12)] border border-[rgba(15,23,42,0.12)] rounded-md overflow-hidden">
                    <div class="bg-[#FFFFFF] p-3.5 sm:p-5 min-w-0">
                        <span class="text-[11px] sm:text-xs font-semibold text-[#0D7A5F] block truncate">Penjualan Hari Ini</span>
                        <div class="text-base sm:text-2xl font-bold text-[#0D2620] mt-1 font-tabular truncate" x-text="formatRupiah(dashboardData.today_sales)"></div>
                    </div>
                    <div class="bg-[#FFFFFF] p-3.5 sm:p-5 min-w-0">
                        <span class="text-[11px] sm:text-xs font-semibold text-[#0D7A5F] block truncate">Total Transaksi</span>
                        <div class="text-base sm:text-2xl font-bold text-[#0D2620] mt-1 font-tabular" x-text="dashboardData.today_transactions || 0"></div>
                    </div>
                    <div class="bg-[#FFFFFF] p-3.5 sm:p-5 min-w-0">
                        <span class="text-[11px] sm:text-xs font-semibold text-[#0D7A5F] block truncate">Rata-Rata Keranjang</span>
                        <div class="text-base sm:text-2xl font-bold text-[#0D2620] mt-1 font-tabular truncate" x-text="formatRupiah(dashboardData.today_avg_basket)"></div>
                    </div>
                    <div class="bg-[#FFFFFF] p-3.5 sm:p-5 min-w-0">
                        <span class="text-[11px] sm:text-xs font-semibold text-[#0D7A5F] block truncate" x-text="businessFocusMode === 'service' ? 'Mode Layanan Jasa' : 'Peringatan Stok Menipis'"></span>
                        <div class="text-base sm:text-2xl font-bold mt-1 font-tabular"
                            :class="businessFocusMode === 'service' ? 'text-sky-700' : 'text-rose-700'"
                            x-text="businessFocusMode === 'service' ? 'Non-Stok' : (dashboardData.low_stock_count || 0)"></div>
                        <div x-show="businessFocusMode !== 'service' && (dashboardData.low_ingredient_count || 0) > 0 && isBomModuleActive"
                            class="text-[10px] font-semibold text-amber-700 mt-0.5 truncate"
                            x-text="'Termasuk ' + (dashboardData.low_ingredient_count || 0) + ' bahan baku menipis'"></div>
                    </div>
                </div>

                <!-- Owner Monthly Profit & Loss Quick Card -->
                <div x-show="user && user.role === 'owner' && dashboardData.monthly_profit_loss" x-cloak
                    class="bg-white border border-[rgba(15,23,42,0.12)] rounded-md overflow-hidden">
                    <div class="px-4 sm:px-5 py-3 bg-[#F7FAF9] border-b border-[rgba(15,23,42,0.1)] flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-[#0D2620]">Ringkasan Untung / Rugi Bulan Ini</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase"
                                :class="Number(overviewPl.net_profit || 0) < 0 ? 'bg-rose-600 text-white' : (Number(overviewPl.net_profit || 0) > 0 ? 'bg-[#0D7A5F] text-white' : 'bg-slate-600 text-white')"
                                x-text="Number(overviewPl.net_profit || 0) < 0 ? 'RUGI' : (Number(overviewPl.net_profit || 0) > 0 ? 'UNTUNG' : 'IMPAS')"></span>
                            <span class="text-[11px] text-slate-500 font-tabular" x-text="(overviewPl.start_date || '') + ' s/d ' + (overviewPl.end_date || '')"></span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" @click="openExpenseModalWithPreset('Listrik & PLN', 'utilities')"
                                class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1 bg-white border border-slate-200 hover:border-[#0D7A5F] text-slate-700 rounded text-[11px] font-semibold transition">
                                <svg class="w-3 h-3 text-[#0D7A5F] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                                <span>Catat Listrik / Gaji / Sewa</span>
                            </button>
                            <button type="button" @click="setTab('reports'); reportSubTab = 'summary'; loadReports()"
                                class="inline-flex items-center justify-center gap-1 px-2.5 py-1 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded text-[11px] font-bold transition">
                                <span>Detail Laba Rugi →</span>
                            </button>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-px bg-slate-100 text-xs">
                        <div class="bg-white p-3.5 sm:p-4 min-w-0">
                            <span class="text-[11px] text-slate-500 font-medium block truncate">Omset Bersih Bulan Ini</span>
                            <div class="text-sm sm:text-base font-bold text-[#0D2620] font-tabular mt-0.5 truncate" x-text="formatRupiah(overviewPl.total_revenue || 0)"></div>
                        </div>
                        <div class="bg-white p-3.5 sm:p-4 min-w-0">
                            <span class="text-[11px] text-slate-500 font-medium block truncate">HPP / Modal Terjual</span>
                            <div class="text-sm sm:text-base font-bold text-slate-700 font-tabular mt-0.5 truncate" x-text="formatRupiah(overviewPl.total_cogs || 0)"></div>
                        </div>
                        <div class="bg-white p-3.5 sm:p-4 min-w-0">
                            <span class="text-[11px] text-slate-500 font-medium block truncate">Biaya Operasional &amp; Lainnya</span>
                            <div class="text-sm sm:text-base font-bold text-rose-700 font-tabular mt-0.5 truncate" x-text="formatRupiah(overviewPl.total_operating_cost || 0)"></div>
                        </div>
                        <div class="bg-white p-3.5 sm:p-4 min-w-0">
                            <span class="text-[11px] font-semibold block truncate" :class="Number(overviewPl.net_profit || 0) < 0 ? 'text-rose-700' : 'text-[#0D7A5F]'" x-text="Number(overviewPl.net_profit || 0) < 0 ? 'Rugi Bersih Bulan Ini' : 'Laba Bersih Bulan Ini'"></span>
                            <div class="text-sm sm:text-base font-extrabold font-tabular mt-0.5 truncate" :class="Number(overviewPl.net_profit || 0) < 0 ? 'text-rose-700' : 'text-[#0D2620]'" x-text="formatRupiah(overviewPl.net_profit || 0)"></div>
                        </div>
                    </div>
                </div>

                <!-- Charts & Top Products -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
                    <div class="lg:col-span-2 bg-[#FFFFFF] p-4 sm:p-6 rounded-md border border-[rgba(15,23,42,0.12)] min-w-0">
                        <h3 class="text-sm font-bold text-[#0D2620] mb-4">Tren Penjualan 7 Hari Terakhir</h3>
                        <div class="h-64 w-full overflow-hidden">
                            <canvas id="salesTrendChart"></canvas>
                        </div>
                    </div>

                    <div class="bg-[#FFFFFF] p-4 sm:p-6 rounded-md border border-[rgba(15,23,42,0.12)] flex flex-col justify-between min-w-0">
                        <div>
                            <h3 class="text-sm font-bold text-[#0D2620] mb-4">Produk Terlaris</h3>
                            <div class="divide-y divide-[rgba(15,23,42,0.12)]">
                                <template x-for="(prod, idx) in dashboardData.top_products" :key="idx">
                                    <div class="py-2.5 flex items-center justify-between gap-3 text-xs">
                                        <div class="min-w-0 flex-1">
                                            <div class="font-bold text-[#0D2620] truncate" x-text="(idx + 1) + '. ' + prod.product_name"></div>
                                            <div class="text-[11px] text-[#475569]" x-text="prod.total_qty + ' terjual'"></div>
                                        </div>
                                        <span class="font-bold text-[#0D7A5F] font-tabular shrink-0" x-text="formatRupiah(prod.total_revenue)"></span>
                                    </div>
                                </template>
                                <div x-show="!dashboardData.top_products || dashboardData.top_products.length === 0" class="text-xs text-[#475569] py-6 text-center">
                                    Belum ada penjualan tercatat
                                </div>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-[rgba(15,23,42,0.12)] mt-4">
                            <span class="text-[11px] font-bold uppercase text-[#0D7A5F] block mb-2">Metode Pembayaran</span>
                            <div class="flex flex-wrap gap-2">
                                <template x-for="pay in dashboardData.payment_breakdown" :key="pay.payment_method">
                                    <span class="px-2.5 py-1 bg-[#F7FAF9] border border-[rgba(15,23,42,0.12)] text-[#0D2620] rounded text-xs font-semibold">
                                        <span class="uppercase" x-text="pay.payment_method"></span>: <b x-text="pay.count"></b>
                                    </span>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 2: PRODUCTS & CATEGORIES (FILTERS + CATEGORY VISUALIZATION TABLE + CANONICAL PAGINATION) -->
            <div x-show="tab === 'products'" class="flex-1 min-h-0 flex flex-col gap-4 overflow-y-auto lg:overflow-hidden" x-cloak>
                <!-- Sub-Tab Switcher & Filter Toolbar -->
                <div class="bg-white p-3.5 rounded-lg border border-slate-200 flex flex-col xl:flex-row xl:items-center justify-between gap-3 shrink-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="flex items-center gap-1 p-1 bg-slate-100 rounded-md text-xs font-semibold">
                            <button type="button" x-show="user.role === 'owner' || hasFeature('admin_manage_products')"
                                @click="productSubTab = 'products'"
                                class="px-3 py-1.5 rounded transition"
                                :class="productSubTab === 'products' ? 'bg-white text-[#0D2620] shadow-xs' : 'text-slate-500 hover:text-slate-800'">
                                <span x-text="businessFocusMode === 'service' ? 'Daftar Jasa' : (businessFocusMode === 'product' ? 'Daftar Produk' : 'Produk & Jasa')"></span> (<span x-text="productList.length"></span>)
                            </button>
                            <button type="button" x-show="user.role === 'owner' || hasFeature('admin_manage_categories')"
                                @click="productSubTab = 'categories'; loadCategories()"
                                class="px-3 py-1.5 rounded transition"
                                :class="productSubTab === 'categories' ? 'bg-white text-[#0D2620] shadow-xs' : 'text-slate-500 hover:text-slate-800'">
                                Kategori (<span x-text="categories.length"></span>)
                            </button>
                            <button type="button" x-show="canManageIngredients"
                                @click="productSubTab = 'ingredients'; loadIngredients(); loadIngredientMovements()"
                                class="px-3 py-1.5 rounded transition"
                                :class="productSubTab === 'ingredients' ? 'bg-white text-[#0D2620] shadow-xs' : 'text-slate-500 hover:text-slate-800'" x-cloak>
                                Bahan Baku &amp; Resep (<span x-text="ingredientList.length"></span>)
                            </button>
                        </div>
                    </div>

                    <!-- Filters for Daftar Produk -->
                    <div x-show="productSubTab === 'products'" class="flex flex-wrap items-center gap-2 w-full xl:w-auto">
                        <!-- Tipe Item Filter (Hanya tampil pada Mode Fokus Produk & Jasa) -->
                        <div x-show="businessFocusMode === 'both'" class="flex items-center gap-0.5 p-0.5 bg-slate-100 rounded-md text-[11px] font-semibold">
                            <button type="button" @click="prodTypeFilter = 'all'; prodPage = 1" class="px-2.5 py-1 rounded transition" :class="prodTypeFilter === 'all' ? 'bg-white text-[#0D2620] shadow-xs' : 'text-slate-500 hover:text-slate-700'">Semua</button>
                            <button type="button" @click="prodTypeFilter = 'product'; prodPage = 1" class="px-2.5 py-1 rounded transition" :class="prodTypeFilter === 'product' ? 'bg-white text-[#0D2620] shadow-xs' : 'text-slate-500 hover:text-slate-700'">Produk</button>
                            <button type="button" @click="prodTypeFilter = 'service'; prodPage = 1" class="px-2.5 py-1 rounded transition" :class="prodTypeFilter === 'service' ? 'bg-white text-[#0D2620] shadow-xs' : 'text-slate-500 hover:text-slate-700'">Jasa</button>
                        </div>

                        <!-- Custom Filter Kategori -->
                        <div class="relative flex-1 sm:flex-none" @click.outside="if (openDropdown === 'prodCatFilter') openDropdown = null">
                            <button type="button" @click="toggleDropdown('prodCatFilter')"
                                class="w-full sm:w-auto px-3 py-1.5 bg-slate-50 border border-slate-200 hover:border-slate-300 rounded-md text-xs font-medium text-slate-700 flex items-center gap-2 sm:min-w-[165px] justify-between transition">
                                <span class="truncate" x-text="activeProdCatFilterLabel"></span>
                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="openDropdown === 'prodCatFilter' ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div x-show="openDropdown === 'prodCatFilter'" x-transition class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-52 bg-white border border-slate-200 rounded-lg shadow-lg z-40 py-1 max-h-60 overflow-y-auto custom-scrollbar">
                                <button type="button" @click="prodCatFilter = ''; prodPage = 1; openDropdown = null"
                                    class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                    :class="!prodCatFilter ? 'bg-slate-50 font-semibold text-emerald-700' : 'text-slate-700'">
                                    <span>Semua Kategori</span><span x-show="!prodCatFilter">✓</span>
                                </button>
                                <button type="button" @click="prodCatFilter = 'none'; prodPage = 1; openDropdown = null"
                                    class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                    :class="prodCatFilter === 'none' ? 'bg-slate-50 font-semibold text-emerald-700' : 'text-slate-700'">
                                    <span>Belum Berkategori</span><span x-show="prodCatFilter === 'none'">✓</span>
                                </button>
                                <template x-for="cat in categories" :key="'pcf-' + cat.id">
                                    <button type="button" @click="prodCatFilter = String(cat.id); prodPage = 1; openDropdown = null"
                                        class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                        :class="String(prodCatFilter) === String(cat.id) ? 'bg-slate-50 font-semibold text-emerald-700' : 'text-slate-700'">
                                        <span class="truncate" x-text="cat.name + ' (' + (cat.products_count || 0) + ')'"></span>
                                        <span x-show="String(prodCatFilter) === String(cat.id)">✓</span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- Custom Filter Status Stok -->
                        <div x-show="businessFocusMode !== 'service'" class="relative flex-1 sm:flex-none" @click.outside="if (openDropdown === 'prodStockFilter') openDropdown = null">
                            <button type="button" @click="toggleDropdown('prodStockFilter')"
                                class="w-full sm:w-auto px-3 py-1.5 bg-slate-50 border border-slate-200 hover:border-slate-300 rounded-md text-xs font-medium text-slate-700 flex items-center gap-2 sm:min-w-[140px] justify-between transition">
                                <span class="truncate" x-text="activeProdStockFilterLabel"></span>
                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="openDropdown === 'prodStockFilter' ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div x-show="openDropdown === 'prodStockFilter'" x-transition class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-44 bg-white border border-slate-200 rounded-lg shadow-lg z-40 py-1">
                                <template x-for="opt in prodStockFilterOptions" :key="opt.value">
                                    <button type="button" @click="prodStockFilter = opt.value; prodPage = 1; openDropdown = null"
                                        class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                        :class="prodStockFilter === opt.value ? 'bg-slate-50 font-semibold text-emerald-700' : 'text-slate-700'">
                                        <span x-text="opt.label"></span><span x-show="prodStockFilter === opt.value">✓</span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div class="relative w-full sm:w-auto">
                            <input type="text" x-model="productSearch" @input.debounce.250ms="prodPage = 1" placeholder="Cari produk, SKU, barcode..." class="pl-3 pr-7 py-1.5 bg-slate-50 border border-slate-200 rounded-md text-xs w-full sm:w-52 text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-[#0D7A5F]">
                            <button x-show="productSearch" type="button" @click="productSearch = ''; prodPage = 1" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-5 h-5 inline-flex items-center justify-center rounded text-slate-400 hover:text-slate-700 text-xs leading-none">✕</button>
                        </div>

                        <span x-show="business.plan_limits" class="hidden xl:inline-flex items-center justify-center px-2.5 py-1 rounded-md bg-slate-50 border border-slate-200 text-[11px] font-medium text-slate-600"
                            x-text="productList.length + ' / ' + (business.plan_limits ? business.plan_limits.max_products : '-') + ' SKU'"></span>

                        <div class="flex flex-wrap items-center gap-2">
                            <button x-show="user.role === 'owner'" type="button" @click="openPosPreviewModal(selectedOutletId || null)" class="inline-flex items-center justify-center gap-1.5 h-8 px-3 bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300 text-slate-700 rounded-md text-xs font-medium leading-none whitespace-nowrap transition" title="Lihat produk &amp; stok terbaru di Preview Kasir">
                                <svg class="w-3.5 h-3.5 text-slate-500 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
                                <span class="leading-none">Preview Kasir</span>
                            </button>
                            <button x-show="user.role === 'owner' || hasFeature('admin_manage_categories')" @click="openCreateCategoryModal()" class="inline-flex items-center justify-center gap-1.5 h-8 px-3 bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300 text-slate-700 rounded-md text-xs font-medium leading-none whitespace-nowrap transition">
                                <svg class="w-3.5 h-3.5 text-slate-500 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                                <span class="leading-none">Kategori</span>
                            </button>
                            <button x-show="isOptInFeatureActive('feature_bulk_import_products')" type="button" @click="openBulkImportModal()" class="inline-flex items-center justify-center gap-1.5 h-8 px-3 bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300 text-slate-700 rounded-md text-xs font-medium leading-none whitespace-nowrap transition" x-cloak>
                                <svg class="w-3.5 h-3.5 text-slate-500 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
                                <span class="leading-none">Import CSV</span>
                            </button>
                            <button @click="openCreateProductModal()" class="inline-flex items-center justify-center gap-1.5 h-8 px-3.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-xs font-bold leading-none whitespace-nowrap transition">
                                <svg class="w-3.5 h-3.5 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                                <span class="leading-none" x-text="businessFocusMode === 'service' ? 'Tambah Jasa' : (businessFocusMode === 'product' ? 'Tambah Produk' : 'Tambah Item')">Tambah Produk</span>
                            </button>
                        </div>
                    </div>

                    <!-- Filters for Bahan Baku & Bedah Bahan -->
                    <div x-show="productSubTab === 'ingredients' && canManageIngredients" class="flex flex-wrap items-center gap-2 w-full xl:w-auto" x-cloak>
                        <div class="flex items-center gap-0.5 p-0.5 bg-slate-100 rounded-md text-[11px] font-semibold">
                            <button type="button" @click="ingSubView = 'stock'" class="px-2.5 py-1 rounded transition" :class="ingSubView === 'stock' ? 'bg-white text-[#0D2620] shadow-xs' : 'text-slate-500 hover:text-slate-700'">Stok Bahan</button>
                            <button type="button" @click="ingSubView = 'movements'; loadIngredientMovements()" class="px-2.5 py-1 rounded transition" :class="ingSubView === 'movements' ? 'bg-white text-[#0D2620] shadow-xs' : 'text-slate-500 hover:text-slate-700'">Riwayat Mutasi (<span x-text="ingredientMovements.length"></span>)</button>
                        </div>
                        <div class="relative w-full sm:w-auto">
                            <input type="text" x-model="ingSearch" placeholder="Cari bahan baku atau SKU..." class="pl-3 pr-7 py-1.5 bg-slate-50 border border-slate-200 rounded-md text-xs w-full sm:w-48 text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-[#0D7A5F]">
                            <button x-show="ingSearch" type="button" @click="ingSearch = ''" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-5 h-5 inline-flex items-center justify-center rounded text-slate-400 hover:text-slate-700 text-xs leading-none">✕</button>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" @click="openIngAdjModal()" class="inline-flex items-center justify-center gap-1.5 h-8 px-3 bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300 text-slate-700 rounded-md text-xs font-medium leading-none whitespace-nowrap transition">
                                <svg class="w-3.5 h-3.5 text-slate-500 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h18"/><path d="M6 12h12"/><path d="M9 17h6"/></svg>
                                <span class="leading-none">Opname / Waste</span>
                            </button>
                            <button type="button" @click="openCreateIngredientModal()" class="inline-flex items-center justify-center gap-1.5 h-8 px-3.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-xs font-bold leading-none whitespace-nowrap transition">
                                <svg class="w-3.5 h-3.5 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                                <span class="leading-none">Tambah Bahan Baku</span>
                            </button>
                        </div>
                    </div>

                    <!-- Filters for Kategori & Produknya -->
                    <div x-show="productSubTab === 'categories'" class="flex flex-wrap items-center gap-2 w-full xl:w-auto" x-cloak>
                        <div class="relative flex-1 sm:flex-none" @click.outside="if (openDropdown === 'catStatusFilter') openDropdown = null">
                            <button type="button" @click="toggleDropdown('catStatusFilter')"
                                class="w-full sm:w-auto px-3 py-1.5 bg-slate-50 border border-slate-200 hover:border-slate-300 rounded-md text-xs font-medium text-slate-700 flex items-center gap-2 sm:min-w-[160px] justify-between transition">
                                <span class="truncate" x-text="activeCatStatusFilterLabel"></span>
                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="openDropdown === 'catStatusFilter' ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div x-show="openDropdown === 'catStatusFilter'" x-transition class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-44 bg-white border border-slate-200 rounded-lg shadow-lg z-40 py-1">
                                <template x-for="opt in catStatusFilterOptions" :key="opt.value">
                                    <button type="button" @click="catStatusFilter = opt.value; catPage = 1; openDropdown = null"
                                        class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                        :class="catStatusFilter === opt.value ? 'bg-slate-50 font-semibold text-emerald-700' : 'text-slate-700'">
                                        <span x-text="opt.label"></span><span x-show="catStatusFilter === opt.value">✓</span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div class="relative w-full sm:w-auto">
                            <input type="text" x-model="catSearch" @input="catPage = 1" placeholder="Cari kategori atau nama produk..." class="pl-3 pr-7 py-1.5 bg-slate-50 border border-slate-200 rounded-md text-xs w-full sm:w-56 text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-[#0D7A5F]">
                            <button x-show="catSearch" type="button" @click="catSearch = ''; catPage = 1" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-5 h-5 inline-flex items-center justify-center rounded text-slate-400 hover:text-slate-700 text-xs leading-none">✕</button>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button x-show="user.role === 'owner'" type="button" @click="openPosPreviewModal(selectedOutletId || null)" class="inline-flex items-center justify-center gap-1.5 h-8 px-3 bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300 text-slate-700 rounded-md text-xs font-medium leading-none whitespace-nowrap transition" title="Lihat filter kategori di Preview Kasir">
                                <svg class="w-3.5 h-3.5 text-slate-500 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
                                <span class="leading-none">Preview Kasir</span>
                            </button>
                            <button @click="openCreateCategoryModal()" class="inline-flex items-center justify-center gap-1.5 h-8 px-3.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-xs font-bold leading-none whitespace-nowrap transition">
                                <svg class="w-3.5 h-3.5 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                                <span class="leading-none">Tambah Kategori</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Sub-Tab 1 Table: Daftar Produk -->
                <div x-show="productSubTab === 'products'" class="flex-1 min-h-[320px] lg:min-h-0 flex flex-col bg-white rounded-lg border border-slate-200 overflow-hidden">
                    <div class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden md:overflow-x-auto custom-scrollbar">
                        <!-- Mobile Card List (< 768px, zero horizontal scroll) -->
                        <div class="md:hidden divide-y divide-slate-100">
                            <template x-for="p in paginatedProducts" :key="'mp-' + p.id">
                                <div class="p-3.5 space-y-2.5 bg-white">
                                    <div class="flex items-start justify-between gap-2.5">
                                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                            <img :src="p.image_url || '/assets/products/default-product.svg'" :alt="p.name" class="w-11 h-11 rounded-lg object-cover border border-slate-200 bg-slate-100 shrink-0">
                                            <div class="min-w-0 flex-1">
                                                <div class="font-bold text-slate-900 text-xs leading-snug truncate" x-text="p.name"></div>
                                                <div class="text-[11px] text-slate-500 font-tabular truncate mt-0.5" x-text="(p.category ? p.category.name : 'Tanpa Kategori') + (p.sku ? ' · ' + p.sku : '')"></div>
                                            </div>
                                        </div>
                                        <button type="button" @click="openActionPopup('product', p, $event)"
                                            class="shrink-0 inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-[11px] leading-none transition">
                                            <span class="leading-none">Aksi</span>
                                            <svg class="w-3 h-3 text-slate-400 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                        </button>
                                    </div>
                                    <div x-show="p.item_type === 'service' || p.uses_active_recipe || businessFocusMode === 'both' || (isOptInFeatureActive('feature_wholesale_pricing') && p.wholesale_tiers && p.wholesale_tiers.length > 0)"
                                        class="flex flex-wrap items-center gap-1">
                                        <span x-show="p.item_type === 'service'" class="px-1.5 py-0.5 rounded bg-sky-50 border border-sky-200 text-sky-700 text-[10px] font-bold">Jasa Non-Stok</span>
                                        <span x-show="p.item_type !== 'service' && p.uses_active_recipe" class="px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-bold" x-text="'Resep (' + (p.recipes_count || 0) + ' bahan)'"></span>
                                        <span x-show="businessFocusMode === 'both' && p.item_type !== 'service' && !p.uses_active_recipe" class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-600 text-[10px] font-semibold">Produk Stok</span>
                                        <span x-show="isOptInFeatureActive('feature_wholesale_pricing') && p.wholesale_tiers && p.wholesale_tiers.length > 0" class="px-1.5 py-0.5 rounded bg-[#E6F4EF] border border-[#0D7A5F]/25 text-[#0D7A5F] text-[10px] font-bold" x-text="'Grosir (' + p.wholesale_tiers.length + ' tier)'"></span>
                                    </div>
                                    <div class="grid gap-2 rounded-lg bg-[#F7FAF9] border border-slate-100 px-3 py-2 text-[11px]"
                                        :class="user.role === 'owner' ? 'grid-cols-3' : 'grid-cols-2'">
                                        <div x-show="user.role === 'owner'" class="min-w-0">
                                            <span class="block text-[10px] text-slate-400">Modal / HPP</span>
                                            <span class="font-semibold font-tabular text-slate-700 truncate block" x-text="(p.item_type === 'service' && Number(p.buy_price || 0) <= 0) ? '—' : formatRupiah(p.buy_price)"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="block text-[10px] text-slate-400">Harga Jual</span>
                                            <span class="font-bold font-tabular text-[#0D7A5F] truncate block" x-text="formatRupiah(p.sell_price)"></span>
                                        </div>
                                        <div class="min-w-0 text-right">
                                            <span class="block text-[10px] text-slate-400">Stok / Porsi</span>
                                            <span x-show="p.item_type === 'service'" class="font-bold text-sky-700">Non-Stok</span>
                                            <span x-show="p.item_type !== 'service' && p.uses_active_recipe" class="font-bold font-tabular" :class="Number(p.current_stock || 0) <= 0 ? 'text-rose-600' : (p.is_low_stock ? 'text-amber-600' : 'text-emerald-700')" x-text="(p.current_stock ?? 0) + ' porsi'"></span>
                                            <span x-show="p.item_type !== 'service' && !p.uses_active_recipe" class="font-bold font-tabular" :class="Number(p.current_stock || 0) <= 0 ? 'text-rose-600' : (p.is_low_stock ? 'text-amber-600' : 'text-slate-900')" x-text="p.current_stock ?? 0"></span>
                                        </div>
                                    </div>
                                </div>
                            </template>
                            <div x-show="filteredProductsList.length === 0" class="py-10 px-4 text-center text-xs text-slate-400">
                                Tidak ada produk yang cocok dengan filter atau pencarian.
                            </div>
                        </div>

                        <table class="hidden md:table w-full min-w-[680px] text-left text-xs border-collapse">
                            <thead class="bg-slate-50 text-slate-500 text-[11px] font-semibold border-b border-slate-200 sticky top-0 z-10">
                                <tr>
                                    <th class="py-2.5 px-4" x-text="businessFocusMode === 'service' ? 'Jasa & Visual' : 'Item & Visual'">Item &amp; Visual</th>
                                    <th class="py-2.5 px-4">SKU / Barcode</th>
                                    <th class="py-2.5 px-4">Kategori</th>
                                    <th x-show="user.role === 'owner'" class="py-2.5 px-4 text-right">Harga Modal / HPP</th>
                                    <th class="py-2.5 px-4 text-right">Harga Jual</th>
                                    <th class="py-2.5 px-4 text-center">Stok / Porsi</th>
                                    <th class="py-2.5 px-4 text-right w-20">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-medium text-[#0D2620]">
                                <template x-for="p in paginatedProducts" :key="p.id">
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="py-3 px-4">
                                            <div class="flex items-center gap-3">
                                                <img :src="p.image_url || '/assets/products/default-product.svg'" :alt="p.name" class="w-10 h-10 rounded-md object-cover border border-slate-200 bg-slate-100 shrink-0">
                                                <div class="min-w-0">
                                                    <div class="font-semibold text-slate-900 truncate" x-text="p.name"></div>
                                                    <div class="flex flex-wrap items-center gap-1 mt-0.5">
                                                        <span x-show="p.item_type === 'service'" class="px-1.5 py-0.5 rounded bg-sky-50 border border-sky-200 text-sky-700 text-[10px] font-bold">Jasa Non-Stok</span>
                                                        <span x-show="p.item_type !== 'service' && p.uses_active_recipe" class="px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-bold" x-text="'Resep (' + (p.recipes_count || 0) + ' bahan)'"></span>
                                                        <span x-show="businessFocusMode === 'both' && p.item_type !== 'service' && !p.uses_active_recipe" class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-600 text-[10px] font-semibold">Produk Stok</span>
                                                        <span x-show="isOptInFeatureActive('feature_wholesale_pricing') && p.wholesale_tiers && p.wholesale_tiers.length > 0" class="px-1.5 py-0.5 rounded bg-[#E6F4EF] border border-[#0D7A5F]/25 text-[#0D7A5F] text-[10px] font-bold" x-text="'Grosir (' + p.wholesale_tiers.length + ' tier)'"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 font-tabular text-[11px] text-slate-500" x-text="(p.sku || '-') + ' / ' + (p.barcode || '-')"></td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-0.5 rounded font-semibold text-[10px]"
                                                :class="p.category ? 'bg-[#E6F4EF] text-[#0D7A5F]' : 'bg-slate-100 text-slate-500'"
                                                x-text="p.category ? p.category.name : 'Belum dikategorikan'"></span>
                                        </td>
                                        <td x-show="user.role === 'owner'" class="py-3 px-4 text-right font-tabular text-slate-600">
                                            <span x-show="p.item_type === 'service' && Number(p.buy_price || 0) <= 0" class="text-slate-400">—</span>
                                            <div x-show="p.item_type !== 'service' || Number(p.buy_price || 0) > 0">
                                                <div x-text="formatRupiah(p.buy_price)"></div>
                                                <div x-show="p.uses_active_recipe" class="text-[9px] text-amber-700 font-semibold">HPP Resep</div>
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 text-right font-bold font-tabular text-[#0D7A5F]" x-text="formatRupiah(p.sell_price)"></td>
                                        <td class="py-3 px-4 text-center">
                                            <span x-show="p.item_type === 'service'" class="px-2 py-0.5 rounded-full bg-sky-50 border border-sky-200 text-sky-700 text-[10px] font-bold">Non-Stok</span>
                                            <span x-show="p.item_type !== 'service' && p.uses_active_recipe" class="font-bold font-tabular" :class="Number(p.current_stock || 0) <= 0 ? 'text-rose-600' : (p.is_low_stock ? 'text-amber-600' : 'text-emerald-700')" x-text="(p.current_stock ?? 0) + ' porsi'"></span>
                                            <span x-show="p.item_type !== 'service' && !p.uses_active_recipe" class="font-bold font-tabular" :class="Number(p.current_stock || 0) <= 0 ? 'text-rose-600' : (p.is_low_stock ? 'text-amber-600' : 'text-slate-900')" x-text="p.current_stock ?? 0"></span>
                                        </td>
                                        <td class="py-3 px-4 text-right whitespace-nowrap">
                                            <button type="button" @click="openActionPopup('product', p, $event)"
                                                class="inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 hover:border-slate-300 text-slate-700 font-medium text-[11px] leading-none transition">
                                                <span class="leading-none">Aksi</span>
                                                <svg class="w-3 h-3 text-slate-400 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="filteredProductsList.length === 0">
                                    <td colspan="7" class="py-10 text-center text-xs text-slate-400">Tidak ada produk yang cocok dengan filter atau pencarian.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <!-- Canonical Pagination Bar -->
                    <div class="shrink-0 bg-white border-t border-slate-200 px-5 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-3 text-slate-500">
                            <span x-text="prodPaginationRangeLabel"></span>
                            <div class="relative" @click.outside="if (openDropdown === 'prodPageSize') openDropdown = null">
                                <button type="button" @click="toggleDropdown('prodPageSize')"
                                    class="inline-flex items-center justify-center px-2.5 py-1 bg-slate-50 border border-slate-200 rounded text-[11px] font-medium text-slate-700 gap-1.5">
                                    <span x-text="prodPerPage + ' / hal'"></span>
                                    <svg class="w-3 h-3 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div x-show="openDropdown === 'prodPageSize'" x-transition class="absolute bottom-full left-0 mb-1.5 w-24 bg-white border border-slate-200 rounded-md shadow-lg z-40 py-1">
                                    <template x-for="sz in [5, 10, 20, 50]" :key="'pp-' + sz">
                                        <button type="button" @click="prodPerPage = sz; prodPage = 1; openDropdown = null"
                                            class="w-full px-3 py-1.5 text-left text-[11px] flex items-center justify-between hover:bg-slate-50"
                                            :class="prodPerPage === sz ? 'font-semibold text-emerald-700 bg-slate-50' : 'text-slate-700'">
                                            <span x-text="sz + ' baris'"></span><span x-show="prodPerPage === sz">✓</span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="if (prodPage > 1) prodPage--" :disabled="prodPage <= 1" class="inline-flex items-center justify-center h-7 px-2.5 rounded border border-slate-200 bg-white text-slate-600 font-medium leading-none disabled:opacity-40 hover:bg-slate-50 transition">‹ Prev</button>
                            <template x-for="(pg, idx) in getPageNumbers(prodPage, prodTotalPages)" :key="'ppg-' + idx + '-' + pg">
                                <button type="button" @click="if (typeof pg === 'number') prodPage = pg" :disabled="typeof pg !== 'number'"
                                    class="w-7 h-7 inline-flex items-center justify-center rounded text-[11px] font-semibold leading-none transition"
                                    :class="prodPage === pg ? 'bg-slate-900 text-white' : (typeof pg === 'number' ? 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' : 'text-slate-400 cursor-default')"
                                    x-text="pg"></button>
                            </template>
                            <button type="button" @click="if (prodPage < prodTotalPages) prodPage++" :disabled="prodPage >= prodTotalPages" class="inline-flex items-center justify-center h-7 px-2.5 rounded border border-slate-200 bg-white text-slate-600 font-medium leading-none disabled:opacity-40 hover:bg-slate-50 transition">Next ›</button>
                        </div>
                    </div>
                </div>

                <!-- Sub-Tab 2 Table: 1 Tabel Kategori & Produknya -->
                <div x-show="productSubTab === 'categories'" class="flex-1 min-h-[320px] lg:min-h-0 flex flex-col bg-white rounded-lg border border-slate-200 overflow-hidden" x-cloak>
                    <div class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden md:overflow-x-auto custom-scrollbar">
                        <!-- Mobile Card List -->
                        <div class="md:hidden divide-y divide-slate-100">
                            <template x-for="cat in paginatedCategories" :key="'mc-' + cat.id">
                                <div class="p-3.5 space-y-2.5 bg-white">
                                    <div class="flex items-start justify-between gap-2.5">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-bold text-slate-900 text-xs" x-text="cat.name"></span>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold font-tabular bg-slate-100 text-slate-700" x-text="(cat.products_count || 0) + ' item'"></span>
                                            </div>
                                            <div x-show="cat.description" class="text-[11px] text-slate-400 mt-0.5" x-text="cat.description"></div>
                                        </div>
                                        <button type="button" @click="openActionPopup('category', cat, $event)"
                                            class="shrink-0 inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-[11px] leading-none transition">
                                            <span class="leading-none">Aksi</span>
                                            <svg class="w-3 h-3 text-slate-400 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                        </button>
                                    </div>
                                    <div x-show="cat.products && cat.products.length > 0" class="flex flex-wrap gap-1.5">
                                        <template x-for="cp in (cat.products || [])" :key="'mcp-' + cat.id + '-' + cp.id">
                                            <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md bg-slate-50 border border-slate-200 text-[11px] text-slate-700 max-w-full">
                                                <img :src="cp.image_url || '/assets/products/default-product.svg'" :alt="cp.name" class="w-4 h-4 rounded object-cover shrink-0">
                                                <span class="font-medium truncate" x-text="cp.name"></span>
                                                <span class="font-tabular text-[10px] text-[#0D7A5F] shrink-0" x-text="formatRupiah(cp.sell_price)"></span>
                                            </span>
                                        </template>
                                    </div>
                                    <div x-show="!cat.products || cat.products.length === 0" class="text-[11px] text-slate-400 italic">Belum ada produk pada kategori ini.</div>
                                </div>
                            </template>
                            <div x-show="filteredCategoriesList.length === 0" class="py-10 px-5 text-center">
                                <div class="text-xs font-semibold text-slate-700">Belum ada kategori tersimpan</div>
                                <p class="text-[11px] text-slate-400 mt-1">Kategori awal sengaja dikosongkan agar Anda bebas menyusun kategori menu sendiri.</p>
                                <button x-show="user && (user.role === 'owner' || hasFeature('admin_manage_categories'))" type="button" @click="openCreateCategoryModal()" class="mt-3 inline-flex items-center justify-center gap-1.5 h-8 px-4 bg-[#0D7A5F] text-white rounded-md text-xs font-bold leading-none hover:bg-[#095C47] transition">
                                    <svg class="w-3.5 h-3.5 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                                    <span class="leading-none">Buat Kategori Pertama</span>
                                </button>
                            </div>
                        </div>

                        <table class="hidden md:table w-full min-w-[600px] text-left text-xs border-collapse">
                            <thead class="bg-slate-50 text-slate-500 text-[11px] font-semibold border-b border-slate-200 sticky top-0 z-10">
                                <tr>
                                    <th class="py-2.5 px-4 w-56">Kategori</th>
                                    <th class="py-2.5 px-4 text-center w-28">Total Item</th>
                                    <th class="py-2.5 px-4">Daftar Produk di Kategori Ini</th>
                                    <th class="py-2.5 px-4 text-right w-20">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="cat in paginatedCategories" :key="cat.id">
                                    <tr class="hover:bg-slate-50/70 align-top">
                                        <td class="py-3 px-4">
                                            <div class="font-semibold text-slate-900" x-text="cat.name"></div>
                                            <div x-show="cat.description" class="text-[11px] text-slate-400 mt-0.5" x-text="cat.description"></div>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold font-tabular bg-slate-100 text-slate-700" x-text="(cat.products_count || 0) + ' item'"></span>
                                        </td>
                                        <td class="py-3 px-4">
                                            <div x-show="cat.products && cat.products.length > 0" class="flex flex-wrap gap-1.5">
                                                <template x-for="cp in (cat.products || [])" :key="'cp-' + cat.id + '-' + cp.id">
                                                    <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md bg-slate-50 border border-slate-200 text-[11px] text-slate-700">
                                                        <img :src="cp.image_url || '/assets/products/default-product.svg'" :alt="cp.name" class="w-4 h-4 rounded object-cover shrink-0">
                                                        <span class="font-medium" x-text="cp.name"></span>
                                                        <span class="font-tabular text-[10px] text-[#0D7A5F]" x-text="formatRupiah(cp.sell_price)"></span>
                                                    </span>
                                                </template>
                                            </div>
                                            <span x-show="!cat.products || cat.products.length === 0" class="text-[11px] text-slate-400 italic">Belum ada produk pada kategori ini.</span>
                                        </td>
                                        <td class="py-3 px-4 text-right whitespace-nowrap">
                                            <button type="button" @click="openActionPopup('category', cat, $event)"
                                                class="inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 hover:border-slate-300 text-slate-700 font-medium text-[11px] leading-none transition">
                                                <span class="leading-none">Aksi</span>
                                                <svg class="w-3 h-3 text-slate-400 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="filteredCategoriesList.length === 0">
                                    <td colspan="4" class="py-12 px-6 text-center">
                                        <div class="text-xs font-semibold text-slate-700">Belum ada kategori tersimpan</div>
                                        <p class="text-[11px] text-slate-400 mt-1 max-w-md mx-auto">Kategori awal sengaja dikosongkan agar setiap bisnis bebas menyusun kategori menunya sendiri.</p>
                                        <button x-show="user && (user.role === 'owner' || hasFeature('admin_manage_categories'))" type="button" @click="openCreateCategoryModal()" class="mt-3 inline-flex items-center justify-center gap-1.5 h-8 px-4 bg-[#0D7A5F] text-white rounded-md text-xs font-bold leading-none hover:bg-[#095C47] transition">
                                            <svg class="w-3.5 h-3.5 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                                            <span class="leading-none">Buat Kategori Pertama</span>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <!-- Canonical Pagination Bar -->
                    <div class="shrink-0 bg-white border-t border-slate-200 px-5 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-3 text-slate-500">
                            <span x-text="catPaginationRangeLabel"></span>
                            <div class="relative" @click.outside="if (openDropdown === 'catPageSize') openDropdown = null">
                                <button type="button" @click="toggleDropdown('catPageSize')"
                                    class="inline-flex items-center justify-center px-2.5 py-1 bg-slate-50 border border-slate-200 rounded text-[11px] font-medium text-slate-700 gap-1.5">
                                    <span x-text="catPerPage + ' / hal'"></span>
                                    <svg class="w-3 h-3 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div x-show="openDropdown === 'catPageSize'" x-transition class="absolute bottom-full left-0 mb-1.5 w-24 bg-white border border-slate-200 rounded-md shadow-lg z-40 py-1">
                                    <template x-for="sz in [5, 10, 20, 50]" :key="'cp-' + sz">
                                        <button type="button" @click="catPerPage = sz; catPage = 1; openDropdown = null"
                                            class="w-full px-3 py-1.5 text-left text-[11px] flex items-center justify-between hover:bg-slate-50"
                                            :class="catPerPage === sz ? 'font-semibold text-emerald-700 bg-slate-50' : 'text-slate-700'">
                                            <span x-text="sz + ' baris'"></span><span x-show="catPerPage === sz">✓</span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="if (catPage > 1) catPage--" :disabled="catPage <= 1" class="inline-flex items-center justify-center h-7 px-2.5 rounded border border-slate-200 bg-white text-slate-600 font-medium leading-none disabled:opacity-40 hover:bg-slate-50 transition">‹ Prev</button>
                            <template x-for="(pg, idx) in getPageNumbers(catPage, catTotalPages)" :key="'cpg-' + idx + '-' + pg">
                                <button type="button" @click="if (typeof pg === 'number') catPage = pg" :disabled="typeof pg !== 'number'"
                                    class="w-7 h-7 inline-flex items-center justify-center rounded text-[11px] font-semibold leading-none transition"
                                    :class="catPage === pg ? 'bg-slate-900 text-white' : (typeof pg === 'number' ? 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' : 'text-slate-400 cursor-default')"
                                    x-text="pg"></button>
                            </template>
                            <button type="button" @click="if (catPage < catTotalPages) catPage++" :disabled="catPage >= catTotalPages" class="inline-flex items-center justify-center h-7 px-2.5 rounded border border-slate-200 bg-white text-slate-600 font-medium leading-none disabled:opacity-40 hover:bg-slate-50 transition">Next ›</button>
                        </div>
                    </div>
                </div>

                <!-- Sub-Tab 3: Bahan Baku & Riwayat Mutasi (Bedah Bahan / BoM) -->
                <div x-show="productSubTab === 'ingredients' && canManageIngredients" class="flex-1 min-h-[320px] lg:min-h-0 flex flex-col bg-white rounded-lg border border-slate-200 overflow-hidden" x-cloak>
                    <div x-show="ingSubView === 'stock'" class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden md:overflow-x-auto custom-scrollbar">
                        <!-- Mobile Card List -->
                        <div class="md:hidden divide-y divide-slate-100">
                            <template x-for="ing in filteredIngredientsList" :key="'ming-' + ing.id">
                                <div class="p-3.5 space-y-2.5 bg-white">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0 flex-1">
                                            <div class="font-bold text-slate-900 text-xs truncate" x-text="ing.name"></div>
                                            <div class="text-[10.5px] text-slate-400 font-tabular truncate mt-0.5" x-text="(ing.sku || 'Tanpa SKU') + ' · Alert <= ' + formatDecimalQty(ing.min_stock_alert) + ' ' + ing.unit_name"></div>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-emerald-50 text-emerald-700 shrink-0" x-text="(ing.recipe_items_count || 0) + ' menu'"></span>
                                    </div>
                                    <div class="grid gap-2 rounded-lg bg-[#F7FAF9] border border-slate-100 px-3 py-2 text-[11px]"
                                        :class="user.role === 'owner' ? 'grid-cols-2' : 'grid-cols-1'">
                                        <div x-show="user.role === 'owner'" class="min-w-0">
                                            <span class="block text-[10px] text-slate-400">Harga / Satuan</span>
                                            <span class="font-semibold font-tabular text-slate-700 truncate block" x-text="formatRupiah(ing.cost_per_unit) + ' / ' + ing.unit_name"></span>
                                        </div>
                                        <div class="min-w-0" :class="user.role === 'owner' ? 'text-right' : ''">
                                            <span class="block text-[10px] text-slate-400">Stok Outlet</span>
                                            <span class="font-bold font-tabular" :class="Number(ing.current_stock || 0) <= 0 ? 'text-rose-600' : (ing.is_low_stock ? 'text-amber-600' : 'text-[#0D7A5F]')" x-text="formatDecimalQty(ing.current_stock) + ' ' + ing.unit_name"></span>
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button type="button" @click="openIngAdjModal(ing)" class="inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-semibold leading-none"><span class="leading-none">± Stok</span></button>
                                        <button type="button" @click="openEditIngredientModal(ing)" class="inline-flex items-center justify-center h-7 px-2.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-semibold leading-none">Edit</button>
                                        <button type="button" @click="archiveIngredient(ing)" class="inline-flex items-center justify-center h-7 px-2.5 rounded-md border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 text-[11px] font-semibold leading-none">Hapus</button>
                                    </div>
                                </div>
                            </template>
                            <div x-show="filteredIngredientsList.length === 0" class="py-10 px-5 text-center">
                                <div class="text-xs font-semibold text-slate-700">Belum ada bahan baku tercatat</div>
                                <p class="text-[11px] text-slate-400 mt-1">Tambahkan bahan baku lalu kaitkan ke produk via Aksi → "Atur Resep (Bedah Bahan)".</p>
                                <button type="button" @click="openCreateIngredientModal()" class="mt-3 inline-flex items-center justify-center gap-1.5 h-8 px-4 bg-[#0D7A5F] text-white rounded-md text-xs font-bold leading-none hover:bg-[#095C47] transition">
                                    <svg class="w-3.5 h-3.5 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                                    <span class="leading-none">Tambah Bahan Baku Pertama</span>
                                </button>
                            </div>
                        </div>

                        <table class="hidden md:table w-full min-w-[680px] text-left text-xs border-collapse">
                            <thead class="bg-slate-50 text-slate-500 text-[11px] font-semibold border-b border-slate-200 sticky top-0 z-10">
                                <tr>
                                    <th class="py-2.5 px-4">Bahan Baku</th>
                                    <th class="py-2.5 px-4">Satuan</th>
                                    <th x-show="user.role === 'owner'" class="py-2.5 px-4 text-right">Harga / Satuan</th>
                                    <th class="py-2.5 px-4 text-right">Stok Outlet</th>
                                    <th class="py-2.5 px-4 text-center">Dipakai Resep</th>
                                    <th class="py-2.5 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-medium text-[#0D2620]">
                                <template x-for="ing in filteredIngredientsList" :key="'ing-' + ing.id">
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="py-3 px-4">
                                            <div class="font-semibold text-slate-900" x-text="ing.name"></div>
                                            <div class="text-[10px] text-slate-400 font-tabular" x-text="(ing.sku || 'Tanpa SKU') + ' · Alert <= ' + formatDecimalQty(ing.min_stock_alert) + ' ' + ing.unit_name"></div>
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[11px]" x-text="ing.unit_name"></span>
                                        </td>
                                        <td x-show="user.role === 'owner'" class="py-3 px-4 text-right font-tabular text-slate-700" x-text="formatRupiah(ing.cost_per_unit) + ' / ' + ing.unit_name"></td>
                                        <td class="py-3 px-4 text-right font-tabular">
                                            <span class="font-bold" :class="Number(ing.current_stock || 0) <= 0 ? 'text-rose-600' : (ing.is_low_stock ? 'text-amber-600' : 'text-[#0D7A5F]')" x-text="formatDecimalQty(ing.current_stock) + ' ' + ing.unit_name"></span>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700" x-text="(ing.recipe_items_count || 0) + ' menu'"></span>
                                        </td>
                                        <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
                                            <button type="button" @click="openIngAdjModal(ing)" class="inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-medium leading-none"><span class="leading-none">± Stok</span></button>
                                            <button type="button" @click="openEditIngredientModal(ing)" class="inline-flex items-center justify-center h-7 px-2.5 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-medium leading-none">Edit</button>
                                            <button type="button" @click="archiveIngredient(ing)" class="inline-flex items-center justify-center h-7 px-2.5 rounded border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 text-[11px] font-medium leading-none">Hapus</button>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="filteredIngredientsList.length === 0">
                                    <td colspan="6" class="py-12 px-6 text-center">
                                        <div class="text-xs font-semibold text-slate-700">Belum ada bahan baku tercatat</div>
                                        <p class="text-[11px] text-slate-400 mt-1 max-w-md mx-auto">Tambahkan bahan baku (gram, ml, pcs) lalu kaitkan ke produk via Aksi → "Atur Resep (Bedah Bahan)" untuk kalkulasi HPP dan pemotongan stok otomatis saat kasir checkout.</p>
                                        <button type="button" @click="openCreateIngredientModal()" class="mt-3 inline-flex items-center justify-center gap-1.5 h-8 px-4 bg-[#0D7A5F] text-white rounded-md text-xs font-bold leading-none hover:bg-[#095C47] transition">
                                            <svg class="w-3.5 h-3.5 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                                            <span class="leading-none">Tambah Bahan Baku Pertama</span>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div x-show="ingSubView === 'movements'" class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden md:overflow-x-auto custom-scrollbar" x-cloak>
                        <!-- Mobile Card List -->
                        <div class="md:hidden divide-y divide-slate-100">
                            <template x-for="mv in filteredIngredientMovements" :key="'mimv-' + mv.id">
                                <div class="p-3.5 space-y-1.5 bg-white">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="font-bold text-slate-900 text-xs truncate" x-text="mv.ingredient ? mv.ingredient.name : '-'"></span>
                                                <span class="px-1.5 py-0.5 rounded text-[9.5px] font-bold uppercase"
                                                    :class="Number(mv.quantity_change) >= 0 ? 'bg-emerald-50 text-emerald-700' : (mv.type === 'waste' ? 'bg-amber-50 text-amber-800' : 'bg-rose-50 text-rose-700')"
                                                    x-text="mv.type"></span>
                                            </div>
                                            <div class="text-[10.5px] text-slate-400 font-tabular mt-0.5" x-text="formatDate(mv.created_at)"></div>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <div class="font-bold font-tabular text-xs"
                                                :class="Number(mv.quantity_change) >= 0 ? 'text-emerald-700' : 'text-rose-600'"
                                                x-text="(Number(mv.quantity_change) >= 0 ? '+' : '') + formatDecimalQty(mv.quantity_change) + ' ' + (mv.ingredient ? mv.ingredient.unit_name : '')"></div>
                                            <div class="text-[10.5px] text-slate-500 font-tabular" x-text="'Sisa: ' + formatDecimalQty(mv.quantity_after) + ' ' + (mv.ingredient ? mv.ingredient.unit_name : '')"></div>
                                        </div>
                                    </div>
                                    <div class="text-[11px] text-slate-600" x-text="(mv.reason || '-') + (mv.user ? ' · ' + mv.user.name : '')"></div>
                                </div>
                            </template>
                            <div x-show="filteredIngredientMovements.length === 0" class="py-10 text-center text-xs text-slate-400">Belum ada riwayat mutasi bahan baku.</div>
                        </div>

                        <table class="hidden md:table w-full min-w-[680px] text-left text-xs border-collapse">
                            <thead class="bg-slate-50 text-slate-500 text-[11px] font-semibold border-b border-slate-200 sticky top-0 z-10">
                                <tr>
                                    <th class="py-2.5 px-4">Waktu</th>
                                    <th class="py-2.5 px-4">Bahan Baku</th>
                                    <th class="py-2.5 px-4">Jenis Mutasi</th>
                                    <th class="py-2.5 px-4 text-right">Perubahan</th>
                                    <th class="py-2.5 px-4 text-right">Sisa Akhir</th>
                                    <th class="py-2.5 px-4">Alasan / Staf</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-medium text-[#0D2620]">
                                <template x-for="mv in filteredIngredientMovements" :key="'imv-' + mv.id">
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="py-2.5 px-4 font-tabular text-[11px] text-slate-500" x-text="formatDate(mv.created_at)"></td>
                                        <td class="py-2.5 px-4 font-semibold text-slate-900" x-text="mv.ingredient ? mv.ingredient.name : '-'"></td>
                                        <td class="py-2.5 px-4">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase"
                                                :class="Number(mv.quantity_change) >= 0 ? 'bg-emerald-50 text-emerald-700' : (mv.type === 'waste' ? 'bg-amber-50 text-amber-800' : 'bg-rose-50 text-rose-700')"
                                                x-text="mv.type"></span>
                                        </td>
                                        <td class="py-2.5 px-4 text-right font-tabular font-bold"
                                            :class="Number(mv.quantity_change) >= 0 ? 'text-emerald-700' : 'text-rose-600'"
                                            x-text="(Number(mv.quantity_change) >= 0 ? '+' : '') + formatDecimalQty(mv.quantity_change) + ' ' + (mv.ingredient ? mv.ingredient.unit_name : '')"></td>
                                        <td class="py-2.5 px-4 text-right font-tabular text-slate-700" x-text="formatDecimalQty(mv.quantity_after) + ' ' + (mv.ingredient ? mv.ingredient.unit_name : '')"></td>
                                        <td class="py-2.5 px-4 text-[11px] text-slate-500">
                                            <div x-text="mv.reason || '-'"></div>
                                            <div x-show="mv.user" class="text-[10px] text-slate-400" x-text="(mv.outlet ? mv.outlet.name + ' · ' : '') + (mv.user ? mv.user.name : '')"></div>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="filteredIngredientMovements.length === 0">
                                    <td colspan="6" class="py-10 text-center text-xs text-slate-400">Belum ada riwayat mutasi bahan baku.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="shrink-0 bg-white border-t border-slate-200 px-5 py-2.5 flex items-center justify-between text-xs text-slate-500">
                        <span x-text="ingSubView === 'stock' ? ('Menampilkan ' + filteredIngredientsList.length + ' bahan baku aktif') : ('Menampilkan ' + filteredIngredientMovements.length + ' log mutasi bahan baku')"></span>
                        <span class="text-[11px] text-slate-400">Gunakan Aksi → Atur Resep pada Daftar Produk untuk menghubungkan bahan baku</span>
                    </div>
                </div>
            </div>

            <!-- TAB 3: INVENTORY (FILTERS + TABLE-ONLY SCROLL + CANONICAL PAGINATION) -->
            <div x-show="tab === 'inventory'" class="flex-1 min-h-0 flex flex-col gap-4 overflow-y-auto lg:overflow-hidden" x-cloak>
                <div class="bg-white p-3.5 rounded-lg border border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-3 shrink-0">
                    <div>
                        <h3 class="text-xs font-bold text-slate-900">Audit Mutasi Stok (Stock Movements)</h3>
                        <p class="text-[11px] text-slate-500" x-text="invPaginationRangeLabel"></p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 w-full lg:w-auto">
                        <!-- Custom Filter Jenis Mutasi -->
                        <div class="relative flex-1 sm:flex-none" @click.outside="if (openDropdown === 'invTypeFilter') openDropdown = null">
                            <button type="button" @click="toggleDropdown('invTypeFilter')"
                                class="w-full sm:w-auto px-3 py-1.5 bg-slate-50 border border-slate-200 hover:border-slate-300 rounded-md text-xs font-medium text-slate-700 flex items-center gap-2 sm:min-w-[165px] justify-between transition">
                                <span class="truncate" x-text="activeInvTypeLabel"></span>
                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="openDropdown === 'invTypeFilter' ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div x-show="openDropdown === 'invTypeFilter'" x-transition class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-48 bg-white border border-slate-200 rounded-lg shadow-lg z-40 py-1">
                                <template x-for="opt in invTypeFilterOptions" :key="opt.value">
                                    <button type="button" @click="invTypeFilter = opt.value; invPage = 1; openDropdown = null"
                                        class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                        :class="invTypeFilter === opt.value ? 'bg-slate-50 font-semibold text-emerald-700' : 'text-slate-700'">
                                        <span x-text="opt.label"></span><span x-show="invTypeFilter === opt.value">✓</span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- Custom Filter Produk -->
                        <div class="relative flex-1 sm:flex-none" @click.outside="if (openDropdown === 'invProdFilter') openDropdown = null">
                            <button type="button" @click="toggleDropdown('invProdFilter')"
                                class="w-full sm:w-auto px-3 py-1.5 bg-slate-50 border border-slate-200 hover:border-slate-300 rounded-md text-xs font-medium text-slate-700 flex items-center gap-2 sm:min-w-[165px] justify-between transition">
                                <span class="truncate" x-text="activeInvProdLabel"></span>
                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="openDropdown === 'invProdFilter' ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div x-show="openDropdown === 'invProdFilter'" x-transition class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-56 bg-white border border-slate-200 rounded-lg shadow-lg z-40 py-1 max-h-60 overflow-y-auto custom-scrollbar">
                                <button type="button" @click="invProdFilter = ''; invPage = 1; openDropdown = null"
                                    class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                    :class="!invProdFilter ? 'bg-slate-50 font-semibold text-emerald-700' : 'text-slate-700'">
                                    <span>Semua Produk</span><span x-show="!invProdFilter">✓</span>
                                </button>
                                <template x-for="p in stockableProductsList" :key="'ipf-' + p.id">
                                    <button type="button" @click="invProdFilter = String(p.id); invPage = 1; openDropdown = null"
                                        class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                        :class="String(invProdFilter) === String(p.id) ? 'bg-slate-50 font-semibold text-emerald-700' : 'text-slate-700'">
                                        <span class="truncate" x-text="p.name"></span><span x-show="String(invProdFilter) === String(p.id)">✓</span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div class="relative w-full sm:w-auto">
                            <input type="text" x-model="invSearch" @input="invPage = 1" placeholder="Cari produk, alasan, kasir..." class="pl-3 pr-7 py-1.5 bg-slate-50 border border-slate-200 rounded-md text-xs w-full sm:w-52 text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-[#0D7A5F]">
                            <button x-show="invSearch" type="button" @click="invSearch = ''; invPage = 1" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-5 h-5 inline-flex items-center justify-center rounded text-slate-400 hover:text-slate-700 text-xs leading-none">✕</button>
                        </div>

                        <button x-show="isOptInFeatureActive('feature_stock_transfer') && outlets.length > 1" type="button" @click="openTransferModal()" class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 h-8 px-3 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-md text-xs font-semibold leading-none transition" x-cloak>
                            <span class="leading-none">⇄ Transfer Antar-Cabang</span>
                        </button>
                        <button @click="openAdjustmentModal()" class="w-full sm:w-auto inline-flex items-center justify-center h-8 px-3.5 bg-[#0D7A5F] hover:bg-[#095C47] text-[#F7FAF9] rounded-md text-xs font-bold leading-none transition">
                            Penyesuaian Stok
                        </button>
                    </div>
                </div>

                <div class="flex-1 min-h-[320px] lg:min-h-0 flex flex-col bg-white rounded-lg border border-slate-200 overflow-hidden">
                    <div class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden md:overflow-x-auto custom-scrollbar">
                        <!-- Mobile Card List -->
                        <div class="md:hidden divide-y divide-slate-100">
                            <template x-for="m in paginatedMovements" :key="'mm-' + m.id">
                                <div class="p-3.5 space-y-1.5 bg-white">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="font-bold text-slate-900 text-xs truncate" x-text="m.product ? m.product.name : '-'"></span>
                                                <span class="px-1.5 py-0.5 rounded text-[9.5px] font-bold uppercase shrink-0"
                                                    :class="movementBadgeClass(m.type)"
                                                    x-text="formatMovementType(m.type)"></span>
                                            </div>
                                            <div class="text-[10.5px] text-slate-400 font-tabular mt-0.5" x-text="formatDate(m.created_at) + (m.user ? ' · ' + m.user.name : '')"></div>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <div class="font-bold font-tabular text-xs" :class="m.quantity_change > 0 ? 'text-emerald-700' : 'text-rose-600'" x-text="(m.quantity_change > 0 ? '+' : '') + m.quantity_change"></div>
                                            <div class="text-[10.5px] font-tabular text-slate-600" x-text="'Akhir: ' + m.quantity_after"></div>
                                        </div>
                                    </div>
                                    <div x-show="m.reason" class="text-[11px] text-slate-600" x-text="m.reason"></div>
                                </div>
                            </template>
                            <div x-show="filteredMovements.length === 0" class="py-10 text-center text-xs text-slate-400">Tidak ada mutasi stok yang cocok dengan filter.</div>
                        </div>

                        <table class="hidden md:table w-full min-w-[680px] text-left text-xs border-collapse">
                            <thead class="bg-slate-50 text-slate-500 text-[11px] font-semibold border-b border-slate-200 sticky top-0 z-10">
                                <tr>
                                    <th class="py-2.5 px-4">Waktu</th>
                                    <th class="py-2.5 px-4">Produk</th>
                                    <th class="py-2.5 px-4">Jenis</th>
                                    <th class="py-2.5 px-4 text-center">Perubahan</th>
                                    <th class="py-2.5 px-4 text-center">Stok Akhir</th>
                                    <th class="py-2.5 px-4">Alasan</th>
                                    <th class="py-2.5 px-4">Pengguna</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-[#0D2620]">
                                <template x-for="m in paginatedMovements" :key="m.id">
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="py-3 px-4 text-slate-500 text-[11px] whitespace-nowrap" x-text="formatDate(m.created_at)"></td>
                                        <td class="py-3 px-4 font-semibold text-slate-900" x-text="m.product ? m.product.name : '-'"></td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase whitespace-nowrap"
                                                :class="movementBadgeClass(m.type)"
                                                x-text="formatMovementType(m.type)"></span>
                                        </td>
                                        <td class="py-3 px-4 text-center font-bold font-tabular" :class="m.quantity_change > 0 ? 'text-emerald-700' : 'text-rose-600'" x-text="(m.quantity_change > 0 ? '+' : '') + m.quantity_change"></td>
                                        <td class="py-3 px-4 text-center font-tabular font-bold" x-text="m.quantity_after"></td>
                                        <td class="py-3 px-4 text-slate-600 text-[11px]" x-text="m.reason"></td>
                                        <td class="py-3 px-4 text-slate-600" x-text="m.user ? m.user.name : '-'"></td>
                                    </tr>
                                </template>
                                <tr x-show="filteredMovements.length === 0">
                                    <td colspan="7" class="py-10 text-center text-xs text-slate-400">Tidak ada mutasi stok yang cocok dengan filter.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <!-- Canonical Pagination Bar -->
                    <div class="shrink-0 bg-white border-t border-slate-200 px-5 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-3 text-slate-500">
                            <span x-text="invPaginationRangeLabel"></span>
                            <div class="relative" @click.outside="if (openDropdown === 'invPageSize') openDropdown = null">
                                <button type="button" @click="toggleDropdown('invPageSize')"
                                    class="inline-flex items-center justify-center px-2.5 py-1 bg-slate-50 border border-slate-200 rounded text-[11px] font-medium text-slate-700 gap-1.5">
                                    <span x-text="invPerPage + ' / hal'"></span>
                                    <svg class="w-3 h-3 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div x-show="openDropdown === 'invPageSize'" x-transition class="absolute bottom-full left-0 mb-1.5 w-24 bg-white border border-slate-200 rounded-md shadow-lg z-40 py-1">
                                    <template x-for="sz in [5, 10, 20, 50]" :key="'ip-' + sz">
                                        <button type="button" @click="invPerPage = sz; invPage = 1; openDropdown = null"
                                            class="w-full px-3 py-1.5 text-left text-[11px] flex items-center justify-between hover:bg-slate-50"
                                            :class="invPerPage === sz ? 'font-semibold text-emerald-700 bg-slate-50' : 'text-slate-700'">
                                            <span x-text="sz + ' baris'"></span><span x-show="invPerPage === sz">✓</span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="if (invPage > 1) invPage--" :disabled="invPage <= 1" class="inline-flex items-center justify-center h-7 px-2.5 rounded border border-slate-200 bg-white text-slate-600 font-medium leading-none disabled:opacity-40 hover:bg-slate-50 transition">‹ Prev</button>
                            <template x-for="(pg, idx) in getPageNumbers(invPage, invTotalPages)" :key="'ipg-' + idx + '-' + pg">
                                <button type="button" @click="if (typeof pg === 'number') invPage = pg" :disabled="typeof pg !== 'number'"
                                    class="w-7 h-7 inline-flex items-center justify-center rounded text-[11px] font-semibold leading-none transition"
                                    :class="invPage === pg ? 'bg-slate-900 text-white' : (typeof pg === 'number' ? 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' : 'text-slate-400 cursor-default')"
                                    x-text="pg"></button>
                            </template>
                            <button type="button" @click="if (invPage < invTotalPages) invPage++" :disabled="invPage >= invTotalPages" class="inline-flex items-center justify-center h-7 px-2.5 rounded border border-slate-200 bg-white text-slate-600 font-medium leading-none disabled:opacity-40 hover:bg-slate-50 transition">Next ›</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 4: REPORTS (TABLE-ONLY SCROLL + PAGINATION + OWNER SHIFT AUDIT) -->
            <div x-show="tab === 'reports'" class="flex-1 min-h-0 flex flex-col gap-4 overflow-y-auto lg:overflow-hidden" x-cloak>
                <div class="bg-white p-3.5 rounded-lg border border-slate-200 flex flex-col xl:flex-row xl:items-end justify-between gap-3 shrink-0">
                    <div class="flex flex-wrap items-end gap-3">
                        <template x-if="['summary', 'commissions'].includes(reportSubTab)">
                            <div class="flex flex-col gap-2 w-full sm:w-auto">
                                <div class="flex flex-wrap items-end gap-2 sm:gap-3 w-full sm:w-auto">
                                    <div class="flex-1 sm:flex-none min-w-[130px]">
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Dari Tanggal</label>
                                        <input type="date" x-model="reportStartDate" class="w-full sm:w-auto px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-md text-xs font-semibold focus:outline-none focus:bg-white focus:border-[#0D7A5F]">
                                    </div>
                                    <div class="flex-1 sm:flex-none min-w-[130px]">
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Sampai Tanggal</label>
                                        <input type="date" x-model="reportEndDate" class="w-full sm:w-auto px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-md text-xs font-semibold focus:outline-none focus:bg-white focus:border-[#0D7A5F]">
                                    </div>
                                    <button type="button" @click="reportSubTab === 'commissions' ? loadCommissionReport() : (repPage = 1, loadReports())" class="w-full sm:w-auto px-4 py-2 sm:py-1.5 sm:h-[30px] bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-xs font-bold transition">
                                        Tampilkan
                                    </button>
                                </div>
                                <div class="flex flex-wrap items-center gap-1">
                                    <span class="text-[10px] font-bold uppercase text-slate-400 mr-1">Cepat:</span>
                                    <button type="button" @click="applyReportPreset('today')" class="px-2 py-0.5 rounded bg-slate-50 border border-slate-200 hover:border-[#0D7A5F] text-[10px] font-semibold text-slate-600 transition">Hari Ini</button>
                                    <button type="button" @click="applyReportPreset('7d')" class="px-2 py-0.5 rounded bg-slate-50 border border-slate-200 hover:border-[#0D7A5F] text-[10px] font-semibold text-slate-600 transition">7 Hari</button>
                                    <button type="button" @click="applyReportPreset('month')" class="px-2 py-0.5 rounded bg-slate-50 border border-slate-200 hover:border-[#0D7A5F] text-[10px] font-semibold text-slate-600 transition">Bulan Ini</button>
                                    <button type="button" @click="applyReportPreset('last_month')" class="px-2 py-0.5 rounded bg-slate-50 border border-slate-200 hover:border-[#0D7A5F] text-[10px] font-semibold text-slate-600 transition">Bulan Lalu</button>
                                    <button type="button" @click="applyReportPreset('year')" class="px-2 py-0.5 rounded bg-slate-50 border border-slate-200 hover:border-[#0D7A5F] text-[10px] font-semibold text-slate-600 transition">Tahun Ini</button>
                                </div>
                            </div>
                        </template>
                        <div x-show="reportSubTab === 'shifts'" class="text-xs text-slate-600" x-cloak>
                            Riwayat buka/tutup laci kasir terpisah dari hitungan omset (termasuk Kas Awal, Arus Kas &amp; Selisih Kas).
                        </div>
                        <div x-show="reportSubTab === 'receivables'" class="text-xs text-slate-600" x-cloak>
                            Pantau sisa tagihan piutang / DP pelanggan yang belum lunas dan catat pembayaran cicilan.
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 w-full xl:w-auto">
                        <!-- Custom Payment Filter for Admin Sales -->
                        <div x-show="user.role === 'admin' && reportSubTab === 'summary'" class="relative flex-1 sm:flex-none" @click.outside="if (openDropdown === 'repPayFilter') openDropdown = null">
                            <button type="button" @click="toggleDropdown('repPayFilter')"
                                class="w-full sm:w-auto px-3 py-1.5 bg-slate-50 border border-slate-200 hover:border-slate-300 rounded-md text-xs font-medium text-slate-700 flex items-center gap-2 sm:min-w-[140px] justify-between transition">
                                <span class="truncate" x-text="activeRepPayLabel"></span>
                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="openDropdown === 'repPayFilter' ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div x-show="openDropdown === 'repPayFilter'" x-transition class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-44 bg-white border border-slate-200 rounded-lg shadow-lg z-40 py-1">
                                <template x-for="opt in repPayFilterOptions" :key="opt.value">
                                    <button type="button" @click="repPayFilter = opt.value; repPage = 1; openDropdown = null"
                                        class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                        :class="repPayFilter === opt.value ? 'bg-slate-50 font-semibold text-emerald-700' : 'text-slate-700'">
                                        <span x-text="opt.label"></span><span x-show="repPayFilter === opt.value">✓</span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- Custom Status Filter for Shift History -->
                        <div x-show="reportSubTab === 'shifts'" class="relative flex-1 sm:flex-none" @click.outside="if (openDropdown === 'shiftStatusFilter') openDropdown = null">
                            <button type="button" @click="toggleDropdown('shiftStatusFilter')"
                                class="w-full sm:w-auto px-3 py-1.5 bg-slate-50 border border-slate-200 hover:border-slate-300 rounded-md text-xs font-medium text-slate-700 flex items-center gap-2 sm:min-w-[140px] justify-between transition">
                                <span class="truncate" x-text="activeShiftStatusLabel"></span>
                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="openDropdown === 'shiftStatusFilter' ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div x-show="openDropdown === 'shiftStatusFilter'" x-transition class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-44 bg-white border border-slate-200 rounded-lg shadow-lg z-40 py-1">
                                <template x-for="opt in shiftStatusFilterOptions" :key="opt.value">
                                    <button type="button" @click="shiftStatusFilter = opt.value; shiftPage = 1; openDropdown = null"
                                        class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                        :class="shiftStatusFilter === opt.value ? 'bg-slate-50 font-semibold text-emerald-700' : 'text-slate-700'">
                                        <span x-text="opt.label"></span><span x-show="shiftStatusFilter === opt.value">✓</span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div x-show="reportSubTab === 'summary'" class="relative w-full sm:w-auto">
                            <input type="text" x-model="repSearch" @input="repPage = 1" :placeholder="user.role === 'owner' ? 'Cari nama produk...' : 'Cari invoice atau kasir...'" class="pl-3 pr-7 py-1.5 bg-slate-50 border border-slate-200 rounded-md text-xs w-full sm:w-48 text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-[#0D7A5F]">
                            <button x-show="repSearch" type="button" @click="repSearch = ''; repPage = 1" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-5 h-5 inline-flex items-center justify-center rounded text-slate-400 hover:text-slate-700 text-xs leading-none">✕</button>
                        </div>

                        <div x-show="reportSubTab === 'shifts'" class="relative w-full sm:w-auto" x-cloak>
                            <input type="text" x-model="shiftSearch" @input="shiftPage = 1" placeholder="Cari kasir atau catatan..." class="pl-3 pr-7 py-1.5 bg-slate-50 border border-slate-200 rounded-md text-xs w-full sm:w-48 text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-[#0D7A5F]">
                            <button x-show="shiftSearch" type="button" @click="shiftSearch = ''; shiftPage = 1" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-5 h-5 inline-flex items-center justify-center rounded text-slate-400 hover:text-slate-700 text-xs leading-none">✕</button>
                        </div>

                        <div x-show="reportSubTab === 'commissions'" class="relative w-full sm:w-auto" x-cloak>
                            <input type="text" x-model="commissionSearch" placeholder="Cari nama staf / jabatan..." class="pl-3 pr-7 py-1.5 bg-slate-50 border border-slate-200 rounded-md text-xs w-full sm:w-48 text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-[#0D7A5F]">
                            <button x-show="commissionSearch" type="button" @click="commissionSearch = ''" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-5 h-5 inline-flex items-center justify-center rounded text-slate-400 hover:text-slate-700 text-xs leading-none">✕</button>
                        </div>

                        <div x-show="reportSubTab === 'receivables'" class="relative w-full sm:w-auto" x-cloak>
                            <input type="text" x-model="receivableSearch" placeholder="Cari invoice / pelanggan..." class="pl-3 pr-7 py-1.5 bg-slate-50 border border-slate-200 rounded-md text-xs w-full sm:w-48 text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-[#0D7A5F]">
                            <button x-show="receivableSearch" type="button" @click="receivableSearch = ''" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-5 h-5 inline-flex items-center justify-center rounded text-slate-400 hover:text-slate-700 text-xs leading-none">✕</button>
                        </div>

                        <button x-show="user.role === 'owner' && reportSubTab === 'summary'" type="button"
                            @click="printProfitLossReport()"
                            class="inline-flex items-center justify-center gap-1.5 h-8 px-3 bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300 text-slate-700 rounded-md text-xs font-semibold leading-none whitespace-nowrap transition" x-cloak>
                            <svg class="w-3.5 h-3.5 text-[#0D7A5F] shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/></svg>
                            <span class="leading-none">Cetak Laba Rugi</span>
                        </button>
                        <button x-show="isOptInFeatureActive('feature_export_reports') && ['summary', 'shifts'].includes(reportSubTab)" type="button"
                            @click="exportCsvReport(reportSubTab === 'shifts' ? 'shifts' : (user.role === 'owner' ? 'profit' : 'sales'))"
                            class="inline-flex items-center justify-center gap-1.5 h-8 px-3 bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300 text-slate-700 rounded-md text-xs font-semibold leading-none whitespace-nowrap transition" x-cloak>
                            <svg class="w-3.5 h-3.5 text-[#0D7A5F] shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                            <span class="leading-none">Ekspor CSV</span>
                        </button>
                        <div x-show="user.role === 'owner' || hasFeature('admin_view_shift_history') || isOptInFeatureActive('feature_staff_commission') || isOptInFeatureActive('feature_customer_receivables')" class="flex flex-wrap items-center gap-1 p-1 bg-slate-100 rounded-md text-xs font-semibold w-full sm:w-auto">
                            <button type="button" x-show="user.role === 'owner' || hasFeature('admin_view_sales_report')" @click="reportSubTab = 'summary'; loadReports()"
                                class="flex-1 sm:flex-none px-3 py-1.5 rounded transition"
                                :class="reportSubTab === 'summary' ? 'bg-white text-[#0D2620] shadow-xs' : 'text-slate-500 hover:text-slate-800'"
                                x-text="user.role === 'owner' ? 'Penjualan & Laba' : 'Laporan Penjualan'">
                            </button>
                            <button type="button" x-show="user.role === 'owner' || hasFeature('admin_view_shift_history')" @click="reportSubTab = 'shifts'; loadShiftHistory()"
                                class="flex-1 sm:flex-none px-3 py-1.5 rounded transition"
                                :class="reportSubTab === 'shifts' ? 'bg-white text-[#0D2620] shadow-xs' : 'text-slate-500 hover:text-slate-800'">
                                Riwayat Shift
                            </button>
                            <button type="button" x-show="user.role === 'owner' && isOptInFeatureActive('feature_staff_commission')" @click="reportSubTab = 'commissions'; loadCommissionReport()"
                                class="flex-1 sm:flex-none px-3 py-1.5 rounded transition"
                                :class="reportSubTab === 'commissions' ? 'bg-white text-[#0D2620] shadow-xs' : 'text-slate-500 hover:text-slate-800'" x-cloak>
                                Komisi Jasa
                            </button>
                            <button type="button" x-show="isOptInFeatureActive('feature_customer_receivables')" @click="reportSubTab = 'receivables'; loadReceivables()"
                                class="flex-1 sm:flex-none px-3 py-1.5 rounded transition"
                                :class="reportSubTab === 'receivables' ? 'bg-white text-[#0D2620] shadow-xs' : 'text-slate-500 hover:text-slate-800'" x-cloak>
                                Kasbon (<span x-text="receivablesList.length"></span>)
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Owner Profit + Detailed P&L (Laba Rugi) View -->
                <template x-if="user.role === 'owner' && reportSubTab === 'summary'">
                    <div class="flex-1 min-h-0 flex flex-col gap-4 overflow-y-auto custom-scrollbar pr-0.5">
                        <!-- Verdict Banner: Untung / Rugi / Impas -->
                        <div class="shrink-0 rounded-xl border p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3"
                            :class="Number(plSummary.net_profit || 0) < 0 ? 'bg-rose-50/90 border-rose-200' : (Number(plSummary.net_profit || 0) > 0 ? 'bg-[#E6F4EF]/80 border-[#0D7A5F]/25' : 'bg-slate-50 border-slate-200')">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider"
                                        :class="Number(plSummary.net_profit || 0) < 0 ? 'bg-rose-600 text-white' : (Number(plSummary.net_profit || 0) > 0 ? 'bg-[#0D7A5F] text-white' : 'bg-slate-600 text-white')"
                                        x-text="Number(plSummary.net_profit || 0) < 0 ? 'POSISI RUGI (DEFISIT)' : (Number(plSummary.net_profit || 0) > 0 ? 'POSISI UNTUNG (PROFIT)' : 'POSISI IMPAS (BREAK-EVEN)')"></span>
                                    <span class="text-xs font-semibold text-slate-600" x-text="(plSummary.start_date || reportStartDate) + ' s/d ' + (plSummary.end_date || reportEndDate)"></span>
                                    <span class="text-[11px] text-slate-500 font-tabular" x-text="'· ' + (plSummary.transaction_count || 0) + ' transaksi lunas'"></span>
                                </div>
                                <div class="flex flex-wrap items-baseline gap-2.5">
                                    <span class="text-xl sm:text-2xl font-extrabold font-tabular"
                                        :class="Number(plSummary.net_profit || 0) < 0 ? 'text-rose-700' : 'text-[#0D2620]'"
                                        x-text="formatRupiah(plSummary.net_profit || 0)"></span>
                                    <span class="text-xs font-semibold"
                                        :class="Number(plSummary.net_profit || 0) < 0 ? 'text-rose-700' : 'text-[#0D7A5F]'"
                                        x-text="'Margin Bersih ' + (plSummary.net_margin_percentage ?? 0) + '% · Rasio Beban ' + (plSummary.expense_ratio_percentage ?? 0) + '%'"></span>
                                </div>
                                <p x-show="Number(plSummary.net_profit || 0) < 0" class="text-[11px] text-rose-700 font-medium" x-cloak>
                                    Usaha membutuhkan tambahan laba kotor sebesar <strong class="font-tabular" x-text="formatRupiah(plSummary.break_even_gap || 0)"></strong> lagi agar kembali impas (Break-Even).
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <button x-show="isOptInFeatureActive('feature_expenses_cashflow')" type="button" @click="openExpenseModalWithPreset('Listrik & PLN', 'utilities')"
                                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-xs font-bold transition shadow-xs">
                                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                                    <span>Catat Biaya (Listrik / Gaji / Sewa)</span>
                                </button>
                                <button x-show="!isOptInFeatureActive('feature_expenses_cashflow')" type="button" @click="enableExpensesCashflowFeature()"
                                    class="px-3.5 py-2 bg-[#0D2620] hover:bg-[#173A31] text-white rounded-md text-xs font-bold transition shadow-xs" x-cloak>
                                    Aktifkan Pencatatan Listrik / Gaji / Sewa
                                </button>
                            </div>
                        </div>

                        <!-- 4 Top KPI Cards -->
                        <div class="shrink-0 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 bg-white border border-slate-200 rounded-lg divide-y sm:divide-y-0 sm:divide-x divide-slate-200">
                            <div class="p-4">
                                <span class="text-[11px] font-semibold text-slate-500">Omset Usaha Bersih (Net Sales)</span>
                                <div class="text-lg font-bold text-slate-900 mt-0.5 font-tabular" x-text="formatRupiah(plSummary.total_revenue || 0)"></div>
                                <div class="text-[11px] text-slate-400 mt-0.5 font-tabular" x-text="'Kotor: ' + formatRupiah(plSummary.gross_sales || 0) + ' · Diskon: -' + formatRupiah(plSummary.total_discount || 0)"></div>
                            </div>
                            <div class="p-4">
                                <span class="text-[11px] font-semibold text-slate-500">Total HPP (Modal Terjual)</span>
                                <div class="text-lg font-bold text-slate-700 mt-0.5 font-tabular" x-text="formatRupiah(plSummary.total_cogs || 0)"></div>
                                <div class="text-[11px] text-slate-400 mt-0.5 font-tabular" x-text="'Laba Kotor: ' + formatRupiah(plSummary.total_gross_profit || 0) + ' (' + (plSummary.gross_margin_percentage ?? plSummary.profit_margin_percentage ?? 0) + '%)'"></div>
                            </div>
                            <div class="p-4">
                                <span class="text-[11px] font-semibold text-slate-500">Total Beban Operasional &amp; Gaji</span>
                                <div class="text-lg font-bold text-rose-700 mt-0.5 font-tabular" x-text="formatRupiah(plSummary.total_operating_cost || 0)"></div>
                                <div class="text-[11px] text-slate-400 mt-0.5 font-tabular" x-text="'Biaya: ' + formatRupiah(plSummary.total_expenses || 0) + ' · Komisi: ' + formatRupiah(plSummary.total_commission || 0)"></div>
                            </div>
                            <div class="p-4">
                                <span class="text-[11px] font-semibold text-slate-500">Pajak &amp; Piutang (Non-Laba)</span>
                                <div class="text-lg font-bold text-slate-900 mt-0.5 font-tabular" x-text="formatRupiah(plSummary.total_tax_collected || 0)"></div>
                                <div class="text-[11px] text-slate-400 mt-0.5 font-tabular" x-text="'Service: ' + formatRupiah(plSummary.total_service_charge || 0) + ' · Kasbon: ' + formatRupiah(plSummary.total_receivable_outstanding || 0)"></div>
                            </div>
                        </div>

                        <!-- Itemized Income Statement + Expense Category Breakdown -->
                        <div class="shrink-0 grid grid-cols-1 xl:grid-cols-12 gap-4">
                            <!-- Left: Structural Income Statement (Laporan Laba Rugi) -->
                            <div class="xl:col-span-7 min-w-0 bg-white border border-slate-200 rounded-lg overflow-hidden flex flex-col">
                                <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2">
                                    <div>
                                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#0D2620]">Rincian Laporan Laba Rugi (Income Statement)</h3>
                                        <p class="text-[11px] text-slate-500">Struktur perhitungan omset, modal barang/resep, biaya operasional, hingga untung/rugi bersih</p>
                                    </div>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold"
                                        :class="Number(plSummary.net_profit || 0) < 0 ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-[#0D7A5F]'"
                                        x-text="plSummary.profit_status_label || 'Ringkasan P&L'"></span>
                                </div>
                                <div class="divide-y divide-slate-100 text-xs">
                                    <div class="px-4 py-2.5 flex items-center justify-between gap-2">
                                        <div>
                                            <span class="font-semibold text-slate-800">1. Penjualan Kotor (Gross Sales)</span>
                                            <div class="text-[11px] text-slate-400">Total harga jual barang &amp; jasa sebelum diskon</div>
                                        </div>
                                        <span class="font-bold font-tabular text-slate-900" x-text="formatRupiah(plSummary.gross_sales || 0)"></span>
                                    </div>
                                    <div class="px-4 py-2.5 flex items-center justify-between gap-2 text-slate-600">
                                        <span>2. Potongan / Diskon Transaksi</span>
                                        <span class="font-semibold font-tabular text-amber-700" x-text="'- ' + formatRupiah(plSummary.total_discount || 0)"></span>
                                    </div>
                                    <div x-show="Number(plSummary.refund_amount || 0) > 0" class="px-4 py-2.5 flex items-center justify-between gap-2 text-slate-600" x-cloak>
                                        <span x-text="'3. Refund Pelanggan (' + (plSummary.refund_count || 0) + ' transaksi)'"></span>
                                        <span class="font-semibold font-tabular text-rose-700" x-text="'- ' + formatRupiah(plSummary.refund_amount || 0)"></span>
                                    </div>
                                    <div class="px-4 py-2.5 bg-slate-50/80 flex items-center justify-between gap-2">
                                        <div>
                                            <span class="font-bold text-[#0D2620]">A. Omset Usaha Bersih (Net Revenue)</span>
                                            <div class="text-[11px] text-slate-500 font-tabular" x-text="'Produk: ' + formatRupiah(plSummary.product_revenue || 0) + ' · Jasa: ' + formatRupiah(plSummary.service_revenue || 0)"></div>
                                        </div>
                                        <span class="font-bold font-tabular text-slate-900" x-text="formatRupiah(plSummary.total_revenue || 0)"></span>
                                    </div>
                                    <div class="px-4 py-2.5 flex items-center justify-between gap-2 text-slate-700">
                                        <div>
                                            <span class="font-semibold">B. Harga Pokok Penjualan (HPP / Modal Terjual)</span>
                                            <div class="text-[11px] text-slate-400 font-tabular" x-text="'Modal Produk & Resep: ' + formatRupiah(plSummary.product_cogs || 0) + (Number(plSummary.service_cogs || 0) > 0 ? ' · Jasa: ' + formatRupiah(plSummary.service_cogs || 0) : '')"></div>
                                        </div>
                                        <span class="font-semibold font-tabular text-rose-700" x-text="'- ' + formatRupiah(plSummary.total_cogs || 0)"></span>
                                    </div>
                                    <div class="px-4 py-2.5 bg-[#E6F4EF]/50 flex items-center justify-between gap-2">
                                        <div>
                                            <span class="font-bold text-[#0D7A5F]">C. Laba Kotor (Gross Profit)</span>
                                            <div class="text-[11px] text-slate-500 font-tabular" x-text="'Margin Kotor: ' + (plSummary.gross_margin_percentage ?? plSummary.profit_margin_percentage ?? 0) + '%'"></div>
                                        </div>
                                        <span class="font-bold font-tabular text-[#0D7A5F]" x-text="formatRupiah(plSummary.total_gross_profit || 0)"></span>
                                    </div>

                                    <!-- Operating Expenses Breakdown -->
                                    <div class="px-4 py-2 bg-slate-50/50 text-[10px] font-bold uppercase tracking-wider text-slate-500 flex items-center justify-between">
                                        <span>D. Pengurangan Biaya Operasional &amp; Overhead</span>
                                        <span class="font-tabular" x-text="plSummary.expense_count ? (plSummary.expense_count + ' pos biaya') : ''"></span>
                                    </div>
                                    <template x-if="!isOptInFeatureActive('feature_expenses_cashflow')">
                                        <div class="px-4 py-3 bg-amber-50/70 flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-[11px] text-amber-900">Pencatatan biaya listrik, gaji karyawan, air &amp; sewa belum diaktifkan.</span>
                                            <button type="button" @click="enableExpensesCashflowFeature()" class="px-2.5 py-1 bg-amber-700 hover:bg-amber-800 text-white rounded text-[11px] font-bold transition">Aktifkan Sekarang</button>
                                        </div>
                                    </template>
                                    <template x-for="grp in plExpenseGroups" :key="'plgrp-' + grp.cost_group">
                                        <div class="px-4 py-2 pl-6 flex items-center justify-between gap-2 text-slate-700">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500 shrink-0"></span>
                                                <span class="truncate" x-text="grp.label"></span>
                                                <span class="text-[10px] text-slate-400 shrink-0 font-tabular" x-text="'(' + grp.count + ' catatan · ' + grp.share_percentage + '%)'"></span>
                                            </div>
                                            <span class="font-semibold font-tabular text-rose-700 shrink-0" x-text="'- ' + formatRupiah(grp.total)"></span>
                                        </div>
                                    </template>
                                    <div x-show="isOptInFeatureActive('feature_expenses_cashflow') && plExpenseGroups.length === 0" class="px-4 py-2.5 pl-6 text-[11px] text-slate-400 flex items-center justify-between gap-2" x-cloak>
                                        <span>Belum ada biaya listrik, gaji, sewa, atau operasional dicatat pada rentang tanggal ini.</span>
                                        <button type="button" @click="openExpenseModalWithPreset('Gaji Karyawan', 'payroll')" class="text-[#0D7A5F] font-bold hover:underline shrink-0">+ Tambah</button>
                                    </div>
                                    <div x-show="plSummary.commission_feature_enabled || Number(plSummary.total_commission || 0) > 0" class="px-4 py-2 pl-6 flex items-center justify-between gap-2 text-slate-700" x-cloak>
                                        <span>Komisi Layanan Jasa Staf</span>
                                        <span class="font-semibold font-tabular text-amber-700" x-text="'- ' + formatRupiah(plSummary.total_commission || 0)"></span>
                                    </div>
                                    <div x-show="Number(plSummary.waste_loss || 0) > 0" class="px-4 py-2 pl-6 flex items-center justify-between gap-2 text-slate-700" x-cloak>
                                        <span x-text="'Kerugian Bahan Basi / Terbuang (' + (plSummary.waste_count || 0) + ' log)'"></span>
                                        <span class="font-semibold font-tabular text-rose-700" x-text="'- ' + formatRupiah(plSummary.waste_loss || 0)"></span>
                                    </div>
                                    <div class="px-4 py-3.5 flex items-center justify-between gap-2"
                                        :class="Number(plSummary.net_profit || 0) < 0 ? 'bg-rose-50' : 'bg-[#0D2620] text-white'">
                                        <div>
                                            <span class="font-extrabold text-xs sm:text-sm uppercase tracking-wide"
                                                :class="Number(plSummary.net_profit || 0) < 0 ? 'text-rose-800' : 'text-white'"
                                                x-text="Number(plSummary.net_profit || 0) < 0 ? 'E. Kerugian Bersih Usaha (Net Loss)' : 'E. Keuntungan Bersih Usaha (Net Profit)'"></span>
                                            <div class="text-[11px] font-tabular"
                                                :class="Number(plSummary.net_profit || 0) < 0 ? 'text-rose-600' : 'text-emerald-300'"
                                                x-text="'Total Pengurang Operasional: ' + formatRupiah(plSummary.total_operating_cost || 0) + ' · Net Margin ' + (plSummary.net_margin_percentage ?? 0) + '%'"></div>
                                        </div>
                                        <span class="text-base sm:text-lg font-extrabold font-tabular"
                                            :class="Number(plSummary.net_profit || 0) < 0 ? 'text-rose-700' : 'text-emerald-300'"
                                            x-text="formatRupiah(plSummary.net_profit || 0)"></span>
                                    </div>
                                    <!-- Non-operating / Audit footnotes -->
                                    <div class="px-4 py-2.5 bg-slate-50 text-[11px] text-slate-500 flex flex-wrap gap-x-4 gap-y-1 font-tabular">
                                        <span x-text="'Nota Void / Batal: ' + (plSummary.void_count || 0) + ' (' + formatRupiah(plSummary.void_amount || 0) + ')'"></span>
                                        <span x-text="'Pembulatan: ' + formatRupiah(plSummary.total_rounding || 0)"></span>
                                        <span x-text="'Kas Laci (+Masuk/-Keluar): +' + formatRupiah(plSummary.cash_in_drawer || 0) + ' / -' + formatRupiah(plSummary.cash_out_drawer || 0)"></span>
                                        <span x-show="Number(plSummary.stock_adjustment_loss_info || 0) > 0" x-text="'Info Selisih Stok Opname Turun: ' + formatRupiah(plSummary.stock_adjustment_loss_info || 0)" x-cloak></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Right: Categorized Operating Expense & Quick Record Panel -->
                            <div class="xl:col-span-5 min-w-0 bg-white border border-slate-200 rounded-lg overflow-hidden flex flex-col">
                                <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2">
                                    <div>
                                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#0D2620]">Rincian Beban Operasional</h3>
                                        <p class="text-[11px] text-slate-500">Proporsi gaji, listrik, air, sewa &amp; biaya harian</p>
                                    </div>
                                    <button type="button" @click="setTab('expenses')" x-show="isOptInFeatureActive('feature_expenses_cashflow')"
                                        class="text-[11px] font-bold text-[#0D7A5F] hover:underline shrink-0" x-cloak>Kelola Semua →</button>
                                </div>
                                <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                                    <div class="space-y-2.5">
                                        <!-- Highlight 4 main expense pillars -->
                                        <div class="grid grid-cols-2 gap-2 text-xs">
                                            <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200/80">
                                                <div class="text-[10px] font-bold uppercase text-slate-500">Gaji &amp; SDM</div>
                                                <div class="text-sm font-bold text-[#0D2620] font-tabular mt-0.5" x-text="formatRupiah(plSummary.payroll_expenses || 0)"></div>
                                            </div>
                                            <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200/80">
                                                <div class="text-[10px] font-bold uppercase text-slate-500">Listrik, Air &amp; Wi-Fi</div>
                                                <div class="text-sm font-bold text-[#0D2620] font-tabular mt-0.5" x-text="formatRupiah(plSummary.utility_expenses || 0)"></div>
                                            </div>
                                            <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200/80">
                                                <div class="text-[10px] font-bold uppercase text-slate-500">Sewa &amp; Gedung</div>
                                                <div class="text-sm font-bold text-[#0D2620] font-tabular mt-0.5" x-text="formatRupiah(plSummary.rent_expenses || 0)"></div>
                                            </div>
                                            <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200/80">
                                                <div class="text-[10px] font-bold uppercase text-slate-500">Operasional &amp; Lainnya</div>
                                                <div class="text-sm font-bold text-[#0D2620] font-tabular mt-0.5" x-text="formatRupiah(Math.max(0, Number(plSummary.total_expenses || 0) - Number(plSummary.payroll_expenses || 0) - Number(plSummary.utility_expenses || 0) - Number(plSummary.rent_expenses || 0)))"></div>
                                            </div>
                                        </div>

                                        <!-- Specific category bars -->
                                        <div class="pt-1 space-y-2 max-h-[210px] overflow-y-auto custom-scrollbar pr-1">
                                            <template x-for="cat in plExpenseCategories" :key="'plcat-' + cat.category">
                                                <div class="space-y-1">
                                                    <div class="flex items-center justify-between text-[11px]">
                                                        <span class="font-semibold text-slate-700 truncate pr-2" x-text="cat.category + ' (' + cat.count + ')'"></span>
                                                        <span class="font-bold font-tabular text-rose-700 shrink-0" x-text="formatRupiah(cat.total) + ' · ' + cat.share_percentage + '%'"></span>
                                                    </div>
                                                    <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                                        <div class="h-full bg-rose-500 rounded-full" :style="'width: ' + Math.min(100, Math.max(4, Number(cat.share_percentage || 0))) + '%'"></div>
                                                    </div>
                                                </div>
                                            </template>
                                            <div x-show="plExpenseCategories.length === 0" class="py-5 text-center text-[11px] text-slate-400">
                                                Belum ada rincian beban per kategori pada periode ini.
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 1-click expense shortcuts -->
                                    <div class="pt-2 border-t border-slate-100">
                                        <div class="text-[10px] font-bold uppercase text-slate-400 mb-1.5">Catat Cepat Biaya Usaha</div>
                                        <div class="flex flex-wrap gap-1.5">
                                            <button type="button" @click="openExpenseModalWithPreset('Gaji Karyawan', 'payroll')" class="inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded border border-slate-200 hover:border-[#0D7A5F] hover:bg-[#E6F4EF]/50 text-[11px] font-semibold leading-none text-slate-700 transition"><svg class="w-3 h-3 text-slate-500 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Gaji</span></button>
                                            <button type="button" @click="openExpenseModalWithPreset('Listrik & PLN', 'utilities')" class="inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded border border-slate-200 hover:border-[#0D7A5F] hover:bg-[#E6F4EF]/50 text-[11px] font-semibold leading-none text-slate-700 transition"><svg class="w-3 h-3 text-slate-500 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Listrik</span></button>
                                            <button type="button" @click="openExpenseModalWithPreset('Air (PDAM)', 'utilities')" class="inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded border border-slate-200 hover:border-[#0D7A5F] hover:bg-[#E6F4EF]/50 text-[11px] font-semibold leading-none text-slate-700 transition"><svg class="w-3 h-3 text-slate-500 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Air</span></button>
                                            <button type="button" @click="openExpenseModalWithPreset('Internet & Wi-Fi', 'utilities')" class="inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded border border-slate-200 hover:border-[#0D7A5F] hover:bg-[#E6F4EF]/50 text-[11px] font-semibold leading-none text-slate-700 transition"><svg class="w-3 h-3 text-slate-500 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Wi-Fi</span></button>
                                            <button type="button" @click="openExpenseModalWithPreset('Sewa Tempat / Ruko', 'rent')" class="inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded border border-slate-200 hover:border-[#0D7A5F] hover:bg-[#E6F4EF]/50 text-[11px] font-semibold leading-none text-slate-700 transition"><svg class="w-3 h-3 text-slate-500 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Sewa</span></button>
                                            <button type="button" @click="openExpenseModalWithPreset('Kemasan & Perlengkapan', 'supplies')" class="inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded border border-slate-200 hover:border-[#0D7A5F] hover:bg-[#E6F4EF]/50 text-[11px] font-semibold leading-none text-slate-700 transition"><svg class="w-3 h-3 text-slate-500 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Kemasan</span></button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Daily Profit vs Expense Trend Chart -->
                        <div x-show="(profitData.daily_breakdown || []).length > 0" class="shrink-0 bg-white border border-slate-200 rounded-lg p-4" x-cloak>
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                <div>
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#0D2620]">Grafik Tren Laba Kotor, Biaya Operasional &amp; Laba Bersih Harian</h3>
                                    <p class="text-[11px] text-slate-500">Pantau hari mana usaha mencetak profit maksimal atau terbebani tagihan besar (gaji/sewa/listrik)</p>
                                </div>
                                <span class="text-[11px] font-tabular text-slate-400" x-text="(profitData.daily_breakdown || []).length + ' hari aktif'"></span>
                            </div>
                            <div class="h-56 w-full overflow-hidden">
                                <canvas id="profitTrendChart"></canvas>
                            </div>
                        </div>

                        <!-- Multi-Outlet Profit Comparison (when >1 outlet) -->
                        <div x-show="plOutletBreakdown.length > 1" class="shrink-0 bg-white border border-slate-200 rounded-lg overflow-hidden" x-cloak>
                            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                                <span class="text-xs font-bold uppercase tracking-wider text-[#0D2620]">Performa Untung / Rugi per Outlet Cabang</span>
                                <span class="text-[11px] text-slate-500" x-text="plOutletBreakdown.length + ' outlet'"></span>
                            </div>
                            <div class="overflow-y-auto overflow-x-hidden md:overflow-x-auto">
                                <!-- Mobile Card List -->
                                <div class="md:hidden divide-y divide-slate-100">
                                    <template x-for="ob in plOutletBreakdown" :key="'mplob-' + ob.outlet_id">
                                        <div class="p-3.5 space-y-2 bg-white">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="min-w-0">
                                                    <div class="font-bold text-slate-900 text-xs truncate" x-text="ob.outlet_name"></div>
                                                    <div class="text-[10.5px] text-slate-500 font-tabular" x-text="ob.transaction_count + ' nota · Omset ' + formatRupiah(ob.net_revenue)"></div>
                                                </div>
                                                <div class="text-right shrink-0">
                                                    <span class="block text-[10px] text-slate-400">Laba Bersih</span>
                                                    <span class="font-bold font-tabular text-xs" :class="Number(ob.net_profit || 0) < 0 ? 'text-rose-700' : 'text-[#0D2620]'" x-text="formatRupiah(ob.net_profit) + ' (' + ob.net_margin_percentage + '%)'"></span>
                                                </div>
                                            </div>
                                            <div class="grid grid-cols-3 gap-2 rounded-lg bg-[#F7FAF9] border border-slate-100 px-3 py-2 text-[11px]">
                                                <div class="min-w-0">
                                                    <span class="block text-[10px] text-slate-400">HPP Modal</span>
                                                    <span class="font-semibold font-tabular text-slate-700 truncate block" x-text="formatRupiah(ob.total_cogs)"></span>
                                                </div>
                                                <div class="min-w-0">
                                                    <span class="block text-[10px] text-slate-400">Laba Kotor</span>
                                                    <span class="font-semibold font-tabular text-[#0D7A5F] truncate block" x-text="formatRupiah(ob.gross_profit)"></span>
                                                </div>
                                                <div class="min-w-0 text-right">
                                                    <span class="block text-[10px] text-slate-400">Biaya &amp; Komisi</span>
                                                    <span class="font-semibold font-tabular text-rose-700 truncate block" x-text="formatRupiah(Number(ob.total_expenses || 0) + Number(ob.total_commission || 0) + Number(ob.waste_loss || 0))"></span>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <table class="hidden md:table w-full min-w-[680px] text-left text-xs border-collapse">
                                    <thead class="bg-slate-50/70 text-slate-500 text-[11px] font-semibold border-b border-slate-200">
                                        <tr>
                                            <th class="py-2 px-4">Outlet Cabang</th>
                                            <th class="py-2 px-4 text-center">Nota</th>
                                            <th class="py-2 px-4 text-right">Omset Bersih</th>
                                            <th class="py-2 px-4 text-right">HPP Modal</th>
                                            <th class="py-2 px-4 text-right">Laba Kotor</th>
                                            <th class="py-2 px-4 text-right">Biaya &amp; Komisi</th>
                                            <th class="py-2 px-4 text-right">Laba / Rugi Bersih</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <template x-for="ob in plOutletBreakdown" :key="'plob-' + ob.outlet_id">
                                            <tr class="hover:bg-slate-50/70">
                                                <td class="py-2.5 px-4 font-semibold text-slate-900" x-text="ob.outlet_name"></td>
                                                <td class="py-2.5 px-4 text-center font-tabular" x-text="ob.transaction_count"></td>
                                                <td class="py-2.5 px-4 text-right font-tabular" x-text="formatRupiah(ob.net_revenue)"></td>
                                                <td class="py-2.5 px-4 text-right font-tabular text-slate-600" x-text="formatRupiah(ob.total_cogs)"></td>
                                                <td class="py-2.5 px-4 text-right font-tabular text-[#0D7A5F] font-semibold" x-text="formatRupiah(ob.gross_profit)"></td>
                                                <td class="py-2.5 px-4 text-right font-tabular text-rose-700" x-text="formatRupiah(Number(ob.total_expenses || 0) + Number(ob.total_commission || 0) + Number(ob.waste_loss || 0))"></td>
                                                <td class="py-2.5 px-4 text-right font-bold font-tabular" :class="Number(ob.net_profit || 0) < 0 ? 'text-rose-700' : 'text-[#0D2620]'" x-text="formatRupiah(ob.net_profit) + ' (' + ob.net_margin_percentage + '%)'"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="shrink-0 min-h-[340px] flex flex-col bg-white rounded-lg border border-slate-200 overflow-hidden">
                            <div class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden md:overflow-x-auto custom-scrollbar">
                                <!-- Mobile Card List -->
                                <div class="md:hidden divide-y divide-slate-100">
                                    <template x-for="item in paginatedReportRows" :key="'mr1-' + item.product_name">
                                        <div class="p-3.5 space-y-2 bg-white">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                        <span class="font-bold text-slate-900 text-xs truncate" x-text="item.product_name"></span>
                                                        <span x-show="item.item_type === 'service'" class="px-1.5 py-0.5 rounded bg-emerald-50 text-[#0D7A5F] text-[9.5px] font-bold uppercase" x-cloak>Jasa</span>
                                                    </div>
                                                    <div class="text-[11px] text-slate-500 font-tabular mt-0.5" x-text="'Terjual: ' + item.qty_sold + ' · Omset ' + formatRupiah(item.total_revenue)"></div>
                                                </div>
                                                <div class="text-right shrink-0">
                                                    <span class="block text-[10px] text-slate-400">Laba Kotor</span>
                                                    <span class="font-bold font-tabular text-xs text-[#0D7A5F]" x-text="formatRupiah(item.gross_profit)"></span>
                                                </div>
                                            </div>
                                            <div class="grid grid-cols-3 gap-2 rounded-lg bg-[#F7FAF9] border border-slate-100 px-3 py-1.5 text-[11px]">
                                                <div class="min-w-0">
                                                    <span class="block text-[10px] text-slate-400">HPP</span>
                                                    <span class="font-semibold font-tabular text-slate-700 truncate block" x-text="formatRupiah(item.avg_buy_price)"></span>
                                                </div>
                                                <div class="min-w-0">
                                                    <span class="block text-[10px] text-slate-400">Jual</span>
                                                    <span class="font-semibold font-tabular text-slate-700 truncate block" x-text="formatRupiah(item.avg_sell_price)"></span>
                                                </div>
                                                <div class="min-w-0 text-right">
                                                    <span class="block text-[10px] text-slate-400">Margin</span>
                                                    <span class="font-bold font-tabular text-[#0D7A5F]" x-text="(item.margin_percentage ?? (Number(item.total_revenue) > 0 ? Math.round((Number(item.gross_profit)/Number(item.total_revenue))*1000)/10 : 0)) + '%'"></span>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                    <div x-show="filteredReportRows.length === 0" class="py-10 text-center text-xs text-slate-400">Belum ada penjualan yang cocok pada rentang tanggal ini.</div>
                                </div>

                                <table class="hidden md:table w-full min-w-[640px] text-left text-xs border-collapse">
                                    <thead class="bg-slate-50 text-slate-500 text-[11px] font-semibold border-b border-slate-200 sticky top-0 z-10">
                                        <tr>
                                            <th class="py-2.5 px-4">Produk / Jasa</th>
                                            <th class="py-2.5 px-4 text-center">Terjual</th>
                                            <th class="py-2.5 px-4 text-right">HPP</th>
                                            <th class="py-2.5 px-4 text-right">Harga Jual</th>
                                            <th class="py-2.5 px-4 text-right">Omset</th>
                                            <th class="py-2.5 px-4 text-right">Laba Kotor (Margin)</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 text-[#0D2620]">
                                        <template x-for="item in paginatedReportRows" :key="item.product_name">
                                            <tr class="hover:bg-slate-50/70">
                                                <td class="py-3 px-4 font-semibold text-slate-900">
                                                    <span x-text="item.product_name"></span>
                                                    <span x-show="item.item_type === 'service'" class="ml-1.5 px-1.5 py-0.5 rounded bg-emerald-50 text-[#0D7A5F] text-[10px] font-bold uppercase" x-cloak>Jasa</span>
                                                </td>
                                                <td class="py-3 px-4 text-center font-bold font-tabular" x-text="item.qty_sold"></td>
                                                <td class="py-3 px-4 text-right font-tabular text-slate-600" x-text="formatRupiah(item.avg_buy_price)"></td>
                                                <td class="py-3 px-4 text-right font-tabular text-slate-600" x-text="formatRupiah(item.avg_sell_price)"></td>
                                                <td class="py-3 px-4 text-right font-tabular" x-text="formatRupiah(item.total_revenue)"></td>
                                                <td class="py-3 px-4 text-right font-bold font-tabular text-[#0D7A5F]">
                                                    <span x-text="formatRupiah(item.gross_profit)"></span>
                                                    <span class="text-[10px] font-semibold text-slate-400 ml-1" x-text="'(' + (item.margin_percentage ?? (Number(item.total_revenue) > 0 ? Math.round((Number(item.gross_profit)/Number(item.total_revenue))*1000)/10 : 0)) + '%)'"></span>
                                                </td>
                                            </tr>
                                        </template>
                                        <tr x-show="filteredReportRows.length === 0">
                                            <td colspan="6" class="py-10 text-center text-xs text-slate-400">Belum ada penjualan yang cocok pada rentang tanggal ini.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <!-- Canonical Pagination Bar -->
                            <div class="shrink-0 bg-white border-t border-slate-200 px-5 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                                <div class="flex items-center gap-3 text-slate-500">
                                    <span x-text="repPaginationRangeLabel"></span>
                                    <div class="relative" @click.outside="if (openDropdown === 'repPageSize') openDropdown = null">
                                        <button type="button" @click="toggleDropdown('repPageSize')" class="inline-flex items-center justify-center px-2.5 py-1 bg-slate-50 border border-slate-200 rounded text-[11px] font-medium text-slate-700 gap-1.5">
                                            <span x-text="repPerPage + ' / hal'"></span>
                                            <svg class="w-3 h-3 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                        </button>
                                        <div x-show="openDropdown === 'repPageSize'" x-transition class="absolute bottom-full left-0 mb-1.5 w-24 bg-white border border-slate-200 rounded-md shadow-lg z-40 py-1">
                                            <template x-for="sz in [5, 10, 20, 50]" :key="'rp1-' + sz">
                                                <button type="button" @click="repPerPage = sz; repPage = 1; openDropdown = null" class="w-full px-3 py-1.5 text-left text-[11px] flex items-center justify-between hover:bg-slate-50" :class="repPerPage === sz ? 'font-semibold text-emerald-700 bg-slate-50' : 'text-slate-700'">
                                                    <span x-text="sz + ' baris'"></span><span x-show="repPerPage === sz">✓</span>
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1">
                                    <button type="button" @click="if (repPage > 1) repPage--" :disabled="repPage <= 1" class="inline-flex items-center justify-center h-7 px-2.5 rounded border border-slate-200 bg-white text-slate-600 font-medium leading-none disabled:opacity-40 hover:bg-slate-50 transition">‹ Prev</button>
                                    <template x-for="(pg, idx) in getPageNumbers(repPage, repTotalPages)" :key="'rp1g-' + idx + '-' + pg">
                                        <button type="button" @click="if (typeof pg === 'number') repPage = pg" :disabled="typeof pg !== 'number'"
                                            class="w-7 h-7 inline-flex items-center justify-center rounded text-[11px] font-semibold leading-none transition"
                                            :class="repPage === pg ? 'bg-slate-900 text-white' : (typeof pg === 'number' ? 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' : 'text-slate-400 cursor-default')"
                                            x-text="pg"></button>
                                    </template>
                                    <button type="button" @click="if (repPage < repTotalPages) repPage++" :disabled="repPage >= repTotalPages" class="inline-flex items-center justify-center h-7 px-2.5 rounded border border-slate-200 bg-white text-slate-600 font-medium leading-none disabled:opacity-40 hover:bg-slate-50 transition">Next ›</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Cashier Shift Audit View (Owner & Admin if allowed — Separate from Omset) -->
                <template x-if="reportSubTab === 'shifts' && (user.role === 'owner' || hasFeature('admin_view_shift_history'))">
                    <div class="flex-1 min-h-[300px] lg:min-h-0 flex flex-col bg-white rounded-lg border border-slate-200 overflow-hidden">
                        <div class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden md:overflow-x-auto custom-scrollbar">
                            <!-- Mobile Card List -->
                            <div class="md:hidden divide-y divide-slate-100">
                                <template x-for="sh in paginatedShiftHistory" :key="'msh-' + sh.id">
                                    <div class="p-3.5 space-y-2 bg-white">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0 flex-1">
                                                <div class="font-bold text-slate-900 text-xs truncate" x-text="(sh.cashier ? sh.cashier.name : '-') + (sh.outlet ? ' · ' + sh.outlet.name : '')"></div>
                                                <div class="text-[10.5px] text-slate-400 font-tabular mt-0.5" x-text="formatDate(sh.opened_at) + (sh.closed_at ? ' – ' + formatDate(sh.closed_at) : ' (Masih Buka)')"></div>
                                                <div x-show="sh.notes" class="text-[10px] text-slate-500 mt-0.5" x-text="sh.notes"></div>
                                            </div>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase shrink-0"
                                                :class="sh.status === 'open' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                                                x-text="sh.status === 'open' ? 'Aktif' : 'Ditutup'"></span>
                                        </div>
                                        <div class="grid grid-cols-2 gap-2 rounded-lg bg-[#F7FAF9] border border-slate-100 px-3 py-2 text-[11px]">
                                            <div class="min-w-0">
                                                <span class="block text-[10px] text-slate-400">Kas Awal</span>
                                                <span class="font-semibold font-tabular text-slate-700 truncate block" x-text="formatRupiah(sh.initial_cash)"></span>
                                            </div>
                                            <div class="min-w-0 text-right">
                                                <span class="block text-[10px] text-slate-400">Penjualan Tunai</span>
                                                <span class="font-bold font-tabular text-slate-900 truncate block" x-text="formatRupiah(sh.cash_sales_total)"></span>
                                            </div>
                                            <div class="min-w-0">
                                                <span class="block text-[10px] text-slate-400">Non-Tunai</span>
                                                <span class="font-semibold font-tabular text-slate-700 truncate block" x-text="formatRupiah(sh.non_cash_sales_total)"></span>
                                            </div>
                                            <div class="min-w-0 text-right">
                                                <span class="block text-[10px] text-slate-400" x-text="sh.status === 'closed' ? 'Kas Aktual / Selisih' : 'Status Laci'"></span>
                                                <span class="font-bold font-tabular truncate block" :class="Number(sh.cash_variance || 0) === 0 ? 'text-emerald-700' : 'text-rose-600'"
                                                    x-text="sh.status === 'closed' ? (formatRupiah(sh.actual_cash) + ' (' + formatRupiah(sh.cash_variance) + ')') : 'Berjalan'"></span>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                                <div x-show="filteredShiftHistory.length === 0" class="py-10 text-center text-xs text-slate-400">Belum ada riwayat shift kasir yang cocok.</div>
                            </div>

                            <table class="hidden md:table w-full min-w-[740px] text-left text-xs border-collapse">
                                <thead class="bg-slate-50 text-slate-500 text-[11px] font-semibold border-b border-slate-200 sticky top-0 z-10">
                                    <tr>
                                        <th class="py-2.5 px-4">Kasir &amp; Waktu Shift</th>
                                        <th class="py-2.5 px-4">Outlet</th>
                                        <th class="py-2.5 px-4 text-right">Kas Awal</th>
                                        <th class="py-2.5 px-4 text-right">Penjualan Tunai</th>
                                        <th class="py-2.5 px-4 text-right">Non-Tunai</th>
                                        <th class="py-2.5 px-4 text-right">Kas Aktual</th>
                                        <th class="py-2.5 px-4 text-right">Selisih</th>
                                        <th class="py-2.5 px-4 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-[#0D2620]">
                                    <template x-for="sh in paginatedShiftHistory" :key="sh.id">
                                        <tr class="hover:bg-slate-50/70">
                                            <td class="py-3 px-4">
                                                <div class="font-semibold text-slate-900" x-text="sh.cashier ? sh.cashier.name : '-'"></div>
                                                <div class="text-[11px] text-slate-400" x-text="formatDate(sh.opened_at) + (sh.closed_at ? ' – ' + formatDate(sh.closed_at) : ' (Masih Buka)')"></div>
                                                <div x-show="sh.notes" class="text-[10px] text-slate-500 mt-0.5" x-text="sh.notes"></div>
                                            </td>
                                            <td class="py-3 px-4 text-slate-600" x-text="sh.outlet ? sh.outlet.name : '-'"></td>
                                            <td class="py-3 px-4 text-right font-tabular text-slate-600" x-text="formatRupiah(sh.initial_cash)"></td>
                                            <td class="py-3 px-4 text-right font-tabular font-semibold text-slate-900" x-text="formatRupiah(sh.cash_sales_total)"></td>
                                            <td class="py-3 px-4 text-right font-tabular text-slate-600" x-text="formatRupiah(sh.non_cash_sales_total)"></td>
                                            <td class="py-3 px-4 text-right font-tabular" x-text="sh.status === 'closed' ? formatRupiah(sh.actual_cash) : '-'"></td>
                                            <td class="py-3 px-4 text-right font-tabular font-bold" :class="Number(sh.cash_variance || 0) === 0 ? 'text-emerald-700' : 'text-rose-600'"
                                                x-text="sh.status === 'closed' ? formatRupiah(sh.cash_variance) : '-'"></td>
                                            <td class="py-3 px-4 text-center">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase"
                                                    :class="sh.status === 'open' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                                                    x-text="sh.status === 'open' ? 'Aktif' : 'Ditutup'"></span>
                                            </td>
                                        </tr>
                                    </template>
                                    <tr x-show="filteredShiftHistory.length === 0">
                                        <td colspan="8" class="py-10 text-center text-xs text-slate-400">Belum ada riwayat shift kasir yang cocok.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <!-- Canonical Pagination Bar -->
                        <div class="shrink-0 bg-white border-t border-slate-200 px-5 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div class="flex items-center gap-3 text-slate-500">
                                <span x-text="shiftPaginationRangeLabel"></span>
                                <div class="relative" @click.outside="if (openDropdown === 'shiftPageSize') openDropdown = null">
                                    <button type="button" @click="toggleDropdown('shiftPageSize')" class="inline-flex items-center justify-center px-2.5 py-1 bg-slate-50 border border-slate-200 rounded text-[11px] font-medium text-slate-700 gap-1.5">
                                        <span x-text="shiftPerPage + ' / hal'"></span>
                                        <svg class="w-3 h-3 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                    </button>
                                    <div x-show="openDropdown === 'shiftPageSize'" x-transition class="absolute bottom-full left-0 mb-1.5 w-24 bg-white border border-slate-200 rounded-md shadow-lg z-40 py-1">
                                        <template x-for="sz in [5, 10, 20, 50]" :key="'shp-' + sz">
                                            <button type="button" @click="shiftPerPage = sz; shiftPage = 1; openDropdown = null" class="w-full px-3 py-1.5 text-left text-[11px] flex items-center justify-between hover:bg-slate-50" :class="shiftPerPage === sz ? 'font-semibold text-emerald-700 bg-slate-50' : 'text-slate-700'">
                                                <span x-text="sz + ' baris'"></span><span x-show="shiftPerPage === sz">✓</span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-1">
                                <button type="button" @click="if (shiftPage > 1) shiftPage--" :disabled="shiftPage <= 1" class="inline-flex items-center justify-center h-7 px-2.5 rounded border border-slate-200 bg-white text-slate-600 font-medium leading-none disabled:opacity-40 hover:bg-slate-50 transition">‹ Prev</button>
                                <template x-for="(pg, idx) in getPageNumbers(shiftPage, shiftTotalPages)" :key="'shpg-' + idx + '-' + pg">
                                    <button type="button" @click="if (typeof pg === 'number') shiftPage = pg" :disabled="typeof pg !== 'number'"
                                        class="w-7 h-7 inline-flex items-center justify-center rounded text-[11px] font-semibold leading-none transition"
                                        :class="shiftPage === pg ? 'bg-slate-900 text-white' : (typeof pg === 'number' ? 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' : 'text-slate-400 cursor-default')"
                                        x-text="pg"></button>
                                </template>
                                <button type="button" @click="if (shiftPage < shiftTotalPages) shiftPage++" :disabled="shiftPage >= shiftTotalPages" class="inline-flex items-center justify-center h-7 px-2.5 rounded border border-slate-200 bg-white text-slate-600 font-medium leading-none disabled:opacity-40 hover:bg-slate-50 transition">Next ›</button>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Admin Operational Sales View (No HPP/Margin exposure) -->
                <template x-if="user.role === 'admin' && reportSubTab === 'summary' && hasFeature('admin_view_sales_report')">
                    <div class="flex-1 min-h-0 flex flex-col gap-4 lg:overflow-hidden">
                        <div class="shrink-0 grid grid-cols-1 sm:grid-cols-3 bg-white border border-slate-200 rounded-lg divide-y sm:divide-y-0 sm:divide-x divide-slate-200">
                            <div class="p-4">
                                <span class="text-[11px] font-semibold text-slate-500">Total Omset Penjualan</span>
                                <div class="text-lg font-bold text-slate-900 mt-0.5 font-tabular" x-text="formatRupiah(salesReportData.summary ? salesReportData.summary.total_sales : 0)"></div>
                            </div>
                            <div class="p-4">
                                <span class="text-[11px] font-semibold text-slate-500">Jumlah Transaksi</span>
                                <div class="text-lg font-bold text-slate-900 mt-0.5 font-tabular" x-text="salesReportData.summary ? salesReportData.summary.total_transactions : 0"></div>
                            </div>
                            <div class="p-4">
                                <span class="text-[11px] font-semibold text-slate-500">Total Pajak Tercatat</span>
                                <div class="text-lg font-bold text-slate-600 mt-0.5 font-tabular" x-text="formatRupiah(salesReportData.summary ? salesReportData.summary.total_tax : 0)"></div>
                            </div>
                        </div>

                        <div class="flex-1 min-h-[300px] lg:min-h-0 flex flex-col bg-white rounded-lg border border-slate-200 overflow-hidden">
                            <div class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden md:overflow-x-auto custom-scrollbar">
                                <!-- Mobile Card List -->
                                <div class="md:hidden divide-y divide-slate-100">
                                    <template x-for="tx in paginatedReportRows" :key="'mtx-' + tx.id">
                                        <div class="p-3.5 flex items-start justify-between gap-2.5 bg-white">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="font-bold font-tabular text-slate-900 text-xs" x-text="tx.invoice_number"></span>
                                                    <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-[#0D7A5F] text-[9.5px] font-bold uppercase" x-text="tx.payment ? tx.payment.payment_method : '-'"></span>
                                                </div>
                                                <div class="text-[11px] text-slate-500 mt-0.5 truncate" x-text="(tx.cashier ? tx.cashier.name : '-') + (tx.outlet ? ' · ' + tx.outlet.name : '')"></div>
                                                <div class="text-[10.5px] text-slate-400 font-tabular" x-text="formatDate(tx.created_at)"></div>
                                            </div>
                                            <div class="font-bold font-tabular text-xs text-[#0D2620] shrink-0" x-text="formatRupiah(tx.total_amount)"></div>
                                        </div>
                                    </template>
                                    <div x-show="filteredReportRows.length === 0" class="py-10 text-center text-xs text-slate-400">Belum ada transaksi yang cocok pada rentang tanggal ini.</div>
                                </div>

                                <table class="hidden md:table w-full min-w-[600px] text-left text-xs border-collapse">
                                    <thead class="bg-slate-50 text-slate-500 text-[11px] font-semibold border-b border-slate-200 sticky top-0 z-10">
                                        <tr>
                                            <th class="py-2.5 px-4">Invoice</th>
                                            <th class="py-2.5 px-4">Waktu</th>
                                            <th class="py-2.5 px-4">Kasir &amp; Outlet</th>
                                            <th class="py-2.5 px-4">Metode</th>
                                            <th class="py-2.5 px-4 text-right">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 text-[#0D2620]">
                                        <template x-for="tx in paginatedReportRows" :key="tx.id">
                                            <tr class="hover:bg-slate-50/70">
                                                <td class="py-3 px-4 font-tabular font-semibold text-slate-900" x-text="tx.invoice_number"></td>
                                                <td class="py-3 px-4 text-slate-500" x-text="formatDate(tx.created_at)"></td>
                                                <td class="py-3 px-4" x-text="(tx.cashier ? tx.cashier.name : '-') + (tx.outlet ? ' · ' + tx.outlet.name : '')"></td>
                                                <td class="py-3 px-4 uppercase font-semibold text-[#0D7A5F]" x-text="tx.payment ? tx.payment.payment_method : '-'"></td>
                                                <td class="py-3 px-4 text-right font-tabular font-bold" x-text="formatRupiah(tx.total_amount)"></td>
                                            </tr>
                                        </template>
                                        <tr x-show="filteredReportRows.length === 0">
                                            <td colspan="5" class="py-10 text-center text-xs text-slate-400">Belum ada transaksi yang cocok pada rentang tanggal ini.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <!-- Canonical Pagination Bar -->
                            <div class="shrink-0 bg-white border-t border-slate-200 px-5 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                                <div class="flex items-center gap-3 text-slate-500">
                                    <span x-text="repPaginationRangeLabel"></span>
                                    <div class="relative" @click.outside="if (openDropdown === 'repPageSizeAdm') openDropdown = null">
                                        <button type="button" @click="toggleDropdown('repPageSizeAdm')" class="inline-flex items-center justify-center px-2.5 py-1 bg-slate-50 border border-slate-200 rounded text-[11px] font-medium text-slate-700 gap-1.5">
                                            <span x-text="repPerPage + ' / hal'"></span>
                                            <svg class="w-3 h-3 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                        </button>
                                        <div x-show="openDropdown === 'repPageSizeAdm'" x-transition class="absolute bottom-full left-0 mb-1.5 w-24 bg-white border border-slate-200 rounded-md shadow-lg z-40 py-1">
                                            <template x-for="sz in [5, 10, 20, 50]" :key="'rp2-' + sz">
                                                <button type="button" @click="repPerPage = sz; repPage = 1; openDropdown = null" class="w-full px-3 py-1.5 text-left text-[11px] flex items-center justify-between hover:bg-slate-50" :class="repPerPage === sz ? 'font-semibold text-emerald-700 bg-slate-50' : 'text-slate-700'">
                                                    <span x-text="sz + ' baris'"></span><span x-show="repPerPage === sz">✓</span>
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1">
                                    <button type="button" @click="if (repPage > 1) repPage--" :disabled="repPage <= 1" class="inline-flex items-center justify-center h-7 px-2.5 rounded border border-slate-200 bg-white text-slate-600 font-medium leading-none disabled:opacity-40 hover:bg-slate-50 transition">‹ Prev</button>
                                    <template x-for="(pg, idx) in getPageNumbers(repPage, repTotalPages)" :key="'rp2g-' + idx + '-' + pg">
                                        <button type="button" @click="if (typeof pg === 'number') repPage = pg" :disabled="typeof pg !== 'number'"
                                            class="w-7 h-7 inline-flex items-center justify-center rounded text-[11px] font-semibold leading-none transition"
                                            :class="repPage === pg ? 'bg-slate-900 text-white' : (typeof pg === 'number' ? 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' : 'text-slate-400 cursor-default')"
                                            x-text="pg"></button>
                                    </template>
                                    <button type="button" @click="if (repPage < repTotalPages) repPage++" :disabled="repPage >= repTotalPages" class="inline-flex items-center justify-center h-7 px-2.5 rounded border border-slate-200 bg-white text-slate-600 font-medium leading-none disabled:opacity-40 hover:bg-slate-50 transition">Next ›</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Sub-Tab: Komisi Jasa Staf (Business+) -->
                <template x-if="user.role === 'owner' && reportSubTab === 'commissions' && isOptInFeatureActive('feature_staff_commission')">
                    <div class="flex-1 min-h-0 flex flex-col gap-4 lg:overflow-hidden">
                        <div class="shrink-0 grid grid-cols-1 sm:grid-cols-2 bg-white border border-slate-200 rounded-lg divide-y sm:divide-y-0 sm:divide-x divide-slate-200">
                            <div class="p-4">
                                <span class="text-[11px] font-semibold text-slate-500">Total Layanan Dikerjakan</span>
                                <div class="text-lg font-bold text-slate-900 mt-0.5 font-tabular" x-text="(commissionData.summary ? commissionData.summary.total_services : 0) + ' layanan'"></div>
                            </div>
                            <div class="p-4">
                                <span class="text-[11px] font-semibold text-slate-500">Total Komisi Staf Periode Ini</span>
                                <div class="text-lg font-bold text-[#0D7A5F] mt-0.5 font-tabular" x-text="formatRupiah(commissionData.summary ? commissionData.summary.total_commission : 0)"></div>
                            </div>
                        </div>
                        <div class="flex-1 min-h-[260px] flex flex-col bg-white rounded-lg border border-slate-200 overflow-hidden">
                            <div class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden md:overflow-x-auto custom-scrollbar">
                                <!-- Mobile Card List -->
                                <div class="md:hidden divide-y divide-slate-100">
                                    <template x-for="cm in filteredCommissionRows" :key="'mcm-' + cm.user_id">
                                        <div class="p-3.5 space-y-2 bg-white">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="min-w-0 flex-1">
                                                    <div class="font-bold text-slate-900 text-xs truncate" x-text="cm.staff_name"></div>
                                                    <div class="text-[11px] text-slate-500" x-text="(cm.job_title || '-') + ' · ' + cm.total_services + ' layanan'"></div>
                                                </div>
                                                <div class="text-right shrink-0">
                                                    <span class="block text-[10px] text-slate-400">Komisi</span>
                                                    <span class="font-bold font-tabular text-xs text-[#0D7A5F]" x-text="formatRupiah(cm.total_commission)"></span>
                                                </div>
                                            </div>
                                            <div class="text-[11px] text-slate-600 font-tabular" x-text="'Total Omset Jasa: ' + formatRupiah(cm.total_service_sales)"></div>
                                        </div>
                                    </template>
                                    <div x-show="filteredCommissionRows.length === 0" class="py-10 px-5 text-center">
                                        <div class="text-xs font-semibold text-slate-700">Belum ada komisi layanan pada periode ini</div>
                                        <p class="text-[11px] text-slate-400 mt-1">Atur % komisi jasa staf di menu Tim &amp; Staf, lalu pilih petugas saat checkout POS.</p>
                                    </div>
                                </div>

                                <table class="hidden md:table w-full min-w-[560px] text-left text-xs border-collapse">
                                    <thead class="bg-slate-50 text-slate-500 text-[11px] font-semibold border-b border-slate-200 sticky top-0 z-10">
                                        <tr>
                                            <th class="py-2.5 px-4">Nama Staf</th>
                                            <th class="py-2.5 px-4">Jabatan</th>
                                            <th class="py-2.5 px-4 text-center">Jml Layanan</th>
                                            <th class="py-2.5 px-4 text-right">Omset Jasa</th>
                                            <th class="py-2.5 px-4 text-right">Komisi Diperoleh</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 text-[#0D2620]">
                                        <template x-for="cm in filteredCommissionRows" :key="'cm-' + cm.user_id">
                                            <tr class="hover:bg-slate-50/70">
                                                <td class="py-3 px-4 font-semibold text-slate-900" x-text="cm.staff_name"></td>
                                                <td class="py-3 px-4 text-slate-500" x-text="cm.job_title || '-'"></td>
                                                <td class="py-3 px-4 text-center font-tabular font-bold" x-text="cm.total_services"></td>
                                                <td class="py-3 px-4 text-right font-tabular" x-text="formatRupiah(cm.total_service_sales)"></td>
                                                <td class="py-3 px-4 text-right font-tabular font-bold text-[#0D7A5F]" x-text="formatRupiah(cm.total_commission)"></td>
                                            </tr>
                                        </template>
                                        <tr x-show="filteredCommissionRows.length === 0">
                                            <td colspan="5" class="py-12 px-6 text-center">
                                                <div class="text-xs font-semibold text-slate-700">Belum ada komisi layanan pada periode ini</div>
                                                <p class="text-[11px] text-slate-400 mt-1">Atur % komisi jasa staf di menu Tim &amp; Staf, lalu pilih petugas saat kasir memproses transaksi jasa.</p>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="shrink-0 bg-white border-t border-slate-200 px-5 py-2.5 flex items-center justify-between text-xs text-slate-500">
                                <span x-text="'Menampilkan ' + filteredCommissionRows.length + ' staf penerima komisi'"></span>
                                <span class="text-[11px] text-slate-400">Komisi otomatis mengurangi estimasi Laba Bersih</span>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Sub-Tab: Piutang / Kasbon Pelanggan (Pro) -->
                <template x-if="reportSubTab === 'receivables' && isOptInFeatureActive('feature_customer_receivables')">
                    <div class="flex-1 min-h-0 flex flex-col gap-4 lg:overflow-hidden">
                        <div class="shrink-0 grid grid-cols-1 sm:grid-cols-2 bg-white border border-slate-200 rounded-lg divide-y sm:divide-y-0 sm:divide-x divide-slate-200">
                            <div class="p-4">
                                <span class="text-[11px] font-semibold text-slate-500">Total Sisa Piutang / Kasbon Belum Lunas</span>
                                <div class="text-lg font-bold text-rose-700 font-tabular mt-0.5" x-text="formatRupiah(receivablesTotalDue)"></div>
                            </div>
                            <div class="p-4 flex items-center justify-between gap-2">
                                <div>
                                    <span class="text-[11px] font-semibold text-slate-500">Nota Piutang Aktif</span>
                                    <div class="text-lg font-bold text-[#0D2620] font-tabular mt-0.5" x-text="receivablesList.length + ' nota'"></div>
                                </div>
                                <button type="button" @click="loadReceivables()" class="px-3 py-1.5 bg-white border border-slate-200 hover:bg-slate-50 rounded-md text-xs font-semibold text-slate-700 transition">Muat Ulang</button>
                            </div>
                        </div>
                        <div class="flex-1 min-h-[260px] flex flex-col bg-white rounded-lg border border-slate-200 overflow-hidden">
                            <div class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden md:overflow-x-auto custom-scrollbar">
                                <!-- Mobile Card List -->
                                <div class="md:hidden divide-y divide-slate-100">
                                    <template x-for="rc in filteredReceivablesList" :key="'mrc-' + rc.id">
                                        <div class="p-3.5 space-y-2.5 bg-white">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                        <span class="font-bold font-tabular text-slate-900 text-xs" x-text="rc.invoice_number"></span>
                                                        <span class="px-1.5 py-0.5 rounded-full text-[9.5px] font-bold uppercase"
                                                            :class="Number(rc.paid_total || 0) > 0 ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-rose-50 text-rose-700 border border-rose-200'"
                                                            x-text="Number(rc.paid_total || 0) > 0 ? 'DP / Cicilan' : 'Belum Bayar'"></span>
                                                    </div>
                                                    <div class="text-[11px] text-slate-700 font-semibold mt-0.5" x-text="rc.customer ? rc.customer.name : 'Pelanggan Umum'"></div>
                                                    <div class="text-[10px] text-slate-400 font-tabular" x-text="formatDate(rc.created_at) + (rc.receivable_due_date ? ' · JT ' + rc.receivable_due_date : '')"></div>
                                                </div>
                                                <button type="button" @click="openPayReceivableModal(rc)" class="shrink-0 px-3 py-1.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-[11px] font-bold transition">Terima Bayar</button>
                                            </div>
                                            <div class="grid grid-cols-3 gap-2 rounded-lg bg-[#F7FAF9] border border-slate-100 px-3 py-2 text-[11px]">
                                                <div class="min-w-0">
                                                    <span class="block text-[10px] text-slate-400">Tagihan</span>
                                                    <span class="font-semibold font-tabular text-slate-700 truncate block" x-text="formatRupiah(rc.total_amount)"></span>
                                                </div>
                                                <div class="min-w-0">
                                                    <span class="block text-[10px] text-slate-400">Sudah Bayar</span>
                                                    <span class="font-semibold font-tabular text-emerald-700 truncate block" x-text="formatRupiah(rc.paid_total)"></span>
                                                </div>
                                                <div class="min-w-0 text-right">
                                                    <span class="block text-[10px] text-slate-400">Sisa Kasbon</span>
                                                    <span class="font-bold font-tabular text-rose-600 truncate block" x-text="formatRupiah(rc.due_amount)"></span>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                    <div x-show="filteredReceivablesList.length === 0" class="py-10 px-5 text-center">
                                        <div class="text-xs font-semibold text-slate-700">Tidak ada piutang / kasbon yang cocok</div>
                                        <p class="text-[11px] text-slate-400 mt-1">Transaksi DP / Kasbon yang dicatat kasir otomatis muncul di daftar ini.</p>
                                    </div>
                                </div>

                                <table class="hidden md:table w-full min-w-[680px] text-left text-xs border-collapse">
                                    <thead class="bg-slate-50 text-slate-500 text-[11px] font-semibold border-b border-slate-200 sticky top-0 z-10">
                                        <tr>
                                            <th class="py-2.5 px-4">Invoice &amp; Tanggal</th>
                                            <th class="py-2.5 px-4">Pelanggan</th>
                                            <th class="py-2.5 px-4 text-center">Status</th>
                                            <th class="py-2.5 px-4 text-right">Total Tagihan</th>
                                            <th class="py-2.5 px-4 text-right">Sudah Bayar</th>
                                            <th class="py-2.5 px-4 text-right">Sisa Kasbon</th>
                                            <th class="py-2.5 px-4 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 text-[#0D2620]">
                                        <template x-for="rc in filteredReceivablesList" :key="'rc-' + rc.id">
                                            <tr class="hover:bg-slate-50/70">
                                                <td class="py-3 px-4">
                                                    <div class="font-bold font-tabular text-slate-900" x-text="rc.invoice_number"></div>
                                                    <div class="text-[10px] text-slate-400" x-text="formatDate(rc.created_at) + (rc.receivable_due_date ? ' · JT ' + rc.receivable_due_date : '')"></div>
                                                </td>
                                                <td class="py-3 px-4">
                                                    <div class="font-semibold" x-text="rc.customer ? rc.customer.name : 'Pelanggan Umum'"></div>
                                                    <div class="text-[10px] text-slate-400" x-text="rc.customer && rc.customer.phone ? rc.customer.phone : ''"></div>
                                                </td>
                                                <td class="py-3 px-4 text-center">
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase"
                                                        :class="Number(rc.paid_total || 0) > 0 ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-rose-50 text-rose-700 border border-rose-200'"
                                                        x-text="Number(rc.paid_total || 0) > 0 ? 'DP / Cicilan' : 'Belum Bayar'"></span>
                                                </td>
                                                <td class="py-3 px-4 text-right font-tabular" x-text="formatRupiah(rc.total_amount)"></td>
                                                <td class="py-3 px-4 text-right font-tabular text-emerald-700" x-text="formatRupiah(rc.paid_total)"></td>
                                                <td class="py-3 px-4 text-right font-tabular font-bold text-rose-600" x-text="formatRupiah(rc.due_amount)"></td>
                                                <td class="py-3 px-4 text-right">
                                                    <button type="button" @click="openPayReceivableModal(rc)" class="px-3 py-1.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-[11px] font-bold transition">Terima Bayar</button>
                                                </td>
                                            </tr>
                                        </template>
                                        <tr x-show="filteredReceivablesList.length === 0">
                                            <td colspan="7" class="py-12 px-6 text-center">
                                                <div class="text-xs font-semibold text-slate-700">Tidak ada piutang / kasbon yang cocok</div>
                                                <p class="text-[11px] text-slate-400 mt-1">Transaksi DP / Kasbon yang dicatat kasir pada layar POS otomatis muncul di daftar penagihan ini.</p>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="shrink-0 bg-white border-t border-slate-200 px-5 py-2.5 flex items-center justify-between text-xs text-slate-500">
                                <span x-text="'Menampilkan ' + filteredReceivablesList.length + ' nota piutang belum lunas'"></span>
                                <span class="text-[11px] text-slate-400">Pembayaran cicilan tunai otomatis masuk kas laci shift</span>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <!-- TAB OPT-IN A: KAS & PENGELUARAN (Starter+) -->
            <div x-show="tab === 'expenses' && isOptInFeatureActive('feature_expenses_cashflow')" class="flex-1 min-h-0 flex flex-col gap-3.5 overflow-y-auto lg:overflow-hidden" x-cloak>
                <div class="bg-white p-3.5 rounded-lg border border-slate-200 flex flex-col xl:flex-row xl:items-end justify-between gap-3 shrink-0">
                    <div class="flex flex-wrap items-end gap-2 sm:gap-3">
                        <div class="flex-1 sm:flex-none min-w-[130px]">
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Dari Tanggal</label>
                            <input type="date" x-model="reportStartDate" class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-md text-xs font-semibold focus:outline-none focus:bg-white focus:border-[#0D7A5F]">
                        </div>
                        <div class="flex-1 sm:flex-none min-w-[130px]">
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Sampai Tanggal</label>
                            <input type="date" x-model="reportEndDate" class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-md text-xs font-semibold focus:outline-none focus:bg-white focus:border-[#0D7A5F]">
                        </div>
                        <button type="button" @click="loadExpenses()" class="w-full sm:w-auto px-4 py-2 sm:py-1.5 sm:h-[30px] bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-md text-xs font-semibold transition">Terapkan</button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 w-full xl:w-auto">
                        <div class="relative flex-1 sm:flex-none" @click.outside="if (openDropdown === 'expTypeFilter') openDropdown = null">
                            <button type="button" @click="toggleDropdown('expTypeFilter')"
                                class="w-full sm:w-auto px-3 py-1.5 bg-slate-50 border border-slate-200 hover:border-slate-300 rounded-md text-xs font-medium text-slate-700 flex items-center gap-2 sm:min-w-[150px] justify-between transition">
                                <span class="truncate" x-text="activeExpenseTypeLabel"></span>
                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="openDropdown === 'expTypeFilter' ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div x-show="openDropdown === 'expTypeFilter'" x-transition class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-48 bg-white border border-slate-200 rounded-lg shadow-lg z-40 py-1">
                                <template x-for="opt in expenseTypeFilterOptions" :key="'ext-' + opt.value">
                                    <button type="button" @click="expenseTypeFilter = opt.value; openDropdown = null"
                                        class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                        :class="expenseTypeFilter === opt.value ? 'bg-slate-50 font-semibold text-emerald-700' : 'text-slate-700'">
                                        <span x-text="opt.label"></span><span x-show="expenseTypeFilter === opt.value">✓</span>
                                    </button>
                                </template>
                            </div>
                        </div>
                        <div class="relative flex-1 sm:flex-none" @click.outside="if (openDropdown === 'expGroupFilter') openDropdown = null">
                            <button type="button" @click="toggleDropdown('expGroupFilter')"
                                class="w-full sm:w-auto px-3 py-1.5 bg-slate-50 border border-slate-200 hover:border-slate-300 rounded-md text-xs font-medium text-slate-700 flex items-center gap-2 sm:min-w-[175px] justify-between transition">
                                <span class="truncate" x-text="activeExpenseGroupLabel"></span>
                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="openDropdown === 'expGroupFilter' ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div x-show="openDropdown === 'expGroupFilter'" x-transition class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-56 bg-white border border-slate-200 rounded-lg shadow-lg z-40 py-1 max-h-60 overflow-y-auto custom-scrollbar">
                                <template x-for="opt in expenseGroupFilterOptions" :key="'exg-' + opt.value">
                                    <button type="button" @click="expenseGroupFilter = opt.value; openDropdown = null"
                                        class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                        :class="expenseGroupFilter === opt.value ? 'bg-slate-50 font-semibold text-emerald-700' : 'text-slate-700'">
                                        <span x-text="opt.label"></span><span x-show="expenseGroupFilter === opt.value">✓</span>
                                    </button>
                                </template>
                            </div>
                        </div>
                        <div class="relative w-full sm:w-auto">
                            <input type="text" x-model="expenseSearch" placeholder="Cari kategori / keterangan..." class="pl-3 pr-7 py-1.5 bg-slate-50 border border-slate-200 rounded-md text-xs w-full sm:w-44 text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-[#0D7A5F]">
                            <button x-show="expenseSearch" type="button" @click="expenseSearch = ''" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-5 h-5 inline-flex items-center justify-center rounded text-slate-400 hover:text-slate-700 text-xs leading-none">✕</button>
                        </div>
                        <button x-show="user && user.role === 'owner'" type="button" @click="copyPreviousMonthExpenses()" class="w-full sm:w-auto inline-flex items-center justify-center h-8 px-3 bg-white border border-slate-200 hover:border-[#0D7A5F] hover:bg-[#E6F4EF]/40 text-[#0D2620] rounded-md text-xs font-semibold leading-none transition" x-cloak>Salin Biaya Rutin Bulan Lalu</button>
                        <button type="button" @click="openExpenseModal()" class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 h-8 px-3.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-xs font-bold leading-none transition"><svg class="w-3.5 h-3.5 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Catat Kas / Biaya</span></button>
                    </div>
                </div>

                <!-- 4-Card Summary including Gaji & Listrik/Sewa -->
                <div class="shrink-0 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 bg-white border border-slate-200 rounded-lg divide-y sm:divide-y-0 sm:divide-x divide-slate-200">
                    <div class="p-3.5">
                        <span class="text-[11px] font-semibold text-slate-500">Total Biaya Operasional</span>
                        <div class="text-lg font-bold text-rose-700 font-tabular mt-0.5" x-text="formatRupiah(expenseSummary.total_expense || 0)"></div>
                        <div class="text-[11px] text-slate-400 font-tabular" x-text="(expenseSummary.expense_count || 0) + ' pos pengeluaran'"></div>
                    </div>
                    <div class="p-3.5">
                        <span class="text-[11px] font-semibold text-slate-500">Gaji &amp; Tunjangan Karyawan</span>
                        <div class="text-lg font-bold text-[#0D2620] font-tabular mt-0.5" x-text="formatRupiah(expenseTabGroupTotal('payroll'))"></div>
                        <div class="text-[11px] text-slate-400">Upah staf, lembur, bonus</div>
                    </div>
                    <div class="p-3.5">
                        <span class="text-[11px] font-semibold text-slate-500">Listrik, Air, Wi-Fi &amp; Sewa</span>
                        <div class="text-lg font-bold text-[#0D2620] font-tabular mt-0.5" x-text="formatRupiah(expenseTabGroupTotal('utilities') + expenseTabGroupTotal('rent'))"></div>
                        <div class="text-[11px] text-slate-400 font-tabular" x-text="'Utilitas: ' + formatRupiah(expenseTabGroupTotal('utilities')) + ' · Sewa: ' + formatRupiah(expenseTabGroupTotal('rent'))"></div>
                    </div>
                    <div class="p-3.5">
                        <span class="text-[11px] font-semibold text-slate-500">Mutasi Kas Laci Shift</span>
                        <div class="text-sm font-bold font-tabular mt-1 flex items-center gap-2.5">
                            <span class="text-emerald-700" x-text="'+ ' + formatRupiah(expenseSummary.total_cash_in || 0)"></span>
                            <span class="text-slate-300">|</span>
                            <span class="text-amber-700" x-text="'- ' + formatRupiah(expenseSummary.total_cash_out || 0)"></span>
                        </div>
                        <div class="text-[11px] text-slate-400 mt-0.5">Terpisah dari beban laba rugi</div>
                    </div>
                </div>

                <!-- Quick Category Templates + Active Group Breakdown -->
                <div class="shrink-0 bg-white border border-slate-200 rounded-lg px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mr-1">Catat Cepat:</span>
                        <button type="button" @click="openExpenseModalWithPreset('Gaji Karyawan', 'payroll')" class="inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded bg-slate-50 border border-slate-200 hover:border-[#0D7A5F] hover:bg-[#E6F4EF]/50 text-[11px] font-semibold leading-none text-slate-700 transition"><svg class="w-3 h-3 text-slate-500 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Gaji Karyawan</span></button>
                        <button type="button" @click="openExpenseModalWithPreset('Listrik & PLN', 'utilities')" class="inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded bg-slate-50 border border-slate-200 hover:border-[#0D7A5F] hover:bg-[#E6F4EF]/50 text-[11px] font-semibold leading-none text-slate-700 transition"><svg class="w-3 h-3 text-slate-500 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Listrik / Token</span></button>
                        <button type="button" @click="openExpenseModalWithPreset('Air (PDAM)', 'utilities')" class="inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded bg-slate-50 border border-slate-200 hover:border-[#0D7A5F] hover:bg-[#E6F4EF]/50 text-[11px] font-semibold leading-none text-slate-700 transition"><svg class="w-3 h-3 text-slate-500 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Air PDAM</span></button>
                        <button type="button" @click="openExpenseModalWithPreset('Internet & Wi-Fi', 'utilities')" class="inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded bg-slate-50 border border-slate-200 hover:border-[#0D7A5F] hover:bg-[#E6F4EF]/50 text-[11px] font-semibold leading-none text-slate-700 transition"><svg class="w-3 h-3 text-slate-500 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Internet / Wi-Fi</span></button>
                        <button type="button" @click="openExpenseModalWithPreset('Sewa Tempat / Ruko', 'rent')" class="inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded bg-slate-50 border border-slate-200 hover:border-[#0D7A5F] hover:bg-[#E6F4EF]/50 text-[11px] font-semibold leading-none text-slate-700 transition"><svg class="w-3 h-3 text-slate-500 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Sewa Tempat</span></button>
                        <button type="button" @click="openExpenseModalWithPreset('Kemasan & Perlengkapan', 'supplies')" class="inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded bg-slate-50 border border-slate-200 hover:border-[#0D7A5F] hover:bg-[#E6F4EF]/50 text-[11px] font-semibold leading-none text-slate-700 transition"><svg class="w-3 h-3 text-slate-500 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Kemasan / ATK</span></button>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5" x-show="(expenseSummary.by_cost_group || []).length > 0" x-cloak>
                        <template x-for="bg in (expenseSummary.by_cost_group || []).slice(0, 4)" :key="'ebg-' + bg.cost_group">
                            <button type="button" @click="expenseGroupFilter = (expenseGroupFilter === bg.cost_group ? 'all' : bg.cost_group)"
                                class="px-2 py-0.5 rounded-full text-[10px] font-semibold border transition font-tabular"
                                :class="expenseGroupFilter === bg.cost_group ? 'bg-[#0D7A5F] text-white border-[#0D7A5F]' : 'bg-slate-50 text-slate-600 border-slate-200 hover:border-slate-300'"
                                x-text="bg.label + ': ' + formatRupiah(bg.total)"></button>
                        </template>
                    </div>
                </div>

                <div class="flex-1 min-h-[300px] lg:min-h-0 flex flex-col bg-white rounded-lg border border-slate-200 overflow-hidden">
                    <div class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden md:overflow-x-auto custom-scrollbar">
                        <!-- Mobile Card List -->
                        <div class="md:hidden divide-y divide-slate-100">
                            <template x-for="ex in filteredExpensesList" :key="'mex-' + ex.id">
                                <div class="p-3.5 space-y-2 bg-white">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="px-1.5 py-0.5 rounded text-[9.5px] font-bold uppercase"
                                                    :class="ex.type === 'cash_in' ? 'bg-emerald-50 text-emerald-700' : (ex.type === 'cash_out' ? 'bg-amber-50 text-amber-800' : 'bg-rose-50 text-rose-700')"
                                                    x-text="ex.type === 'cash_in' ? 'Kas Masuk' : (ex.type === 'cash_out' ? 'Kas Keluar' : 'Biaya')"></span>
                                                <span class="font-bold text-slate-900 text-xs truncate" x-text="ex.category"></span>
                                            </div>
                                            <div class="text-[11px] font-medium text-slate-700 mt-0.5" x-text="ex.description"></div>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <div class="font-bold font-tabular text-xs" :class="ex.type === 'cash_in' ? 'text-emerald-700' : 'text-rose-700'" x-text="formatRupiah(ex.amount)"></div>
                                            <div class="text-[10px] font-tabular text-slate-400" x-text="ex.expense_date || '-'"></div>
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 text-[10.5px] text-slate-500">
                                        <span class="truncate" x-text="(ex.payment_source_label || 'Tunai') + (ex.outlet ? ' · ' + ex.outlet.name : '') + (ex.user ? ' · ' + ex.user.name : '')"></span>
                                        <div x-show="user.role === 'owner'" class="flex items-center gap-1 shrink-0">
                                            <button type="button" @click="openEditExpenseModal(ex)" class="px-2 py-1 rounded border border-slate-200 bg-white text-slate-700 font-semibold">Edit</button>
                                            <button type="button" @click="deleteExpense(ex.id)" class="px-2 py-1 rounded border border-rose-200 bg-white text-rose-600 font-semibold">Hapus</button>
                                        </div>
                                    </div>
                                </div>
                            </template>
                            <div x-show="filteredExpensesList.length === 0" class="py-10 px-5 text-center">
                                <div class="text-xs font-semibold text-slate-700">Belum ada catatan pengeluaran atau kas laci</div>
                                <p class="text-[11px] text-slate-400 mt-1">Catat biaya listrik, sewa, gaji, atau arus kas agar laporan Laba/Rugi akurat.</p>
                                <button type="button" @click="openExpenseModalWithPreset('Gaji Karyawan', 'payroll')" class="mt-3 inline-flex items-center justify-center gap-1.5 h-8 px-4 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-xs font-bold leading-none transition"><svg class="w-3.5 h-3.5 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Catat Biaya / Gaji Pertama</span></button>
                            </div>
                        </div>

                        <table class="hidden md:table w-full min-w-[740px] text-left text-xs border-collapse">
                            <thead class="bg-slate-50 text-slate-500 text-[11px] font-semibold border-b border-slate-200 sticky top-0 z-10">
                                <tr>
                                    <th class="py-2.5 px-4">Tanggal</th>
                                    <th class="py-2.5 px-4">Jenis, Kategori &amp; Kelompok</th>
                                    <th class="py-2.5 px-4">Keterangan &amp; Sumber Dana</th>
                                    <th class="py-2.5 px-4">Outlet &amp; Dicatat Oleh</th>
                                    <th class="py-2.5 px-4 text-right">Nominal</th>
                                    <th x-show="user.role === 'owner'" class="py-2.5 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-[#0D2620]">
                                <template x-for="ex in filteredExpensesList" :key="'ex-' + ex.id">
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="py-3 px-4 font-tabular text-slate-500 whitespace-nowrap" x-text="ex.expense_date || '-'"></td>
                                        <td class="py-3 px-4">
                                            <div class="flex flex-wrap items-center gap-1">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase"
                                                    :class="ex.type === 'cash_in' ? 'bg-emerald-50 text-emerald-700' : (ex.type === 'cash_out' ? 'bg-amber-50 text-amber-800' : 'bg-rose-50 text-rose-700')"
                                                    x-text="ex.type === 'cash_in' ? 'Kas Masuk' : (ex.type === 'cash_out' ? 'Kas Keluar' : 'Biaya')"></span>
                                                <span class="font-semibold text-slate-800" x-text="ex.category"></span>
                                            </div>
                                            <div x-show="ex.cost_group_label && ex.type === 'expense'" class="text-[10px] text-slate-400 mt-0.5" x-text="ex.cost_group_label"></div>
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="font-medium text-slate-800" x-text="ex.description"></div>
                                            <div class="text-[10px] text-slate-400 mt-0.5 flex flex-wrap gap-2">
                                                <span x-text="ex.payment_source_label || 'Tunai / Kas Usaha'"></span>
                                                <span x-show="ex.reference_no" x-text="'Ref: ' + ex.reference_no" x-cloak></span>
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 text-[11px] text-slate-500" x-text="(ex.outlet ? ex.outlet.name + ' · ' : '') + (ex.user ? ex.user.name : '')"></td>
                                        <td class="py-3 px-4 text-right font-bold font-tabular" :class="ex.type === 'cash_in' ? 'text-emerald-700' : 'text-rose-700'" x-text="formatRupiah(ex.amount)"></td>
                                        <td x-show="user.role === 'owner'" class="py-3 px-4 text-right whitespace-nowrap">
                                            <button type="button" @click="openEditExpenseModal(ex)" class="px-2.5 py-1 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-semibold transition mr-1">Edit</button>
                                            <button type="button" @click="deleteExpense(ex.id)" class="px-2.5 py-1 rounded-md border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 text-[11px] font-semibold transition">Hapus</button>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="filteredExpensesList.length === 0">
                                    <td colspan="6" class="py-12 px-6 text-center">
                                        <div class="text-xs font-semibold text-slate-700">Belum ada catatan pengeluaran atau kas laci</div>
                                        <p class="text-[11px] text-slate-400 mt-1 max-w-md mx-auto">Catat biaya listrik, sewa, gaji karyawan, internet, atau arus kas laci harian agar laporan Laba / Rugi Bersih akurat.</p>
                                        <button type="button" @click="openExpenseModalWithPreset('Gaji Karyawan', 'payroll')" class="mt-3 inline-flex items-center justify-center gap-1.5 h-8 px-4 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-xs font-bold leading-none transition"><svg class="w-3.5 h-3.5 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Catat Biaya / Gaji Pertama</span></button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="shrink-0 bg-white border-t border-slate-200 px-5 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                        <span x-text="'Menampilkan ' + filteredExpensesList.length + ' catatan kas & pengeluaran'"></span>
                        <span class="text-[11px] text-slate-400">Semua catatan berjenis Biaya Operasional otomatis memotong Laba Bersih di Laporan Laba Rugi</span>
                    </div>
                </div>
            </div>

            <!-- TAB OPT-IN B: SUPPLIER & KULAKAN PO (Business+) -->
            <div x-show="tab === 'purchases' && businessFocusMode !== 'service' && isOptInFeatureActive('feature_supplier_purchases')" class="flex-1 min-h-0 flex flex-col gap-4 overflow-y-auto lg:overflow-hidden" x-cloak>
                <div class="bg-white p-3.5 rounded-lg border border-slate-200 flex flex-col xl:flex-row xl:items-center justify-between gap-3 shrink-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="flex items-center gap-1 p-1 bg-slate-100 rounded-md text-xs font-semibold">
                            <button type="button" @click="purchaseSubTab = 'orders'"
                                class="px-3 py-1.5 rounded transition"
                                :class="purchaseSubTab === 'orders' ? 'bg-white text-[#0D2620] shadow-xs' : 'text-slate-500 hover:text-slate-800'">
                                Riwayat PO Kulakan (<span x-text="purchasesList.length"></span>)
                            </button>
                            <button type="button" @click="purchaseSubTab = 'suppliers'"
                                class="px-3 py-1.5 rounded transition"
                                :class="purchaseSubTab === 'suppliers' ? 'bg-white text-[#0D2620] shadow-xs' : 'text-slate-500 hover:text-slate-800'">
                                Daftar Supplier (<span x-text="suppliersList.length"></span>)
                            </button>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 w-full xl:w-auto">
                        <div x-show="purchaseSubTab === 'orders'" class="relative flex-1 sm:flex-none" @click.outside="if (openDropdown === 'poStatusFilter') openDropdown = null">
                            <button type="button" @click="toggleDropdown('poStatusFilter')"
                                class="w-full sm:w-auto px-3 py-1.5 bg-slate-50 border border-slate-200 hover:border-slate-300 rounded-md text-xs font-medium text-slate-700 flex items-center gap-2 sm:min-w-[145px] justify-between transition">
                                <span class="truncate" x-text="activePoStatusLabel"></span>
                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="openDropdown === 'poStatusFilter' ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div x-show="openDropdown === 'poStatusFilter'" x-transition class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-44 bg-white border border-slate-200 rounded-lg shadow-lg z-40 py-1">
                                <template x-for="opt in poStatusFilterOptions" :key="'posf-' + opt.value">
                                    <button type="button" @click="poStatusFilter = opt.value; openDropdown = null"
                                        class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                        :class="poStatusFilter === opt.value ? 'bg-slate-50 font-semibold text-emerald-700' : 'text-slate-700'">
                                        <span x-text="opt.label"></span><span x-show="poStatusFilter === opt.value">✓</span>
                                    </button>
                                </template>
                            </div>
                        </div>
                        <div class="relative w-full sm:w-auto">
                            <input type="text" x-model="purchaseSearch" :placeholder="purchaseSubTab === 'orders' ? 'Cari No. PO, supplier, item...' : 'Cari nama supplier / PIC / WA...'" class="pl-3 pr-7 py-1.5 bg-slate-50 border border-slate-200 rounded-md text-xs w-full sm:w-52 text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-[#0D7A5F]">
                            <button x-show="purchaseSearch" type="button" @click="purchaseSearch = ''" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-5 h-5 inline-flex items-center justify-center rounded text-slate-400 hover:text-slate-700 text-xs leading-none">✕</button>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" @click="openSupplierModal()" class="inline-flex items-center justify-center gap-1.5 h-8 px-3 bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300 rounded-md text-xs font-medium leading-none text-slate-700 whitespace-nowrap transition"><svg class="w-3.5 h-3.5 text-slate-500 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Tambah Supplier</span></button>
                            <button type="button" @click="openPurchaseModal()" class="inline-flex items-center justify-center gap-1.5 h-8 px-3.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-xs font-bold leading-none whitespace-nowrap transition"><svg class="w-3.5 h-3.5 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Buat Pembelian / PO</span></button>
                        </div>
                    </div>
                </div>

                <!-- Sub-tab: PO Kulakan -->
                <div x-show="purchaseSubTab === 'orders'" class="flex-1 min-h-[300px] lg:min-h-0 flex flex-col bg-white rounded-lg border border-slate-200 overflow-hidden">
                    <div class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden md:overflow-x-auto custom-scrollbar">
                        <!-- Mobile Card List -->
                        <div class="md:hidden divide-y divide-slate-100">
                            <template x-for="po in filteredPurchasesList" :key="'mpo-' + po.id">
                                <div class="p-3.5 space-y-2.5 bg-white">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="font-bold font-tabular text-slate-900 text-xs" x-text="po.po_number"></span>
                                                <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold uppercase" :class="po.status === 'received' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800'" x-text="po.status === 'received' ? 'Diterima' : 'Menunggu'"></span>
                                            </div>
                                            <div class="text-[11px] font-semibold text-slate-700 mt-0.5" x-text="(po.supplier ? po.supplier.name : '-') + (po.outlet ? ' · ' + po.outlet.name : '')"></div>
                                            <div class="text-[10px] text-slate-400 font-tabular" x-text="formatDate(po.created_at)"></div>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <div x-show="user.role === 'owner'" class="font-bold font-tabular text-xs text-[#0D2620] mb-1" x-text="formatRupiah(po.total_amount)"></div>
                                            <button x-show="po.status === 'ordered'" type="button" @click="receivePurchaseOrder(po.id)" class="px-2.5 py-1 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-[11px] font-bold transition">Terima Stok</button>
                                            <span x-show="po.status !== 'ordered'" class="text-[11px] text-slate-400 font-medium">Selesai</span>
                                        </div>
                                    </div>
                                    <div class="rounded-lg bg-[#F7FAF9] border border-slate-100 px-3 py-2 text-[11px] text-slate-700 space-y-0.5">
                                        <template x-for="it in (po.items || [])" :key="'mpoi-' + it.id">
                                            <div x-text="(it.target_type === 'ingredient' ? (it.ingredient ? it.ingredient.name : 'Bahan') : (it.product ? it.product.name : 'Produk')) + ' × ' + it.quantity"></div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                            <div x-show="filteredPurchasesList.length === 0" class="py-10 px-5 text-center">
                                <div class="text-xs font-semibold text-slate-700">Belum ada Purchase Order (kulakan) tercatat</div>
                                <p class="text-[11px] text-slate-400 mt-1">Tambahkan supplier lalu buat faktur pembelian stok atau bahan baku.</p>
                                <button type="button" @click="openPurchaseModal()" class="mt-3 inline-flex items-center justify-center gap-1.5 h-8 px-4 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-xs font-bold leading-none transition"><svg class="w-3.5 h-3.5 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Buat Pembelian / PO</span></button>
                            </div>
                        </div>

                        <table class="hidden md:table w-full min-w-[680px] text-left text-xs border-collapse">
                            <thead class="bg-slate-50 text-slate-500 text-[11px] font-semibold border-b border-slate-200 sticky top-0 z-10">
                                <tr>
                                    <th class="py-2.5 px-4">No. PO &amp; Tanggal</th>
                                    <th class="py-2.5 px-4">Supplier &amp; Outlet</th>
                                    <th class="py-2.5 px-4">Rincian Item</th>
                                    <th x-show="user.role === 'owner'" class="py-2.5 px-4 text-right">Total Nilai</th>
                                    <th class="py-2.5 px-4 text-center">Status</th>
                                    <th class="py-2.5 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-[#0D2620]">
                                <template x-for="po in filteredPurchasesList" :key="'po-' + po.id">
                                    <tr class="hover:bg-slate-50/70 align-top">
                                        <td class="py-3 px-4">
                                            <div class="font-bold font-tabular text-slate-900" x-text="po.po_number"></div>
                                            <div class="text-[10px] text-slate-400" x-text="formatDate(po.created_at)"></div>
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="font-semibold" x-text="po.supplier ? po.supplier.name : '-'"></div>
                                            <div class="text-[10px] text-slate-400" x-text="po.outlet ? po.outlet.name : '-'"></div>
                                        </td>
                                        <td class="py-3 px-4 text-[11px] space-y-0.5">
                                            <template x-for="it in (po.items || [])" :key="'poi-' + it.id">
                                                <div x-text="(it.target_type === 'ingredient' ? (it.ingredient ? it.ingredient.name : 'Bahan') : (it.product ? it.product.name : 'Produk')) + ' × ' + it.quantity"></div>
                                            </template>
                                        </td>
                                        <td x-show="user.role === 'owner'" class="py-3 px-4 text-right font-bold font-tabular" x-text="formatRupiah(po.total_amount)"></td>
                                        <td class="py-3 px-4 text-center">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase" :class="po.status === 'received' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800'" x-text="po.status === 'received' ? 'Diterima' : 'Menunggu'"></span>
                                        </td>
                                        <td class="py-3 px-4 text-right">
                                            <button x-show="po.status === 'ordered'" type="button" @click="receivePurchaseOrder(po.id)" class="px-2.5 py-1 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-[11px] font-bold transition">Terima Stok</button>
                                            <span x-show="po.status !== 'ordered'" class="text-[11px] text-slate-400 font-medium">Selesai</span>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="filteredPurchasesList.length === 0">
                                    <td colspan="6" class="py-12 px-6 text-center">
                                        <div class="text-xs font-semibold text-slate-700">Belum ada Purchase Order (kulakan) tercatat</div>
                                        <p class="text-[11px] text-slate-400 mt-1 max-w-md mx-auto">Tambahkan supplier terlebih dahulu lalu buat faktur pembelian stok produk atau bahan baku.</p>
                                        <button type="button" @click="openPurchaseModal()" class="mt-3 inline-flex items-center justify-center gap-1.5 h-8 px-4 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-xs font-bold leading-none transition"><svg class="w-3.5 h-3.5 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Buat Pembelian / PO</span></button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="shrink-0 bg-white border-t border-slate-200 px-5 py-2.5 flex items-center justify-between text-xs text-slate-500">
                        <span x-text="'Menampilkan ' + filteredPurchasesList.length + ' Purchase Order'"></span>
                        <span class="text-[11px] text-slate-400">Stok &amp; harga modal produk/bahan otomatis terbarui saat diterima</span>
                    </div>
                </div>

                <!-- Sub-tab: Daftar Supplier -->
                <div x-show="purchaseSubTab === 'suppliers'" class="flex-1 min-h-[300px] lg:min-h-0 flex flex-col bg-white rounded-lg border border-slate-200 overflow-hidden" x-cloak>
                    <div class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden md:overflow-x-auto custom-scrollbar">
                        <!-- Mobile Card List -->
                        <div class="md:hidden divide-y divide-slate-100">
                            <template x-for="sp in filteredSuppliersList" :key="'msup-' + sp.id">
                                <div class="p-3.5 flex items-start justify-between gap-2.5 bg-white">
                                    <div class="min-w-0 flex-1 space-y-0.5">
                                        <div class="font-bold text-slate-900 text-xs truncate" x-text="sp.name"></div>
                                        <div class="text-[11px] text-slate-600" x-text="(sp.contact_name ? 'PIC: ' + sp.contact_name : 'Tanpa PIC') + (sp.phone ? ' · ' + sp.phone : '')"></div>
                                        <div x-show="sp.address" class="text-[10.5px] text-slate-400 truncate" x-text="sp.address"></div>
                                    </div>
                                    <button type="button" @click="deleteSupplier(sp.id)" class="shrink-0 px-2.5 py-1.5 rounded-md border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 text-[11px] font-semibold transition">Hapus</button>
                                </div>
                            </template>
                            <div x-show="filteredSuppliersList.length === 0" class="py-10 px-5 text-center">
                                <div class="text-xs font-semibold text-slate-700">Belum ada daftar supplier pemasok</div>
                                <p class="text-[11px] text-slate-400 mt-1">Simpan kontak supplier agar pembuatan faktur kulakan lebih cepat.</p>
                                <button type="button" @click="openSupplierModal()" class="mt-3 inline-flex items-center justify-center gap-1.5 h-8 px-4 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-xs font-bold leading-none transition"><svg class="w-3.5 h-3.5 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Tambah Supplier</span></button>
                            </div>
                        </div>

                        <table class="hidden md:table w-full min-w-[600px] text-left text-xs border-collapse">
                            <thead class="bg-slate-50 text-slate-500 text-[11px] font-semibold border-b border-slate-200 sticky top-0 z-10">
                                <tr>
                                    <th class="py-2.5 px-4">Nama Supplier</th>
                                    <th class="py-2.5 px-4">PIC / Sales</th>
                                    <th class="py-2.5 px-4">No. Telp / WhatsApp</th>
                                    <th class="py-2.5 px-4">Alamat</th>
                                    <th class="py-2.5 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-[#0D2620]">
                                <template x-for="sp in filteredSuppliersList" :key="'sup-' + sp.id">
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="py-3 px-4 font-bold text-slate-900" x-text="sp.name"></td>
                                        <td class="py-3 px-4 text-slate-600" x-text="sp.contact_name || '-'"></td>
                                        <td class="py-3 px-4 font-tabular text-slate-600" x-text="sp.phone || '-'"></td>
                                        <td class="py-3 px-4 text-slate-500 max-w-xs truncate" x-text="sp.address || '-'"></td>
                                        <td class="py-3 px-4 text-right">
                                            <button type="button" @click="deleteSupplier(sp.id)" class="px-2.5 py-1 rounded-md border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 text-[11px] font-semibold transition">Hapus</button>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="filteredSuppliersList.length === 0">
                                    <td colspan="5" class="py-12 px-6 text-center">
                                        <div class="text-xs font-semibold text-slate-700">Belum ada daftar supplier pemasok</div>
                                        <p class="text-[11px] text-slate-400 mt-1">Simpan kontak supplier agar pembuatan faktur kulakan lebih cepat dan rapi.</p>
                                        <button type="button" @click="openSupplierModal()" class="mt-3 inline-flex items-center justify-center gap-1.5 h-8 px-4 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-xs font-bold leading-none transition"><svg class="w-3.5 h-3.5 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Tambah Supplier</span></button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="shrink-0 bg-white border-t border-slate-200 px-5 py-2.5 flex items-center justify-between text-xs text-slate-500">
                        <span x-text="'Menampilkan ' + filteredSuppliersList.length + ' supplier pemasok'"></span>
                        <span class="text-[11px] text-slate-400">Supplier yang sudah punya riwayat PO tidak dapat dihapus</span>
                    </div>
                </div>
            </div>

            <!-- TAB 5A: TIM & STAF (OWNER EXCLUSIVE - FILTERS + CANONICAL PAGINATION) -->
            <div x-show="tab === 'staff' && user.role === 'owner'" class="flex-1 min-h-0 flex flex-col gap-4 overflow-y-auto lg:overflow-hidden" x-cloak>
                <div class="shrink-0 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 bg-white border border-slate-200 rounded-lg divide-y sm:divide-y-0 sm:divide-x divide-slate-200">
                    <div class="p-4">
                        <span class="text-[11px] font-semibold text-slate-500">Paket Aktif</span>
                        <div class="text-base font-bold text-[#0D2620] mt-0.5" x-text="staffLimits.plan_name || '-'"></div>
                    </div>
                    <div class="p-4">
                        <span class="text-[11px] font-semibold text-slate-500">Kuota Pengguna / Staf</span>
                        <div class="text-base font-bold font-tabular text-[#0D7A5F] mt-0.5" x-text="(staffLimits.used_users || 0) + ' / ' + (staffLimits.max_users || 0) + ' akun'"></div>
                    </div>
                    <div class="p-4">
                        <span class="text-[11px] font-semibold text-slate-500">Sisa Slot Akun</span>
                        <div class="text-base font-bold font-tabular mt-0.5" :class="(staffLimits.remaining_users || 0) === 0 ? 'text-rose-600' : 'text-slate-900'" x-text="(staffLimits.remaining_users || 0) + ' slot'"></div>
                    </div>
                    <div class="p-4 flex items-center justify-between gap-2">
                        <div>
                            <span class="text-[11px] font-semibold text-slate-500">Status Admin Toko</span>
                            <div class="text-xs font-semibold text-slate-700 mt-0.5" x-text="staffLimits.has_admin ? 'Admin Aktif' : 'Belum Ada Admin (Opsional)'"></div>
                        </div>
                    </div>
                </div>

                <div class="flex-1 min-h-[320px] lg:min-h-0 flex flex-col bg-white rounded-lg border border-slate-200 overflow-hidden">
                    <div class="px-4 sm:px-5 py-3 bg-white border-b border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-3 shrink-0">
                        <div>
                            <h3 class="text-xs font-bold text-slate-900">Daftar Akun Pemilik, Admin (Opsional) &amp; Kasir</h3>
                            <p class="text-[11px] text-slate-500" x-text="staffPaginationRangeLabel"></p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 w-full lg:w-auto">
                            <!-- Custom Filter Peran -->
                            <div class="relative flex-1 sm:flex-none" @click.outside="if (openDropdown === 'staffRoleFilter') openDropdown = null">
                                <button type="button" @click="toggleDropdown('staffRoleFilter')"
                                    class="w-full sm:w-auto px-3 py-1.5 bg-slate-50 border border-slate-200 hover:border-slate-300 rounded-md text-xs font-medium text-slate-700 flex items-center gap-2 sm:min-w-[140px] justify-between transition">
                                    <span class="truncate" x-text="activeStaffRoleFilterLabel"></span>
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="openDropdown === 'staffRoleFilter' ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div x-show="openDropdown === 'staffRoleFilter'" x-transition class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-44 bg-white border border-slate-200 rounded-lg shadow-lg z-40 py-1">
                                    <template x-for="opt in staffRoleFilterOptions" :key="opt.value">
                                        <button type="button" @click="staffRoleFilter = opt.value; staffPage = 1; openDropdown = null"
                                            class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                            :class="staffRoleFilter === opt.value ? 'bg-slate-50 font-semibold text-emerald-700' : 'text-slate-700'">
                                            <span x-text="opt.label"></span><span x-show="staffRoleFilter === opt.value">✓</span>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <!-- Custom Filter Outlet -->
                            <div class="relative flex-1 sm:flex-none" @click.outside="if (openDropdown === 'staffOutletFilter') openDropdown = null">
                                <button type="button" @click="toggleDropdown('staffOutletFilter')"
                                    class="w-full sm:w-auto px-3 py-1.5 bg-slate-50 border border-slate-200 hover:border-slate-300 rounded-md text-xs font-medium text-slate-700 flex items-center gap-2 sm:min-w-[150px] justify-between transition">
                                    <span class="truncate" x-text="activeStaffOutletFilterLabel"></span>
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="openDropdown === 'staffOutletFilter' ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div x-show="openDropdown === 'staffOutletFilter'" x-transition class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-52 bg-white border border-slate-200 rounded-lg shadow-lg z-40 py-1 max-h-56 overflow-y-auto custom-scrollbar">
                                    <button type="button" @click="staffOutletFilter = ''; staffPage = 1; openDropdown = null"
                                        class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                        :class="!staffOutletFilter ? 'bg-slate-50 font-semibold text-emerald-700' : 'text-slate-700'">
                                        <span>Semua Outlet</span><span x-show="!staffOutletFilter">✓</span>
                                    </button>
                                    <template x-for="o in outlets" :key="'sof-' + o.id">
                                        <button type="button" @click="staffOutletFilter = String(o.id); staffPage = 1; openDropdown = null"
                                            class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                            :class="String(staffOutletFilter) === String(o.id) ? 'bg-slate-50 font-semibold text-emerald-700' : 'text-slate-700'">
                                            <span class="truncate" x-text="o.name"></span><span x-show="String(staffOutletFilter) === String(o.id)">✓</span>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <div class="relative w-full sm:w-auto">
                                <input type="text" x-model="staffSearch" @input="staffPage = 1" placeholder="Cari nama, email, HP..." class="pl-3 pr-7 py-1.5 bg-slate-50 border border-slate-200 rounded-md text-xs w-full sm:w-48 text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-[#0D7A5F]">
                                <button x-show="staffSearch" type="button" @click="staffSearch = ''; staffPage = 1" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-5 h-5 inline-flex items-center justify-center rounded text-slate-400 hover:text-slate-700 text-xs leading-none">✕</button>
                            </div>

                            <button @click="openCreateStaffModal()" class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 h-8 px-3.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-xs font-bold leading-none shrink-0 transition">
                                <svg class="w-3.5 h-3.5 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                                <span class="leading-none">Tambah Staf</span>
                            </button>
                        </div>
                    </div>

                    <div class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden md:overflow-x-auto custom-scrollbar">
                        <!-- Mobile Card List -->
                        <div class="md:hidden divide-y divide-slate-100">
                            <template x-for="member in paginatedStaffMembers" :key="'mmb-' + member.id">
                                <div class="p-3.5 space-y-2 bg-white">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0 flex-1">
                                            <div class="font-bold text-slate-900 text-xs truncate" x-text="member.name"></div>
                                            <div class="text-[11px] text-slate-500 truncate mt-0.5" x-text="member.email + (member.phone ? ' · ' + member.phone : '')"></div>
                                        </div>
                                        <button type="button" x-show="member.role !== 'owner'" @click="openActionPopup('staff', member, $event)"
                                            class="shrink-0 inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-[11px] leading-none transition">
                                            <span class="leading-none">Aksi</span>
                                            <svg class="w-3 h-3 text-slate-400 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                        </button>
                                        <span x-show="member.role === 'owner'" class="shrink-0 px-2 py-1 rounded bg-slate-50 border border-slate-200 text-[10.5px] font-medium text-slate-400">Akun Utama</span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-1.5 text-[10.5px]">
                                        <span class="px-2 py-0.5 rounded font-semibold uppercase"
                                            :class="member.role === 'owner' ? 'bg-emerald-50 text-emerald-700' : (member.role === 'admin' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-700')"
                                            x-text="member.role === 'owner' ? 'Pemilik' : (member.role === 'admin' ? 'Admin' : 'Kasir POS')"></span>
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-medium" x-text="member.outlet ? member.outlet.name : 'Semua Outlet'"></span>
                                        <span class="px-2 py-0.5 rounded-full font-semibold" :class="member.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                            x-text="member.is_active ? 'Aktif' : 'Nonaktif'"></span>
                                    </div>
                                </div>
                            </template>
                            <div x-show="filteredStaffMembers.length === 0" class="py-10 text-center text-xs text-slate-400">Tidak ada akun staf yang cocok dengan filter.</div>
                        </div>

                        <table class="hidden md:table w-full min-w-[640px] text-left text-xs border-collapse">
                            <thead class="bg-slate-50 text-slate-500 text-[11px] font-semibold border-b border-slate-200 sticky top-0 z-10">
                                <tr>
                                    <th class="py-2.5 px-4">Nama &amp; Email</th>
                                    <th class="py-2.5 px-4">Peran (Role)</th>
                                    <th class="py-2.5 px-4">Outlet Penugasan</th>
                                    <th class="py-2.5 px-4 text-center">Status Login</th>
                                    <th class="py-2.5 px-4 text-right w-20">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-800">
                                <template x-for="member in paginatedStaffMembers" :key="member.id">
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="py-3 px-4">
                                            <div class="font-semibold text-slate-900" x-text="member.name"></div>
                                            <div class="text-[11px] text-slate-500" x-text="member.email + (member.phone ? ' · ' + member.phone : '')"></div>
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-0.5 rounded font-semibold text-[10px] uppercase"
                                                :class="member.role === 'owner' ? 'bg-emerald-50 text-emerald-700' : (member.role === 'admin' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-700')"
                                                x-text="member.role === 'owner' ? 'Pemilik (Owner)' : (member.role === 'admin' ? 'Admin (Opsional)' : 'Kasir POS')"></span>
                                        </td>
                                        <td class="py-3 px-4 text-slate-600" x-text="member.outlet ? member.outlet.name : 'Semua Outlet'"></td>
                                        <td class="py-3 px-4 text-center">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold" :class="member.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                                x-text="member.is_active ? 'Aktif' : 'Nonaktif'"></span>
                                        </td>
                                        <td class="py-3 px-4 text-right whitespace-nowrap">
                                            <button type="button" x-show="member.role !== 'owner'" @click="openActionPopup('staff', member, $event)"
                                                class="inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 hover:border-slate-300 text-slate-700 font-medium text-[11px] leading-none transition">
                                                <span class="leading-none">Aksi</span>
                                                <svg class="w-3 h-3 text-slate-400 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                            </button>
                                            <span x-show="member.role === 'owner'" class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-50 border border-slate-200 text-[11px] font-medium text-slate-400">Akun Utama</span>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="filteredStaffMembers.length === 0">
                                    <td colspan="5" class="py-10 text-center text-xs text-slate-400">Tidak ada akun staf yang cocok dengan filter.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <!-- Canonical Pagination Bar -->
                    <div class="shrink-0 bg-white border-t border-slate-200 px-5 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-3 text-slate-500">
                            <span x-text="staffPaginationRangeLabel"></span>
                            <div class="relative" @click.outside="if (openDropdown === 'staffPageSize') openDropdown = null">
                                <button type="button" @click="toggleDropdown('staffPageSize')" class="inline-flex items-center justify-center px-2.5 py-1 bg-slate-50 border border-slate-200 rounded text-[11px] font-medium text-slate-700 gap-1.5">
                                    <span x-text="staffPerPage + ' / hal'"></span>
                                    <svg class="w-3 h-3 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div x-show="openDropdown === 'staffPageSize'" x-transition class="absolute bottom-full left-0 mb-1.5 w-24 bg-white border border-slate-200 rounded-md shadow-lg z-40 py-1">
                                    <template x-for="sz in [5, 10, 20, 50]" :key="'stf-' + sz">
                                        <button type="button" @click="staffPerPage = sz; staffPage = 1; openDropdown = null" class="w-full px-3 py-1.5 text-left text-[11px] flex items-center justify-between hover:bg-slate-50" :class="staffPerPage === sz ? 'font-semibold text-emerald-700 bg-slate-50' : 'text-slate-700'">
                                            <span x-text="sz + ' baris'"></span><span x-show="staffPerPage === sz">✓</span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="if (staffPage > 1) staffPage--" :disabled="staffPage <= 1" class="inline-flex items-center justify-center h-7 px-2.5 rounded border border-slate-200 bg-white text-slate-600 font-medium leading-none disabled:opacity-40 hover:bg-slate-50 transition">‹ Prev</button>
                            <template x-for="(pg, idx) in getPageNumbers(staffPage, staffTotalPages)" :key="'stpg-' + idx + '-' + pg">
                                <button type="button" @click="if (typeof pg === 'number') staffPage = pg" :disabled="typeof pg !== 'number'"
                                    class="w-7 h-7 inline-flex items-center justify-center rounded text-[11px] font-semibold leading-none transition"
                                    :class="staffPage === pg ? 'bg-slate-900 text-white' : (typeof pg === 'number' ? 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' : 'text-slate-400 cursor-default')"
                                    x-text="pg"></button>
                            </template>
                            <button type="button" @click="if (staffPage < staffTotalPages) staffPage++" :disabled="staffPage >= staffTotalPages" class="inline-flex items-center justify-center h-7 px-2.5 rounded border border-slate-200 bg-white text-slate-600 font-medium leading-none disabled:opacity-40 hover:bg-slate-50 transition">Next ›</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 5B: OUTLETS & PROFIL BISNIS (OWNER EXCLUSIVE — BALANCED EQUAL-HEIGHT CARDS + APK BAR) -->
            <div x-show="tab === 'outlets' && user.role === 'owner'" class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden custom-scrollbar sm:pr-1 space-y-5 sm:space-y-6 pb-2" x-cloak>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 sm:gap-6 items-stretch">
                    <!-- Left Card: Outlet List (Full Height Stretched) -->
                    <div class="bg-white p-4 sm:p-6 rounded-xl border border-slate-200 flex flex-col justify-between h-full min-w-0">
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3.5">
                                <div class="min-w-0">
                                    <h3 class="text-sm font-bold text-[#0D2620]">Daftar Outlet &amp; Pengaturan Cabang</h3>
                                    <p class="text-[11px] text-slate-500 mt-0.5" x-text="'Terpakai: ' + outlets.length + ' / ' + (business.plan_limits ? business.plan_limits.max_outlets : 1) + ' outlet sesuai paket'"></p>
                                </div>
                                <button @click="showCreateOutletModal = true" class="inline-flex items-center justify-center gap-1.5 h-8 px-3.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-xs font-semibold leading-none transition shrink-0">
                                    <svg class="w-3.5 h-3.5 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                                    <span class="leading-none">Tambah Outlet</span>
                                </button>
                            </div>
                            <div class="divide-y divide-slate-100">
                                <template x-for="out in outlets" :key="out.id">
                                    <div class="py-3.5 first:pt-1 last:pb-1 flex flex-wrap justify-between items-start gap-3 text-xs">
                                        <div class="space-y-1 min-w-0 flex-1">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-bold text-slate-900" x-text="out.name"></span>
                                                <span x-show="out.outlet_code" class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-tabular text-[10px]" x-text="out.outlet_code"></span>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold"
                                                    :class="out.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                                    x-text="out.is_active ? 'Aktif' : 'Nonaktif'"></span>
                                            </div>
                                            <div class="text-slate-500 break-words" x-text="(out.address || '-') + (out.city ? ', ' + out.city : '') + (out.phone ? ' · ' + out.phone : '')"></div>
                                            <div class="flex flex-wrap gap-1.5 pt-1">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-medium border"
                                                    :class="out.tax_percentage !== null && out.tax_percentage !== undefined ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-slate-50 border-slate-200 text-slate-500'"
                                                    x-text="out.tax_percentage !== null && out.tax_percentage !== undefined ? ('Pajak Cabang: ' + out.tax_percentage + '%') : ('Pajak Ikut Pusat: ' + (business.tax_percentage ?? 0) + '%')"></span>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-medium border"
                                                    :class="(out.receipt_header || out.receipt_footer) ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-slate-50 border-slate-200 text-slate-500'"
                                                    x-text="(out.receipt_header || out.receipt_footer) ? 'Struk Kustom Cabang' : 'Struk Ikut Pusat'"></span>
                                            </div>
                                        </div>
                                        <button type="button" @click="openActionPopup('outlet', out, $event)"
                                            class="inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 hover:border-slate-300 text-slate-700 font-medium text-[11px] transition whitespace-nowrap shrink-0">
                                            <span>Aksi</span>
                                            <svg class="w-3 h-3 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>
                        <div class="pt-4 mt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                            <span>Pajak &amp; struk cabang memprioritaskan pengaturan khusus outlet jika diisi.</span>
                            <button type="button" @click="openPosPreviewModal()" class="text-[#0D7A5F] font-semibold hover:underline shrink-0">Preview Kasir →</button>
                        </div>
                    </div>

                    <!-- Right Card: Business Profile & Default Receipt (Equal Height) -->
                    <div class="bg-white p-4 sm:p-6 rounded-xl border border-slate-200 flex flex-col justify-between h-full text-xs min-w-0">
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3.5">
                                <div class="min-w-0">
                                    <h3 class="text-sm font-bold text-[#0D2620]">Profil Bisnis &amp; Default Struk Pusat</h3>
                                    <p class="text-[11px] text-slate-500 mt-0.5">Berlaku otomatis untuk cabang yang tidak memakai pengaturan khusus.</p>
                                </div>
                                <button type="button" @click="editBusinessMode = !editBusinessMode"
                                    class="inline-flex items-center justify-center h-8 px-3 rounded-md border border-slate-200 bg-white hover:bg-slate-50 hover:border-slate-300 text-slate-700 text-xs font-medium transition shrink-0"
                                    x-text="editBusinessMode ? 'Batal' : 'Edit Profil'"></button>
                            </div>
                            <div x-show="!editBusinessMode" class="divide-y divide-slate-100">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 py-2.5 first:pt-1">
                                    <span class="text-slate-500 shrink-0">Logo Usaha (Struk Hitam Putih)</span>
                                    <div class="flex items-center gap-2.5 sm:justify-end">
                                        <template x-if="business.logo_url">
                                            <div class="flex items-center gap-2">
                                                <img :src="business.logo_url" alt="Logo Usaha" class="h-10 w-10 rounded border border-slate-200 object-contain bg-white p-0.5">
                                                <img :src="business.logo_url" alt="Preview Struk Hitam Putih" class="h-10 w-10 rounded border border-slate-300 object-contain bg-white p-0.5" style="filter: grayscale(100%) contrast(165%) brightness(95%);" title="Tampilan hitam putih saat dicetak di nota">
                                            </div>
                                        </template>
                                        <span x-show="!business.logo_url" class="text-[11px] text-slate-400">Belum ada logo (nota pakai teks)</span>
                                    </div>
                                </div>
                                <div class="flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-4 py-2.5"><span class="text-slate-500 shrink-0">Nama Bisnis</span><b class="sm:text-right text-slate-900 break-words" x-text="business.name"></b></div>
                                <div class="flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-4 py-2.5"><span class="text-slate-500 shrink-0">Pemilik</span><b class="sm:text-right text-slate-900 break-words" x-text="business.owner_name"></b></div>
                                <div class="flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-4 py-2.5"><span class="text-slate-500 shrink-0">Email</span><b class="sm:text-right text-slate-900 break-all" x-text="business.email"></b></div>
                                <div class="flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-4 py-2.5"><span class="text-slate-500 shrink-0">Telepon</span><b class="sm:text-right text-slate-900" x-text="business.phone || '-'"></b></div>
                                <div class="flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-4 py-2.5"><span class="text-slate-500 shrink-0">Alamat Pusat</span><b class="sm:text-right sm:max-w-[260px] text-slate-900 break-words" x-text="business.address || '-'"></b></div>
                                <div class="flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-4 py-2.5"><span class="text-slate-500 shrink-0">Mata Uang &amp; Pajak Default</span><b class="sm:text-right text-slate-900" x-text="(business.currency || 'IDR') + ' (Pajak ' + (business.tax_percentage || 0) + '%)'"></b></div>
                                <div class="flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-4 py-2.5 last:pb-1"><span class="text-slate-500 shrink-0">Catatan Bawah Struk Default</span><b class="sm:text-right sm:max-w-[260px] text-slate-900 whitespace-pre-line break-words" x-text="business.receipt_footer || '-'"></b></div>
                            </div>
                            <form x-show="editBusinessMode" @submit.prevent="saveBusinessProfile()" class="space-y-3" x-cloak>
                                <div class="p-3 bg-[#F7FAF9] border border-slate-200 rounded-lg space-y-2.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <div>
                                            <label class="block text-[10px] font-bold uppercase text-[#0D2620]">Logo Usaha untuk Nota Struk</label>
                                            <p class="text-[10px] text-slate-500">Logo bebas berwarna, otomatis diubah ke hitam putih (monokrom) saat menjadi nota.</p>
                                        </div>
                                        <button x-show="activeBusinessLogoPreview" type="button" @click="clearBusinessLogoSelection()"
                                            class="px-2 py-1 rounded border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 text-[10px] font-semibold shrink-0 transition">
                                            Hapus Logo
                                        </button>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-3">
                                        <div class="flex items-center gap-2 shrink-0">
                                            <div class="w-14 h-14 rounded-lg border border-slate-200 bg-white flex items-center justify-center overflow-hidden p-1">
                                                <img x-show="activeBusinessLogoPreview" :src="activeBusinessLogoPreview" alt="Preview Logo Asli" class="w-full h-full object-contain">
                                                <span x-show="!activeBusinessLogoPreview" class="text-[10px] text-slate-400 text-center leading-tight">Belum ada</span>
                                            </div>
                                            <div x-show="activeBusinessLogoPreview" class="text-center" x-cloak>
                                                <div class="w-14 h-14 rounded-lg border border-slate-800/30 bg-white flex items-center justify-center overflow-hidden p-1">
                                                    <img :src="activeBusinessLogoPreview" alt="Preview Nota Hitam Putih" class="w-full h-full object-contain" style="filter: grayscale(100%) contrast(165%) brightness(95%);">
                                                </div>
                                                <span class="text-[9px] font-semibold text-slate-500 block mt-0.5">Hasil Nota B&amp;W</span>
                                            </div>
                                        </div>
                                        <div class="w-full sm:w-auto sm:flex-1 min-w-0">
                                            <input id="business-logo-input" type="file" x-ref="businessLogoInput" accept="image/png,image/jpeg,image/webp" @change="handleBusinessLogoFile($event)" class="sr-only">
                                            <label for="business-logo-input"
                                                class="flex items-center justify-between gap-2.5 px-3 py-2.5 bg-white border border-dashed border-[#0D7A5F]/45 hover:border-[#0D7A5F] hover:bg-[#E6F4EF]/35 rounded-lg cursor-pointer transition group">
                                                <div class="flex items-center gap-2.5 min-w-0">
                                                    <span class="w-8 h-8 rounded-md bg-[#E6F4EF] text-[#0D7A5F] group-hover:bg-[#0D7A5F] group-hover:text-white flex items-center justify-center shrink-0 transition">
                                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
                                                    </span>
                                                    <div class="min-w-0 leading-tight">
                                                        <div class="text-[11px] font-bold text-[#0D2620] truncate" x-text="businessLogoFile ? businessLogoFile.name : (activeBusinessLogoPreview ? 'Ganti File Logo' : 'Unggah Logo Usaha')"></div>
                                                        <div class="text-[10px] text-slate-400 mt-0.5 truncate">PNG, JPG, WEBP · Maks. 2 MB</div>
                                                    </div>
                                                </div>
                                                <span class="px-2.5 py-1 rounded-md bg-[#0D2620] text-white text-[10px] font-bold shrink-0 group-hover:bg-[#0D7A5F] transition" x-text="activeBusinessLogoPreview ? 'Ganti' : 'Pilih File'"></span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Nama Bisnis</label>
                                    <input type="text" x-model="businessForm.name" required class="w-full px-3 py-2 border border-slate-200 rounded-md">
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">No. Telepon</label>
                                        <input type="text" x-model="businessForm.phone" class="w-full px-3 py-2 border border-slate-200 rounded-md">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Pajak Default (%)</label>
                                        <input type="number" step="0.5" min="0" max="100" x-model.number="businessForm.tax_percentage" required class="w-full px-3 py-2 border border-slate-200 rounded-md">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Alamat Pusat</label>
                                    <input type="text" x-model="businessForm.address" class="w-full px-3 py-2 border border-slate-200 rounded-md">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Catatan Bawah Struk Default</label>
                                    <input type="text" x-model="businessForm.receipt_footer" class="w-full px-3 py-2 border border-slate-200 rounded-md">
                                </div>
                                <button type="submit" :disabled="isSaving" class="w-full py-2.5 bg-[#0D7A5F] hover:bg-[#095C47] disabled:opacity-60 text-white rounded-md font-bold transition inline-flex items-center justify-center gap-2">
                                    <svg x-show="isSaving" class="w-4 h-4 animate-spin text-white" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"/></svg>
                                    <span x-text="isSaving ? 'Menyimpan...' : 'Simpan Profil Bisnis'"></span>
                                </button>
                            </form>
                        </div>
                        <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between gap-2 text-[11px] text-slate-500">
                            <span>Perubahan profil pusat otomatis tampil di struk outlet standar.</span>
                            <button type="button" @click="setTab('billing')" class="text-[#0D7A5F] font-semibold hover:underline shrink-0">Kelola Paket →</button>
                        </div>
                    </div>
                </div>

                <!-- Full-Width Setup Device Bar (Balanced Across Grid, Subscription-Gated) -->
                <div class="bg-white p-5 rounded-xl border border-slate-200 flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5 min-w-0 flex-1">
                        <div class="w-10 h-10 rounded-lg border flex items-center justify-center shrink-0"
                            :class="business.can_install_apk ? 'bg-[#E6F4EF] border-[#0D7A5F]/20 text-[#0D7A5F]' : 'bg-slate-100 border-slate-200 text-slate-500'">
                            <i data-lucide="smartphone" class="w-5 h-5"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-sm font-bold text-[#0D2620]">Pemasangan Aplikasi Kasir Perangkat Outlet</span>
                                <span x-show="!business.can_install_apk" class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-semibold">Perlu Langganan Aktif</span>
                            </div>
                            <p x-show="business.can_install_apk" class="text-xs text-slate-500 mt-0.5">Unduh installer Android (<b>.APK</b>) untuk perangkat kasir atau baca panduan pasang <b>WebAPK / PWA</b> via browser. Setelah terpasang, kasir cukup login dengan akun Kasir masing-masing.</p>
                            <p x-show="!business.can_install_apk" class="text-xs text-slate-500 mt-0.5">Pemasangan aplikasi kasir pada perangkat outlet terbuka otomatis setelah Anda berlangganan paket aktif di menu Langganan &amp; Tagihan.</p>
                        </div>
                    </div>
                    <div x-show="business.can_install_apk" class="flex flex-wrap items-center gap-2 shrink-0">
                        <button type="button" @click="installKasirApk('webapk')"
                            class="inline-flex items-center justify-center gap-2 h-9 px-3.5 bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300 text-slate-700 rounded-md text-xs font-bold transition">
                            <i data-lucide="smartphone" class="w-4 h-4 text-[#0D7A5F] shrink-0"></i> Cara Pasang WebAPK
                        </button>
                        <button type="button" @click="installKasirApk('apk')"
                            class="inline-flex items-center justify-center gap-2 h-9 px-3.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-xs font-bold transition">
                            <i data-lucide="download" class="w-4 h-4 shrink-0"></i> Download File .APK
                        </button>
                    </div>
                    <button x-show="!business.can_install_apk" type="button" @click="setTab('billing')"
                        class="inline-flex items-center gap-2 h-9 px-4 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-xs font-bold transition shrink-0">
                        Aktifkan Paket Langganan →
                    </button>
                </div>
            </div>

            <!-- TAB 5C: PENGATURAN FITUR BISNIS, MENU OWNER, ADMIN & KASIR (OWNER EXCLUSIVE) -->
            <div x-show="tab === 'settings' && user.role === 'owner'" class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden custom-scrollbar space-y-5 sm:pr-1" x-cloak>
                <div class="bg-white p-4 sm:p-5 rounded-lg border border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="max-w-2xl min-w-0">
                        <h3 class="text-sm font-bold text-[#0D2620]">Kustomisasi Modul Bisnis, Menu Dashboard &amp; Terminal Kasir</h3>
                        <p class="text-xs text-slate-500 mt-1">Atur mode fokus usaha, aktifkan modul tambahan pada menu <b>Owner</b> &amp; <b>Admin</b> (seperti Kas &amp; Pengeluaran, Kulakan PO, Komisi, Kasbon, dan Resep Bahan), serta kendalikan tombol pada layar <b>Kasir POS</b>. Menu Owner &amp; Admin langsung menyesuaikan setelah disimpan, sedangkan perangkat Kasir aktif setelah halaman kasir dimuat ulang.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 w-full lg:w-auto lg:shrink-0">
                        <button type="button" @click="openPosPreviewModal(selectedOutletId || null)" class="inline-flex items-center justify-center gap-1.5 h-8 px-3 bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300 text-slate-700 rounded-md text-xs font-medium leading-none transition">
                            <i data-lucide="eye" class="w-3.5 h-3.5 text-slate-500 shrink-0"></i> <span class="leading-none">Preview Layar Kasir</span>
                        </button>
                        <button type="button" @click="resetFeatureSettings()" class="inline-flex items-center justify-center h-8 px-3 bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300 text-slate-700 rounded-md text-xs font-medium leading-none transition">Reset Default</button>
                        <button type="button" @click="saveFeatureSettings()" :disabled="isSaving" class="w-full sm:w-auto justify-center h-8 px-4 bg-[#0D7A5F] hover:bg-[#095C47] disabled:opacity-60 text-white rounded-md text-xs font-bold leading-none transition inline-flex items-center gap-1.5">
                            <svg x-show="isSaving" class="w-3.5 h-3.5 animate-spin text-white shrink-0 block" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"/></svg>
                            <span x-text="isSaving ? 'Menyimpan...' : 'Simpan Pengaturan Fitur'"></span>
                        </button>
                    </div>
                </div>

                <!-- Fokus Model Bisnis & Modul Bedah Bahan -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-5">
                    <div class="lg:col-span-2 bg-white rounded-lg border border-slate-200 overflow-hidden">
                        <div class="px-4 sm:px-5 py-3.5 bg-slate-50 border-b border-slate-200">
                            <div class="text-xs font-bold text-slate-900">Mode Fokus Penjualan Bisnis</div>
                            <p class="text-[11px] text-slate-500">Sesuaikan tampilan Kasir POS &amp; Dashboard agar fokus pada penjualan Produk Fisik, Jasa Non-Stok, atau Gabungan keduanya.</p>
                        </div>
                        <div class="p-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <button type="button" @click="posFocusModeForm = 'product'"
                                class="p-3.5 rounded-lg border text-left transition flex flex-col justify-between gap-1.5"
                                :class="posFocusModeForm === 'product' ? 'border-[#0D7A5F] bg-[#E6F4EF]/60 ring-1 ring-[#0D7A5F]' : 'border-slate-200 bg-white hover:border-slate-300'">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-[#0D2620]">Produk Saja</span>
                                    <span x-show="posFocusModeForm === 'product'" class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-[#0D7A5F] text-white">Aktif</span>
                                </div>
                                <p class="text-[11px] text-slate-500 leading-snug">Untuk ritel, minimarket, kafe/resto. Menu stok &amp; bedah bahan aktif penuh.</p>
                            </button>
                            <button type="button" @click="posFocusModeForm = 'service'"
                                class="p-3.5 rounded-lg border text-left transition flex flex-col justify-between gap-1.5"
                                :class="posFocusModeForm === 'service' ? 'border-[#0D7A5F] bg-[#E6F4EF]/60 ring-1 ring-[#0D7A5F]' : 'border-slate-200 bg-white hover:border-slate-300'">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-[#0D2620]">Jasa Saja</span>
                                    <span x-show="posFocusModeForm === 'service'" class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-[#0D7A5F] text-white">Aktif</span>
                                </div>
                                <p class="text-[11px] text-slate-500 leading-snug">Untuk barbershop, salon, laundry, jasa service. Menu stok &amp; bahan disembunyikan.</p>
                            </button>
                            <button type="button" @click="posFocusModeForm = 'both'"
                                class="p-3.5 rounded-lg border text-left transition flex flex-col justify-between gap-1.5"
                                :class="posFocusModeForm === 'both' ? 'border-[#0D7A5F] bg-[#E6F4EF]/60 ring-1 ring-[#0D7A5F]' : 'border-slate-200 bg-white hover:border-slate-300'">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-[#0D2620]">Produk &amp; Jasa</span>
                                    <span x-show="posFocusModeForm === 'both'" class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-[#0D7A5F] text-white">Aktif</span>
                                </div>
                                <p class="text-[11px] text-slate-500 leading-snug">Gabungan keduanya (misal salon + produk haircare, atau bengkel + sparepart).</p>
                            </button>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden flex flex-col justify-between">
                        <div>
                            <div class="px-4 sm:px-5 py-3.5 bg-slate-50 border-b border-slate-200">
                                <div class="text-xs font-bold text-slate-900">Modul Bedah Bahan &amp; Resep (BoM)</div>
                                <p class="text-[11px] text-slate-500">Kontrol stok bahan mentah (gram, ml, pcs) &amp; hitung HPP otomatis.</p>
                            </div>
                            <div class="p-4 flex items-center justify-between gap-4">
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs font-semibold text-slate-900">Aktifkan Bahan Baku &amp; Resep</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5"
                                        x-text="posFocusModeForm === 'service' ? 'Otomatis nonaktif saat Mode Fokus Jasa Saja dipilih.' : 'Pemotongan bahan otomatis per penjualan &amp; hitung HPP produk.'"></div>
                                </div>
                                <button type="button" role="switch"
                                    :disabled="posFocusModeForm === 'service'"
                                    :aria-checked="featureSettingsForm.feature_bom_recipes && posFocusModeForm !== 'service'"
                                    @click="if (posFocusModeForm !== 'service') featureSettingsForm.feature_bom_recipes = !featureSettingsForm.feature_bom_recipes"
                                    class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none disabled:opacity-40 disabled:cursor-not-allowed"
                                    :class="(featureSettingsForm.feature_bom_recipes && posFocusModeForm !== 'service') ? 'bg-[#0D7A5F]' : 'bg-slate-300'">
                                    <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow transition duration-200"
                                        :class="(featureSettingsForm.feature_bom_recipes && posFocusModeForm !== 'service') ? 'translate-x-5' : 'translate-x-0'"></span>
                                </button>
                            </div>
                        </div>
                        <div class="px-4 py-2.5 bg-slate-50/70 border-t border-slate-100 text-[11px] text-slate-500">
                            Klik <b>Simpan Pengaturan Fitur</b> di atas untuk menerapkan perubahan.
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5">
                    <!-- Pengaturan Tombol & Fitur Kasir -->
                    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden min-w-0">
                        <div class="px-4 sm:px-5 py-3.5 bg-slate-50 border-b border-slate-200">
                            <div class="text-xs font-bold text-slate-900">Pengaturan Layar Kasir POS (Role: Kasir)</div>
                            <p class="text-[11px] text-slate-500">Menentukan tombol apa saja yang muncul dan boleh dipakai kasir.</p>
                        </div>
                        <div class="divide-y divide-slate-100">
                            <template x-for="item in cashierFeatureToggleMeta" :key="item.key">
                                <div class="p-3.5 sm:p-4 flex items-center justify-between gap-3 sm:gap-4 hover:bg-slate-50/50">
                                    <div class="min-w-0 flex-1 break-words">
                                        <div class="text-xs font-semibold text-slate-900" x-text="item.title"></div>
                                        <div class="text-[11px] text-slate-500 mt-0.5" x-text="item.desc"></div>
                                    </div>
                                    <button type="button" role="switch" :aria-checked="featureSettingsForm[item.key]"
                                        @click="featureSettingsForm[item.key] = !featureSettingsForm[item.key]"
                                        class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none"
                                        :class="featureSettingsForm[item.key] ? 'bg-[#0D7A5F]' : 'bg-slate-300'">
                                        <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow transition duration-200"
                                            :class="featureSettingsForm[item.key] ? 'translate-x-5' : 'translate-x-0'"></span>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Pengaturan Akses Fitur Admin Toko -->
                    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden min-w-0">
                        <div class="px-4 sm:px-5 py-3.5 bg-slate-50 border-b border-slate-200">
                            <div class="text-xs font-bold text-slate-900">Pengaturan Menu &amp; Akses Admin Toko (Role: Admin Opsional)</div>
                            <p class="text-[11px] text-slate-500">Membatasi halaman/fitur apa saja yang bisa dibuka jika bisnis memiliki Admin.</p>
                        </div>
                        <div class="divide-y divide-slate-100">
                            <template x-for="item in adminFeatureToggleMeta" :key="item.key">
                                <div class="p-3.5 sm:p-4 flex items-center justify-between gap-3 sm:gap-4 hover:bg-slate-50/50">
                                    <div class="min-w-0 flex-1 break-words">
                                        <div class="text-xs font-semibold text-slate-900" x-text="item.title"></div>
                                        <div class="text-[11px] text-slate-500 mt-0.5" x-text="item.desc"></div>
                                    </div>
                                    <button type="button" role="switch" :aria-checked="featureSettingsForm[item.key]"
                                        @click="featureSettingsForm[item.key] = !featureSettingsForm[item.key]"
                                        class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none"
                                        :class="featureSettingsForm[item.key] ? 'bg-[#0D7A5F]' : 'bg-slate-300'">
                                        <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow transition duration-200"
                                            :class="featureSettingsForm[item.key] ? 'translate-x-5' : 'translate-x-0'"></span>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- FITUR OPSIONAL PER PAKET LANGGANAN (DEFAULT NONAKTIF, TERKELOMPOK PER TIER) -->
                <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
                    <div class="px-4 sm:px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-slate-900">Fitur Tambahan per Paket Langganan (Opsional — Default Nonaktif)</div>
                            <p class="text-[11px] text-slate-500 mt-0.5">Secara default dinonaktifkan agar menu Owner, Admin, dan layar Kasir tetap ringkas. Modul yang diaktifkan akan langsung muncul pada sidebar Owner/Admin serta layar Kasir sesuai fungsinya.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <span class="px-2.5 py-1 rounded-md bg-white border border-slate-200 text-[11px] font-semibold text-slate-700 font-tabular"
                                x-text="Object.values(tieredOptInToggleMeta).filter(m => featureSettingsForm[m.key] && isPlanFeatureEligible(m.key)).length + ' / ' + tieredOptInToggleMeta.length + ' Aktif'"></span>
                            <span class="px-2.5 py-1 rounded-md bg-[#E6F4EF] border border-[#0D7A5F]/25 text-[11px] font-bold text-[#0D7A5F]"
                                x-text="'Paket: ' + ((business.subscription_summary && business.subscription_summary.plan_name) || 'Belum Aktif')"></span>
                        </div>
                    </div>

                    <div class="p-4 grid grid-cols-1 xl:grid-cols-3 gap-4 items-stretch bg-[#F7FAF9]/70">
                        <template x-for="tier in [
                            { rank: 1, title: 'Starter+', badgeClass: 'bg-[#E6F4EF] text-[#0D7A5F] border-[#0D7A5F]/25', desc: 'Operasional kas & cetak pesanan harian' },
                            { rank: 2, title: 'Business+', badgeClass: 'bg-amber-50 text-amber-800 border-amber-200', desc: 'Kontrol cabang, grosir & komisi staf' },
                            { rank: 3, title: 'Pro Enterprise', badgeClass: 'bg-[#0D2620] text-[#34D399] border-[#0D2620]', desc: 'Skala besar, CSV, split payment & kasbon' }
                        ]" :key="'tier-grp-' + tier.rank">
                            <div class="bg-white rounded-lg border border-slate-200 overflow-hidden flex flex-col">
                                <div class="px-4 py-3 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded border text-[10px] font-extrabold uppercase tracking-wider"
                                            :class="tier.badgeClass" x-text="tier.title"></span>
                                        <div class="text-[11px] text-slate-500 mt-1 truncate" x-text="tier.desc"></div>
                                    </div>
                                    <button x-show="Number((business.subscription_summary && business.subscription_summary.plan_tier_rank) || 0) < tier.rank"
                                        type="button" @click="setTab('billing')"
                                        class="px-2.5 py-1 rounded-md bg-[#0D2620] hover:bg-[#143B32] text-[#34D399] text-[10px] font-bold shrink-0 transition">
                                        Upgrade →
                                    </button>
                                    <span x-show="Number((business.subscription_summary && business.subscription_summary.plan_tier_rank) || 0) >= tier.rank"
                                        class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-bold shrink-0">Terbuka</span>
                                </div>
                                <div class="divide-y divide-slate-100 flex-1">
                                    <template x-for="item in tieredOptInToggleMeta.filter(m => m.min_rank === tier.rank)" :key="'optin-' + item.key">
                                        <div class="p-3.5 flex items-start justify-between gap-3 transition"
                                            :class="(featureSettingsForm[item.key] && isPlanFeatureEligible(item.key)) ? 'bg-[#E6F4EF]/30' : 'hover:bg-slate-50/60'">
                                            <div class="min-w-0 flex-1 break-words">
                                                <div class="text-xs font-semibold text-slate-900 leading-snug" x-text="item.title"></div>
                                                <div class="text-[11px] text-slate-500 mt-0.5 leading-relaxed" x-text="item.desc"></div>
                                            </div>
                                            <button type="button" role="switch"
                                                :disabled="!isPlanFeatureEligible(item.key)"
                                                :aria-checked="featureSettingsForm[item.key] && isPlanFeatureEligible(item.key)"
                                                @click="if (isPlanFeatureEligible(item.key)) featureSettingsForm[item.key] = !featureSettingsForm[item.key]"
                                                class="mt-0.5 relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none disabled:opacity-40 disabled:cursor-not-allowed"
                                                :class="(featureSettingsForm[item.key] && isPlanFeatureEligible(item.key)) ? 'bg-[#0D7A5F]' : 'bg-slate-300'">
                                                <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow transition duration-200"
                                                    :class="(featureSettingsForm[item.key] && isPlanFeatureEligible(item.key)) ? 'translate-x-5' : 'translate-x-0'"></span>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- TAB 5D: LANGGANAN & TAGIHAN (OWNER EXCLUSIVE — UNIFIED PORTAL) -->
            <div x-show="tab === 'billing' && user.role === 'owner'" class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden custom-scrollbar sm:pr-1 space-y-5 sm:space-y-6 pb-2" x-cloak>
                <!-- Status Langganan & Pemakaian Kuota -->
                <div class="grid grid-cols-1 md:grid-cols-4 bg-white border border-slate-200 rounded-xl divide-y md:divide-y-0 md:divide-x divide-slate-200">
                    <div class="p-4 min-w-0">
                        <span class="text-[11px] font-semibold text-slate-500">Paket &amp; Status</span>
                        <div class="text-base font-bold text-[#0D2620] mt-0.5" x-text="(billingSummary && billingSummary.plan_name) || (business.subscription_summary ? business.subscription_summary.plan_name : 'Belum Berlangganan')"></div>
                        <div class="text-[11px] text-slate-500 mt-0.5 font-tabular" x-text="(billingSummary && billingSummary.expires_at) ? ('Berlaku s.d. ' + (billingSummary.expires_at_formatted || '-')) : ((business.subscription_summary && business.subscription_summary.expires_at) ? ('Berlaku s.d. ' + business.subscription_summary.expires_at_formatted) : 'Pilih paket di bawah untuk memulai')"></div>
                    </div>
                    <div class="p-4 min-w-0">
                        <span class="text-[11px] font-semibold text-slate-500">Sisa Masa Aktif</span>
                        <div class="text-base font-bold font-tabular mt-0.5"
                            :class="((billingSummary || business.subscription_summary)?.lifecycle_status === 'expired') ? 'text-rose-600' : (((billingSummary || business.subscription_summary)?.lifecycle_status === 'none') ? 'text-slate-700' : 'text-[#0D7A5F]')"
                            x-text="(billingSummary && billingSummary.countdown_label) || (business.subscription_summary ? business.subscription_summary.countdown_label : 'Belum Aktif')"></div>
                        <div class="text-[11px] text-slate-500 mt-0.5" x-text="business.can_install_apk ? 'Aplikasi kasir siap dipasang' : 'Perlu paket aktif untuk pasang APK'"></div>
                    </div>
                    <div class="p-4 min-w-0">
                        <span class="text-[11px] font-semibold text-slate-500">Kuota Outlet &amp; Staf</span>
                        <div class="text-base font-bold font-tabular text-slate-900 mt-0.5" x-text="(billingSummary && billingSummary.max_outlets > 0) ? ((billingUsage.outlets_count || 0) + '/' + billingSummary.max_outlets + ' outlet · ' + (billingUsage.users_count || 0) + '/' + (billingSummary.max_users || 0) + ' staf') : 'Mengikuti Paket'"></div>
                        <div class="text-[11px] text-slate-500 mt-0.5 font-tabular" x-text="(billingSummary && billingSummary.max_products > 0) ? ((billingUsage.products_count || 0) + '/' + billingSummary.max_products + ' produk') : 'Belum ada kuota paket aktif'"></div>
                    </div>
                    <div class="p-4 flex flex-wrap items-center justify-between gap-2 min-w-0">
                        <div class="min-w-0">
                            <span class="text-[11px] font-semibold text-slate-500">Perangkat Kasir</span>
                            <div class="text-xs font-semibold text-slate-800 mt-0.5" x-text="business.can_install_apk ? 'Siap Dipasang di Cabang' : 'Menunggu Langganan Aktif'"></div>
                        </div>
                        <div x-show="business.can_install_apk" class="flex flex-wrap items-center gap-1.5 shrink-0">
                            <button type="button" @click="installKasirApk('webapk')" class="inline-flex items-center justify-center gap-1 h-8 px-2.5 bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300 text-slate-700 rounded-md text-xs font-bold leading-none transition">Cara WebAPK</button>
                            <button type="button" @click="installKasirApk('apk')" class="inline-flex items-center justify-center gap-1 h-8 px-2.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-xs font-bold leading-none transition">Download .APK</button>
                        </div>
                    </div>
                </div>

                <!-- Pilihan Paket + Durasi Multi-Bulan/Tahun -->
                <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-6 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4">
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-[#0D2620]" x-text="business.service_type === 'template_saas' ? 'Perpanjang atau Upgrade Paket Langganan' : 'Pilih Paket &amp; Durasi Berlangganan TANDHA POS'"></h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">Pilih kapasitas cabang beserta fleksibilitas durasi berlangganan mulai 1 bulan hingga 3 tahun.</p>
                        </div>
                        <span class="px-2.5 py-1 bg-[#E6F4EF] text-[#0D7A5F] text-[11px] font-semibold rounded-md">Nota Lunas Otomatis Tersedia</span>
                    </div>

                    <!-- Loading Skeleton -->
                    <div x-show="billingLoading && billingPlans.length === 0" class="grid grid-cols-1 md:grid-cols-3 gap-3 animate-pulse">
                        <div class="h-24 bg-slate-100 rounded-lg"></div>
                        <div class="h-24 bg-slate-100 rounded-lg"></div>
                        <div class="h-24 bg-slate-100 rounded-lg"></div>
                    </div>

                    <!-- Packet Cards -->
                    <div x-show="billingPlans.length > 0" class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <template x-for="plan in billingPlans" :key="'bp-' + plan.id">
                            <button type="button" @click="selectedPlanId = plan.id"
                                class="p-4 rounded-xl border text-left flex flex-col justify-between gap-3 transition min-w-0"
                                :class="String(selectedPlanId) === String(plan.id) ? 'bg-[#E6F4EF]/60 border-[#0D7A5F] ring-1 ring-[#0D7A5F]/20' : 'bg-white border-slate-200 hover:border-slate-300'">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#0D7A5F]" x-text="'Paket ' + plan.name"></span>
                                        <div class="text-base font-extrabold font-tabular text-[#0D2620] mt-1" x-text="formatRupiah(plan.price_monthly) + '/bln'"></div>
                                    </div>
                                    <span class="w-4 h-4 rounded-full border flex items-center justify-center shrink-0 mt-0.5"
                                        :class="String(selectedPlanId) === String(plan.id) ? 'bg-[#0D7A5F] border-[#0D7A5F] text-white' : 'border-slate-300 bg-white'">
                                        <span x-show="String(selectedPlanId) === String(plan.id)" class="text-[10px] font-bold">✓</span>
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-600 pt-2 border-t border-slate-200/80 font-tabular"
                                    x-text="'Maks. ' + plan.max_outlets + ' Outlet · ' + plan.max_users + ' Akun Staf · ' + plan.max_products + ' Produk'"></div>
                            </button>
                        </template>
                    </div>

                    <!-- Duration Selector (1 Bulan s.d. 3 Tahun) -->
                    <div class="pt-1">
                        <label class="block text-xs font-bold text-[#0D2620] mb-2">Pilih Durasi Berlangganan</label>
                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2">
                            <template x-for="period in billingPeriods" :key="'dur-' + period.months">
                                <button type="button" @click="billingDurationMonths = period.months"
                                    class="px-3 py-2.5 rounded-lg border text-left transition min-w-0"
                                    :class="Number(billingDurationMonths) === Number(period.months) ? 'bg-[#0D2620] border-[#0D2620] text-white' : 'bg-slate-50 border-slate-200 hover:border-slate-300 text-slate-700'">
                                    <div class="text-xs font-bold" :class="Number(billingDurationMonths) === Number(period.months) ? 'text-[#34D399]' : 'text-[#0D2620]'" x-text="period.label"></div>
                                    <div class="text-[10px] mt-0.5 font-tabular" :class="Number(billingDurationMonths) === Number(period.months) ? 'text-slate-300' : 'text-slate-500'" x-text="period.days.toLocaleString('id-ID') + ' hari aktif'"></div>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Billing Summary & Single Clear Action CTA -->
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex flex-wrap items-center justify-between gap-4">
                        <div class="space-y-0.5 min-w-0 flex-1">
                            <div class="text-[11px] text-slate-500" x-text="'Ringkasan: ' + selectedPlanSummaryText + ' · Durasi ' + selectedBillingPeriodLabel"></div>
                            <div class="text-lg font-extrabold font-tabular text-[#0D2620]" x-text="'Total: ' + formatRupiah(computedBillingAmount)"></div>
                            <div class="text-[11px] text-slate-500 flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span>Payment gateway Midtrans sedang dalam pengajuan. Tagihan tercatat langsung untuk aktivasi oleh tim Admin.</span>
                                <a href="https://wa.me/{{ preg_replace('/\D+/', '', (string) config('services.whatsapp.sekayasa_number', '628970864932')) }}?text={{ rawurlencode('Halo Tim TANDHA by SEKA GROUP, saya ingin bertanya seputar paket langganan & pembayaran TANDHA POS.') }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#0D7A5F] hover:underline">Tanya Admin TANDHA (WhatsApp) →</a>
                            </div>
                        </div>
                        <button type="button" @click="rentTemplateAction()" :disabled="submittingRent || !selectedPlanId"
                            class="w-full sm:w-auto justify-center px-5 py-2.5 bg-[#0D7A5F] hover:bg-[#095C47] disabled:opacity-50 text-white rounded-md text-xs font-bold transition inline-flex items-center gap-2 shrink-0">
                            <svg x-show="submittingRent" class="w-4 h-4 animate-spin text-white" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"/></svg>
                            <span x-text="submittingRent ? 'Membuat Tagihan...' : 'Buat Tagihan Langganan →'"></span>
                        </button>
                    </div>

                    <!-- Pending Payment Box -->
                    <template x-if="pendingPayment">
                        <div class="bg-[#F7FAF9] border border-[#0D7A5F] rounded-xl overflow-hidden">
                            <div class="bg-[#0D2620] text-white px-5 py-3 flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="text-[10px] font-bold text-[#34D399] uppercase tracking-wider">Tagihan Menunggu Verifikasi</span>
                                    <div class="text-xs font-tabular font-bold" x-text="pendingPayment.invoice_number"></div>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full bg-amber-400/20 text-amber-300 text-[11px] font-semibold">Pending</span>
                            </div>
                            <div class="p-5 space-y-3 text-xs">
                                <div class="bg-white p-4 rounded-lg border border-slate-200 grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <div class="text-[11px] text-slate-500">Paket &amp; Durasi</div>
                                        <div class="font-bold text-slate-900 mt-0.5" x-text="(pendingPayment.plan ? pendingPayment.plan.name : '-') + ' · ' + ((pendingPayment.duration_months || 1) + ' Bulan')"></div>
                                    </div>
                                    <div>
                                        <div class="text-[11px] text-slate-500">Total Tagihan</div>
                                        <div class="font-bold font-tabular text-[#0D7A5F] mt-0.5" x-text="formatRupiah(pendingPayment.amount)"></div>
                                    </div>
                                    <div class="sm:text-right">
                                        <div class="text-[11px] text-slate-500">Batas Waktu Tagihan</div>
                                        <div class="font-medium text-slate-800 mt-0.5 font-tabular" x-text="formatDate(pendingPayment.expires_at)"></div>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <span class="text-[11px] text-slate-500">Status diperbarui otomatis setiap 3 detik setelah Admin mengonfirmasi tagihan ini.</span>
                                    <button type="button" @click="manualCheckPayment()" :disabled="checkingPayment"
                                        class="h-8 px-3.5 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 rounded-md text-xs font-semibold leading-none transition inline-flex items-center justify-center gap-1.5">
                                        <svg x-show="checkingPayment" class="w-3.5 h-3.5 animate-spin text-[#0D7A5F] shrink-0 block" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"/></svg>
                                        <span class="leading-none" x-text="checkingPayment ? 'Memeriksa...' : 'Cek Status Pembayaran'"></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Riwayat Tagihan & Nota Lunas -->
                <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                    <div class="px-4 sm:px-5 py-3.5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h3 class="text-xs font-bold text-slate-900">Riwayat Tagihan &amp; Nota Lunas</h3>
                            <p class="text-[11px] text-slate-500" x-text="payPaginationRangeLabel"></p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                            <div class="relative flex-1 sm:flex-none" @click.outside="if (openDropdown === 'payStatusFilter') openDropdown = null">
                                <button type="button" @click="toggleDropdown('payStatusFilter')"
                                    class="w-full sm:w-auto px-3 py-1.5 bg-slate-50 border border-slate-200 hover:border-slate-300 rounded-md text-xs font-medium text-slate-700 flex items-center gap-2 sm:min-w-[140px] justify-between">
                                    <span x-text="activePayStatusLabel"></span>
                                    <svg class="w-3.5 h-3.5 text-slate-400 transition-transform" :class="openDropdown === 'payStatusFilter' ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div x-show="openDropdown === 'payStatusFilter'" x-transition class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-44 bg-white border border-slate-200 rounded-lg shadow-lg z-40 py-1 text-xs">
                                    <template x-for="opt in payStatusOptions" :key="'bstat-' + opt.value">
                                        <button type="button" @click="payStatusFilter = opt.value; payPage = 1; openDropdown = null"
                                            class="w-full px-3 py-1.5 text-left flex items-center justify-between hover:bg-slate-50"
                                            :class="payStatusFilter === opt.value ? 'font-semibold text-emerald-700 bg-slate-50' : 'text-slate-700'">
                                            <span x-text="opt.label"></span><span x-show="payStatusFilter === opt.value">✓</span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                            <div class="relative w-full sm:w-auto">
                                <input type="text" x-model="paySearch" @input="payPage = 1" placeholder="Cari invoice atau paket..."
                                    class="pl-3 pr-7 py-1.5 bg-slate-50 border border-slate-200 rounded-md text-xs w-full sm:w-48 text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-[#0D7A5F]">
                                <button x-show="paySearch" type="button" @click="paySearch = ''; payPage = 1" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-5 h-5 inline-flex items-center justify-center rounded text-slate-400 hover:text-slate-700 text-xs leading-none">✕</button>
                            </div>
                        </div>
                    </div>
                    <div class="max-h-96 md:max-h-72 overflow-y-auto overflow-x-hidden md:overflow-x-auto custom-scrollbar">
                        <!-- Mobile Card List -->
                        <div class="md:hidden divide-y divide-slate-100">
                            <template x-for="ph in paginatedBillingHistory" :key="'mph-' + ph.id">
                                <div class="p-3.5 space-y-2 bg-white">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="font-bold font-tabular text-slate-900 text-xs" x-text="ph.invoice_number"></span>
                                                <span class="px-1.5 py-0.5 rounded-full text-[9.5px] font-bold uppercase"
                                                    :class="ph.status === 'verified' ? 'bg-emerald-50 text-emerald-700' : (ph.status === 'pending' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600')"
                                                    x-text="ph.status"></span>
                                            </div>
                                            <div class="text-[11px] font-medium text-slate-700 mt-0.5" x-text="'Paket ' + (ph.plan ? ph.plan.name : (ph.plan_name_snapshot || '-')) + ' · ' + ((ph.duration_months || 1) + ' Bulan')"></div>
                                            <div class="text-[10px] text-slate-400 font-tabular" x-text="formatDate(ph.created_at)"></div>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <div class="font-bold font-tabular text-xs text-[#0D2620] mb-1" x-text="formatRupiah(ph.amount)"></div>
                                            <button type="button" @click="openPayActionPopup(ph, $event)"
                                                class="inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-[11px] leading-none transition">
                                                <span class="leading-none">Aksi</span>
                                                <svg class="w-3 h-3 text-slate-400 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </template>
                            <div x-show="filteredBillingHistory.length === 0" class="py-10 text-center text-xs text-slate-400">Belum ada riwayat tagihan langganan.</div>
                        </div>

                        <table class="hidden md:table w-full min-w-[600px] text-left text-xs border-collapse">
                            <thead class="bg-slate-50 text-slate-500 text-[11px] font-semibold border-b border-slate-200 sticky top-0 z-10">
                                <tr>
                                    <th class="py-2.5 px-4">Invoice &amp; Nota</th>
                                    <th class="py-2.5 px-4">Paket, Durasi &amp; Tanggal</th>
                                    <th class="py-2.5 px-4 text-right">Nominal</th>
                                    <th class="py-2.5 px-4 text-center">Status</th>
                                    <th class="py-2.5 px-4 text-right w-20">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-800">
                                <template x-for="ph in paginatedBillingHistory" :key="'ph-' + ph.id">
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="py-3 px-4">
                                            <div class="font-tabular font-semibold text-slate-900" x-text="ph.invoice_number"></div>
                                            <div x-show="ph.receipt_number" class="text-[11px] font-tabular text-[#0D7A5F]" x-text="'Nota: ' + ph.receipt_number"></div>
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="font-medium text-slate-900" x-text="'Paket ' + (ph.plan ? ph.plan.name : (ph.plan_name_snapshot || '-')) + ' · ' + ((ph.duration_months || 1) + ' Bulan')"></div>
                                            <div class="text-[11px] text-slate-400 font-tabular" x-text="'Dibuat: ' + formatDate(ph.created_at) + (ph.verified_at ? ' · Lunas: ' + formatDate(ph.verified_at) : '')"></div>
                                        </td>
                                        <td class="py-3 px-4 text-right font-tabular font-semibold text-slate-900" x-text="formatRupiah(ph.amount)"></td>
                                        <td class="py-3 px-4 text-center">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase"
                                                :class="ph.status === 'verified' ? 'bg-emerald-50 text-emerald-700' : (ph.status === 'pending' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600')"
                                                x-text="ph.status"></span>
                                        </td>
                                        <td class="py-3 px-4 text-right whitespace-nowrap">
                                            <button type="button" @click="openPayActionPopup(ph, $event)"
                                                class="inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 hover:border-slate-300 text-slate-700 font-medium text-[11px] leading-none transition">
                                                <span class="leading-none">Aksi</span>
                                                <svg class="w-3 h-3 text-slate-400 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="filteredBillingHistory.length === 0">
                                    <td colspan="5" class="py-10 text-center text-xs text-slate-400">Belum ada riwayat tagihan langganan.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="bg-white border-t border-slate-200 px-5 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-3 text-slate-500">
                            <span x-text="payPaginationRangeLabel"></span>
                            <div class="relative" @click.outside="if (openDropdown === 'payPageSize') openDropdown = null">
                                <button type="button" @click="toggleDropdown('payPageSize')" class="inline-flex items-center justify-center px-2.5 py-1 bg-slate-50 border border-slate-200 rounded text-[11px] font-medium text-slate-700 gap-1.5">
                                    <span x-text="payPerPage + ' / hal'"></span>
                                    <svg class="w-3 h-3 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div x-show="openDropdown === 'payPageSize'" x-transition class="absolute bottom-full left-0 mb-1.5 w-24 bg-white border border-slate-200 rounded-md shadow-lg z-40 py-1">
                                    <template x-for="sz in [5, 10, 20, 50]" :key="'bps-' + sz">
                                        <button type="button" @click="payPerPage = sz; payPage = 1; openDropdown = null" class="w-full px-3 py-1.5 text-left text-[11px] flex items-center justify-between hover:bg-slate-50" :class="payPerPage === sz ? 'font-semibold text-emerald-700 bg-slate-50' : 'text-slate-700'">
                                            <span x-text="sz + ' baris'"></span><span x-show="payPerPage === sz">✓</span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="if (payPage > 1) payPage--" :disabled="payPage <= 1" class="inline-flex items-center justify-center h-7 px-2.5 rounded border border-slate-200 bg-white text-slate-600 font-medium leading-none disabled:opacity-40 hover:bg-slate-50 transition">‹ Prev</button>
                            <template x-for="(pg, idx) in getPageNumbers(payPage, payTotalPages)" :key="'bppg-' + idx + '-' + pg">
                                <button type="button" @click="if (typeof pg === 'number') payPage = pg" :disabled="typeof pg !== 'number'"
                                    class="w-7 h-7 inline-flex items-center justify-center rounded text-[11px] font-semibold leading-none transition"
                                    :class="payPage === pg ? 'bg-slate-900 text-white' : (typeof pg === 'number' ? 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' : 'text-slate-400 cursor-default')"
                                    x-text="pg"></button>
                            </template>
                            <button type="button" @click="if (payPage < payTotalPages) payPage++" :disabled="payPage >= payTotalPages" class="inline-flex items-center justify-center h-7 px-2.5 rounded border border-slate-200 bg-white text-slate-600 font-medium leading-none disabled:opacity-40 hover:bg-slate-50 transition">Next ›</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 5E: KONSULTASI FITUR & RIWAYAT UAT (OWNER EXCLUSIVE — UNIFIED PORTAL) -->
            <div x-show="tab === 'consultation' && user.role === 'owner'" class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden custom-scrollbar sm:pr-1 space-y-5 sm:space-y-6 pb-2" x-cloak>
                <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-6 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-200">
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-[#0D2620]">Konsultasi &amp; Penambahan Fitur Khusus TANDHA</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">Jadwalkan diskusi minimal 3 hari sebelumnya untuk penyesuaian alur usaha atau fitur tambahan, terhubung langsung dengan tim SEKA GROUP.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <a href="https://wa.me/{{ preg_replace('/\D+/', '', (string) config('services.whatsapp.sekayasa_number', '628970864932')) }}?text={{ rawurlencode('Halo Tim TANDHA by SEKA GROUP, saya ingin bertanya seputar penggunaan & fitur TANDHA POS.') }}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center justify-center gap-1.5 h-8 px-3 bg-[#0D2620] hover:bg-[#143B32] text-[#34D399] text-[11px] font-bold leading-none rounded-md transition">
                                Chat WhatsApp TANDHA (Tanya Cepat) →
                            </a>
                        </div>
                    </div>

                    <!-- Notice when active submission already exists (Refined Architectural Alert Card — Single Primary CTA) -->
                    <div x-show="consultationGuard && !consultationGuard.can_submit" x-cloak
                        class="relative overflow-hidden p-4 pl-5 bg-white border border-amber-200/90 rounded-xl shadow-xs text-xs flex flex-wrap items-center justify-between gap-4">
                        <div class="absolute inset-y-0 left-0 w-1 bg-amber-500"></div>
                        <div class="flex items-start gap-3 max-w-2xl">
                            <div class="w-9 h-9 rounded-lg bg-amber-50 border border-amber-200 text-amber-700 flex items-center justify-center shrink-0">
                                <i data-lucide="clock-3" class="w-4 h-4"></i>
                            </div>
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-[#0D2620]">Pengajuan Konsultasi Sedang Diproses</span>
                                    <span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-semibold font-tabular"
                                        x-text="'Kuota: ' + (consultationGuard.weekly_used || 0) + ' / ' + (consultationGuard.weekly_limit || 2) + ' minggu ini'"></span>
                                </div>
                                <p class="text-[11px] text-slate-600 leading-relaxed" x-text="consultationGuard ? consultationGuard.reason : ''"></p>
                            </div>
                        </div>
                        <a x-show="consultationGuard && consultationGuard.active_whatsapp_url" :href="consultationGuard.active_whatsapp_url" target="_blank" rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-lg font-bold text-xs transition shrink-0 shadow-xs">
                            Lanjutkan Chat WhatsApp SEKA GROUP →
                        </a>
                    </div>

                    <form @submit.prevent="submitConsultation()" class="space-y-4 text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="relative" @click.outside="if (openDropdown === 'consultBizType') openDropdown = null">
                                <label class="block font-semibold text-slate-600 mb-1">Sektor Usaha</label>
                                <button type="button" @click="toggleDropdown('consultBizType')"
                                    class="w-full px-3 py-2 bg-slate-50 border border-slate-200 hover:border-[#0D7A5F] rounded-md text-[#0D2620] flex items-center justify-between gap-2 text-left transition">
                                    <span class="truncate" x-text="consultForm.business_type"></span>
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="openDropdown === 'consultBizType' ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div x-show="openDropdown === 'consultBizType'" x-transition class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-md shadow-lg z-40 py-1 max-h-48 overflow-y-auto custom-scrollbar">
                                    <template x-for="opt in businessTypeOptions" :key="'cbiz-' + opt">
                                        <button type="button" @click="consultForm.business_type = opt; consultTouchedSector = true; openDropdown = null"
                                            class="w-full px-3 py-2 text-left flex items-center justify-between hover:bg-slate-50"
                                            :class="consultForm.business_type === opt ? 'bg-emerald-50/70 font-semibold text-[#0D7A5F]' : 'text-[#0D2620]'">
                                            <span x-text="opt"></span>
                                            <span x-show="consultForm.business_type === opt">✓</span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                            <div class="relative" @click.outside="if (openDropdown === 'consultScale') openDropdown = null">
                                <label class="block font-semibold text-slate-600 mb-1">Skala Outlet &amp; Perangkat</label>
                                <button type="button" @click="toggleDropdown('consultScale')"
                                    class="w-full px-3 py-2 bg-slate-50 border border-slate-200 hover:border-[#0D7A5F] rounded-md text-[#0D2620] flex items-center justify-between gap-2 text-left transition">
                                    <span class="truncate" x-text="selectedConsultScaleLabel"></span>
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="openDropdown === 'consultScale' ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div x-show="openDropdown === 'consultScale'" x-transition class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-md shadow-lg z-40 py-1">
                                    <template x-for="opt in scaleOptions" :key="'cscl-' + opt.value">
                                        <button type="button" @click="consultForm.scale = opt.value; consultTouchedScale = true; openDropdown = null"
                                            class="w-full px-3 py-2 text-left flex items-center justify-between hover:bg-slate-50"
                                            :class="consultForm.scale === opt.value ? 'bg-emerald-50/70 font-semibold text-[#0D7A5F]' : 'text-[#0D2620]'">
                                            <span x-text="opt.label"></span>
                                            <span x-show="consultForm.scale === opt.value">✓</span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <div x-show="consultForm.business_type === 'Lainnya'" x-cloak>
                            <label class="block font-semibold text-slate-600 mb-1">Bidang Usaha Lainnya *</label>
                            <input type="text" x-model="consultForm.business_type_other" :required="consultForm.business_type === 'Lainnya'"
                                placeholder="Contoh: Laundry Kiloan, Toko Bangunan, Petshop"
                                class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-md text-[#0D2620] focus:bg-white focus:border-[#0D7A5F] focus:outline-none">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">No. WhatsApp PIC *</label>
                                <input type="text" x-model="consultForm.phone" required placeholder="0812xxxxxxxx" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-md text-[#0D2620] font-tabular focus:bg-white focus:border-[#0D7A5F] focus:outline-none">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Tanggal Konsultasi (Min. 3 Hari Sebelumnya) *</label>
                                <input type="date" x-model="consultForm.preferred_date" :min="minConsultDate" :max="maxConsultDate" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-md text-[#0D2620] font-tabular focus:bg-white focus:border-[#0D7A5F] focus:outline-none">
                            </div>
                            <div class="relative" @click.outside="if (openDropdown === 'consultTime') openDropdown = null">
                                <label class="block font-semibold text-slate-600 mb-1">Jam Konsultasi (WIB) *</label>
                                <button type="button" @click="toggleDropdown('consultTime')"
                                    class="w-full px-3 py-2 bg-slate-50 border border-slate-200 hover:border-[#0D7A5F] rounded-md text-[#0D2620] flex items-center justify-between gap-2 text-left transition">
                                    <span class="font-tabular" x-text="consultForm.preferred_time + ' WIB'"></span>
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="openDropdown === 'consultTime' ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div x-show="openDropdown === 'consultTime'" x-transition class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-md shadow-lg z-40 py-1 max-h-48 overflow-y-auto custom-scrollbar">
                                    <template x-for="slot in consultTimeSlots" :key="'ctm-' + slot">
                                        <button type="button" @click="consultForm.preferred_time = slot; openDropdown = null"
                                            class="w-full px-3 py-2 text-left flex items-center justify-between hover:bg-slate-50 font-tabular"
                                            :class="consultForm.preferred_time === slot ? 'bg-emerald-50/70 font-semibold text-[#0D7A5F]' : 'text-[#0D2620]'">
                                            <span x-text="slot + ' WIB'"></span>
                                            <span x-show="consultForm.preferred_time === slot">✓</span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-600 mb-1">Detail Kebutuhan &amp; Penyesuaian Alur Usaha *</label>
                            <textarea x-model="consultForm.template_gap_notes" required minlength="15" rows="3"
                                :disabled="consultationGuard && !consultationGuard.can_submit"
                                placeholder="Tuliskan fitur tambahan yang dibutuhkan (minimal 15 karakter), seperti pemotongan stok bahan baku resep otomatis, harga grosir bertingkat, atau laporan khusus."
                                class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-md text-[#0D2620] focus:bg-white focus:border-[#0D7A5F] focus:outline-none disabled:opacity-60"></textarea>
                        </div>

                        <div x-show="!consultationGuard || consultationGuard.can_submit" class="flex flex-wrap items-center justify-between gap-3 pt-1">
                            <span class="text-[11px] text-slate-500 font-tabular" x-text="'Jadwal tersedia mulai ' + minConsultDate + ' (09:00 – 16:00 WIB) · Kuota minggu ini: ' + ((consultationGuard && consultationGuard.weekly_used) || 0) + ' / ' + ((consultationGuard && consultationGuard.weekly_limit) || 2)"></span>
                            <button type="submit" :disabled="submittingConsult"
                                class="px-5 py-2.5 bg-[#0D7A5F] hover:bg-[#095C47] disabled:opacity-50 text-white rounded-md font-bold transition inline-flex items-center justify-center gap-2">
                                <svg x-show="submittingConsult" class="w-4 h-4 animate-spin text-white" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"/></svg>
                                <span x-text="submittingConsult ? 'Mengirim...' : 'Simpan Jadwal &amp; Hubungi SEKA GROUP →'"></span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Riwayat Konsultasi, Proposal & Pengujian UAT -->
                <div class="bg-white border border-slate-200 rounded-xl p-6 space-y-4">
                    <div class="border-b border-slate-200 pb-3.5">
                        <h3 class="text-sm font-bold text-[#0D2620]">Riwayat Konsultasi, Proposal &amp; Pengujian UAT</h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Progres pengerjaan penyesuaian fitur serta hasil uji UAT akun Anda tercatat rapi di sini.</p>
                    </div>

                    <template x-if="billingProjects.length === 0">
                        <div class="p-8 bg-slate-50 border border-slate-200 rounded-lg text-center text-xs text-slate-500">
                            Belum ada pengajuan konsultasi fitur khusus. Gunakan formulir di atas apabila membutuhkan penyesuaian sistem di luar paket standar.
                        </div>
                    </template>

                    <div class="space-y-4">
                        <template x-for="proj in billingProjects" :key="'cproj-' + proj.id">
                            <div class="border border-slate-200 rounded-xl overflow-hidden bg-white">
                                <div class="bg-[#0D2620] text-white px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <span class="text-[10px] font-semibold text-[#34D399] uppercase tracking-wider" x-text="proj.business_type"></span>
                                        <h4 class="text-sm font-bold mt-0.5" x-text="proj.business_name + ' (#KONSUL-' + proj.id + ')'"></h4>
                                    </div>
                                    <span class="px-3 py-1 bg-[#143B32] border border-emerald-500/30 text-[#34D399] rounded text-[11px] font-bold uppercase" x-text="formatConsultStatus(proj.status)"></span>
                                </div>

                                <div class="p-5 space-y-4 text-xs">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div class="p-3.5 bg-slate-50 rounded-lg border border-slate-200">
                                            <span class="font-bold text-[#0D7A5F] uppercase text-[10px] block mb-1">Detail Kebutuhan Fitur</span>
                                            <p class="text-slate-800 leading-relaxed" x-text="proj.template_gap_notes || proj.notes || '-'"></p>
                                        </div>
                                        <div class="p-3.5 bg-slate-50 rounded-lg border border-slate-200 space-y-1.5">
                                            <span class="font-bold text-[#0D7A5F] uppercase text-[10px] block">Jadwal &amp; Status WhatsApp</span>
                                            <template x-if="proj.consultations && proj.consultations.length > 0">
                                                <div>
                                                    <div class="font-semibold text-slate-900 font-tabular" x-text="'Jadwal: ' + formatDate(proj.consultations[0].scheduled_at) + (proj.consultation_time_slot ? ' (' + proj.consultation_time_slot + ' WIB)' : '')"></div>
                                                    <div class="text-slate-500" x-text="'PIC Analis: ' + proj.consultations[0].pic_name"></div>
                                                </div>
                                            </template>
                                            <div class="pt-1 flex flex-wrap items-center justify-between gap-2">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold"
                                                    :class="proj.whatsapp_status === 'sent_from_sekayasa' || proj.whatsapp_status === 'completed' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'"
                                                    x-text="proj.whatsapp_status === 'sent_from_sekayasa' ? 'Sudah Dikonfirmasi di WhatsApp' : (proj.whatsapp_status === 'completed' ? 'Selesai / Terjawab' : 'Menunggu Balasan WhatsApp')"></span>
                                                <a x-show="proj.whatsapp_url" :href="proj.whatsapp_url" target="_blank" rel="noopener noreferrer"
                                                    class="inline-flex items-center px-2.5 py-1 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-medium transition">
                                                    Buka WhatsApp →
                                                </a>
                                            </div>
                                        </div>
                                    </div>

                                    <template x-if="proj.current_proposal">
                                        <div class="p-4 bg-[#E6F4EF]/55 rounded-lg border border-[#0D7A5F]/20 flex flex-wrap items-center justify-between gap-4">
                                            <div>
                                                <span class="text-[10px] font-bold text-[#0D7A5F] uppercase">Proposal &amp; Estimasi</span>
                                                <div class="text-sm font-bold text-[#0D2620] mt-0.5" x-text="proj.current_proposal.proposal_number + ' • ' + proj.current_proposal.timeline_weeks + ' Minggu'"></div>
                                                <div class="text-slate-600 mt-0.5" x-text="proj.current_proposal.deliverables"></div>
                                            </div>
                                            <div class="text-right font-tabular">
                                                <div class="text-base font-bold text-[#0D2620]" x-text="formatRupiah(proj.current_proposal.development_cost)"></div>
                                                <div class="text-[11px] text-[#0D7A5F]" x-text="'Managed: ' + formatRupiah(proj.current_proposal.monthly_maintenance_cost) + '/bln'"></div>
                                            </div>
                                        </div>
                                    </template>

                                    <template x-if="proj.uat_cases && proj.uat_cases.length > 0">
                                        <div class="border border-slate-200 rounded-lg overflow-hidden">
                                            <div class="bg-slate-50 px-4 py-2.5 border-b border-slate-200 flex justify-between items-center">
                                                <span class="font-bold text-[#0D2620] uppercase text-[11px]">Pengujian UAT Akun Anda</span>
                                                <span class="text-[11px] text-[#0D7A5F] font-semibold">Konfirmasi kesesuaian fitur</span>
                                            </div>
                                            <div class="divide-y divide-slate-100">
                                                <template x-for="tc in proj.uat_cases" :key="'uat-' + tc.id">
                                                    <div class="p-3.5 flex flex-wrap items-center justify-between gap-4">
                                                        <div>
                                                            <div class="font-bold text-[#0D2620]" x-text="tc.test_title"></div>
                                                            <div class="text-[11px] text-slate-500 mt-0.5" x-text="'Skenario: ' + tc.scenario"></div>
                                                        </div>
                                                        <div class="flex items-center gap-1.5">
                                                            <button type="button" @click="submitClientUat(tc.id, 'pass')" :class="tc.status === 'pass' ? 'bg-[#0D7A5F] border-[#0D7A5F] text-white' : 'bg-white border-slate-200 hover:bg-slate-50 text-slate-700'" class="px-2.5 py-1 rounded-md border text-[11px] font-medium transition">Pass</button>
                                                            <button type="button" @click="submitClientUat(tc.id, 'fail')" :class="tc.status === 'fail' ? 'bg-rose-600 border-rose-600 text-white' : 'bg-white border-rose-200 hover:bg-rose-50 text-rose-600'" class="px-2.5 py-1 rounded-md border text-[11px] font-medium transition">Fail</button>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            </div><!-- End Store Owner Scrollable Area -->

            <!-- TAB 6: SUPER ADMIN PLATFORM (SIMPLE, CALM MONITORING DASHBOARD) -->
            <div x-show="tab === 'admin_platform'" class="flex-1 min-h-0 flex flex-col gap-4 overflow-y-auto lg:overflow-hidden" x-cloak>

                <!-- SUBVIEW 1 (via Sidebar): MONITORING SEMUA KLIEN -->
                <div x-show="adminSubTab === 'clients'" class="flex-1 min-h-0 flex flex-col gap-4 overflow-y-auto lg:overflow-hidden">
                    <!-- Calm Summary KPI Strip -->
                    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 shrink-0">
                        <div class="bg-white border border-slate-200 rounded-lg p-3.5">
                            <span class="text-[11px] font-medium text-slate-500">Total Klien</span>
                            <div class="text-xl font-bold text-slate-900 mt-0.5" x-text="adminMetrics.total_businesses || 0"></div>
                            <span class="text-[11px] text-slate-500" x-text="(adminMetrics.active_businesses || 0) + ' aktif · ' + (adminMetrics.total_outlets || 0) + ' cabang'"></span>
                        </div>
                        <div class="bg-white border border-slate-200 rounded-lg p-3.5">
                            <span class="text-[11px] font-medium text-slate-500">Estimasi MRR</span>
                            <div class="text-xl font-bold text-emerald-700 mt-0.5 font-tabular" x-text="formatRupiah(adminMetrics.mrr_estimate || 0)"></div>
                            <span class="text-[11px] text-slate-500" x-text="(adminMetrics.active_subscriptions || 0) + ' aktif · ' + (adminMetrics.trial_subscriptions || 0) + ' trial'"></span>
                        </div>
                        <div class="bg-white border border-slate-200 rounded-lg p-3.5">
                            <span class="text-[11px] font-medium text-slate-500">Belum Aktif / Segera Habis</span>
                            <div class="text-xl font-bold text-slate-900 mt-0.5" x-text="(adminMetrics.expiring_soon_count || 0) + (adminMetrics.unactivated_subscriptions_count || 0)"></div>
                            <span class="text-[11px] text-slate-500" x-text="(adminMetrics.expiring_soon_count || 0) + ' segera habis · ' + (adminMetrics.unactivated_subscriptions_count || 0) + ' belum aktif'"></span>
                        </div>
                        <div class="bg-white border border-slate-200 rounded-lg p-3.5">
                            <span class="text-[11px] font-medium text-slate-500">Transaksi Hari Ini</span>
                            <div class="text-xl font-bold text-slate-900 mt-0.5" x-text="adminMetrics.today_transactions || 0"></div>
                            <span class="text-[11px] font-tabular text-slate-500" x-text="formatRupiah(adminMetrics.today_revenue || 0)"></span>
                        </div>
                        <div class="col-span-2 lg:col-span-1 bg-white border border-slate-200 rounded-lg p-3.5">
                            <span class="text-[11px] font-medium text-slate-500">Error &amp; Anomali</span>
                            <div class="text-xl font-bold mt-0.5" :class="(adminMetrics.error_log_count || 0) > 0 ? 'text-rose-600' : 'text-slate-900'" x-text="adminMetrics.error_log_count || 0"></div>
                            <span class="text-[11px] text-slate-500" x-text="'Failed jobs: ' + (adminMetrics.failed_jobs_count || 0)"></span>
                        </div>
                    </div>

                    <!-- Table Card (Clean White Header + Simple 2-Line Rows + Table-Only Scroll + Pagination) -->
                    <div class="flex-1 min-h-[320px] lg:min-h-0 flex flex-col bg-white rounded-lg border border-slate-200 overflow-hidden">
                        <div class="px-4 sm:px-5 py-3 bg-white border-b border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-3 shrink-0">
                            <div>
                                <h3 class="text-xs font-bold text-slate-900">Daftar Bisnis Klien</h3>
                                <p class="text-[11px] text-slate-500" x-text="adminPaginationRangeLabel"></p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 w-full lg:w-auto">
                                <!-- Custom Status Filter Dropdown -->
                                <div class="relative flex-1 sm:flex-none" @click.outside="if (openDropdown === 'adminFilter') openDropdown = null">
                                    <button type="button" @click="toggleDropdown('adminFilter')"
                                        class="w-full sm:w-auto px-3 py-1.5 bg-slate-50 border border-slate-200 hover:border-slate-300 rounded-md text-xs font-medium text-slate-700 flex items-center gap-2 sm:min-w-[195px] justify-between transition">
                                        <span class="flex items-center gap-2 truncate">
                                            <span class="w-2 h-2 rounded-full shrink-0" :class="activeFilterOption.dot"></span>
                                            <span class="truncate" x-text="activeFilterOption.label"></span>
                                        </span>
                                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="openDropdown === 'adminFilter' ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                    </button>
                                    <div x-show="openDropdown === 'adminFilter'" x-transition class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-56 bg-white border border-slate-200 rounded-lg shadow-lg z-40 py-1 overflow-hidden">
                                        <template x-for="opt in adminFilterOptions" :key="opt.value">
                                            <button type="button" @click="adminSubFilter = opt.value; adminPage = 1; openDropdown = null"
                                                class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50 transition"
                                                :class="adminSubFilter === opt.value ? 'bg-slate-50 font-semibold text-emerald-700' : 'text-slate-700'">
                                                <span class="flex items-center gap-2">
                                                    <span class="w-2 h-2 rounded-full shrink-0" :class="opt.dot"></span>
                                                    <span x-text="opt.label"></span>
                                                </span>
                                                <span x-show="adminSubFilter === opt.value" class="text-emerald-600">✓</span>
                                            </button>
                                        </template>
                                    </div>
                                </div>

                                <!-- Search Box -->
                                <div class="relative w-full sm:w-auto">
                                    <input type="text" x-model="adminSearch" @input="adminPage = 1" placeholder="Cari klien, pemilik, kota..." class="pl-3 pr-7 py-1.5 bg-slate-50 border border-slate-200 rounded-md text-xs w-full sm:w-56 text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-emerald-600">
                                    <button x-show="adminSearch" type="button" @click="adminSearch = ''; adminPage = 1" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-5 h-5 inline-flex items-center justify-center rounded text-slate-400 hover:text-slate-700 text-xs leading-none">✕</button>
                                </div>
                            </div>
                        </div>

                        <!-- Scrollable Table Wrapper ONLY -->
                        <div class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden md:overflow-x-auto custom-scrollbar">
                            <!-- Mobile Card List -->
                            <div class="md:hidden divide-y divide-slate-100">
                                <template x-for="b in paginatedAdminBusinesses" :key="'mab-' + b.id">
                                    <div class="p-3.5 space-y-2 bg-white">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="font-bold text-slate-900 text-xs truncate" x-text="b.name"></span>
                                                    <span class="px-1.5 py-0.5 rounded-full text-[9.5px] font-semibold"
                                                        :class="b.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                                        x-text="b.is_active ? 'Aktif' : 'Dibekukan'"></span>
                                                </div>
                                                <div class="text-[11px] text-slate-500 mt-0.5 truncate" x-text="b.owner_name + (b.city ? ' · ' + b.city : '')"></div>
                                            </div>
                                            <button type="button" @click="openActionPopup('client', b, $event)"
                                                class="shrink-0 inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-[11px] leading-none transition">
                                                <span class="leading-none">Aksi</span>
                                                <svg class="w-3 h-3 text-slate-400 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                            </button>
                                        </div>
                                        <div class="grid grid-cols-2 gap-2 rounded-lg bg-[#F7FAF9] border border-slate-100 px-3 py-2 text-[11px]">
                                            <div class="min-w-0">
                                                <span class="block text-[10px] text-slate-400">Langganan</span>
                                                <span class="font-semibold text-slate-800 truncate block" x-text="(b.subscription_summary ? b.subscription_summary.plan_name : b.service_type) + (b.subscription_summary ? ' (' + b.subscription_summary.countdown_label + ')' : '')"></span>
                                            </div>
                                            <div class="min-w-0 text-right">
                                                <span class="block text-[10px] text-slate-400">Omzet / Nota</span>
                                                <span class="font-bold font-tabular text-[#0D2620] truncate block" x-text="formatRupiah(b.paid_revenue_sum || 0) + ' · ' + (b.transactions_count || 0) + ' nota'"></span>
                                            </div>
                                        </div>
                                        <div class="text-[10.5px] text-slate-500 font-tabular" x-text="(b.outlets_count || 0) + ' outlet · ' + (b.users_count || 0) + ' staf · ' + (b.products_count || 0) + ' produk'"></div>
                                    </div>
                                </template>
                                <div x-show="filteredAdminBusinesses.length === 0" class="p-8 text-center text-xs text-slate-400">Tidak ada bisnis klien yang cocok dengan filter atau pencarian.</div>
                            </div>

                            <table class="hidden md:table w-full min-w-[680px] text-left text-xs border-collapse">
                                <thead class="bg-slate-50 text-slate-500 text-[11px] font-semibold border-b border-slate-200 sticky top-0 z-10">
                                    <tr>
                                        <th class="py-2.5 px-4">Klien</th>
                                        <th class="py-2.5 px-4">Langganan POS</th>
                                        <th class="py-2.5 px-4">Penggunaan</th>
                                        <th class="py-2.5 px-4 text-right">Omzet &amp; Transaksi</th>
                                        <th class="py-2.5 px-4 text-center">Status Akun</th>
                                        <th class="py-2.5 px-4 text-right w-20">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="b in paginatedAdminBusinesses" :key="b.id">
                                        <tr class="hover:bg-slate-50/70 transition">
                                            <td class="py-3 px-4">
                                                <div class="font-semibold text-slate-900" x-text="b.name"></div>
                                                <div class="text-[11px] text-slate-500" x-text="b.owner_name + (b.city ? ' · ' + b.city : '')"></div>
                                            </td>
                                            <td class="py-3 px-4">
                                                <div class="flex items-center gap-1.5">
                                                    <span class="w-1.5 h-1.5 rounded-full shrink-0"
                                                        :class="!b.subscription_summary || b.subscription_summary.lifecycle_status === 'none' ? 'bg-slate-300' : (b.subscription_summary.lifecycle_status === 'expired' ? 'bg-rose-500' : (b.subscription_summary.is_expiring_soon ? 'bg-amber-500' : (b.subscription_summary.status === 'trial' ? 'bg-sky-500' : 'bg-emerald-500')))"></span>
                                                    <span class="font-medium text-slate-800" x-text="b.subscription_summary ? b.subscription_summary.plan_name : b.service_type"></span>
                                                    <span x-show="b.subscription_summary && b.subscription_summary.status === 'trial'" class="text-[10px] font-medium text-sky-700 bg-sky-50 px-1.5 py-0.5 rounded">Trial</span>
                                                </div>
                                                <div class="text-[11px] text-slate-500 mt-0.5"
                                                    x-text="b.subscription_summary && b.subscription_summary.expires_at ? ('s.d. ' + b.subscription_summary.expires_at_formatted + ' (' + b.subscription_summary.countdown_label + ')') : (b.subscription_summary ? b.subscription_summary.countdown_label : '-')"></div>
                                            </td>
                                            <td class="py-3 px-4 text-[11px] text-slate-600 font-tabular">
                                                <span x-text="(b.outlets_count || 0) + ' outlet · ' + (b.users_count || 0) + ' staf · ' + (b.products_count || 0) + ' produk'"></span>
                                            </td>
                                            <td class="py-3 px-4 text-right">
                                                <div class="font-tabular font-semibold text-slate-900" x-text="formatRupiah(b.paid_revenue_sum || 0)"></div>
                                                <div class="text-[11px] text-slate-500 flex items-center justify-end gap-1.5">
                                                    <span x-text="(b.transactions_count || 0) + ' nota'"></span>
                                                    <span x-show="b.anomaly_count > 0" class="text-rose-600 font-medium" x-text="'· ' + b.anomaly_count + ' error'"></span>
                                                </div>
                                            </td>
                                            <td class="py-3 px-4 text-center">
                                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-medium"
                                                    :class="b.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                                    :title="b.is_active ? 'Owner & kasir diizinkan login' : 'Login akun diblokir admin'">
                                                    <span class="w-1.5 h-1.5 rounded-full" :class="b.is_active ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                                                    <span x-text="b.is_active ? 'Aktif' : 'Dibekukan'"></span>
                                                </span>
                                            </td>
                                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                                <button type="button" @click="openActionPopup('client', b, $event)"
                                                    class="inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 hover:border-slate-300 text-slate-700 font-medium text-[11px] leading-none transition">
                                                    <span class="leading-none">Aksi</span>
                                                    <svg class="w-3 h-3 text-slate-400 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                                </button>
                                            </td>
                                        </tr>
                                    </template>
                                    <tr x-show="filteredAdminBusinesses.length === 0">
                                        <td colspan="6" class="p-8 text-center text-xs text-slate-400">Tidak ada bisnis klien yang cocok dengan filter atau pencarian.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination Bar -->
                        <div class="shrink-0 bg-white border-t border-slate-200 px-5 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div class="flex items-center gap-3 text-slate-500">
                                <span x-text="adminPaginationRangeLabel"></span>

                                <!-- Custom Per-Page Dropdown -->
                                <div class="relative" @click.outside="if (openDropdown === 'pageSize') openDropdown = null">
                                    <button type="button" @click="toggleDropdown('pageSize')"
                                        class="inline-flex items-center justify-center px-2.5 py-1 bg-slate-50 border border-slate-200 rounded text-[11px] font-medium text-slate-700 gap-1.5">
                                        <span x-text="adminPerPage + ' / hal'"></span>
                                        <svg class="w-3 h-3 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                    </button>
                                    <div x-show="openDropdown === 'pageSize'" x-transition class="absolute bottom-full left-0 mb-1.5 w-24 bg-white border border-slate-200 rounded-md shadow-lg z-40 py-1">
                                        <template x-for="sz in [5, 10, 20, 50]" :key="sz">
                                            <button type="button" @click="adminPerPage = sz; adminPage = 1; openDropdown = null"
                                                class="w-full px-3 py-1.5 text-left text-[11px] flex items-center justify-between hover:bg-slate-50"
                                                :class="adminPerPage === sz ? 'font-semibold text-emerald-700 bg-slate-50' : 'text-slate-700'">
                                                <span x-text="sz + ' baris'"></span>
                                                <span x-show="adminPerPage === sz">✓</span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-1">
                                <button type="button" @click="if (adminPage > 1) adminPage--" :disabled="adminPage <= 1"
                                    class="inline-flex items-center justify-center h-7 px-2.5 rounded border border-slate-200 bg-white text-slate-600 font-medium leading-none disabled:opacity-40 hover:bg-slate-50 transition">
                                    ‹ Prev
                                </button>
                                <template x-for="(pg, idx) in getPageNumbers(adminPage, adminTotalPages)" :key="'pg-' + idx + '-' + pg">
                                    <button type="button" @click="if (typeof pg === 'number') adminPage = pg" :disabled="typeof pg !== 'number'"
                                        class="w-7 h-7 inline-flex items-center justify-center rounded text-[11px] font-semibold leading-none transition"
                                        :class="adminPage === pg ? 'bg-slate-900 text-white' : (typeof pg === 'number' ? 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' : 'text-slate-400 cursor-default')"
                                        x-text="pg"></button>
                                </template>
                                <button type="button" @click="if (adminPage < adminTotalPages) adminPage++" :disabled="adminPage >= adminTotalPages"
                                    class="inline-flex items-center justify-center h-7 px-2.5 rounded border border-slate-200 bg-white text-slate-600 font-medium leading-none disabled:opacity-40 hover:bg-slate-50 transition">
                                    Next ›
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SUBVIEW 2 (via Sidebar): KONSULTASI & PENGINGAT WHATSAPP SEKA GROUP (CONSISTENT TABLE + FILTER + PAGINATION) -->
                <div x-show="adminSubTab === 'billing'" class="flex-1 min-h-0 flex flex-col gap-3 overflow-y-auto lg:overflow-hidden">
                    <!-- Panel Pengingat Request Fitur & Status WhatsApp SEKA GROUP -->
                    <div class="shrink-0 bg-white border border-slate-200 rounded-lg px-4 sm:px-5 py-3 flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md font-semibold"
                                :class="(adminMetrics.consultation_pending_wa_count || 0) > 0 ? 'bg-amber-50 border border-amber-200 text-amber-800' : 'bg-emerald-50 border border-emerald-200 text-emerald-700'">
                                <span class="w-2 h-2 rounded-full" :class="(adminMetrics.consultation_pending_wa_count || 0) > 0 ? 'bg-amber-500' : 'bg-emerald-500'"></span>
                                <span x-text="(adminMetrics.consultation_pending_wa_count || 0) > 0 ? ((adminMetrics.consultation_pending_wa_count || 0) + ' Request Menunggu Respon WA SEKA GROUP') : 'Semua Request Sudah Ditindaklanjuti via WA'"></span>
                            </span>
                            <span class="text-[11px] text-slate-500">Aturan pengajuan klien: minimal <b>H-3</b> sebelum jadwal konsultasi &amp; maksimal 1 pengajuan per 24 jam.</span>
                        </div>
                        <span class="text-[11px] text-slate-400" x-text="'Total tersimpan: ' + adminConsultations.length + ' pengajuan'"></span>
                    </div>

                    <div class="flex-1 min-h-[320px] lg:min-h-0 flex flex-col bg-white rounded-lg border border-slate-200 overflow-hidden">
                        <div class="px-4 sm:px-5 py-3 bg-white border-b border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-3 shrink-0">
                            <div>
                                <h3 class="text-xs font-bold text-slate-900">Pengingat Konsultasi &amp; Request Penambahan Fitur Software TANDHA</h3>
                                <p class="text-[11px] text-slate-500" x-text="consultPaginationRangeLabel"></p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 w-full lg:w-auto">
                                <div class="relative flex-1 sm:flex-none" @click.outside="if (openDropdown === 'consultFilter') openDropdown = null">
                                    <button type="button" @click="toggleDropdown('consultFilter')"
                                        class="w-full sm:w-auto px-3 py-1.5 bg-slate-50 border border-slate-200 hover:border-slate-300 rounded-md text-xs font-medium text-slate-700 flex items-center gap-2 sm:min-w-[190px] justify-between transition">
                                        <span class="truncate" x-text="activeConsultStatusLabel"></span>
                                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="openDropdown === 'consultFilter' ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                    </button>
                                    <div x-show="openDropdown === 'consultFilter'" x-transition class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-56 bg-white border border-slate-200 rounded-lg shadow-lg z-40 py-1">
                                        <template x-for="opt in consultStatusOptions" :key="opt.value">
                                            <button type="button" @click="consultStatusFilter = opt.value; consultPage = 1; openDropdown = null"
                                                class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                                :class="consultStatusFilter === opt.value ? 'bg-slate-50 font-semibold text-emerald-700' : 'text-slate-700'">
                                                <span x-text="opt.label"></span><span x-show="consultStatusFilter === opt.value">✓</span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                                <div class="relative w-full sm:w-auto">
                                    <input type="text" x-model="consultSearch" @input="consultPage = 1" placeholder="Cari bisnis, kontak, catatan..." class="pl-3 pr-7 py-1.5 bg-slate-50 border border-slate-200 rounded-md text-xs w-full sm:w-56 text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-emerald-600">
                                    <button x-show="consultSearch" type="button" @click="consultSearch = ''; consultPage = 1" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-5 h-5 inline-flex items-center justify-center rounded text-slate-400 hover:text-slate-700 text-xs leading-none">✕</button>
                                </div>
                            </div>
                        </div>
                        <div class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden md:overflow-x-auto custom-scrollbar">
                            <!-- Mobile Card List -->
                            <div class="md:hidden divide-y divide-slate-100">
                                <template x-for="c in paginatedConsultations" :key="'mcns-' + c.id">
                                    <div class="p-3.5 space-y-2 bg-white">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0 flex-1">
                                                <div class="font-bold text-slate-900 text-xs" x-text="c.business_name + ' (#KONSUL-' + c.id + ')'"></div>
                                                <div class="text-[11px] text-slate-500" x-text="c.client_name + ' · ' + (c.phone || c.email || '-')"></div>
                                            </div>
                                            <button type="button" @click="openActionPopup('consultation', c, $event)"
                                                class="shrink-0 inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-[11px] leading-none transition">
                                                <span class="leading-none">Aksi</span>
                                                <svg class="w-3 h-3 text-slate-400 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                            </button>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1.5 text-[10px]">
                                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold" x-text="c.preferred_consultation_at ? (formatDate(c.preferred_consultation_at) + (c.consultation_time_slot ? ' ' + c.consultation_time_slot : '')) : '-'"></span>
                                            <span class="px-2 py-0.5 rounded-full font-semibold"
                                                :class="c.whatsapp_status === 'sent_from_sekayasa' ? 'bg-emerald-50 text-emerald-700' : (c.whatsapp_status === 'completed' ? 'bg-slate-900 text-white' : 'bg-amber-50 text-amber-800')"
                                                x-text="c.whatsapp_status === 'sent_from_sekayasa' ? '✓ Terkirim WA' : (c.whatsapp_status === 'completed' ? '✓ Selesai' : 'Menunggu WA')"></span>
                                        </div>
                                        <p class="text-[11px] text-slate-700 leading-relaxed" x-text="c.template_gap_notes || c.notes || '-'"></p>
                                    </div>
                                </template>
                                <div x-show="filteredConsultations.length === 0" class="py-10 text-center text-xs text-slate-400">Belum ada pengajuan konsultasi fitur yang cocok.</div>
                            </div>

                            <table class="hidden md:table w-full min-w-[680px] text-left text-xs border-collapse">
                                <thead class="bg-slate-50 text-slate-500 text-[11px] font-semibold border-b border-slate-200 sticky top-0 z-10">
                                    <tr>
                                        <th class="py-2.5 px-4">Klien &amp; Paket</th>
                                        <th class="py-2.5 px-4">Sektor &amp; Kontak WA</th>
                                        <th class="py-2.5 px-4">Jadwal (Min. H-3) &amp; Request Fitur</th>
                                        <th class="py-2.5 px-4">Status Pengingat WhatsApp</th>
                                        <th class="py-2.5 px-4 text-right w-20">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="c in paginatedConsultations" :key="c.id">
                                        <tr class="hover:bg-slate-50/70 align-top">
                                            <td class="py-3 px-4">
                                                <div class="font-semibold text-slate-900" x-text="c.business_name + ' (#KONSUL-' + c.id + ')'"></div>
                                                <div class="text-[11px] text-slate-500" x-text="c.client_name"></div>
                                                <div class="text-[10px] mt-1 inline-flex px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-medium" x-text="c.subscription_plan_snapshot || (c.source || '-')"></div>
                                            </td>
                                            <td class="py-3 px-4">
                                                <div class="text-slate-800 font-medium" x-text="c.business_type"></div>
                                                <div class="text-[11px] text-slate-500" x-show="c.scale" x-text="c.scale"></div>
                                                <div class="text-[11px] font-tabular text-[#0D7A5F] mt-0.5" x-text="c.phone || c.email || '-'"></div>
                                            </td>
                                            <td class="py-3 px-4 max-w-md">
                                                <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                                    <span class="font-semibold text-slate-900" x-text="c.preferred_consultation_at ? formatDate(c.preferred_consultation_at) : '-'"></span>
                                                    <span x-show="c.consultation_time_slot" class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-tabular text-[10px]" x-text="c.consultation_time_slot"></span>
                                                    <span x-show="c.days_until_consultation !== null && c.days_until_consultation !== undefined"
                                                        class="px-1.5 py-0.5 rounded text-[10px] font-semibold"
                                                        :class="c.days_until_consultation <= 1 ? 'bg-rose-50 text-rose-700' : 'bg-sky-50 text-sky-700'"
                                                        x-text="c.days_until_consultation >= 0 ? ('H-' + c.days_until_consultation) : 'Lewat Jadwal'"></span>
                                                </div>
                                                <div class="text-slate-700 leading-relaxed" x-text="c.template_gap_notes || c.notes || '-'"></div>
                                            </td>
                                            <td class="py-3 px-4">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full font-semibold text-[10px]"
                                                    :class="c.whatsapp_status === 'sent_from_sekayasa' ? 'bg-emerald-50 text-emerald-700' : (c.whatsapp_status === 'completed' ? 'bg-slate-900 text-white' : 'bg-amber-50 text-amber-800')"
                                                    x-text="c.whatsapp_status === 'sent_from_sekayasa' ? '✓ Sudah Terkirim di WA (SEKA GROUP)' : (c.whatsapp_status === 'completed' ? '✓ Selesai / Terjawab' : 'Menunggu WA SEKA GROUP')"></span>
                                                <div x-show="c.whatsapp_sent_at" class="text-[10px] text-slate-500 mt-1" x-text="(c.whatsapp_sent_by || 'SEKA GROUP') + ' · ' + formatDate(c.whatsapp_sent_at)"></div>
                                                <div x-show="c.reminder_notes" class="text-[11px] text-slate-600 mt-1 bg-slate-50 border border-slate-200 rounded px-2 py-1" x-text="c.reminder_notes"></div>
                                            </td>
                                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                                <button type="button" @click="openActionPopup('consultation', c, $event)"
                                                    class="inline-flex items-center justify-center gap-1 h-7 px-2.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 hover:border-slate-300 text-slate-700 font-medium text-[11px] leading-none transition">
                                                    <span class="leading-none">Aksi</span>
                                                    <svg class="w-3 h-3 text-slate-400 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                                </button>
                                            </td>
                                        </tr>
                                    </template>
                                    <tr x-show="filteredConsultations.length === 0">
                                        <td colspan="5" class="py-10 text-center text-xs text-slate-400">Belum ada pengajuan konsultasi fitur yang cocok.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <!-- Canonical Pagination Bar -->
                        <div class="shrink-0 bg-white border-t border-slate-200 px-5 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-3 text-slate-500">
                            <span x-text="consultPaginationRangeLabel"></span>
                            <div class="relative" @click.outside="if (openDropdown === 'consultPageSize') openDropdown = null">
                                <button type="button" @click="toggleDropdown('consultPageSize')"
                                    class="inline-flex items-center justify-center px-2.5 py-1 bg-slate-50 border border-slate-200 rounded text-[11px] font-medium text-slate-700 gap-1.5">
                                    <span x-text="consultPerPage + ' / hal'"></span>
                                    <svg class="w-3 h-3 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div x-show="openDropdown === 'consultPageSize'" x-transition class="absolute bottom-full left-0 mb-1.5 w-24 bg-white border border-slate-200 rounded-md shadow-lg z-40 py-1">
                                    <template x-for="sz in [5, 10, 20, 50]" :key="'cs-' + sz">
                                        <button type="button" @click="consultPerPage = sz; consultPage = 1; openDropdown = null"
                                            class="w-full px-3 py-1.5 text-left text-[11px] flex items-center justify-between hover:bg-slate-50"
                                            :class="consultPerPage === sz ? 'font-semibold text-emerald-700 bg-slate-50' : 'text-slate-700'">
                                            <span x-text="sz + ' baris'"></span><span x-show="consultPerPage === sz">✓</span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="if (consultPage > 1) consultPage--" :disabled="consultPage <= 1" class="inline-flex items-center justify-center h-7 px-2.5 rounded border border-slate-200 bg-white text-slate-600 font-medium leading-none disabled:opacity-40 hover:bg-slate-50 transition">‹ Prev</button>
                            <template x-for="(pg, idx) in getPageNumbers(consultPage, consultTotalPages)" :key="'cpg2-' + idx + '-' + pg">
                                <button type="button" @click="if (typeof pg === 'number') consultPage = pg" :disabled="typeof pg !== 'number'"
                                    class="w-7 h-7 inline-flex items-center justify-center rounded text-[11px] font-semibold leading-none transition"
                                    :class="consultPage === pg ? 'bg-slate-900 text-white' : (typeof pg === 'number' ? 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' : 'text-slate-400 cursor-default')"
                                    x-text="pg"></button>
                            </template>
                            <button type="button" @click="if (consultPage < consultTotalPages) consultPage++" :disabled="consultPage >= consultTotalPages" class="inline-flex items-center justify-center h-7 px-2.5 rounded border border-slate-200 bg-white text-slate-600 font-medium leading-none disabled:opacity-40 hover:bg-slate-50 transition">Next ›</button>
                        </div>
                    </div>
                    </div>
                </div>

                <!-- SUBVIEW 3 (via Sidebar): PELACAKAN ERROR SISTEM & LOG AKTIVITAS LINTAS KLIEN -->
                <div x-show="adminSubTab === 'logs'" class="flex-1 min-h-0 flex flex-col gap-4 overflow-y-auto lg:overflow-hidden">
                    <!-- Filter Bar Log (Custom Designed Dropdowns) -->
                    <div class="bg-white border border-slate-200 rounded-lg p-3 flex flex-col lg:flex-row lg:items-center justify-between gap-3 text-xs shrink-0">
                        <div class="flex flex-wrap items-center gap-2 w-full lg:w-auto">
                            <!-- Custom Business Filter Dropdown -->
                            <div class="relative flex-1 sm:flex-none" @click.outside="if (openDropdown === 'logBusiness') openDropdown = null">
                                <button type="button" @click="toggleDropdown('logBusiness')"
                                    class="w-full sm:w-auto px-3 py-1.5 bg-slate-50 border border-slate-200 hover:border-slate-300 rounded-md text-xs font-medium text-slate-700 flex items-center justify-between gap-2 sm:min-w-[200px]">
                                    <span class="truncate" x-text="activeLogBusinessLabel"></span>
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div x-show="openDropdown === 'logBusiness'" x-transition class="absolute left-0 mt-1.5 w-64 bg-white border border-slate-200 rounded-lg shadow-lg z-40 py-1 max-h-60 overflow-y-auto custom-scrollbar">
                                    <button type="button" @click="adminLogBusinessFilter = ''; adminLogPage = 1; openDropdown = null"
                                        class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                        :class="!adminLogBusinessFilter ? 'bg-slate-50 font-semibold text-emerald-700' : 'text-slate-700'">
                                        <span>Semua Bisnis Klien</span>
                                        <span x-show="!adminLogBusinessFilter">✓</span>
                                    </button>
                                    <template x-for="b in adminBusinesses" :key="'lf-' + b.id">
                                        <button type="button" @click="adminLogBusinessFilter = String(b.id); adminLogPage = 1; openDropdown = null"
                                            class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                            :class="String(adminLogBusinessFilter) === String(b.id) ? 'bg-slate-50 font-semibold text-emerald-700' : 'text-slate-700'">
                                            <span class="truncate" x-text="b.name"></span>
                                            <span x-show="String(adminLogBusinessFilter) === String(b.id)">✓</span>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <!-- Custom Log Category Filter Dropdown -->
                            <div class="relative flex-1 sm:flex-none" @click.outside="if (openDropdown === 'logCategory') openDropdown = null">
                                <button type="button" @click="toggleDropdown('logCategory')"
                                    class="w-full sm:w-auto px-3 py-1.5 bg-slate-50 border border-slate-200 hover:border-slate-300 rounded-md text-xs font-medium text-slate-700 flex items-center justify-between gap-2 sm:min-w-[205px]">
                                    <span class="truncate" x-text="activeLogCategoryLabel"></span>
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div x-show="openDropdown === 'logCategory'" x-transition class="absolute left-0 mt-1.5 w-60 bg-white border border-slate-200 rounded-lg shadow-lg z-40 py-1">
                                    <template x-for="catOpt in adminLogCategoryOptions" :key="catOpt.value">
                                        <button type="button" @click="adminLogCategoryFilter = catOpt.value; adminLogPage = 1; openDropdown = null"
                                            class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                            :class="adminLogCategoryFilter === catOpt.value ? 'bg-slate-50 font-semibold text-emerald-700' : 'text-slate-700'">
                                            <span x-text="catOpt.label"></span>
                                            <span x-show="adminLogCategoryFilter === catOpt.value">✓</span>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <div class="relative w-full sm:w-auto">
                                <input type="text" x-model="adminLogSearch" @input="adminLogPage = 1" placeholder="Cari event, user, email, payload..." class="pl-3 pr-7 py-1.5 bg-slate-50 border border-slate-200 rounded-md text-xs w-full sm:w-56 text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-emerald-600">
                                <button x-show="adminLogSearch" type="button" @click="adminLogSearch = ''; adminLogPage = 1" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-5 h-5 inline-flex items-center justify-center rounded text-slate-400 hover:text-slate-700 text-xs leading-none">✕</button>
                            </div>
                        </div>
                        <span class="text-[11px] text-slate-500" x-text="filteredAdminActivityLogs.length + ' log aktivitas · ' + adminErrorLogs.length + ' error server'"></span>
                    </div>

                    <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-2 gap-4 lg:overflow-hidden">
                        <!-- Panel Kiri: Error Log Aplikasi Laravel -->
                        <div class="flex flex-col min-h-[280px] lg:min-h-0 bg-white rounded-lg border border-slate-200 overflow-hidden">
                            <div class="px-4 py-3 bg-white border-b border-slate-200 flex justify-between items-center shrink-0">
                                <span class="text-xs font-bold text-slate-900">Log Error Server (laravel.log)</span>
                                <span class="text-[11px] font-tabular text-slate-400" x-text="adminErrorLogs.length + ' entri'"></span>
                            </div>
                            <div class="flex-1 min-h-0 divide-y divide-slate-100 overflow-y-auto custom-scrollbar">
                                <template x-for="(err, idx) in adminErrorLogs" :key="idx">
                                    <div class="p-3.5 text-xs space-y-1">
                                        <div class="flex justify-between items-center gap-2">
                                            <span class="px-2 py-0.5 rounded font-semibold text-[10px] uppercase"
                                                :class="err.level === 'WARNING' ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700'"
                                                x-text="err.level"></span>
                                            <span class="font-tabular text-[10px] text-slate-400" x-text="err.timestamp"></span>
                                        </div>
                                        <div class="font-tabular text-[11px] text-slate-800 break-words" x-text="err.message"></div>
                                        <div x-show="err.context_line" class="font-tabular text-[10px] text-slate-400 break-all" x-text="err.context_line"></div>
                                    </div>
                                </template>
                                <div x-show="adminErrorLogs.length === 0" class="p-6 text-center text-xs text-slate-400">
                                    Tidak ada error tercatat di storage/logs/laravel.log.
                                </div>
                            </div>
                        </div>

                        <!-- Panel Kanan: Audit Trail & Transaksi Lintas Klien -->
                        <div class="flex flex-col min-h-[300px] lg:min-h-0 gap-4 lg:overflow-hidden">
                            <div class="flex-1 min-h-0 flex flex-col bg-white rounded-lg border border-slate-200 overflow-hidden">
                                <div class="px-4 py-3 bg-white border-b border-slate-200 flex justify-between items-center shrink-0">
                                    <span class="text-xs font-bold text-slate-900">Audit Trail Lintas Klien</span>
                                    <span class="text-[11px] text-slate-500" x-text="adminLogPaginationRangeLabel"></span>
                                </div>
                                <div class="flex-1 min-h-0 divide-y divide-slate-100 overflow-y-auto custom-scrollbar">
                                    <template x-for="log in paginatedAdminActivityLogs" :key="log.id">
                                        <div class="p-3 text-xs space-y-1">
                                            <div class="flex justify-between items-start gap-2">
                                                <div>
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold uppercase"
                                                        :class="['login_failed','pos_checkout_failed','pos_void_transaction','system_exception'].includes(log.action) ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-700'"
                                                        x-text="log.action"></span>
                                                    <span class="text-slate-700 font-medium" x-text="log.business ? ' · ' + log.business.name : ' · Platform'"></span>
                                                </div>
                                                <span class="font-tabular text-[10px] text-slate-400 shrink-0" x-text="formatDate(log.created_at)"></span>
                                            </div>
                                            <div class="text-[11px] text-slate-500" x-text="(log.user ? log.user.name + ' (' + log.user.email + ')' : 'Guest/System') + ' · IP: ' + (log.ip_address || '-')"></div>
                                            <div x-show="log.payload && Object.keys(log.payload).length > 0" class="font-tabular text-[10px] bg-slate-50 border border-slate-100 rounded px-2 py-1 text-slate-600 break-all" x-text="JSON.stringify(log.payload)"></div>
                                        </div>
                                    </template>
                                    <div x-show="filteredAdminActivityLogs.length === 0" class="p-5 text-center text-xs text-slate-400">Belum ada catatan aktivitas yang cocok.</div>
                                </div>
                                <!-- Canonical Pagination Bar -->
                                <div class="shrink-0 bg-white border-t border-slate-200 px-4 py-2 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <div class="flex items-center gap-2 text-slate-500">
                                        <span class="text-[11px]" x-text="adminLogPaginationRangeLabel"></span>
                                        <div class="relative" @click.outside="if (openDropdown === 'adminLogPageSize') openDropdown = null">
                                            <button type="button" @click="toggleDropdown('adminLogPageSize')" class="px-2 py-1 bg-slate-50 border border-slate-200 rounded text-[11px] font-medium text-slate-700 inline-flex items-center justify-center gap-1">
                                                <span x-text="adminLogPerPage + ' / hal'"></span>
                                                <svg class="w-3 h-3 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                            </button>
                                            <div x-show="openDropdown === 'adminLogPageSize'" x-transition class="absolute bottom-full left-0 mb-1.5 w-24 bg-white border border-slate-200 rounded-md shadow-lg z-40 py-1">
                                                <template x-for="sz in [5, 10, 20, 50]" :key="'alg-' + sz">
                                                    <button type="button" @click="adminLogPerPage = sz; adminLogPage = 1; openDropdown = null" class="w-full px-3 py-1.5 text-left text-[11px] flex items-center justify-between hover:bg-slate-50" :class="adminLogPerPage === sz ? 'font-semibold text-emerald-700 bg-slate-50' : 'text-slate-700'">
                                                        <span x-text="sz + ' baris'"></span><span x-show="adminLogPerPage === sz">✓</span>
                                                    </button>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1">
                                        <button type="button" @click="if (adminLogPage > 1) adminLogPage--" :disabled="adminLogPage <= 1" class="inline-flex items-center justify-center h-6 px-2 rounded border border-slate-200 bg-white text-slate-600 font-medium leading-none disabled:opacity-40 hover:bg-slate-50 transition text-[11px]">‹ Prev</button>
                                        <template x-for="(pg, idx) in getPageNumbers(adminLogPage, adminLogTotalPages)" :key="'alpg-' + idx + '-' + pg">
                                            <button type="button" @click="if (typeof pg === 'number') adminLogPage = pg" :disabled="typeof pg !== 'number'"
                                                class="w-6 h-6 inline-flex items-center justify-center rounded text-[11px] font-semibold leading-none transition"
                                                :class="adminLogPage === pg ? 'bg-slate-900 text-white' : (typeof pg === 'number' ? 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' : 'text-slate-400 cursor-default')"
                                                x-text="pg"></button>
                                        </template>
                                        <button type="button" @click="if (adminLogPage < adminLogTotalPages) adminLogPage++" :disabled="adminLogPage >= adminLogTotalPages" class="inline-flex items-center justify-center h-6 px-2 rounded border border-slate-200 bg-white text-slate-600 font-medium leading-none disabled:opacity-40 hover:bg-slate-50 transition text-[11px]">Next ›</button>
                                    </div>
                                </div>
                            </div>

                            <div class="h-44 shrink-0 flex flex-col bg-white rounded-lg border border-slate-200 overflow-hidden">
                                <div class="px-4 py-2.5 bg-white border-b border-slate-200 flex justify-between items-center shrink-0">
                                    <span class="text-xs font-bold text-slate-900">Transaksi Terakhir Lintas Klien</span>
                                </div>
                                <div class="flex-1 min-h-0 divide-y divide-slate-100 overflow-y-auto custom-scrollbar">
                                    <template x-for="tx in adminRecentTransactions" :key="tx.id">
                                        <div class="p-2.5 px-4 text-xs flex justify-between items-center gap-2">
                                            <div>
                                                <div class="font-medium text-slate-900" x-text="(tx.business ? tx.business.name : '-') + ' — ' + tx.invoice_number"></div>
                                                <div class="text-[11px] text-slate-500" x-text="(tx.outlet ? tx.outlet.name : '') + ' · Kasir: ' + (tx.cashier ? tx.cashier.name : '-')"></div>
                                            </div>
                                            <div class="text-right">
                                                <div class="font-tabular font-semibold text-slate-900" x-text="formatRupiah(tx.total_amount)"></div>
                                                <span class="text-[10px] uppercase font-medium" :class="tx.payment_status === 'voided' ? 'text-rose-600' : 'text-emerald-600'" x-text="tx.payment_status"></span>
                                            </div>
                                        </div>
                                    </template>
                                    <div x-show="adminRecentTransactions.length === 0" class="p-5 text-center text-xs text-slate-400">Belum ada transaksi klien.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- =========================================================
                 CUSTOMER SERVICE & SUPERADMIN: IN-SYSTEM LIVE CHAT INBOX
                 ========================================================= -->
            <div x-show="tab === 'cs_inbox'" class="flex-1 min-h-0 flex flex-col gap-3 overflow-hidden" x-cloak>
                <!-- Top Summary & Superadmin Agent Action -->
                <div class="shrink-0 flex flex-wrap items-center justify-between gap-2.5 sm:gap-3">
                    <div class="grid grid-cols-3 gap-1.5 sm:gap-2.5 flex-1 min-w-0 w-full sm:w-auto sm:min-w-[260px]">
                        <div class="bg-white px-2.5 sm:px-3.5 py-2 sm:py-2.5 rounded-lg border border-amber-200/80 flex items-center justify-between gap-1.5 min-w-0">
                            <div class="min-w-0">
                                <div class="text-[9.5px] sm:text-[10px] font-bold uppercase text-amber-700 truncate">Menunggu CS</div>
                                <div class="text-base sm:text-lg font-extrabold font-tabular text-amber-800" x-text="csCounts.waiting || 0"></div>
                            </div>
                            <span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-amber-500 shrink-0"></span>
                        </div>
                        <div class="bg-white px-2.5 sm:px-3.5 py-2 sm:py-2.5 rounded-lg border border-emerald-200/80 flex items-center justify-between gap-1.5 min-w-0">
                            <div class="min-w-0">
                                <div class="text-[9.5px] sm:text-[10px] font-bold uppercase text-[#0D7A5F] truncate">Ditangani</div>
                                <div class="text-base sm:text-lg font-extrabold font-tabular text-[#0D2620]" x-text="csCounts.active || 0"></div>
                            </div>
                            <span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
                        </div>
                        <div class="bg-white px-2.5 sm:px-3.5 py-2 sm:py-2.5 rounded-lg border border-slate-200 flex items-center justify-between gap-1.5 min-w-0">
                            <div class="min-w-0">
                                <div class="text-[9.5px] sm:text-[10px] font-bold uppercase text-slate-500 truncate">Selesai</div>
                                <div class="text-base sm:text-lg font-extrabold font-tabular text-slate-800" x-text="csCounts.resolved || 0"></div>
                            </div>
                            <span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-slate-400 shrink-0"></span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto shrink-0">
                        <button type="button" @click="requestCsNotificationPermission()"
                            class="h-8 px-3 rounded-lg border text-xs font-bold leading-none transition inline-flex items-center justify-center gap-1.5"
                            :class="csNotifPermission === 'granted' ? 'bg-emerald-50 border-emerald-200 text-emerald-700 hover:bg-emerald-100' : 'bg-amber-50 border-amber-200 text-amber-800 hover:bg-amber-100'">
                            <span class="w-2 h-2 rounded-full shrink-0" :class="csNotifPermission === 'granted' ? 'bg-emerald-500 animate-pulse' : 'bg-amber-500'"></span>
                            <span class="leading-none" x-text="isStandaloneWebApp ? (csNotifPermission === 'granted' ? 'Notifikasi WebAPK: Aktif' : 'Aktifkan Notifikasi WebAPK') : (csNotifPermission === 'granted' ? 'Notifikasi Web: Aktif' : 'Aktifkan Notifikasi')"></span>
                        </button>
                        <button x-show="!isStandaloneWebApp" type="button" @click="installCsWebApk()"
                            class="h-8 px-3.5 rounded-lg bg-[#0D7A5F] hover:bg-[#095C47] text-white text-xs font-bold leading-none transition inline-flex items-center justify-center gap-1.5"
                            title="Panduan pemasangan WebAPK TANDHA CS di iPhone (Safari) atau Android">
                            <i data-lucide="smartphone" class="w-3.5 h-3.5 shrink-0"></i>
                            <span class="leading-none">Pasang WebAPK CS</span>
                        </button>
                        <button x-show="isStandaloneWebApp" x-cloak type="button" @click="installCsWebApk()"
                            class="h-8 px-3 rounded-lg bg-emerald-50 border border-emerald-200 text-[#0D7A5F] text-xs font-bold leading-none transition inline-flex items-center justify-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                            <span class="leading-none">WebAPK CS Aktif</span>
                        </button>
                        <button x-show="user.role === 'superadmin'" type="button" @click="openCsAgentModal()"
                            class="inline-flex items-center justify-center gap-1.5 h-8 px-3.5 rounded-lg bg-[#0D2620] hover:bg-[#143B32] text-[#34D399] text-xs font-bold leading-none transition">
                            <svg class="w-3.5 h-3.5 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                            <span class="leading-none">Kelola User Customer Service</span>
                        </button>
                    </div>
                </div>

                <!-- Two-Pane Live Chat Workspace (Master-Detail Switch on iPhone/Mobile, Split Side-by-Side on Desktop) -->
                <div class="flex-1 min-h-0 flex flex-col lg:grid lg:grid-cols-12 gap-3 sm:gap-4 overflow-hidden">
                    <!-- Left Pane: Queue List -->
                    <div :class="activeCsChat ? 'hidden lg:flex' : 'flex'"
                        class="lg:col-span-5 xl:col-span-4 flex-1 min-h-0 flex-col bg-white rounded-xl border border-slate-200 overflow-hidden">
                        <div class="p-3 border-b border-slate-200 space-y-2 shrink-0 bg-[#F8FBFA]">
                            <div class="flex flex-wrap gap-1.5 text-[11px] font-bold">
                                <button type="button" @click="setCsFilter('open')" :class="csFilter === 'open' ? 'bg-[#0D7A5F] text-white' : 'bg-white text-slate-600 border border-slate-200'" class="px-2.5 py-1 rounded-md transition">Aktif (<span x-text="csCounts.open || 0"></span>)</button>
                                <button type="button" @click="setCsFilter('waiting_cs')" :class="csFilter === 'waiting_cs' ? 'bg-amber-600 text-white' : 'bg-white text-slate-600 border border-slate-200'" class="px-2.5 py-1 rounded-md transition">Menunggu (<span x-text="csCounts.waiting || 0"></span>)</button>
                                <button type="button" @click="setCsFilter('queued_offhours')" :class="csFilter === 'queued_offhours' ? 'bg-amber-800 text-white' : 'bg-white text-slate-600 border border-slate-200'" class="px-2.5 py-1 rounded-md transition">Ditahan (<span x-text="csCounts.queued || 0"></span>)</button>
                                <button type="button" @click="setCsFilter('resolved')" :class="csFilter === 'resolved' ? 'bg-slate-800 text-white' : 'bg-white text-slate-600 border border-slate-200'" class="px-2.5 py-1 rounded-md transition">Selesai</button>
                                <button type="button" @click="setCsFilter('all')" :class="csFilter === 'all' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-200'" class="px-2.5 py-1 rounded-md transition">Semua</button>
                            </div>
                            <input type="text" x-model="csSearch" @input.debounce.300ms="loadCsChats()" placeholder="Cari nama pengunjung / pertanyaan..."
                                class="w-full px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs focus:outline-none focus:border-[#0D7A5F]">
                        </div>

                        <div class="flex-1 min-h-0 overflow-y-auto divide-y divide-slate-100 custom-scrollbar">
                            <template x-for="chat in csChats" :key="'csq-' + chat.id">
                                <button type="button" @click="openCsChat(chat.id)"
                                    class="w-full text-left p-3.5 hover:bg-[#F4FAF7] transition space-y-1.5"
                                    :class="activeCsChat && activeCsChat.id === chat.id ? 'bg-[#E6F4EF]/75 border-l-4 border-[#0D7A5F]' : ''">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-[#0D2620] truncate" x-text="chat.visitor_name"></span>
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <span x-show="chat.unread_for_cs > 0" class="px-1.5 py-0.5 rounded-full bg-rose-500 text-white text-[9.5px] font-bold" x-text="chat.unread_for_cs + ' baru'"></span>
                                            <span class="px-1.5 py-0.5 rounded text-[9.5px] font-bold uppercase"
                                                :class="chat.status === 'waiting_cs' ? 'bg-amber-100 text-amber-800' : (chat.status === 'queued_offhours' ? 'bg-amber-50 text-amber-800 border border-amber-200' : (chat.status === 'active_cs' ? 'bg-emerald-100 text-[#0D7A5F]' : 'bg-slate-100 text-slate-600'))"
                                                x-text="chat.status === 'waiting_cs' ? 'Menunggu' : (chat.status === 'queued_offhours' ? 'Ditahan' : (chat.status === 'active_cs' ? 'Aktif' : 'Selesai'))"></span>
                                        </div>
                                    </div>
                                    <div class="text-[11px] text-slate-500 truncate" x-text="(chat.business_name ? chat.business_name + ' · ' : '') + (chat.visitor_contact || '-') + (chat.source_page ? ' · ' + chat.source_page : '')"></div>
                                    <div class="text-[11.5px] text-slate-700 truncate" x-text="(chat.latest_message && chat.latest_message.message) || chat.subject || '-'"></div>
                                </button>
                            </template>
                            <div x-show="!csLoadingChats && csChats.length === 0" class="p-8 text-center text-xs text-slate-400">
                                Belum ada chat pengunjung pada filter ini.
                            </div>
                        </div>
                    </div>

                    <!-- Right Pane: Active Thread & CS Reply -->
                    <div :class="activeCsChat ? 'flex' : 'hidden lg:flex'"
                        class="lg:col-span-7 xl:col-span-8 flex-1 min-h-0 flex-col bg-white rounded-xl border border-slate-200 overflow-hidden">
                        <template x-if="!activeCsChat">
                            <div class="flex-1 flex flex-col items-center justify-center p-8 text-center text-slate-500 space-y-2">
                                <div class="w-12 h-12 rounded-2xl bg-[#E6F4EF] text-[#0D7A5F] flex items-center justify-center">
                                    <i data-lucide="message-circle" class="w-6 h-6"></i>
                                </div>
                                <div class="text-sm font-bold text-[#0D2620]">Pilih Percakapan dari Antrean</div>
                                <p class="text-xs text-slate-500 max-w-md">Semua pertanyaan pengunjung &amp; klien dari widget chatbot TANDHA masuk ke inbox ini. Jawab langsung di sini secara real-time (jalur WhatsApp tetap dikhususkan untuk Konsultasi Custom).</p>
                            </div>
                        </template>

                        <template x-if="activeCsChat">
                            <div class="flex-1 min-h-0 flex flex-col">
                                <!-- Thread Header -->
                                <div class="shrink-0 px-3.5 sm:px-4 py-2.5 sm:py-3 border-b border-slate-200 bg-[#F8FBFA] flex flex-wrap items-center justify-between gap-2.5 sm:gap-3">
                                    <div class="flex items-center gap-2 min-w-0 flex-1">
                                        <button type="button" @click="activeCsChat = null; pingCsTyping(false)"
                                            class="lg:hidden inline-flex items-center justify-center gap-1 h-8 px-2.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[#0D2620] text-xs font-bold leading-none shrink-0 transition">
                                            ← Antrean
                                        </button>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                                                <span class="text-sm font-bold text-[#0D2620] truncate" x-text="activeCsChat.visitor_name"></span>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase shrink-0"
                                                    :class="activeCsChat.status === 'waiting_cs' ? 'bg-amber-100 text-amber-800' : (activeCsChat.status === 'queued_offhours' ? 'bg-amber-50 text-amber-800 border border-amber-200' : (activeCsChat.status === 'active_cs' ? 'bg-emerald-100 text-[#0D7A5F]' : 'bg-slate-200 text-slate-700'))"
                                                    x-text="activeCsChat.status === 'waiting_cs' ? 'Menunggu Balasan CS' : (activeCsChat.status === 'queued_offhours' ? 'Ditahan (Luar Jam CS)' : (activeCsChat.status === 'active_cs' ? ('Ditangani: ' + (activeCsChat.assigned_cs_name || user.name)) : 'Selesai'))"></span>
                                            </div>
                                            <div class="text-[11px] text-slate-500 mt-0.5 truncate" x-text="'Kontak: ' + (activeCsChat.visitor_contact || '-') + (activeCsChat.business_name ? ' · Bisnis: ' + activeCsChat.business_name : '') + (activeCsChat.source_page ? ' · Halaman: ' + activeCsChat.source_page : '')"></div>
                                        </div>
                                    </div>
                                    <button x-show="activeCsChat.status !== 'resolved'" type="button" @click="resolveCsChat(activeCsChat.id)" :disabled="csResolving"
                                        class="inline-flex items-center justify-center gap-1 h-8 px-3 rounded-lg bg-slate-900 hover:bg-slate-800 disabled:opacity-50 text-white text-xs font-bold leading-none transition shrink-0">
                                        <span class="leading-none">✓ Tandai Selesai</span>
                                    </button>
                                </div>

                                <!-- Messages Transcript -->
                                <div id="cs-inbox-thread-scroll" class="flex-1 min-h-0 overflow-y-auto p-3.5 sm:p-4 space-y-3 bg-[#F3F8F6] custom-scrollbar">
                                    <template x-for="m in activeCsMessages" :key="'cth-' + m.id">
                                        <div class="flex flex-col gap-1" :class="m.sender_type === 'customer_service' ? 'items-end' : 'items-start'">
                                            <div class="flex items-center gap-1.5 px-1 text-[10px] font-bold"
                                                :class="m.sender_type === 'customer_service' ? 'text-[#0D7A5F]' : 'text-slate-500'">
                                                <span x-text="m.sender_type === 'customer_service' ? ('CS TANDHA · ' + m.sender_name) : (m.sender_type === 'bot' ? m.sender_name : ('Pengunjung · ' + m.sender_name))"></span>
                                                <span class="font-normal text-slate-400" x-text="formatDate(m.created_at)"></span>
                                            </div>
                                            <div class="max-w-[86%] sm:max-w-[82%] px-3.5 py-2.5 rounded-xl text-xs leading-relaxed whitespace-pre-line break-words shadow-sm"
                                                :class="m.sender_type === 'customer_service'
                                                    ? 'bg-[#0D7A5F] text-white rounded-br-none font-medium'
                                                    : (m.sender_type === 'bot' ? 'bg-slate-100 text-slate-600 border border-slate-200' : 'bg-white text-[#0D2620] border border-slate-200 rounded-bl-none')"
                                                x-text="m.message"></div>
                                        </div>
                                    </template>
                                </div>

                                <!-- Quick CS Reply Writing Templates & Live Typing Composer -->
                                <div class="shrink-0 p-2.5 sm:p-3 bg-white border-t border-slate-200 space-y-2">
                                    <div class="space-y-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Template Penulisan Balasan CS</span>
                                            <span x-show="csIsTypingActive" class="inline-flex items-center gap-1 text-[10px] font-bold text-[#0D7A5F]">
                                                <span class="w-1.5 h-1.5 rounded-full bg-[#10B981] animate-pulse"></span>
                                                <span>Sedang mengetik (terlihat pengunjung)</span>
                                            </span>
                                        </div>
                                        <div class="flex items-center gap-1.5 overflow-x-auto sm:flex-wrap pb-1 sm:pb-0 custom-scrollbar">
                                            <template x-for="tpl in csReplyTemplates" :key="'cstpl-' + tpl.id">
                                                <button type="button" @click="applyCsReplyTemplate(tpl)"
                                                    class="px-2.5 py-1 rounded-full bg-[#F2F7F5] hover:bg-[#0D7A5F] text-[10.5px] font-semibold text-[#0D7A5F] hover:text-white border border-[#0D7A5F]/20 transition shrink-0"
                                                    x-text="tpl.label"></button>
                                            </template>
                                        </div>
                                    </div>
                                    <form @submit.prevent="sendCsReply()" class="flex items-end gap-2">
                                        <textarea id="cs-inbox-reply-input" x-model="csReplyInput"
                                            @input="onCsReplyInput()"
                                            @blur="if (!(csReplyInput || '').trim()) pingCsTyping(false)"
                                            @keydown.enter.exact.prevent="sendCsReply()" rows="2" maxlength="2500"
                                            placeholder="Ketik balasan atau pilih template di atas..."
                                            class="flex-1 min-w-0 px-3 sm:px-3.5 py-2 rounded-xl bg-[#F7FAF9] border border-slate-200 focus:bg-white focus:border-[#0D7A5F] text-xs text-[#0D2620] focus:outline-none resize-none"></textarea>
                                        <button type="submit" :disabled="!csReplyInput.trim() || csSendingReply"
                                            class="px-3 sm:px-4 py-2.5 rounded-xl bg-[#0D7A5F] hover:bg-[#095C47] disabled:opacity-50 text-white text-xs font-bold transition shrink-0 whitespace-nowrap">
                                            <span x-show="csSendingReply">Mengirim...</span>
                                            <span x-show="!csSendingReply" class="hidden sm:inline">Kirim Balasan →</span>
                                            <span x-show="!csSendingReply" class="sm:hidden">Kirim →</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

        </div>

    </main>

    <!-- Superadmin Modal: Kelola User Customer Service -->
    <div x-show="showCsAgentModal" @click.self="showCsAgentModal = false" class="fixed inset-0 bg-[#0D2620]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-cloak>
        <div class="tandha-modal-card bg-[#F7FAF9] rounded-xl max-w-lg w-full p-6 border space-y-4">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-[#0D2620]">Kelola Akun Customer Service TANDHA</h3>
                    <p class="text-[11px] text-slate-500">Tambahkan user ber-role <code class="px-1 py-0.5 bg-slate-200 rounded">customer_service</code> untuk menjawab chat pelanggan.</p>
                </div>
                <button type="button" @click="showCsAgentModal = false" class="w-7 h-7 inline-flex items-center justify-center rounded-md text-slate-400 hover:text-slate-700 font-bold leading-none transition">✕</button>
            </div>

            <form @submit.prevent="submitCsAgent()" class="p-3.5 bg-white rounded-lg border border-slate-200 space-y-2.5 text-xs">
                <div class="font-bold text-[#0D2620]">Tambah Akun Customer Service Baru</div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <input type="text" x-model="newCsAgent.name" required placeholder="Nama Lengkap CS *" class="px-3 py-2 border border-slate-200 rounded-md">
                    <input type="email" x-model="newCsAgent.email" required placeholder="Email Login *" class="px-3 py-2 border border-slate-200 rounded-md">
                    <input type="text" x-model="newCsAgent.phone" placeholder="No. HP (Opsional)" class="px-3 py-2 border border-slate-200 rounded-md">
                    <input type="password" x-model="newCsAgent.password" required minlength="6" placeholder="Password (min. 6) *" class="px-3 py-2 border border-slate-200 rounded-md">
                </div>
                <button type="submit" :disabled="isSaving" class="w-full py-2 rounded-md bg-[#0D7A5F] hover:bg-[#095C47] text-white font-bold transition">
                    <span x-text="isSaving ? 'Menyimpan...' : '+ Buat User Customer Service'"></span>
                </button>
            </form>

            <div class="bg-white rounded-lg border border-slate-200 divide-y divide-slate-100 max-h-56 overflow-y-auto custom-scrollbar text-xs">
                <template x-for="ag in csAgentsList" :key="'csa-' + ag.id">
                    <div class="px-3.5 py-2.5 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-bold text-[#0D2620] truncate" x-text="ag.name"></div>
                            <div class="text-[11px] text-slate-500 truncate" x-text="ag.email + (ag.phone ? ' · ' + ag.phone : '')"></div>
                        </div>
                        <button type="button" @click="toggleCsAgent(ag.id)"
                            class="px-2.5 py-1 rounded text-[10.5px] font-bold transition shrink-0"
                            :class="ag.is_active ? 'bg-emerald-50 text-[#0D7A5F] hover:bg-emerald-100' : 'bg-rose-50 text-rose-700 hover:bg-rose-100'"
                            x-text="ag.is_active ? 'Aktif' : 'Nonaktif'"></button>
                    </div>
                </template>
                <div x-show="csAgentsList.length === 0" class="p-4 text-center text-slate-400">Belum ada akun Customer Service.</div>
            </div>
        </div>
    </div>

    <!-- Stock Adjustment Modal (Custom Dropdowns) -->
    <div x-show="showAdjustmentModal" @click.self="showAdjustmentModal = false" class="fixed inset-0 bg-[#0D2620]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-cloak>
        <div class="tandha-modal-card bg-[#F7FAF9] rounded-xl max-w-sm w-full p-6 border">
            <h3 class="text-sm font-bold text-[#0D2620] mb-3">Penyesuaian Stok</h3>
            <form @submit.prevent="submitAdjustment()" class="space-y-3 text-xs">
                <div class="relative" @click.outside="if (openDropdown === 'adjOutlet') openDropdown = null">
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Outlet Cabang *</label>
                    <button type="button" @click="toggleDropdown('adjOutlet')"
                        class="w-full px-3 py-2 bg-white border border-[rgba(15,23,42,0.14)] rounded flex items-center justify-between text-left font-semibold text-[#0D2620]">
                        <span class="truncate" x-text="selectedAdjOutletLabel"></span>
                        <svg class="w-3.5 h-3.5 text-[#3D544E] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div x-show="openDropdown === 'adjOutlet'" x-transition class="absolute left-0 right-0 mt-1 bg-white border border-[rgba(13,38,32,0.16)] rounded-md shadow-xl z-50 max-h-44 overflow-y-auto custom-scrollbar py-1">
                        <template x-for="o in outlets" :key="'ao-' + o.id">
                            <button type="button" @click="adjOutletId = o.id; openDropdown = null"
                                class="w-full px-3 py-2 text-left flex items-center justify-between hover:bg-[#F7FAF9]"
                                :class="String(adjOutletId) === String(o.id) ? 'bg-[#E6F4EF]/70 font-bold text-[#0D7A5F]' : 'text-[#0D2620]'">
                                <span class="truncate" x-text="o.name"></span>
                                <span x-show="String(adjOutletId) === String(o.id)">✓</span>
                            </button>
                        </template>
                    </div>
                </div>
                <div class="relative" @click.outside="if (openDropdown === 'adjProd') openDropdown = null">
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Produk</label>
                    <button type="button" @click="toggleDropdown('adjProd')"
                        class="w-full px-3 py-2 bg-white border border-[rgba(15,23,42,0.14)] rounded flex items-center justify-between text-left font-semibold text-[#0D2620]">
                        <span class="truncate" x-text="selectedAdjProductLabel"></span>
                        <svg class="w-3.5 h-3.5 text-[#3D544E] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div x-show="openDropdown === 'adjProd'" x-transition class="absolute left-0 right-0 mt-1 bg-white border border-[rgba(13,38,32,0.16)] rounded-md shadow-xl z-50 max-h-48 overflow-y-auto custom-scrollbar py-1">
                        <template x-for="p in stockableProductsList" :key="p.id">
                            <button type="button" @click="adjProduct = p.id; openDropdown = null"
                                class="w-full px-3 py-2 text-left flex items-center justify-between hover:bg-[#F7FAF9]"
                                :class="String(adjProduct) === String(p.id) ? 'bg-[#E6F4EF]/70 font-bold text-[#0D7A5F]' : 'text-[#0D2620]'">
                                <span class="truncate" x-text="p.name + ' (Stok: ' + p.current_stock + ')'"></span>
                                <span x-show="String(adjProduct) === String(p.id)">✓</span>
                            </button>
                        </template>
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Jenis Mutasi</label>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="adjType = 'adjustment_add'" class="inline-flex items-center justify-center gap-1.5 h-9 rounded border font-bold leading-none transition"
                            :class="adjType === 'adjustment_add' ? 'bg-[#0D7A5F] border-[#0D7A5F] text-white' : 'bg-white border-[rgba(13,38,32,0.14)] text-[#0D2620]'"><svg class="w-3.5 h-3.5 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Tambah Stok</span></button>
                        <button type="button" @click="adjType = 'adjustment_sub'" class="inline-flex items-center justify-center gap-1.5 h-9 rounded border font-bold leading-none transition"
                            :class="adjType === 'adjustment_sub' ? 'bg-rose-600 border-rose-600 text-white' : 'bg-white border-[rgba(13,38,32,0.14)] text-[#0D2620]'"><svg class="w-3.5 h-3.5 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/></svg><span class="leading-none">Kurangi Stok</span></button>
                    </div>
                </div>
                <input type="number" x-model.number="adjQty" required min="1" class="w-full px-3 py-2 bg-[#FFFFFF] border border-[rgba(15,23,42,0.12)] rounded font-bold">
                <input type="text" x-model="adjReason" required placeholder="Alasan audit (wajib)" class="w-full px-3 py-2 bg-[#FFFFFF] border border-[rgba(15,23,42,0.12)] rounded">
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="showAdjustmentModal = false" class="flex-1 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-md font-semibold transition">Batal</button>
                    <button type="submit" class="flex-1 py-2.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md font-bold transition">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create Product Modal (Image Required) -->
    <div x-show="showCreateProductModal" @click.self="showCreateProductModal = false" class="fixed inset-0 bg-[#0D2620]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-cloak>
        <div class="tandha-modal-card bg-[#F7FAF9] rounded-xl max-w-md w-full p-6 border max-h-[90vh] overflow-y-auto custom-scrollbar">
            <h3 class="text-sm font-bold text-[#0D2620] mb-1">Tambah Produk Baru</h3>
            <p class="text-[11px] text-[#475569] mb-3">Unggah gambar produk wajib diisi agar kasir lebih mudah memilih menu di layar POS.</p>
            <form @submit.prevent="submitCreateProduct()" class="space-y-3 text-xs">
                <div>
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Foto / Gambar Produk (Wajib) *</label>
                    <input id="create-product-image" type="file" accept="image/png,image/jpeg,image/webp" @change="onCreateProductFileChange($event)" class="sr-only">
                    <label for="create-product-image"
                        class="flex items-center gap-3 p-2.5 bg-white border border-dashed border-[#0D7A5F]/45 hover:border-[#0D7A5F] hover:bg-[#E6F4EF]/30 rounded-lg cursor-pointer transition group">
                        <img :src="newProductPreview || '/assets/products/default-product.svg'" alt="Preview" class="w-14 h-14 rounded-md object-cover border border-slate-200 bg-slate-50 shrink-0">
                        <div class="flex-1 min-w-0 leading-tight">
                            <div class="text-xs font-bold text-[#0D2620] truncate" x-text="newProductFile ? newProductFile.name : 'Pilih Foto Produk / Menu'"></div>
                            <span class="block text-[10px] text-slate-400 mt-1">Format JPG, PNG, WEBP maksimal 2 MB</span>
                        </div>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md bg-[#E6F4EF] text-[#0D7A5F] group-hover:bg-[#0D7A5F] group-hover:text-white text-[11px] font-bold shrink-0 transition">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
                            <span x-text="newProductFile ? 'Ganti' : 'Unggah'"></span>
                        </span>
                    </label>
                </div>
                <div x-show="businessFocusMode === 'both'">
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Jenis Item *</label>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="newProduct.item_type = 'product'"
                            class="py-2 px-3 rounded border font-bold text-xs transition"
                            :class="newProduct.item_type === 'product' ? 'bg-[#0D7A5F] border-[#0D7A5F] text-white' : 'bg-white border-slate-200 text-[#0D2620]'">
                            Produk Fisik
                        </button>
                        <button type="button" @click="newProduct.item_type = 'service'; newProduct.uses_recipe = false"
                            class="py-2 px-3 rounded border font-bold text-xs transition"
                            :class="newProduct.item_type === 'service' ? 'bg-[#0D7A5F] border-[#0D7A5F] text-white' : 'bg-white border-slate-200 text-[#0D2620]'">
                            Jasa (Non-Stok)
                        </button>
                    </div>
                </div>
                <label x-show="newProduct.item_type !== 'service' && isBomModuleActive" class="flex items-start gap-2.5 p-2.5 bg-amber-50/70 border border-amber-200 rounded-md cursor-pointer">
                    <input type="checkbox" x-model="newProduct.uses_recipe" class="mt-0.5 accent-[#0D7A5F]">
                    <span class="text-[11px] leading-snug text-amber-950">
                        <b>Gunakan Resep Bedah Bahan Baku (BoM)</b>
                        <span class="block text-[10px] text-amber-800 mt-0.5">Stok &amp; HPP produk dihitung otomatis dari komposisi bahan mentah setelah Anda mengatur resepnya.</span>
                    </span>
                </label>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1" x-text="newProduct.item_type === 'service' ? 'Nama Jasa / Layanan *' : 'Nama Produk *'">Nama Produk *</label>
                    <input type="text" x-model="newProduct.name" required :placeholder="newProduct.item_type === 'service' ? 'Contoh: Potong Rambut Dewasa' : 'Contoh: Es Kopi Susu Aren'" class="w-full px-3 py-2 bg-[#FFFFFF] border border-[rgba(15,23,42,0.12)] rounded">
                </div>
                <div class="grid gap-2" :class="(newProduct.item_type !== 'service' && !newProduct.uses_recipe) ? 'grid-cols-2' : 'grid-cols-1'">
                    <div class="relative" @click.outside="if (openDropdown === 'createProdCat') openDropdown = null">
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-[10px] font-bold uppercase text-[#3D544E]">Kategori</label>
                            <button x-show="user && (user.role === 'owner' || hasFeature('admin_manage_categories'))" type="button" @click="openCreateCategoryModal()" class="text-[10px] font-bold text-[#0D7A5F] hover:underline">+ Buat Kategori</button>
                        </div>
                        <button type="button" @click="toggleDropdown('createProdCat')"
                            class="w-full px-3 py-2 bg-white border border-slate-200 hover:border-[#0D7A5F] rounded text-left text-xs text-slate-800 flex items-center justify-between gap-2 transition">
                            <span class="truncate" x-text="selectedCreateProdCatLabel"></span>
                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div x-show="openDropdown === 'createProdCat'" x-transition class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-md shadow-xl z-50 max-h-44 overflow-y-auto custom-scrollbar py-1">
                            <button type="button" @click="newProduct.category_id = ''; openDropdown = null"
                                class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                :class="!newProduct.category_id ? 'font-semibold text-[#0D7A5F] bg-emerald-50/50' : 'text-slate-700'">
                                <span x-text="categories.length === 0 ? 'Belum ada kategori' : 'Tanpa Kategori'"></span><span x-show="!newProduct.category_id">✓</span>
                            </button>
                            <template x-for="cat in categories" :key="'nc-' + cat.id">
                                <button type="button" @click="newProduct.category_id = cat.id; openDropdown = null"
                                    class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                    :class="String(newProduct.category_id) === String(cat.id) ? 'font-semibold text-[#0D7A5F] bg-emerald-50/50' : 'text-slate-700'">
                                    <span class="truncate" x-text="cat.name"></span>
                                    <span x-show="String(newProduct.category_id) === String(cat.id)">✓</span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <div x-show="newProduct.item_type !== 'service' && !newProduct.uses_recipe">
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Stok Awal</label>
                        <input type="number" x-model.number="newProduct.initial_stock" min="0" placeholder="50" class="w-full px-3 py-2 bg-[#FFFFFF] border border-[rgba(15,23,42,0.12)] rounded">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" x-model="newProduct.sku" placeholder="SKU (Opsional)" class="w-full px-3 py-2 bg-[#FFFFFF] border border-[rgba(15,23,42,0.12)] rounded">
                    <input type="text" x-model="newProduct.barcode" placeholder="Barcode (Opsional)" class="w-full px-3 py-2 bg-[#FFFFFF] border border-[rgba(15,23,42,0.12)] rounded">
                </div>
                <div class="grid gap-2" :class="(user && user.role === 'owner' && !newProduct.uses_recipe) ? 'grid-cols-2' : 'grid-cols-1'">
                    <div x-show="user && user.role === 'owner' && !newProduct.uses_recipe">
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1" x-text="newProduct.item_type === 'service' ? 'Biaya Modal Jasa (Rp, Opsional)' : 'Harga Beli / Modal (Rp) *'"></label>
                        <input type="text" inputmode="numeric" :value="moneyInput(newProduct.buy_price)" @input="onMoney($event, (v) => newProduct.buy_price = v)" placeholder="0" class="w-full px-3 py-2 bg-[#FFFFFF] border border-[rgba(15,23,42,0.12)] rounded font-bold font-tabular focus:outline-none focus:border-[#0D7A5F]">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Harga Jual (Rp) *</label>
                        <input type="text" inputmode="numeric" :value="moneyInput(newProduct.sell_price)" @input="onMoney($event, (v) => newProduct.sell_price = v)" required placeholder="0" class="w-full px-3 py-2 bg-[#FFFFFF] border border-[rgba(15,23,42,0.12)] rounded font-bold font-tabular focus:outline-none focus:border-[#0D7A5F]">
                    </div>
                </div>
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="showCreateProductModal = false" class="flex-1 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-md font-semibold transition">Batal</button>
                    <button type="submit" class="flex-1 py-2.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md font-bold transition">Simpan Produk</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Product Modal -->
    <div x-show="showEditProductModal" @click.self="showEditProductModal = false" class="fixed inset-0 bg-[#0D2620]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-cloak>
        <div class="tandha-modal-card bg-[#F7FAF9] rounded-xl max-w-md w-full p-6 border max-h-[90vh] overflow-y-auto custom-scrollbar">
            <h3 class="text-sm font-bold text-[#0D2620] mb-3">Edit Produk &amp; Gambar</h3>
            <form @submit.prevent="submitEditProduct()" class="space-y-3 text-xs">
                <div>
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Ganti Gambar Produk (Opsional)</label>
                    <input id="edit-product-image" type="file" accept="image/png,image/jpeg,image/webp" @change="onEditProductFileChange($event)" class="sr-only">
                    <label for="edit-product-image"
                        class="flex items-center gap-3 p-2.5 bg-white border border-dashed border-slate-300 hover:border-[#0D7A5F] hover:bg-[#E6F4EF]/25 rounded-lg cursor-pointer transition group">
                        <img :src="editProductPreview || '/assets/products/default-product.svg'" alt="Preview" class="w-14 h-14 rounded-md object-cover border border-slate-200 bg-slate-50 shrink-0">
                        <div class="flex-1 min-w-0 leading-tight">
                            <div class="text-xs font-bold text-[#0D2620] truncate" x-text="editProductFile ? editProductFile.name : 'Biarkan foto saat ini atau klik untuk ganti'"></div>
                            <span class="block text-[10px] text-slate-400 mt-1">JPG, PNG, WEBP · Opsional</span>
                        </div>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md bg-slate-100 text-slate-700 group-hover:bg-[#0D7A5F] group-hover:text-white text-[11px] font-bold shrink-0 transition">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
                            <span>Ganti</span>
                        </span>
                    </label>
                </div>
                <div x-show="businessFocusMode === 'both'">
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Jenis Item *</label>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="editProduct.item_type = 'product'"
                            class="py-2 px-3 rounded border font-bold text-xs transition"
                            :class="editProduct.item_type === 'product' ? 'bg-[#0D7A5F] border-[#0D7A5F] text-white' : 'bg-white border-slate-200 text-[#0D2620]'">
                            Produk Fisik
                        </button>
                        <button type="button" @click="editProduct.item_type = 'service'; editProduct.uses_recipe = false"
                            class="py-2 px-3 rounded border font-bold text-xs transition"
                            :class="editProduct.item_type === 'service' ? 'bg-[#0D7A5F] border-[#0D7A5F] text-white' : 'bg-white border-slate-200 text-[#0D2620]'">
                            Jasa (Non-Stok)
                        </button>
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Nama Item *</label>
                    <input type="text" x-model="editProduct.name" required class="w-full px-3 py-2 bg-[#FFFFFF] border border-[rgba(15,23,42,0.12)] rounded">
                </div>
                <div class="relative" @click.outside="if (openDropdown === 'editProdCat') openDropdown = null">
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E]">Kategori</label>
                        <button x-show="user && (user.role === 'owner' || hasFeature('admin_manage_categories'))" type="button" @click="openCreateCategoryModal()" class="text-[10px] font-bold text-[#0D7A5F] hover:underline">+ Buat Kategori</button>
                    </div>
                    <button type="button" @click="toggleDropdown('editProdCat')"
                        class="w-full px-3 py-2 bg-white border border-slate-200 hover:border-[#0D7A5F] rounded text-left text-xs text-slate-800 flex items-center justify-between gap-2 transition">
                        <span class="truncate" x-text="selectedEditProdCatLabel"></span>
                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div x-show="openDropdown === 'editProdCat'" x-transition class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-md shadow-xl z-50 max-h-44 overflow-y-auto custom-scrollbar py-1">
                        <button type="button" @click="editProduct.category_id = ''; openDropdown = null"
                            class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                            :class="!editProduct.category_id ? 'font-semibold text-[#0D7A5F] bg-emerald-50/50' : 'text-slate-700'">
                            <span x-text="categories.length === 0 ? 'Belum ada kategori' : 'Tanpa Kategori'"></span><span x-show="!editProduct.category_id">✓</span>
                        </button>
                        <template x-for="cat in categories" :key="'ec-' + cat.id">
                            <button type="button" @click="editProduct.category_id = cat.id; openDropdown = null"
                                class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                :class="String(editProduct.category_id) === String(cat.id) ? 'font-semibold text-[#0D7A5F] bg-emerald-50/50' : 'text-slate-700'">
                                <span class="truncate" x-text="cat.name"></span>
                                <span x-show="String(editProduct.category_id) === String(cat.id)">✓</span>
                            </button>
                        </template>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" x-model="editProduct.sku" placeholder="SKU" class="w-full px-3 py-2 bg-[#FFFFFF] border border-[rgba(15,23,42,0.12)] rounded">
                    <input type="text" x-model="editProduct.barcode" placeholder="Barcode" class="w-full px-3 py-2 bg-[#FFFFFF] border border-[rgba(15,23,42,0.12)] rounded">
                </div>
                <div class="grid gap-2" :class="(user && user.role === 'owner' && !editProduct.uses_recipe) ? 'grid-cols-2' : 'grid-cols-1'">
                    <div x-show="user && user.role === 'owner' && !editProduct.uses_recipe">
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1" x-text="editProduct.item_type === 'service' ? 'Biaya Jasa / Modal (Rp, Opsional)' : 'Harga Beli (Rp)'"></label>
                        <input type="text" inputmode="numeric" :value="moneyInput(editProduct.buy_price)" @input="onMoney($event, (v) => editProduct.buy_price = v)" placeholder="0" class="w-full px-3 py-2 bg-[#FFFFFF] border border-[rgba(15,23,42,0.12)] rounded font-bold font-tabular focus:outline-none focus:border-[#0D7A5F]">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Harga Jual (Rp)</label>
                        <input type="text" inputmode="numeric" :value="moneyInput(editProduct.sell_price)" @input="onMoney($event, (v) => editProduct.sell_price = v)" required placeholder="0" class="w-full px-3 py-2 bg-[#FFFFFF] border border-[rgba(15,23,42,0.12)] rounded font-bold font-tabular focus:outline-none focus:border-[#0D7A5F]">
                    </div>
                </div>
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="showEditProductModal = false" class="flex-1 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-md font-semibold transition">Batal</button>
                    <button type="submit" class="flex-1 py-2.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md font-bold transition">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create / Edit Bahan Baku Modal -->
    <div x-show="showIngredientModal" @click.self="showIngredientModal = false" class="fixed inset-0 bg-[#0D2620]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-cloak>
        <div class="tandha-modal-card bg-[#F7FAF9] rounded-xl max-w-md w-full p-6 border max-h-[90vh] overflow-y-auto custom-scrollbar">
            <h3 class="text-sm font-bold text-[#0D2620] mb-1" x-text="ingredientForm.id ? 'Edit Bahan Baku' : 'Tambah Bahan Baku Baru'"></h3>
            <p class="text-[11px] text-slate-500 mb-3">Satuan bahan dapat memakai angka desimal (contoh: 18.5 gram, 120 ml, 1.5 liter).</p>
            <form @submit.prevent="submitIngredientForm()" class="space-y-3 text-xs">
                <div>
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Nama Bahan Baku *</label>
                    <input type="text" x-model="ingredientForm.name" required placeholder="Contoh: Biji Kopi Arabika / Susu UHT" class="w-full px-3 py-2 bg-white border border-slate-200 rounded">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Satuan Pakai *</label>
                        <input type="text" x-model="ingredientForm.unit_name" required placeholder="gram / ml / pcs" class="w-full px-3 py-2 bg-white border border-slate-200 rounded">
                        <div class="flex flex-wrap gap-1 mt-1">
                            <template x-for="u in ['gram', 'ml', 'pcs', 'butir', 'kg', 'liter']" :key="'qu-' + u">
                                <button type="button" @click="ingredientForm.unit_name = u" class="px-1.5 py-0.5 rounded bg-slate-100 hover:bg-emerald-50 hover:text-[#0D7A5F] text-[10px] font-semibold" x-text="u"></button>
                            </template>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">SKU Bahan (Opsional)</label>
                        <input type="text" x-model="ingredientForm.sku" placeholder="ING-001" class="w-full px-3 py-2 bg-white border border-slate-200 rounded">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div x-show="user && user.role === 'owner'">
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1" x-text="'Harga per ' + (ingredientForm.unit_name || 'satuan') + ' (Rp) *'"></label>
                        <input type="text" inputmode="decimal" :value="moneyInput(ingredientForm.cost_per_unit, 4)" @input="onMoneyDecimal($event, (v) => ingredientForm.cost_per_unit = v)" placeholder="0 (cth: 15.000)" class="w-full px-3 py-2 bg-white border border-slate-200 rounded font-bold font-tabular focus:outline-none focus:border-[#0D7A5F]">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Batas Peringatan Stok</label>
                        <input type="number" step="0.001" min="0" x-model.number="ingredientForm.min_stock_alert" class="w-full px-3 py-2 bg-white border border-slate-200 rounded font-tabular">
                    </div>
                </div>
                <div x-show="!ingredientForm.id">
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1" x-text="'Stok Awal Outlet (' + (ingredientForm.unit_name || 'unit') + ')'"></label>
                    <input type="number" step="0.001" min="0" x-model.number="ingredientForm.initial_stock" placeholder="0" class="w-full px-3 py-2 bg-white border border-slate-200 rounded font-tabular">
                </div>
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="showIngredientModal = false" class="flex-1 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-md font-semibold transition">Batal</button>
                    <button type="submit" :disabled="isSaving" class="flex-1 py-2.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md font-bold disabled:opacity-60 transition">Simpan Bahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Decimal Stock Adjustment / Waste Modal (Ingredients) -->
    <div x-show="showIngAdjModal" @click.self="showIngAdjModal = false" class="fixed inset-0 bg-[#0D2620]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-cloak>
        <div class="tandha-modal-card bg-[#F7FAF9] rounded-xl max-w-md w-full p-6 border">
            <h3 class="text-sm font-bold text-[#0D2620] mb-3">Penyesuaian / Waste Stok Bahan Baku</h3>
            <form @submit.prevent="submitIngAdj()" class="space-y-3 text-xs">
                <div class="relative" @click.outside="if (openDropdown === 'ingAdjOutlet') openDropdown = null">
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Outlet Cabang *</label>
                    <button type="button" @click="toggleDropdown('ingAdjOutlet')" class="w-full px-3 py-2 bg-white border border-slate-200 rounded flex items-center justify-between text-left font-semibold text-[#0D2620]">
                        <span class="truncate" x-text="(outlets.find((o) => String(o.id) === String(ingAdjForm.outlet_id)) || {}).name || 'Pilih Outlet'"></span>
                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div x-show="openDropdown === 'ingAdjOutlet'" x-transition class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-md shadow-xl z-50 max-h-44 overflow-y-auto py-1">
                        <template x-for="o in outlets" :key="'iao-' + o.id">
                            <button type="button" @click="ingAdjForm.outlet_id = o.id; openDropdown = null" class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50" :class="String(ingAdjForm.outlet_id) === String(o.id) ? 'font-bold text-[#0D7A5F] bg-emerald-50/60' : 'text-slate-700'">
                                <span x-text="o.name"></span><span x-show="String(ingAdjForm.outlet_id) === String(o.id)">✓</span>
                            </button>
                        </template>
                    </div>
                </div>
                <div class="relative" @click.outside="if (openDropdown === 'ingAdjItem') openDropdown = null">
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Bahan Baku *</label>
                    <button type="button" @click="toggleDropdown('ingAdjItem')" class="w-full px-3 py-2 bg-white border border-slate-200 rounded flex items-center justify-between text-left font-semibold text-[#0D2620]">
                        <span class="truncate" x-text="(() => { const f = ingredientList.find((i) => String(i.id) === String(ingAdjForm.ingredient_id)); return f ? (f.name + ' (' + formatDecimalQty(f.current_stock) + ' ' + f.unit_name + ')') : 'Pilih Bahan Baku'; })()"></span>
                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div x-show="openDropdown === 'ingAdjItem'" x-transition class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-md shadow-xl z-50 max-h-48 overflow-y-auto py-1">
                        <template x-for="ing in ingredientList" :key="'iai-' + ing.id">
                            <button type="button" @click="ingAdjForm.ingredient_id = ing.id; openDropdown = null" class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50" :class="String(ingAdjForm.ingredient_id) === String(ing.id) ? 'font-bold text-[#0D7A5F] bg-emerald-50/60' : 'text-slate-700'">
                                <span class="truncate" x-text="ing.name + ' (' + formatDecimalQty(ing.current_stock) + ' ' + ing.unit_name + ')'"></span>
                                <span x-show="String(ingAdjForm.ingredient_id) === String(ing.id)">✓</span>
                            </button>
                        </template>
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Jenis Mutasi</label>
                    <div class="grid grid-cols-3 gap-1.5">
                        <button type="button" @click="ingAdjForm.type = 'adjustment_add'" class="inline-flex items-center justify-center gap-1 h-9 rounded border font-bold leading-none transition" :class="ingAdjForm.type === 'adjustment_add' ? 'bg-[#0D7A5F] border-[#0D7A5F] text-white' : 'bg-white border-slate-200 text-[#0D2620]'"><svg class="w-3 h-3 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span class="leading-none">Belanja</span></button>
                        <button type="button" @click="ingAdjForm.type = 'adjustment_sub'" class="inline-flex items-center justify-center gap-1 h-9 rounded border font-bold leading-none transition" :class="ingAdjForm.type === 'adjustment_sub' ? 'bg-rose-600 border-rose-600 text-white' : 'bg-white border-slate-200 text-[#0D2620]'"><svg class="w-3 h-3 shrink-0 block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/></svg><span class="leading-none">Opname</span></button>
                        <button type="button" @click="ingAdjForm.type = 'waste'" class="inline-flex items-center justify-center gap-1 h-9 rounded border font-bold leading-none transition" :class="ingAdjForm.type === 'waste' ? 'bg-amber-600 border-amber-600 text-white' : 'bg-white border-slate-200 text-[#0D2620]'"><span class="leading-none">Waste / Basi</span></button>
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Jumlah (mendukung desimal)</label>
                    <input type="number" step="0.001" min="0.001" x-model.number="ingAdjForm.quantity" required class="w-full px-3 py-2 bg-white border border-slate-200 rounded font-bold font-tabular">
                </div>
                <input type="text" x-model="ingAdjForm.reason" required placeholder="Alasan mutasi / pembelian supplier (wajib, min 3 huruf)" class="w-full px-3 py-2 bg-white border border-slate-200 rounded">
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="showIngAdjModal = false" class="flex-1 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-md font-semibold transition">Batal</button>
                    <button type="submit" :disabled="isSaving" class="flex-1 py-2.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md font-bold disabled:opacity-60 transition">Simpan Mutasi</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Product Recipe (Bedah Bahan Baku / BoM Builder) Modal -->
    <div x-show="showRecipeModal" @click.self="showRecipeModal = false" class="fixed inset-0 bg-[#0D2620]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-cloak>
        <div class="tandha-modal-card bg-[#F7FAF9] rounded-xl max-w-2xl w-full border overflow-hidden flex flex-col max-h-[90vh]">
            <div class="bg-[#0F1F1B] text-white px-5 py-4 flex items-center justify-between shrink-0">
                <div>
                    <div class="text-[10px] font-semibold uppercase tracking-wider text-emerald-400">Bedah Bahan Baku &amp; Kalkulasi HPP</div>
                    <h3 class="text-sm font-bold" x-text="'Resep: ' + (recipeForm.product_name || 'Produk')"></h3>
                </div>
                <button type="button" @click="showRecipeModal = false" class="w-7 h-7 inline-flex items-center justify-center rounded-md text-xs text-slate-300 hover:text-white leading-none transition">✕</button>
            </div>
            <form @submit.prevent="saveProductRecipe()" class="flex-1 overflow-y-auto custom-scrollbar p-5 space-y-4 text-xs">
                <label class="flex items-center justify-between gap-3 p-3.5 bg-white rounded-lg border border-slate-200 cursor-pointer">
                    <div>
                        <div class="font-bold text-slate-900">Aktifkan Pemotongan Bahan Otomatis (Resep BoM)</div>
                        <div class="text-[11px] text-slate-500">Setiap terjual 1 porsi di kasir, bahan di bawah otomatis berkurang sesuai takaran.</div>
                    </div>
                    <input type="checkbox" x-model="recipeForm.uses_recipe" class="w-4 h-4 accent-[#0D7A5F]">
                </label>

                <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
                    <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                        <span class="font-bold text-slate-900">Komposisi Bahan per 1 Porsi Jual</span>
                        <button type="button" @click="addRecipeRow()" class="inline-flex items-center justify-center gap-1 px-2.5 py-1 bg-[#0D7A5F] text-white rounded font-bold text-[11px] hover:bg-[#095C47] transition"><svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span>Tambah Bahan</span></button>
                    </div>
                    <div class="divide-y divide-slate-100 p-3 space-y-2.5">
                        <template x-for="(row, idx) in recipeForm.items" :key="'rec-' + idx">
                            <div class="pt-2.5 first:pt-0 flex flex-wrap sm:flex-nowrap items-center gap-2">
                                <div class="flex-1 min-w-[160px] relative" @click.outside="if (openDropdown === 'recIng_' + idx) openDropdown = null">
                                    <button type="button" @click="toggleDropdown('recIng_' + idx)"
                                        class="w-full px-2.5 py-2 bg-white border border-slate-200 hover:border-[#0D7A5F] rounded-md text-xs font-medium text-slate-800 flex items-center justify-between gap-2 text-left transition">
                                        <span class="truncate" x-text="(() => { const f = ingredientList.find((i) => String(i.id) === String(row.ingredient_id)); return f ? (f.name + ' (' + f.unit_name + ', stok ' + formatDecimalQty(f.current_stock) + ')') : '-- Pilih Bahan Baku --'; })()"></span>
                                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                    </button>
                                    <div x-show="openDropdown === 'recIng_' + idx" x-transition
                                        class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-md shadow-xl z-50 max-h-44 overflow-y-auto custom-scrollbar py-1">
                                        <template x-for="ing in ingredientList" :key="'opt-' + idx + '-' + ing.id">
                                            <button type="button" @click="row.ingredient_id = String(ing.id); openDropdown = null"
                                                class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                                :class="String(row.ingredient_id) === String(ing.id) ? 'bg-[#E6F4EF]/70 font-semibold text-[#0D7A5F]' : 'text-slate-700'">
                                                <span class="truncate" x-text="ing.name + ' (' + ing.unit_name + ', stok ' + formatDecimalQty(ing.current_stock) + ')'"></span>
                                                <span x-show="String(row.ingredient_id) === String(ing.id)">✓</span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <input type="number" step="0.001" min="0.001" x-model.number="row.quantity_required" placeholder="Takaran" class="w-24 px-2.5 py-2 bg-white border border-slate-200 rounded-md text-xs font-bold font-tabular text-right">
                                    <span class="text-[11px] font-semibold text-slate-500 w-12 truncate" x-text="(() => { const f = ingredientList.find((i) => String(i.id) === String(row.ingredient_id)); return f ? f.unit_name : 'unit'; })()"></span>
                                </div>
                                <div x-show="user && user.role === 'owner'" class="w-24 text-right font-tabular text-[11px] text-slate-600"
                                    x-text="(() => { const f = ingredientList.find((i) => String(i.id) === String(row.ingredient_id)); return f ? formatRupiah(Number(f.cost_per_unit || 0) * Number(row.quantity_required || 0)) : 'Rp 0'; })()"></div>
                                <button type="button" @click="removeRecipeRow(idx)" class="w-7 h-7 inline-flex items-center justify-center text-rose-600 hover:bg-rose-50 rounded-md text-xs font-bold leading-none shrink-0" title="Hapus baris">✕</button>
                            </div>
                        </template>
                        <div x-show="recipeForm.items.length === 0" class="py-6 text-center text-[11px] text-slate-400">
                            Belum ada baris bahan baku. Klik "+ Tambah Bahan" untuk menyusun resep porsi produk ini.
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 bg-white p-3.5 rounded-lg border border-slate-200">
                    <div>
                        <span class="text-[10px] font-bold uppercase text-slate-400">Estimasi Porsi Outlet</span>
                        <div class="text-sm font-bold text-[#0D7A5F] font-tabular mt-0.5" x-text="recipeLiveMinPortions + ' porsi siap jual'"></div>
                    </div>
                    <div x-show="user && user.role === 'owner'">
                        <span class="text-[10px] font-bold uppercase text-slate-400">Estimasi HPP Bahan</span>
                        <div class="text-sm font-bold text-[#0D2620] font-tabular mt-0.5" x-text="formatRupiah(recipeLiveTotalHpp)"></div>
                    </div>
                    <div x-show="user && user.role === 'owner'">
                        <span class="text-[10px] font-bold uppercase text-slate-400">Estimasi Margin Kotor</span>
                        <div class="text-sm font-bold text-emerald-700 font-tabular mt-0.5" x-text="formatRupiah(Math.max(0, Number(recipeForm.sell_price || 0) - Number(recipeLiveTotalHpp || 0)))"></div>
                    </div>
                </div>

                <label x-show="user && user.role === 'owner' && recipeForm.uses_recipe" class="flex items-center gap-2 px-1 text-[11px] text-slate-700 cursor-pointer">
                    <input type="checkbox" x-model="recipeForm.sync_buy_price" class="accent-[#0D7A5F]">
                    <span>Otomatis sinkronkan <b>Harga Beli / Modal (HPP)</b> produk ini dengan total biaya bahan di atas</span>
                </label>

                <div class="flex gap-2 pt-2">
                    <button type="button" @click="showRecipeModal = false" class="flex-1 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-md font-semibold transition">Batal</button>
                    <button type="submit" :disabled="isSaving" class="flex-1 py-2.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md font-bold disabled:opacity-60 transition">Simpan Resep &amp; HPP</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Transfer Stok Antar-Cabang Modal (Business+) -->
    <div x-show="showTransferModal" @click.self="showTransferModal = false" class="fixed inset-0 bg-[#0D2620]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-cloak>
        <div class="tandha-modal-card bg-[#F7FAF9] rounded-xl max-w-md w-full border overflow-hidden flex flex-col max-h-[90vh]">
            <div class="bg-[#0F1F1B] text-white px-5 py-4 flex items-center justify-between shrink-0">
                <div>
                    <div class="text-[10px] font-semibold uppercase tracking-wider text-emerald-400">Mutasi Multi-Outlet</div>
                    <h3 class="text-sm font-bold">Transfer Stok Antar-Cabang</h3>
                </div>
                <button type="button" @click="showTransferModal = false" class="w-7 h-7 inline-flex items-center justify-center rounded-md text-xs text-slate-300 hover:text-white leading-none transition">✕</button>
            </div>
            <form @submit.prevent="submitTransferStock()" class="flex-1 overflow-y-auto custom-scrollbar p-5 space-y-3 text-xs">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div class="relative" @click.outside="if (openDropdown === 'tfFrom') openDropdown = null">
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Dari Cabang Asal *</label>
                        <button type="button" @click="toggleDropdown('tfFrom')"
                            class="w-full px-3 py-2 bg-white border border-slate-200 hover:border-[#0D7A5F] rounded-md text-left text-xs font-semibold text-[#0D2620] flex items-center justify-between gap-2 transition">
                            <span class="truncate" x-text="selectedTransferFromLabel"></span>
                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div x-show="openDropdown === 'tfFrom'" x-transition class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-md shadow-xl z-50 max-h-44 overflow-y-auto custom-scrollbar py-1">
                            <template x-for="o in outlets" :key="'tf-' + o.id">
                                <button type="button" @click="transferForm.from_outlet_id = o.id; openDropdown = null"
                                    class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                    :class="String(transferForm.from_outlet_id) === String(o.id) ? 'bg-[#E6F4EF]/70 font-bold text-[#0D7A5F]' : 'text-[#0D2620]'">
                                    <span class="truncate" x-text="o.name"></span>
                                    <span x-show="String(transferForm.from_outlet_id) === String(o.id)">✓</span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <div class="relative" @click.outside="if (openDropdown === 'tfTo') openDropdown = null">
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Ke Cabang Tujuan *</label>
                        <button type="button" @click="toggleDropdown('tfTo')"
                            class="w-full px-3 py-2 bg-white border border-slate-200 hover:border-[#0D7A5F] rounded-md text-left text-xs font-semibold text-[#0D2620] flex items-center justify-between gap-2 transition">
                            <span class="truncate" x-text="selectedTransferToLabel"></span>
                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div x-show="openDropdown === 'tfTo'" x-transition class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-md shadow-xl z-50 max-h-44 overflow-y-auto custom-scrollbar py-1">
                            <template x-for="o in outlets" :key="'tt-' + o.id">
                                <button type="button" @click="transferForm.to_outlet_id = o.id; openDropdown = null"
                                    class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                    :class="String(transferForm.to_outlet_id) === String(o.id) ? 'bg-[#E6F4EF]/70 font-bold text-[#0D7A5F]' : 'text-[#0D2620]'">
                                    <span class="truncate" x-text="o.name"></span>
                                    <span x-show="String(transferForm.to_outlet_id) === String(o.id)">✓</span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
                <div class="relative" @click.outside="if (openDropdown === 'tfProd') openDropdown = null">
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Produk Fisik *</label>
                    <button type="button" @click="toggleDropdown('tfProd')"
                        class="w-full px-3 py-2 bg-white border border-slate-200 hover:border-[#0D7A5F] rounded-md text-left text-xs font-semibold text-[#0D2620] flex items-center justify-between gap-2 transition">
                        <span class="truncate" x-text="selectedTransferProductLabel"></span>
                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div x-show="openDropdown === 'tfProd'" x-transition class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-md shadow-xl z-50 max-h-48 overflow-y-auto custom-scrollbar py-1">
                        <template x-for="p in stockableProductsList" :key="'tp-' + p.id">
                            <button type="button" @click="transferForm.product_id = p.id; openDropdown = null"
                                class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                :class="String(transferForm.product_id) === String(p.id) ? 'bg-[#E6F4EF]/70 font-bold text-[#0D7A5F]' : 'text-[#0D2620]'">
                                <span class="truncate" x-text="p.name"></span>
                                <span x-show="String(transferForm.product_id) === String(p.id)">✓</span>
                            </button>
                        </template>
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Jumlah Dipindah *</label>
                    <input type="number" min="1" x-model.number="transferForm.quantity" required class="w-full px-3 py-2 bg-white border border-slate-200 rounded-md font-bold font-tabular focus:outline-none focus:border-[#0D7A5F]">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Catatan Transfer (Opsional)</label>
                    <input type="text" x-model="transferForm.reason" placeholder="Contoh: Tambahan stok akhir pekan" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-md focus:outline-none focus:border-[#0D7A5F]">
                </div>
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="showTransferModal = false" class="flex-1 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-md font-semibold transition">Batal</button>
                    <button type="submit" :disabled="isSaving" class="flex-1 py-2.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md font-bold disabled:opacity-60 transition">Proses Transfer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Wholesale Tiers Modal (Business+) -->
    <div x-show="showWholesaleModal" @click.self="showWholesaleModal = false" class="fixed inset-0 bg-[#0D2620]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-cloak>
        <div class="tandha-modal-card bg-[#F7FAF9] rounded-xl max-w-md w-full border overflow-hidden flex flex-col max-h-[90vh]">
            <div class="bg-[#0F1F1B] text-white px-5 py-4 flex items-center justify-between shrink-0">
                <div class="min-w-0 pr-2">
                    <div class="text-[10px] font-semibold uppercase tracking-wider text-emerald-400">Aturan Harga Grosir</div>
                    <h3 class="text-sm font-bold truncate" x-text="wholesaleForm.product_name || 'Harga Grosir Produk'"></h3>
                </div>
                <button type="button" @click="showWholesaleModal = false" class="w-7 h-7 inline-flex items-center justify-center rounded-md text-xs text-slate-300 hover:text-white leading-none transition">✕</button>
            </div>
            <form @submit.prevent="saveWholesaleTiers()" class="flex-1 overflow-y-auto custom-scrollbar p-5 space-y-3 text-xs">
                <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 flex items-center justify-between">
                    <span class="text-[11px] text-slate-500 font-semibold">Harga Eceran Standar</span>
                    <b class="text-sm text-[#0D2620] font-tabular" x-text="formatRupiah(wholesaleForm.sell_price)"></b>
                </div>
                <div class="space-y-2">
                    <template x-for="(row, idx) in wholesaleForm.tiers" :key="'wt-' + idx">
                        <div class="flex items-end gap-2 bg-white p-3 rounded-lg border border-slate-200">
                            <div class="flex-1">
                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Min. Qty</label>
                                <input type="number" min="2" x-model.number="row.min_qty" required class="w-full px-2.5 py-1.5 border border-slate-200 rounded-md font-bold font-tabular focus:outline-none focus:border-[#0D7A5F]">
                            </div>
                            <div class="flex-1">
                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Harga Satuan (Rp)</label>
                                <input type="text" inputmode="numeric" :value="moneyInput(row.unit_price)" @input="onMoney($event, (v) => row.unit_price = v)" required placeholder="0" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-md font-bold font-tabular focus:outline-none focus:border-[#0D7A5F]">
                            </div>
                            <button type="button" @click="wholesaleForm.tiers.splice(idx, 1)" class="w-8 h-8 inline-flex items-center justify-center text-rose-600 hover:bg-rose-50 rounded-md font-bold leading-none shrink-0 transition" title="Hapus tingkat">✕</button>
                        </div>
                    </template>
                    <div x-show="wholesaleForm.tiers.length === 0" class="py-5 px-4 bg-white rounded-lg border border-slate-200 text-center text-[11px] text-slate-500">
                        Belum ada tingkatan harga grosir. Tambahkan di bawah agar kasir otomatis memberi harga grosir sesuai jumlah pembelian.
                    </div>
                </div>
                <button type="button" @click="wholesaleForm.tiers.push({ min_qty: 5, unit_price: Math.max(0, Number(wholesaleForm.sell_price || 0) - 2000) })" class="w-full py-2 border border-dashed border-[#0D7A5F] text-[#0D7A5F] rounded-md font-bold hover:bg-[#E6F4EF]/60 inline-flex items-center justify-center gap-1.5 transition"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span>Tambah Tingkatan Qty</span></button>
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="showWholesaleModal = false" class="flex-1 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-md font-semibold transition">Batal</button>
                    <button type="submit" :disabled="isSaving" class="flex-1 py-2.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md font-bold disabled:opacity-60 transition">Simpan Grosir</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Bulk Import CSV Modal (Pro) -->
    <div x-show="showBulkImportModal" @click.self="showBulkImportModal = false" class="fixed inset-0 bg-[#0D2620]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-cloak>
        <div class="tandha-modal-card bg-[#F7FAF9] rounded-xl max-w-lg w-full border overflow-hidden flex flex-col max-h-[90vh]">
            <div class="bg-[#0F1F1B] text-white px-5 py-4 flex items-center justify-between shrink-0">
                <div>
                    <div class="text-[10px] font-semibold uppercase tracking-wider text-emerald-400">Fitur Pro Enterprise</div>
                    <h3 class="text-sm font-bold">Import Katalog Produk Massal (CSV)</h3>
                </div>
                <button type="button" @click="showBulkImportModal = false" class="w-7 h-7 inline-flex items-center justify-center rounded-md text-xs text-slate-300 hover:text-white leading-none transition">✕</button>
            </div>
            <form @submit.prevent="submitBulkImportCsv()" class="p-5 space-y-3.5 text-xs">
                <div class="p-3 bg-white rounded-lg border border-slate-200 text-[11px] text-slate-600 space-y-1">
                    <div class="font-bold text-slate-800">Format Header Kolom CSV:</div>
                    <code class="block px-2 py-1 bg-slate-50 rounded border border-slate-200 text-[10px] text-[#0D7A5F] overflow-x-auto">name,sell_price,buy_price,initial_stock,category_name,sku,barcode,item_type</code>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Pilih File CSV *</label>
                    <input id="bulk-import-csv-file" type="file" accept=".csv,text/csv" @change="bulkImportFile = $event.target.files[0] || null" class="sr-only">
                    <label for="bulk-import-csv-file"
                        class="flex items-center justify-between gap-3 p-3 bg-white border border-dashed border-[#0D7A5F]/45 hover:border-[#0D7A5F] hover:bg-[#E6F4EF]/30 rounded-lg cursor-pointer transition group">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-9 h-9 rounded-lg bg-[#E6F4EF] text-[#0D7A5F] group-hover:bg-[#0D7A5F] group-hover:text-white flex items-center justify-center shrink-0 transition">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/></svg>
                            </span>
                            <div class="min-w-0 leading-tight">
                                <div class="text-xs font-bold text-[#0D2620] truncate" x-text="bulkImportFile ? bulkImportFile.name : 'Pilih File Katalog (.CSV)'"></div>
                                <div class="text-[10px] text-slate-400 mt-0.5">Format CSV dipisahkan koma (UTF-8)</div>
                            </div>
                        </div>
                        <span class="px-3 py-1.5 rounded-md bg-[#0D2620] text-white group-hover:bg-[#0D7A5F] text-[11px] font-bold shrink-0 transition" x-text="bulkImportFile ? 'Ganti CSV' : 'Pilih File'"></span>
                    </label>
                </div>
                <div class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-500">Item baru otomatis memakai foto default hingga diperbarui.</span>
                    <button type="button" @click="downloadCsvImportTemplate()" class="text-[#0D7A5F] font-bold hover:underline shrink-0">↓ Unduh Template CSV</button>
                </div>
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="showBulkImportModal = false" class="flex-1 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-md font-semibold transition">Batal</button>
                    <button type="submit" :disabled="isSaving" class="flex-1 py-2.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md font-bold disabled:opacity-60 transition">Mulai Import</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Expense / Cash In-Out Modal (Starter+) -->
    <div x-show="showExpenseModal" @click.self="showExpenseModal = false" class="fixed inset-0 bg-[#0D2620]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-cloak>
        <div class="tandha-modal-card bg-[#F7FAF9] rounded-xl max-w-lg w-full border overflow-hidden flex flex-col max-h-[90vh]">
            <div class="bg-[#0F1F1B] text-white px-5 py-4 flex items-center justify-between shrink-0">
                <div>
                    <div class="text-[10px] font-semibold uppercase tracking-wider text-emerald-400">Kas &amp; Biaya Operasional</div>
                    <h3 class="text-sm font-bold" x-text="expenseForm.id ? 'Edit Catatan Pengeluaran / Kas' : 'Catat Pengeluaran, Gaji &amp; Kas Laci'"></h3>
                </div>
                <button type="button" @click="showExpenseModal = false" class="w-7 h-7 inline-flex items-center justify-center rounded-md text-xs text-slate-300 hover:text-white leading-none transition">✕</button>
            </div>
            <form @submit.prevent="submitExpenseForm()" class="flex-1 overflow-y-auto custom-scrollbar p-5 space-y-3 text-xs">
                <div>
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Jenis Pencatatan *</label>
                    <div class="grid grid-cols-3 gap-1.5">
                        <button type="button" @click="expenseForm.type = 'expense'" class="py-2 rounded-md border font-bold transition" :class="expenseForm.type === 'expense' ? 'bg-rose-600 border-rose-600 text-white' : 'bg-white border-slate-200 text-slate-700'">Biaya Usaha</button>
                        <button type="button" @click="expenseForm.type = 'cash_out'" class="py-2 rounded-md border font-bold transition" :class="expenseForm.type === 'cash_out' ? 'bg-amber-600 border-amber-600 text-white' : 'bg-white border-slate-200 text-slate-700'">Kas Keluar</button>
                        <button type="button" @click="expenseForm.type = 'cash_in'" class="py-2 rounded-md border font-bold transition" :class="expenseForm.type === 'cash_in' ? 'bg-[#0D7A5F] border-[#0D7A5F] text-white' : 'bg-white border-slate-200 text-slate-700'">Kas Masuk</button>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div class="relative" @click.outside="if (openDropdown === 'expOutlet') openDropdown = null">
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Outlet *</label>
                        <button type="button" @click="toggleDropdown('expOutlet')"
                            class="w-full px-3 py-2 bg-white border border-slate-200 hover:border-[#0D7A5F] rounded-md text-left text-xs font-semibold text-[#0D2620] flex items-center justify-between gap-2 transition">
                            <span class="truncate" x-text="selectedExpenseOutletLabel"></span>
                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div x-show="openDropdown === 'expOutlet'" x-transition class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-md shadow-xl z-50 max-h-44 overflow-y-auto custom-scrollbar py-1">
                            <template x-for="o in outlets" :key="'exo-' + o.id">
                                <button type="button" @click="expenseForm.outlet_id = o.id; openDropdown = null"
                                    class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                    :class="String(expenseForm.outlet_id) === String(o.id) ? 'bg-[#E6F4EF]/70 font-bold text-[#0D7A5F]' : 'text-[#0D2620]'">
                                    <span class="truncate" x-text="o.name"></span>
                                    <span x-show="String(expenseForm.outlet_id) === String(o.id)">✓</span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Tanggal *</label>
                        <input type="date" x-model="expenseForm.expense_date" required class="w-full px-3 py-2 bg-white border border-slate-200 rounded-md focus:outline-none focus:border-[#0D7A5F]">
                    </div>
                </div>
                <div x-show="expenseForm.type === 'expense'" x-cloak>
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1.5">Pilih Cepat Pos Biaya (Opsional)</label>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="preset in expensePresetOptions" :key="'exppr-' + preset.category">
                            <button type="button" @click="applyExpensePreset(preset.category, preset.cost_group)"
                                class="px-2.5 py-1 rounded-md border text-[11px] font-semibold transition"
                                :class="expenseForm.category === preset.category ? 'bg-[#0D7A5F] border-[#0D7A5F] text-white' : 'bg-white border-slate-200 text-slate-700 hover:border-[#0D7A5F]'"
                                x-text="preset.category"></button>
                        </template>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Kategori Biaya *</label>
                        <input type="text" x-model="expenseForm.category" @input="expenseForm.cost_group = inferExpenseGroup(expenseForm.category)" required placeholder="Listrik / Sewa / Gaji Karyawan" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-md focus:outline-none focus:border-[#0D7A5F]">
                    </div>
                    <div x-show="expenseForm.type === 'expense'" class="relative" @click.outside="if (openDropdown === 'expCostGroup') openDropdown = null" x-cloak>
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Kelompok Laba Rugi *</label>
                        <button type="button" @click="toggleDropdown('expCostGroup')"
                            class="w-full px-3 py-2 bg-white border border-slate-200 hover:border-[#0D7A5F] rounded-md text-left text-xs font-semibold text-[#0D2620] flex items-center justify-between gap-2 transition">
                            <span class="truncate" x-text="selectedExpenseGroupLabel"></span>
                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div x-show="openDropdown === 'expCostGroup'" x-transition class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-md shadow-xl z-50 max-h-48 overflow-y-auto custom-scrollbar py-1">
                            <template x-for="opt in expenseGroupFilterOptions.filter((x) => x.value !== 'all')" :key="'exmg-' + opt.value">
                                <button type="button" @click="expenseForm.cost_group = opt.value; openDropdown = null"
                                    class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                    :class="expenseForm.cost_group === opt.value ? 'bg-[#E6F4EF]/70 font-bold text-[#0D7A5F]' : 'text-[#0D2620]'">
                                    <span class="truncate" x-text="opt.label"></span>
                                    <span x-show="expenseForm.cost_group === opt.value">✓</span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Nominal (Rp) *</label>
                        <input type="text" inputmode="numeric" :value="moneyInput(expenseForm.amount)" @input="onMoney($event, (v) => expenseForm.amount = v)" required placeholder="0" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-md font-bold font-tabular focus:outline-none focus:border-[#0D7A5F]">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">No. Bukti / Referensi</label>
                        <input type="text" x-model="expenseForm.reference_no" placeholder="Opsional (cth: PLN-12)" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-md focus:outline-none focus:border-[#0D7A5F]">
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Sumber Dana Pembayaran</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5">
                        <template x-for="ps in expensePaymentSourceOptions" :key="'exps-' + ps.value">
                            <button type="button" @click="expenseForm.payment_source = ps.value"
                                class="py-1.5 px-2 rounded-md border text-[11px] font-semibold transition truncate"
                                :class="expenseForm.payment_source === ps.value ? 'bg-[#0D2620] border-[#0D2620] text-white' : 'bg-white border-slate-200 text-slate-700 hover:border-slate-300'"
                                x-text="ps.label"></button>
                        </template>
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Keterangan / Detail *</label>
                    <input type="text" x-model="expenseForm.description" required placeholder="Cth: Tagihan listrik bulan ini / Gaji 2 kasir" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-md focus:outline-none focus:border-[#0D7A5F]">
                </div>
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="showExpenseModal = false" class="flex-1 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-md font-semibold transition">Batal</button>
                    <button type="submit" :disabled="isSaving" class="flex-1 py-2.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md font-bold disabled:opacity-60 transition" x-text="expenseForm.id ? 'Perbarui Catatan' : 'Simpan Catatan'"></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Supplier & Purchase Order Modals (Business+) -->
    <div x-show="showSupplierModal" @click.self="showSupplierModal = false" class="fixed inset-0 bg-[#0D2620]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-cloak>
        <div class="tandha-modal-card bg-[#F7FAF9] rounded-xl max-w-md w-full border overflow-hidden flex flex-col max-h-[90vh]">
            <div class="bg-[#0F1F1B] text-white px-5 py-4 flex items-center justify-between shrink-0">
                <div>
                    <div class="text-[10px] font-semibold uppercase tracking-wider text-emerald-400">Direktori Pemasok</div>
                    <h3 class="text-sm font-bold">Tambah Supplier Pemasok</h3>
                </div>
                <button type="button" @click="showSupplierModal = false" class="w-7 h-7 inline-flex items-center justify-center rounded-md text-xs text-slate-300 hover:text-white leading-none transition">✕</button>
            </div>
            <form @submit.prevent="submitSupplierForm()" class="p-5 space-y-3 text-xs">
                <div>
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Nama Perusahaan / Supplier *</label>
                    <input type="text" x-model="supplierForm.name" required placeholder="Contoh: PT Kopi Nusantara" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-md focus:outline-none focus:border-[#0D7A5F]">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Nama Sales / PIC</label>
                        <input type="text" x-model="supplierForm.contact_name" placeholder="Nama kontak (opsional)" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-md focus:outline-none focus:border-[#0D7A5F]">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">No. Telp / WhatsApp</label>
                        <input type="text" x-model="supplierForm.phone" placeholder="0812..." class="w-full px-3 py-2 bg-white border border-slate-200 rounded-md focus:outline-none focus:border-[#0D7A5F]">
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Alamat Supplier</label>
                    <textarea x-model="supplierForm.address" rows="2" placeholder="Alamat gudang / kantor supplier" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-md focus:outline-none focus:border-[#0D7A5F]"></textarea>
                </div>
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="showSupplierModal = false" class="flex-1 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-md font-semibold transition">Batal</button>
                    <button type="submit" :disabled="isSaving" class="flex-1 py-2.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md font-bold disabled:opacity-60 transition">Simpan Supplier</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="showPurchaseModal" @click.self="showPurchaseModal = false" class="fixed inset-0 bg-[#0D2620]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-cloak>
        <div class="tandha-modal-card bg-[#F7FAF9] rounded-xl max-w-2xl w-full border overflow-hidden flex flex-col max-h-[90vh]">
            <div class="bg-[#0F1F1B] text-white px-5 py-4 flex items-center justify-between shrink-0">
                <div>
                    <div class="text-[10px] font-semibold uppercase tracking-wider text-emerald-400">Kulakan &amp; Penerimaan Barang</div>
                    <h3 class="text-sm font-bold">Buat Pembelian / Purchase Order (PO)</h3>
                </div>
                <button type="button" @click="showPurchaseModal = false" class="w-7 h-7 inline-flex items-center justify-center rounded-md text-xs text-slate-300 hover:text-white leading-none transition">✕</button>
            </div>
            <form @submit.prevent="submitPurchaseForm()" class="flex-1 overflow-y-auto custom-scrollbar p-5 space-y-3.5 text-xs">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="relative" @click.outside="if (openDropdown === 'poSupplier') openDropdown = null">
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Supplier Pemasok *</label>
                        <button type="button" @click="toggleDropdown('poSupplier')"
                            class="w-full px-3 py-2 bg-white border border-slate-200 hover:border-[#0D7A5F] rounded-md text-left text-xs font-semibold text-[#0D2620] flex items-center justify-between gap-2 transition">
                            <span class="truncate" x-text="selectedPurchaseSupplierLabel"></span>
                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div x-show="openDropdown === 'poSupplier'" x-transition class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-md shadow-xl z-50 max-h-44 overflow-y-auto custom-scrollbar py-1">
                            <template x-for="sp in suppliersList" :key="'sp-' + sp.id">
                                <button type="button" @click="purchaseForm.supplier_id = sp.id; openDropdown = null"
                                    class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                    :class="String(purchaseForm.supplier_id) === String(sp.id) ? 'bg-[#E6F4EF]/70 font-bold text-[#0D7A5F]' : 'text-[#0D2620]'">
                                    <span class="truncate" x-text="sp.name"></span>
                                    <span x-show="String(purchaseForm.supplier_id) === String(sp.id)">✓</span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <div class="relative" @click.outside="if (openDropdown === 'poOutlet') openDropdown = null">
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Outlet Penerima *</label>
                        <button type="button" @click="toggleDropdown('poOutlet')"
                            class="w-full px-3 py-2 bg-white border border-slate-200 hover:border-[#0D7A5F] rounded-md text-left text-xs font-semibold text-[#0D2620] flex items-center justify-between gap-2 transition">
                            <span class="truncate" x-text="selectedPurchaseOutletLabel"></span>
                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div x-show="openDropdown === 'poOutlet'" x-transition class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-md shadow-xl z-50 max-h-44 overflow-y-auto custom-scrollbar py-1">
                            <template x-for="o in outlets" :key="'po-' + o.id">
                                <button type="button" @click="purchaseForm.outlet_id = o.id; openDropdown = null"
                                    class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                    :class="String(purchaseForm.outlet_id) === String(o.id) ? 'bg-[#E6F4EF]/70 font-bold text-[#0D7A5F]' : 'text-[#0D2620]'">
                                    <span class="truncate" x-text="o.name"></span>
                                    <span x-show="String(purchaseForm.outlet_id) === String(o.id)">✓</span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Status Penerimaan Stok *</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <button type="button" @click="purchaseForm.status = 'received'"
                            class="p-2.5 rounded-lg border text-left transition"
                            :class="purchaseForm.status === 'received' ? 'bg-[#E6F4EF] border-[#0D7A5F] text-[#0D2620]' : 'bg-white border-slate-200 text-slate-700 hover:border-slate-300'">
                            <div class="font-bold">Langsung Terima Barang</div>
                            <div class="text-[10px] text-slate-500">Stok outlet &amp; HPP modal langsung bertambah</div>
                        </button>
                        <button type="button" @click="purchaseForm.status = 'ordered'"
                            class="p-2.5 rounded-lg border text-left transition"
                            :class="purchaseForm.status === 'ordered' ? 'bg-amber-50 border-amber-400 text-amber-950' : 'bg-white border-slate-200 text-slate-700 hover:border-slate-300'">
                            <div class="font-bold">Simpan Draft PO (Ordered)</div>
                            <div class="text-[10px] text-slate-500">Stok masuk nanti saat klik Terima Stok</div>
                        </button>
                    </div>
                </div>

                <div class="bg-white rounded-lg border border-slate-200 p-3.5 space-y-2.5">
                    <div class="flex items-center justify-between font-bold text-slate-800">
                        <span>Rincian Item Kulakan</span>
                        <button type="button" @click="addPurchaseRow()" class="inline-flex items-center justify-center gap-1 px-2.5 py-1 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-[11px] font-bold transition"><svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg><span>Baris Item</span></button>
                    </div>
                    <template x-for="(it, idx) in purchaseForm.items" :key="'pfr-' + idx">
                        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 pt-2.5 border-t border-slate-100 first:border-t-0 first:pt-0">
                            <div class="inline-flex rounded-md border border-slate-200 bg-slate-50 p-0.5 text-[10px] font-bold shrink-0">
                                <button type="button" @click="it.target_type = 'product'"
                                    class="px-2 py-1 rounded transition"
                                    :class="it.target_type === 'product' ? 'bg-[#0D7A5F] text-white' : 'text-slate-600'">Produk</button>
                                <button x-show="canManageIngredients" type="button" @click="it.target_type = 'ingredient'"
                                    class="px-2 py-1 rounded transition"
                                    :class="it.target_type === 'ingredient' ? 'bg-[#0D7A5F] text-white' : 'text-slate-600'">Bahan</button>
                            </div>
                            <div class="flex-1 min-w-[160px] relative" @click.outside="if (openDropdown === 'poItem_' + idx) openDropdown = null">
                                <button type="button" @click="toggleDropdown('poItem_' + idx)"
                                    class="w-full px-2.5 py-1.5 bg-white border border-slate-200 hover:border-[#0D7A5F] rounded-md text-left text-xs font-medium text-slate-800 flex items-center justify-between gap-2 transition">
                                    <span class="truncate" x-text="(() => { if (it.target_type === 'ingredient') { const f = ingredientList.find((x) => String(x.id) === String(it.ingredient_id)); return f ? (f.name + ' (' + f.unit_name + ')') : '-- Pilih Bahan Baku --'; } const p = stockableProductsList.find((x) => String(x.id) === String(it.product_id)); return p ? p.name : '-- Pilih Produk --'; })()"></span>
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div x-show="openDropdown === 'poItem_' + idx" x-transition
                                    class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-md shadow-xl z-50 max-h-44 overflow-y-auto custom-scrollbar py-1">
                                    <template x-if="it.target_type === 'product'">
                                        <div>
                                            <template x-for="p in stockableProductsList" :key="'pop-' + idx + '-' + p.id">
                                                <button type="button" @click="it.product_id = String(p.id); openDropdown = null"
                                                    class="w-full px-3 py-1.5 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                                    :class="String(it.product_id) === String(p.id) ? 'bg-[#E6F4EF]/70 font-bold text-[#0D7A5F]' : 'text-slate-700'">
                                                    <span class="truncate" x-text="p.name"></span>
                                                    <span x-show="String(it.product_id) === String(p.id)">✓</span>
                                                </button>
                                            </template>
                                        </div>
                                    </template>
                                    <template x-if="it.target_type === 'ingredient'">
                                        <div>
                                            <template x-for="ing in ingredientList" :key="'poi-' + idx + '-' + ing.id">
                                                <button type="button" @click="it.ingredient_id = String(ing.id); openDropdown = null"
                                                    class="w-full px-3 py-1.5 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                                    :class="String(it.ingredient_id) === String(ing.id) ? 'bg-[#E6F4EF]/70 font-bold text-[#0D7A5F]' : 'text-slate-700'">
                                                    <span class="truncate" x-text="ing.name + ' (' + ing.unit_name + ')'"></span>
                                                    <span x-show="String(it.ingredient_id) === String(ing.id)">✓</span>
                                                </button>
                                            </template>
                                        </div>
                                    </template>
                                </div>
                            </div>
                            <input type="number" step="0.001" min="0.001" x-model.number="it.quantity" placeholder="Qty" class="w-20 px-2.5 py-1.5 bg-white border border-slate-200 rounded-md text-right font-bold font-tabular focus:outline-none focus:border-[#0D7A5F]">
                            <input x-show="user && user.role === 'owner'" type="text" inputmode="numeric" :value="moneyInput(it.buy_price)" @input="onMoney($event, (v) => it.buy_price = v)" placeholder="Harga Beli" class="w-28 px-2.5 py-1.5 bg-white border border-slate-200 rounded-md text-right font-bold font-tabular focus:outline-none focus:border-[#0D7A5F]">
                            <button type="button" @click="if (purchaseForm.items.length > 1) purchaseForm.items.splice(idx, 1)" class="w-8 h-8 inline-flex items-center justify-center text-rose-600 hover:bg-rose-50 rounded-md font-bold leading-none shrink-0 transition" title="Hapus baris">✕</button>
                        </div>
                    </template>
                </div>

                <div x-show="user && user.role === 'owner'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 flex items-center justify-between">
                    <span class="text-[11px] font-semibold text-slate-600">Estimasi Total Faktur Kulakan</span>
                    <b class="text-sm font-bold text-[#0D7A5F] font-tabular" x-text="formatRupiah(purchaseLiveTotal)"></b>
                </div>

                <div class="flex gap-2 pt-1">
                    <button type="button" @click="showPurchaseModal = false" class="flex-1 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-md font-semibold transition">Batal</button>
                    <button type="submit" :disabled="isSaving" class="flex-1 py-2.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md font-bold disabled:opacity-60 transition">Simpan PO Kulakan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Terima Pembayaran Kasbon Modal (Pro) -->
    <div x-show="showPayReceivableModal" @click.self="showPayReceivableModal = false" class="fixed inset-0 bg-[#0D2620]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-cloak>
        <div class="tandha-modal-card bg-[#F7FAF9] rounded-xl max-w-sm w-full border overflow-hidden flex flex-col max-h-[90vh]">
            <div class="bg-[#0F1F1B] text-white px-5 py-4 flex items-center justify-between shrink-0">
                <div>
                    <div class="text-[10px] font-semibold uppercase tracking-wider text-emerald-400" x-text="payReceivableForm.invoice_number || 'Pelunasan Piutang'"></div>
                    <h3 class="text-sm font-bold">Terima Pembayaran Kasbon</h3>
                </div>
                <button type="button" @click="showPayReceivableModal = false" class="w-7 h-7 inline-flex items-center justify-center rounded-md text-xs text-slate-300 hover:text-white leading-none transition">✕</button>
            </div>
            <form @submit.prevent="submitPayReceivable()" class="p-5 space-y-3 text-xs">
                <div class="p-3 bg-white rounded-lg border border-slate-200 flex items-center justify-between">
                    <span class="text-[11px] font-semibold text-slate-500">Sisa Piutang Tagihan</span>
                    <b class="text-sm text-rose-700 font-tabular" x-text="formatRupiah(payReceivableForm.max_due)"></b>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1.5">Metode Pembayaran *</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5">
                        <button type="button" @click="payReceivableForm.payment_method = 'cash'" :class="payReceivableForm.payment_method === 'cash' ? 'bg-[#0D2620] text-[#34D399] border-[#0D2620]' : 'bg-white text-slate-700 border-slate-200'" class="py-2 rounded-md border text-[11px] font-bold transition">Tunai</button>
                        <button type="button" @click="payReceivableForm.payment_method = 'qris'" :class="payReceivableForm.payment_method === 'qris' ? 'bg-[#0D2620] text-[#34D399] border-[#0D2620]' : 'bg-white text-slate-700 border-slate-200'" class="py-2 rounded-md border text-[11px] font-bold transition">QRIS</button>
                        <button type="button" @click="payReceivableForm.payment_method = 'transfer'" :class="payReceivableForm.payment_method === 'transfer' ? 'bg-[#0D2620] text-[#34D399] border-[#0D2620]' : 'bg-white text-slate-700 border-slate-200'" class="py-2 rounded-md border text-[11px] font-bold transition">Transfer</button>
                        <button type="button" @click="payReceivableForm.payment_method = 'ewallet'" :class="payReceivableForm.payment_method === 'ewallet' ? 'bg-[#0D2620] text-[#34D399] border-[#0D2620]' : 'bg-white text-slate-700 border-slate-200'" class="py-2 rounded-md border text-[11px] font-bold transition">E-Wallet</button>
                    </div>
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E]">Nominal Diterima (Rp) *</label>
                        <button type="button" @click="payReceivableForm.amount_paid = Number(payReceivableForm.max_due || 0)" class="text-[10px] font-bold text-[#0D7A5F] hover:underline">Lunasi Penuh</button>
                    </div>
                    <input type="text" inputmode="numeric" :value="moneyInput(payReceivableForm.amount_paid)" @input="onMoney($event, (v) => payReceivableForm.amount_paid = v)" required placeholder="0" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-md font-bold font-tabular focus:outline-none focus:border-[#0D7A5F]">
                </div>
                <div x-show="payReceivableForm.payment_method !== 'cash'">
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">No. Referensi / Bukti (Opsional)</label>
                    <input type="text" x-model="payReceivableForm.reference_number" placeholder="Contoh: TF-88219" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-md focus:outline-none focus:border-[#0D7A5F]">
                </div>
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="showPayReceivableModal = false" class="flex-1 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-md font-semibold transition">Batal</button>
                    <button type="submit" :disabled="isSaving" class="flex-1 py-2.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md font-bold disabled:opacity-60 transition">Catat Bayar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create Staff Modal (Owner Only) -->
    <div x-show="showCreateStaffModal" @click.self="showCreateStaffModal = false" class="fixed inset-0 bg-[#0D2620]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-cloak>
        <div class="tandha-modal-card bg-[#F7FAF9] rounded-xl max-w-md w-full p-6 border max-h-[90vh] overflow-y-auto custom-scrollbar">
            <h3 class="text-sm font-bold text-[#0D2620] mb-1">Tambah Akun Staf Baru</h3>
            <p class="text-[11px] text-[#475569] mb-3" x-text="'Kuota saat ini: ' + (staffLimits.used_users || 0) + ' / ' + (staffLimits.max_users || 0) + ' pengguna'"></p>
            <form @submit.prevent="submitCreateStaff()" class="space-y-3 text-xs">
                <div>
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Peran Staf *</label>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="newStaff.role = 'cashier'"
                            class="p-2.5 rounded border text-left transition"
                            :class="newStaff.role === 'cashier' ? 'bg-[#0D7A5F] border-[#0D7A5F] text-white' : 'bg-white border-slate-200 text-[#0D2620]'">
                            <div class="font-bold">Kasir POS</div>
                            <div class="text-[10px] opacity-85">Hanya layar kasir &amp; shift</div>
                        </button>
                        <button type="button" @click="newStaff.role = 'admin'"
                            class="p-2.5 rounded border text-left transition"
                            :class="newStaff.role === 'admin' ? 'bg-[#0D7A5F] border-[#0D7A5F] text-white' : 'bg-white border-slate-200 text-[#0D2620]'">
                            <div class="font-bold">Admin (Opsional)</div>
                            <div class="text-[10px] opacity-85">Produk, stok &amp; laporan omzet</div>
                        </button>
                    </div>
                </div>
                <div class="relative" @click.outside="if (openDropdown === 'createStaffOutlet') openDropdown = null">
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Outlet Penugasan *</label>
                    <button type="button" @click="toggleDropdown('createStaffOutlet')"
                        class="w-full px-3 py-2 bg-white border border-slate-200 hover:border-[#0D7A5F] rounded text-left text-xs text-slate-800 flex items-center justify-between gap-2 transition">
                        <span class="truncate" x-text="selectedCreateStaffOutletLabel"></span>
                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div x-show="openDropdown === 'createStaffOutlet'" x-transition class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-md shadow-xl z-50 max-h-44 overflow-y-auto custom-scrollbar py-1">
                        <template x-for="o in outlets" :key="'so-' + o.id">
                            <button type="button" @click="newStaff.outlet_id = o.id; openDropdown = null"
                                class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                :class="String(newStaff.outlet_id) === String(o.id) ? 'font-semibold text-[#0D7A5F] bg-emerald-50/50' : 'text-slate-700'">
                                <span class="truncate" x-text="o.name"></span>
                                <span x-show="String(newStaff.outlet_id) === String(o.id)">✓</span>
                            </button>
                        </template>
                    </div>
                </div>
                <input type="text" x-model="newStaff.name" required placeholder="Nama Lengkap Staf" class="w-full px-3 py-2 bg-white border border-slate-200 rounded">
                <input type="email" x-model="newStaff.email" required placeholder="Email Login Staf (contoh: kasir@toko.id)" class="w-full px-3 py-2 bg-white border border-slate-200 rounded">
                <input type="text" x-model="newStaff.phone" placeholder="No. WhatsApp (Opsional)" class="w-full px-3 py-2 bg-white border border-slate-200 rounded">
                <div x-show="isOptInFeatureActive('feature_staff_commission')">
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Komisi Layanan Jasa (%)</label>
                    <input type="number" step="0.5" min="0" max="100" x-model.number="newStaff.service_commission_rate" placeholder="0 (Opsional, misal 10)" class="w-full px-3 py-2 bg-white border border-slate-200 rounded font-tabular">
                </div>
                <input type="password" x-model="newStaff.password" required minlength="6" placeholder="Kata Sandi Login (Min. 6 karakter)" class="w-full px-3 py-2 bg-white border border-slate-200 rounded">
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="showCreateStaffModal = false" class="flex-1 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-md font-semibold transition">Batal</button>
                    <button type="submit" class="flex-1 py-2.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md font-bold transition">Buat Akun Staf</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Staff Modal (Owner Only) -->
    <div x-show="showEditStaffModal" @click.self="showEditStaffModal = false" class="fixed inset-0 bg-[#0D2620]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-cloak>
        <div class="tandha-modal-card bg-[#F7FAF9] rounded-xl max-w-md w-full p-6 border">
            <h3 class="text-sm font-bold text-[#0D2620] mb-3">Edit Akses Staf</h3>
            <form @submit.prevent="submitEditStaff()" class="space-y-3 text-xs">
                <input type="text" x-model="editStaff.name" required class="w-full px-3 py-2 bg-white border border-slate-200 rounded">
                <div class="grid grid-cols-2 gap-2">
                    <div class="relative" @click.outside="if (openDropdown === 'editStaffRole') openDropdown = null">
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Peran</label>
                        <button type="button" @click="toggleDropdown('editStaffRole')"
                            class="w-full px-3 py-2 bg-white border border-slate-200 hover:border-[#0D7A5F] rounded text-left text-xs text-slate-800 flex items-center justify-between gap-2 transition">
                            <span class="truncate" x-text="editStaff.role === 'admin' ? 'Admin (Opsional)' : 'Kasir POS'"></span>
                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div x-show="openDropdown === 'editStaffRole'" x-transition class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-md shadow-xl z-50 py-1">
                            <button type="button" @click="editStaff.role = 'cashier'; openDropdown = null"
                                class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                :class="editStaff.role === 'cashier' ? 'font-semibold text-[#0D7A5F] bg-emerald-50/50' : 'text-slate-700'">
                                <span>Kasir POS</span><span x-show="editStaff.role === 'cashier'">✓</span>
                            </button>
                            <button type="button" @click="editStaff.role = 'admin'; openDropdown = null"
                                class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                :class="editStaff.role === 'admin' ? 'font-semibold text-[#0D7A5F] bg-emerald-50/50' : 'text-slate-700'">
                                <span>Admin (Opsional)</span><span x-show="editStaff.role === 'admin'">✓</span>
                            </button>
                        </div>
                    </div>
                    <div class="relative" @click.outside="if (openDropdown === 'editStaffOutlet') openDropdown = null">
                        <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Outlet</label>
                        <button type="button" @click="toggleDropdown('editStaffOutlet')"
                            class="w-full px-3 py-2 bg-white border border-slate-200 hover:border-[#0D7A5F] rounded text-left text-xs text-slate-800 flex items-center justify-between gap-2 transition">
                            <span class="truncate" x-text="selectedEditStaffOutletLabel"></span>
                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div x-show="openDropdown === 'editStaffOutlet'" x-transition class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-md shadow-xl z-50 max-h-44 overflow-y-auto custom-scrollbar py-1">
                            <template x-for="o in outlets" :key="'eo-' + o.id">
                                <button type="button" @click="editStaff.outlet_id = o.id; openDropdown = null"
                                    class="w-full px-3 py-2 text-left text-xs flex items-center justify-between hover:bg-slate-50"
                                    :class="String(editStaff.outlet_id) === String(o.id) ? 'font-semibold text-[#0D7A5F] bg-emerald-50/50' : 'text-slate-700'">
                                    <span class="truncate" x-text="o.name"></span>
                                    <span x-show="String(editStaff.outlet_id) === String(o.id)">✓</span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
                <div x-show="isOptInFeatureActive('feature_staff_commission')">
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Komisi Layanan Jasa (%)</label>
                    <input type="number" step="0.5" min="0" max="100" x-model.number="editStaff.service_commission_rate" class="w-full px-3 py-2 bg-white border border-slate-200 rounded font-tabular">
                </div>
                <label class="flex items-center gap-2 p-2.5 bg-white border border-slate-200 rounded cursor-pointer">
                    <input type="checkbox" x-model="editStaff.is_active" class="accent-[#0D7A5F]">
                    <span class="font-semibold text-[#0D2620]">Akun Staf Aktif (Diizinkan Login)</span>
                </label>
                <input type="password" x-model="editStaff.password" minlength="6" placeholder="Kata Sandi Baru (Kosongkan jika tidak ganti)" class="w-full px-3 py-2 bg-white border border-slate-200 rounded">
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="showEditStaffModal = false" class="flex-1 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-md font-semibold transition">Batal</button>
                    <button type="submit" class="flex-1 py-2.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md font-bold transition">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create / Edit Category Modal -->
    <div x-show="showCategoryModal" @click.self="showCategoryModal = false" class="fixed inset-0 bg-[#0D2620]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-cloak>
        <div class="tandha-modal-card bg-[#F7FAF9] rounded-xl max-w-md w-full p-6 border">
            <h3 class="text-sm font-bold text-[#0D2620] mb-1" x-text="categoryForm.id ? 'Edit Kategori' : 'Tambah Kategori Baru'"></h3>
            <p class="text-[11px] text-slate-500 mb-3">Kategori akan langsung tersedia di daftar produk, filter laporan, dan tab kasir POS.</p>
            <form @submit.prevent="submitCategoryForm()" class="space-y-3 text-xs">
                <div>
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Nama Kategori *</label>
                    <input type="text" x-model="categoryForm.name" required placeholder="Contoh: Kopi Panas / Perawatan Rambut / Obat Bebas" class="w-full px-3 py-2 bg-white border border-slate-200 rounded">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-[#3D544E] mb-1">Deskripsi (Opsional)</label>
                    <textarea x-model="categoryForm.description" rows="2" placeholder="Catatan singkat pengelompokan kategori" class="w-full px-3 py-2 bg-white border border-slate-200 rounded"></textarea>
                </div>
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="showCategoryModal = false" class="flex-1 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-md font-semibold transition">Batal</button>
                    <button type="submit" class="flex-1 py-2.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md font-bold transition">Simpan Kategori</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create Outlet Modal (Owner Only) -->
    <div x-show="showCreateOutletModal" @click.self="showCreateOutletModal = false" class="fixed inset-0 bg-[#0D2620]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-cloak>
        <div class="tandha-modal-card bg-[#F7FAF9] rounded-xl max-w-md w-full p-6 border">
            <h3 class="text-sm font-bold text-[#0D2620] mb-3">Tambah Outlet Cabang Baru</h3>
            <form @submit.prevent="submitCreateOutlet()" class="space-y-3 text-xs">
                <div class="grid grid-cols-3 gap-2">
                    <div class="col-span-2">
                        <input type="text" x-model="newOutlet.name" required placeholder="Nama Outlet / Cabang *" class="w-full px-3 py-2 bg-white border border-slate-200 rounded">
                    </div>
                    <input type="text" x-model="newOutlet.outlet_code" placeholder="Kode (OUT-02)" class="w-full px-3 py-2 bg-white border border-slate-200 rounded font-tabular uppercase">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" x-model="newOutlet.city" placeholder="Kota Cabang" class="w-full px-3 py-2 bg-white border border-slate-200 rounded">
                    <input type="text" x-model="newOutlet.phone" placeholder="No. Telepon Cabang" class="w-full px-3 py-2 bg-white border border-slate-200 rounded">
                </div>
                <textarea x-model="newOutlet.address" rows="2" placeholder="Alamat Lengkap Outlet" class="w-full px-3 py-2 bg-white border border-slate-200 rounded"></textarea>
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="showCreateOutletModal = false" class="flex-1 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-md font-semibold transition">Batal</button>
                    <button type="submit" class="flex-1 py-2.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md font-bold transition">Simpan Outlet</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Outlet & Per-Branch Receipt/Tax/POS Overrides Modal (Owner Only) -->
    <div x-show="showEditOutletModal" @click.self="showEditOutletModal = false" class="fixed inset-0 bg-[#0D2620]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-cloak>
        <div class="tandha-modal-card bg-[#F7FAF9] rounded-xl max-w-2xl w-full border overflow-hidden flex flex-col max-h-[90vh]">
            <div class="bg-[#0F1F1B] text-white px-5 py-4 flex items-center justify-between shrink-0">
                <div>
                    <div class="text-[10px] font-semibold uppercase tracking-wider text-emerald-400">Pengaturan Khusus Cabang</div>
                    <h3 class="text-sm font-bold" x-text="editOutletForm.name || 'Edit Outlet'"></h3>
                </div>
                <button type="button" @click="showEditOutletModal = false" class="w-7 h-7 inline-flex items-center justify-center rounded-md text-xs text-slate-300 hover:text-white leading-none transition">✕</button>
            </div>

            <form @submit.prevent="submitEditOutlet()" class="flex-1 overflow-y-auto custom-scrollbar p-5 space-y-4 text-xs">
                <div class="bg-white p-4 rounded-lg border border-slate-200 space-y-3">
                    <div class="font-bold text-slate-900">1. Identitas &amp; Alamat Cabang</div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <div class="sm:col-span-2">
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Nama Cabang *</label>
                            <input type="text" x-model="editOutletForm.name" required class="w-full px-3 py-2 border border-slate-200 rounded">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Kode Cabang</label>
                            <input type="text" x-model="editOutletForm.outlet_code" placeholder="OUT-01" class="w-full px-3 py-2 border border-slate-200 rounded font-tabular uppercase">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Kota</label>
                            <input type="text" x-model="editOutletForm.city" class="w-full px-3 py-2 border border-slate-200 rounded">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">No. Telepon Cabang</label>
                            <input type="text" x-model="editOutletForm.phone" class="w-full px-3 py-2 border border-slate-200 rounded">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Alamat Lengkap Cabang</label>
                        <textarea x-model="editOutletForm.address" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded"></textarea>
                    </div>
                    <label class="flex items-center gap-2 p-2.5 bg-slate-50 border border-slate-200 rounded cursor-pointer">
                        <input type="checkbox" x-model="editOutletForm.is_active" class="accent-[#0D7A5F]">
                        <span class="font-semibold text-slate-800">Cabang Aktif Beroperasi</span>
                    </label>
                </div>

                <div class="bg-white p-4 rounded-lg border border-slate-200 space-y-3">
                    <div>
                        <div class="font-bold text-slate-900">2. Kustomisasi Struk &amp; Pajak Khusus Cabang Ini</div>
                        <p class="text-[11px] text-slate-500">Kosongkan kolom bila cabang ini mengikuti pengaturan bisnis pusat.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <div class="sm:col-span-2">
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Teks Header / Promo Atas Struk Cabang (Opsional)</label>
                            <input type="text" x-model="editOutletForm.receipt_header" placeholder="Contoh: Cabang Dago · Promo Happy Hour 14-17" class="w-full px-3 py-2 border border-slate-200 rounded">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Pajak Khusus (%)</label>
                            <input type="number" step="0.5" min="0" max="100" x-model="editOutletForm.tax_percentage" :placeholder="'Pusat (' + (business.tax_percentage ?? 0) + '%)'" class="w-full px-3 py-2 border border-slate-200 rounded">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Catatan Bawah Struk Cabang (Opsional)</label>
                        <input type="text" x-model="editOutletForm.receipt_footer" :placeholder="business.receipt_footer || 'Ikut catatan pusat'" class="w-full px-3 py-2 border border-slate-200 rounded">
                    </div>
                    <div x-show="isOptInFeatureActive('feature_service_charge')" class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-2 border-t border-slate-100">
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Biaya Layanan / Service Charge (%)</label>
                            <input type="number" step="0.5" min="0" max="50" x-model.number="editOutletForm.service_charge_percentage" placeholder="0" class="w-full px-3 py-2 border border-slate-200 rounded font-tabular">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Pembulatan Total Tagihan</label>
                            <div class="inline-flex w-full rounded-md border border-slate-200 bg-slate-50 p-0.5 text-[11px] font-semibold">
                                <button type="button" @click="editOutletForm.rounding_mode = 'none'"
                                    class="flex-1 py-1.5 rounded transition"
                                    :class="(editOutletForm.rounding_mode || 'none') === 'none' ? 'bg-slate-900 text-white' : 'text-slate-600'">Tanpa Bulat</button>
                                <button type="button" @click="editOutletForm.rounding_mode = 'nearest_100'"
                                    class="flex-1 py-1.5 rounded transition"
                                    :class="editOutletForm.rounding_mode === 'nearest_100' ? 'bg-[#0D7A5F] text-white' : 'text-slate-600'">Rp 100</button>
                                <button type="button" @click="editOutletForm.rounding_mode = 'nearest_500'"
                                    class="flex-1 py-1.5 rounded transition"
                                    :class="editOutletForm.rounding_mode === 'nearest_500' ? 'bg-[#0D7A5F] text-white' : 'text-slate-600'">Rp 500</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white p-4 rounded-lg border border-slate-200 space-y-2.5">
                    <div>
                        <div class="font-bold text-slate-900">3. Penyesuaian Tombol Kasir Khusus Cabang Ini</div>
                        <p class="text-[11px] text-slate-500">Atur berbeda dari pusat bila outlet ini punya aturan kasir khusus.</p>
                    </div>
                    <div class="divide-y divide-slate-100">
                        <template x-for="item in cashierFeatureToggleMeta" :key="'ov-' + item.key">
                            <div class="py-2 flex flex-wrap items-center justify-between gap-2">
                                <span class="font-medium text-slate-800" x-text="item.title"></span>
                                <div class="inline-flex rounded-md border border-slate-200 bg-slate-50 p-0.5 text-[11px] font-semibold">
                                    <button type="button" @click="editOutletForm.feature_overrides[item.key] = null"
                                        class="px-2 py-1 rounded transition"
                                        :class="editOutletForm.feature_overrides[item.key] === null || editOutletForm.feature_overrides[item.key] === undefined ? 'bg-slate-900 text-white' : 'text-slate-600'">Ikut Pusat</button>
                                    <button type="button" @click="editOutletForm.feature_overrides[item.key] = true"
                                        class="px-2 py-1 rounded transition"
                                        :class="editOutletForm.feature_overrides[item.key] === true ? 'bg-[#0D7A5F] text-white' : 'text-slate-600'">Aktif</button>
                                    <button type="button" @click="editOutletForm.feature_overrides[item.key] = false"
                                        class="px-2 py-1 rounded transition"
                                        :class="editOutletForm.feature_overrides[item.key] === false ? 'bg-rose-600 text-white' : 'text-slate-600'">Nonaktif</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="flex gap-2 pt-1">
                    <button type="button" @click="showEditOutletModal = false" class="flex-1 py-2.5 bg-slate-200 text-slate-700 rounded-md font-bold">Batal</button>
                    <button type="submit" class="flex-1 py-2.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md font-bold transition">Simpan Pengaturan Cabang</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Unified Floating Action Popover Menu (Desktop anchored popover / Mobile bottom action sheet) -->
    <div x-show="showActionPopup" @click="showActionPopup = false" class="fixed inset-0 z-[60] bg-[#061813]/45 backdrop-blur-[2px] sm:bg-transparent sm:backdrop-blur-none" x-cloak></div>
    <div x-show="showActionPopup" x-transition.opacity.duration.120ms :style="actionMenuStyle"
        class="tandha-modal-card tandha-action-sheet fixed z-[70] w-52 bg-white rounded-lg border py-1.5 text-xs" x-cloak>
        <div class="px-3 py-1.5 border-b border-slate-100">
            <div class="font-semibold text-slate-900 truncate" x-text="actionTargetTitle"></div>
            <div class="text-[10px] text-slate-400 truncate" x-text="actionTargetSubtitle"></div>
        </div>

        <!-- Super Admin: Klien -->
        <template x-if="actionContext === 'client'">
            <div>
                <button type="button" @click="runActionFromPopup('activate')"
                    class="w-full px-3 py-2 text-left text-slate-700 hover:bg-slate-50 flex items-center justify-between transition">
                    <span x-text="actionTarget && actionTarget.subscription_summary && actionTarget.subscription_summary.is_active ? 'Perpanjang / Paket' : 'Aktifkan Langganan'"></span>
                </button>
                <button type="button" @click="runActionFromPopup('detail')"
                    class="w-full px-3 py-2 text-left text-slate-700 hover:bg-slate-50 flex items-center justify-between transition">
                    <span>Lihat Detail Klien</span>
                </button>
                <button type="button" @click="runActionFromPopup('toggle')"
                    class="w-full px-3 py-2 text-left text-slate-700 hover:bg-slate-50 flex items-center justify-between transition">
                    <span x-text="actionTarget && actionTarget.is_active ? 'Bekukan Akses' : 'Buka Blokir Akses'"></span>
                </button>
                <div class="border-t border-slate-100 my-1"></div>
                <button type="button" @click="runActionFromPopup('delete')"
                    class="w-full px-3 py-2 text-left text-rose-600 hover:bg-rose-50 font-medium flex items-center justify-between transition">
                    <span>Hapus Klien</span>
                </button>
            </div>
        </template>

        <!-- Produk / Jasa -->
        <template x-if="actionContext === 'product'">
            <div>
                <button x-show="actionTarget && actionTarget.item_type !== 'service' && canManageIngredients" type="button" @click="runActionFromPopup('recipe_product')"
                    class="w-full px-3 py-2 text-left text-[#0D7A5F] font-semibold hover:bg-emerald-50/70 flex items-center justify-between transition">
                    <span>Atur Resep (Bedah Bahan)</span>
                </button>
                <div x-show="actionTarget && actionTarget.item_type !== 'service' && canManageIngredients" class="border-t border-slate-100 my-1"></div>
                <button x-show="isOptInFeatureActive('feature_wholesale_pricing')" type="button" @click="runActionFromPopup('wholesale_product')"
                    class="w-full px-3 py-2 text-left text-amber-800 font-semibold hover:bg-amber-50/70 flex items-center justify-between transition">
                    <span>Atur Harga Grosir</span>
                </button>
                <div x-show="isOptInFeatureActive('feature_wholesale_pricing')" class="border-t border-slate-100 my-1"></div>
                <button type="button" @click="runActionFromPopup('edit_product')"
                    class="w-full px-3 py-2 text-left text-slate-700 hover:bg-slate-50 flex items-center justify-between transition">
                    <span x-text="actionTarget && actionTarget.item_type === 'service' ? 'Edit Jasa' : 'Edit Produk'"></span>
                </button>
                <div class="border-t border-slate-100 my-1"></div>
                <button type="button" @click="runActionFromPopup('archive_product')"
                    class="w-full px-3 py-2 text-left text-rose-600 hover:bg-rose-50 font-medium flex items-center justify-between transition">
                    <span x-text="actionTarget && actionTarget.item_type === 'service' ? 'Arsipkan Jasa' : 'Arsipkan Produk'"></span>
                </button>
            </div>
        </template>

        <!-- Kategori -->
        <template x-if="actionContext === 'category'">
            <div>
                <button type="button" @click="runActionFromPopup('view_category_products')"
                    class="w-full px-3 py-2 text-left text-slate-700 hover:bg-slate-50 flex items-center justify-between transition">
                    <span>Lihat Daftar Produk</span>
                </button>
                <button type="button" @click="runActionFromPopup('edit_category')"
                    class="w-full px-3 py-2 text-left text-slate-700 hover:bg-slate-50 flex items-center justify-between transition">
                    <span>Edit Kategori</span>
                </button>
                <div class="border-t border-slate-100 my-1"></div>
                <button type="button" @click="runActionFromPopup('delete_category')"
                    class="w-full px-3 py-2 text-left text-rose-600 hover:bg-rose-50 font-medium flex items-center justify-between transition">
                    <span>Hapus Kategori</span>
                </button>
            </div>
        </template>

        <!-- Staf / Tim -->
        <template x-if="actionContext === 'staff'">
            <div>
                <button type="button" @click="runActionFromPopup('edit_staff')"
                    class="w-full px-3 py-2 text-left text-slate-700 hover:bg-slate-50 flex items-center justify-between transition">
                    <span>Edit Staf &amp; Role</span>
                </button>
                <div class="border-t border-slate-100 my-1"></div>
                <button type="button" @click="runActionFromPopup('delete_staff')"
                    class="w-full px-3 py-2 text-left text-rose-600 hover:bg-rose-50 font-medium flex items-center justify-between transition">
                    <span>Hapus Akun Staf</span>
                </button>
            </div>
        </template>

        <!-- Outlet / Cabang -->
        <template x-if="actionContext === 'outlet'">
            <div>
                <button type="button" @click="runActionFromPopup('preview_outlet')"
                    class="w-full px-3 py-2 text-left text-[#0D7A5F] font-semibold hover:bg-emerald-50/70 flex items-center justify-between transition">
                    <span>Preview Kasir Cabang</span>
                </button>
                <div class="border-t border-slate-100 my-1"></div>
                <button type="button" @click="runActionFromPopup('edit_outlet')"
                    class="w-full px-3 py-2 text-left text-slate-700 hover:bg-slate-50 flex items-center justify-between transition">
                    <span>Atur Cabang, Struk &amp; Kasir</span>
                </button>
            </div>
        </template>

        <!-- Super Admin: Konsultasi Fitur & WhatsApp Reminder -->
        <template x-if="actionContext === 'consultation'">
            <div>
                <button type="button" @click="runActionFromPopup('wa_client')"
                    class="w-full px-3 py-2 text-left text-slate-700 hover:bg-slate-50 flex items-center justify-between transition">
                    <span>Balas via WhatsApp Klien</span>
                </button>
                <button type="button" @click="runActionFromPopup('mark_wa_sent')"
                    class="w-full px-3 py-2 text-left text-[#0D7A5F] font-semibold hover:bg-emerald-50/70 flex items-center justify-between transition">
                    <span>Tandai: Terkirim WA (SEKA GROUP)</span>
                </button>
                <button type="button" @click="runActionFromPopup('mark_wa_completed')"
                    class="w-full px-3 py-2 text-left text-slate-700 hover:bg-slate-50 flex items-center justify-between transition">
                    <span>Tandai: Konsultasi Selesai</span>
                </button>
                <template x-if="actionTarget && actionTarget.business_id">
                    <div>
                        <div class="border-t border-slate-100 my-1"></div>
                        <button type="button" @click="runActionFromPopup('consultation_detail')"
                            class="w-full px-3 py-2 text-left text-slate-700 hover:bg-slate-50 flex items-center justify-between transition">
                            <span>Lihat Detail Bisnis Klien</span>
                        </button>
                    </div>
                </template>
            </div>
        </template>
    </div>

    <!-- Client Detail & Subscription Inspection Modal (Super Admin) -->
    <div x-show="showClientDetailModal" @click.self="showClientDetailModal = false" class="fixed inset-0 bg-[#0D2620]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-cloak>
        <div class="tandha-modal-card bg-[#F7FAF9] rounded-xl max-w-4xl w-full max-h-[90vh] flex flex-col border overflow-hidden">
            <!-- Modal Header -->
            <div class="bg-[#0D2620] text-white px-6 py-4 flex items-center justify-between gap-4 shrink-0">
                <div>
                    <div class="text-[10px] font-bold text-[#34D399] uppercase tracking-wider">Inspeksi Lengkap Klien Multi-Tenant</div>
                    <h3 class="text-base font-bold" x-text="selectedClientDetail?.business?.name || 'Memuat...'"></h3>
                    <div class="text-[11px] text-[#CBD5E1]" x-show="selectedClientDetail?.business?.id"
                        x-text="(selectedClientDetail?.business?.owner_name || '-') + ' • ' + (selectedClientDetail?.business?.email || '-') + (selectedClientDetail?.business?.phone ? ' • ' + selectedClientDetail.business.phone : '')"></div>
                </div>
                <button type="button" @click="showClientDetailModal = false" class="px-3 py-1.5 bg-[#143B32] text-[#CBD5E1] hover:text-white rounded text-xs font-semibold">Tutup ✕</button>
            </div>

            <!-- Modal Body -->
            <div class="p-6 overflow-y-auto custom-scrollbar space-y-5 text-xs" x-show="selectedClientDetail?.business?.id">
                <!-- Subscription & Quick Extend Card (Visual Pill Controls, Zero Native Select) -->
                <div class="bg-white border border-[rgba(13,38,32,0.12)] rounded-md p-4 grid grid-cols-1 lg:grid-cols-2 gap-4 items-center">
                    <div class="space-y-1.5">
                        <div class="text-[11px] font-bold uppercase text-[#0D7A5F]">Status Langganan &amp; Masa Aktif</div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-bold text-[#0D2620]" x-text="selectedClientDetail?.subscription_summary?.plan_name || '-'"></span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase"
                                :class="selectedClientDetail?.subscription_summary?.lifecycle_status === 'expired' ? 'bg-rose-100 text-rose-700' : (selectedClientDetail?.subscription_summary?.is_expiring_soon ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800')"
                                x-text="selectedClientDetail?.subscription_summary?.countdown_label || '-'"></span>
                        </div>
                        <div class="text-[#475569]">
                            Mulai: <b class="font-tabular" x-text="selectedClientDetail?.subscription_summary?.starts_at_formatted || '-'"></b>
                            <span class="mx-1.5">•</span>
                            Berlaku s.d.: <b class="font-tabular text-[#0D2620]" x-text="selectedClientDetail?.subscription_summary?.expires_at_formatted || '-'"></b>
                        </div>
                        <div class="text-[11px] text-[#647C76]"
                            x-text="'Outlet: ' + (selectedClientDetail?.business?.outlets_count || 0) + ' • Staf: ' + (selectedClientDetail?.business?.users_count || 0) + ' • Produk: ' + (selectedClientDetail?.business?.products_count || 0) + ' • NPWP: ' + (selectedClientDetail?.business?.npwp || '-')"></div>
                    </div>

                    <form @submit.prevent="submitExtendSubscription()" class="bg-[#F7FAF9] border border-[rgba(13,38,32,0.1)] rounded p-3 space-y-2.5">
                        <div class="text-[11px] font-bold text-[#0D2620]">Atur / Perpanjang Langganan Klien Ini</div>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="pl in adminPlans" :key="'ext-' + pl.id">
                                <button type="button" @click="extendForm.plan_id = pl.id"
                                    class="px-2.5 py-1 rounded border text-[11px] font-semibold transition"
                                    :class="String(extendForm.plan_id) === String(pl.id) ? 'bg-[#0D2620] border-[#0D2620] text-[#34D399]' : 'bg-white border-[rgba(13,38,32,0.15)] text-[#0D2620]'"
                                    x-text="pl.name"></button>
                            </template>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap gap-1">
                                <template x-for="opt in adminDurationOptions" :key="'ed-' + opt.days">
                                    <button type="button" @click="extendForm.days = opt.days"
                                        class="inline-flex items-center justify-center px-2 py-1 rounded border text-[11px] font-semibold transition"
                                        :class="extendForm.days === opt.days ? 'bg-[#0D7A5F] border-[#0D7A5F] text-white' : 'bg-white border-[rgba(13,38,32,0.15)] text-[#0D2620]'"
                                        x-text="'+' + opt.label"></button>
                                </template>
                            </div>
                            <div class="flex gap-1">
                                <button type="button" @click="extendForm.status = 'trial'" class="px-2 py-1 rounded border text-[11px] font-semibold"
                                    :class="extendForm.status === 'trial' ? 'bg-sky-600 border-sky-600 text-white' : 'bg-white border-[rgba(13,38,32,0.15)] text-[#0D2620]'">Trial</button>
                                <button type="button" @click="extendForm.status = 'active'" class="px-2 py-1 rounded border text-[11px] font-semibold"
                                    :class="extendForm.status === 'active' ? 'bg-emerald-600 border-emerald-600 text-white' : 'bg-white border-[rgba(13,38,32,0.15)] text-[#0D2620]'">Aktif</button>
                            </div>
                        </div>
                        <button type="submit" class="w-full py-1.5 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded font-bold transition">
                            Terapkan Perpanjangan Masa Aktif
                        </button>
                    </form>
                </div>

                <!-- Modal Inner Subtabs -->
                <div class="inline-flex bg-white border border-[rgba(13,38,32,0.12)] rounded-md p-1 gap-1 font-semibold">
                    <button type="button" @click="clientDetailTab = 'logs'" :class="clientDetailTab === 'logs' ? 'bg-[#0D2620] text-[#34D399]' : 'text-[#3D544E]'" class="px-3 py-1 rounded">
                        Log Aktivitas &amp; Error (<span x-text="(selectedClientDetail.activity_logs || []).length"></span>)
                    </button>
                    <button type="button" @click="clientDetailTab = 'staff'" :class="clientDetailTab === 'staff' ? 'bg-[#0D2620] text-[#34D399]' : 'text-[#3D544E]'" class="px-3 py-1 rounded">
                        Outlet &amp; Staf (<span x-text="(selectedClientDetail.users || []).length"></span>)
                    </button>
                    <button type="button" @click="clientDetailTab = 'payments'" :class="clientDetailTab === 'payments' ? 'bg-[#0D2620] text-[#34D399]' : 'text-[#3D544E]'" class="px-3 py-1 rounded">
                        Tagihan (<span x-text="(selectedClientDetail.payments || []).length"></span>)
                    </button>
                    <button type="button" @click="clientDetailTab = 'tx'" :class="clientDetailTab === 'tx' ? 'bg-[#0D2620] text-[#34D399]' : 'text-[#3D544E]'" class="px-3 py-1 rounded">
                        Transaksi (<span x-text="(selectedClientDetail.transactions || []).length"></span>)
                    </button>
                </div>

                <!-- Tab: Logs -->
                <div x-show="clientDetailTab === 'logs'" class="bg-white border border-[rgba(13,38,32,0.12)] rounded-md divide-y divide-[rgba(13,38,32,0.08)] max-h-60 overflow-y-auto custom-scrollbar">
                    <template x-for="lg in (selectedClientDetail.activity_logs || [])" :key="lg.id">
                        <div class="p-3 space-y-1">
                            <div class="flex justify-between">
                                <span class="font-bold text-[#0D2620]" x-text="lg.action"></span>
                                <span class="font-tabular text-[10px] text-[#647C76]" x-text="formatDate(lg.created_at)"></span>
                            </div>
                            <div class="text-[11px] text-[#647C76]" x-text="(lg.user ? lg.user.name + ' (' + lg.user.email + ')' : 'System') + ' • IP: ' + (lg.ip_address || '-')"></div>
                            <div x-show="lg.payload && Object.keys(lg.payload).length > 0" class="font-tabular text-[10px] bg-[#F7FAF9] p-1.5 rounded break-all" x-text="JSON.stringify(lg.payload)"></div>
                        </div>
                    </template>
                    <div x-show="!selectedClientDetail.activity_logs || selectedClientDetail.activity_logs.length === 0" class="p-5 text-center text-[#647C76]">Belum ada log aktivitas untuk klien ini.</div>
                </div>

                <!-- Tab: Outlets & Staff -->
                <div x-show="clientDetailTab === 'staff'" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-white border border-[rgba(13,38,32,0.12)] rounded-md p-3 space-y-2">
                        <div class="font-bold text-[#0D2620]">Daftar Outlet</div>
                        <template x-for="o in (selectedClientDetail?.business?.outlets || [])" :key="o.id">
                            <div class="p-2 bg-[#F7FAF9] rounded text-[11px]">
                                <div class="font-bold" x-text="o.name"></div>
                                <div class="text-[#647C76]" x-text="(o.address || '-') + (o.phone ? ' • ' + o.phone : '')"></div>
                            </div>
                        </template>
                    </div>
                    <div class="bg-white border border-[rgba(13,38,32,0.12)] rounded-md p-3 space-y-2">
                        <div class="font-bold text-[#0D2620]">Daftar Akun Pengguna</div>
                        <template x-for="u in (selectedClientDetail.users || [])" :key="u.id">
                            <div class="p-2 bg-[#F7FAF9] rounded text-[11px] flex justify-between items-center">
                                <div>
                                    <div class="font-bold" x-text="u.name + ' (' + u.role + ')'"></div>
                                    <div class="text-[#647C76]" x-text="u.email + (u.outlet ? ' • ' + u.outlet.name : '')"></div>
                                </div>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold" :class="u.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'" x-text="u.is_active ? 'Aktif' : 'Nonaktif'"></span>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Tab: Payments -->
                <div x-show="clientDetailTab === 'payments'" class="bg-white border border-[rgba(13,38,32,0.12)] rounded-md divide-y divide-[rgba(13,38,32,0.08)]">
                    <template x-for="p in (selectedClientDetail.payments || [])" :key="p.id">
                        <div class="p-3 flex justify-between items-center">
                            <div>
                                <div class="font-tabular font-bold text-[#0D2620]" x-text="p.invoice_number"></div>
                                <div class="text-[11px] text-[#647C76]" x-text="'Paket ' + (p.plan ? p.plan.name : '-') + ' • ' + formatDate(p.created_at)"></div>
                            </div>
                            <div class="text-right">
                                <div class="font-tabular font-bold" x-text="formatRupiah(p.amount)"></div>
                                <span class="text-[10px] font-bold uppercase" x-text="p.status"></span>
                            </div>
                        </div>
                    </template>
                    <div x-show="!selectedClientDetail.payments || selectedClientDetail.payments.length === 0" class="p-5 text-center text-[#647C76]">Belum ada riwayat tagihan.</div>
                </div>

                <!-- Tab: Transactions -->
                <div x-show="clientDetailTab === 'tx'" class="bg-white border border-[rgba(13,38,32,0.12)] rounded-md divide-y divide-[rgba(13,38,32,0.08)] max-h-60 overflow-y-auto custom-scrollbar">
                    <template x-for="t in (selectedClientDetail.transactions || [])" :key="t.id">
                        <div class="p-3 flex justify-between items-center">
                            <div>
                                <div class="font-tabular font-bold text-[#0D2620]" x-text="t.invoice_number"></div>
                                <div class="text-[11px] text-[#647C76]" x-text="(t.outlet ? t.outlet.name : '-') + ' • Kasir: ' + (t.cashier ? t.cashier.name : '-') + ' • ' + formatDate(t.created_at)"></div>
                            </div>
                            <div class="text-right">
                                <div class="font-tabular font-bold" x-text="formatRupiah(t.total_amount)"></div>
                                <span class="text-[10px] font-bold uppercase" :class="t.payment_status === 'voided' ? 'text-rose-600' : 'text-[#0D7A5F]'" x-text="t.payment_status"></span>
                            </div>
                        </div>
                    </template>
                    <div x-show="!selectedClientDetail.transactions || selectedClientDetail.transactions.length === 0" class="p-5 text-center text-[#647C76]">Belum ada transaksi.</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Aktivasi & Uji Coba Langganan Klien (Visual Pill Cards, Zero Native Select) -->
    <div x-show="showActivateModal" @click.self="showActivateModal = false" class="fixed inset-0 bg-[#0D2620]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-cloak>
        <div class="tandha-modal-card bg-[#F7FAF9] rounded-xl max-w-md w-full border overflow-hidden">
            <div class="bg-[#0D2620] text-white px-5 py-4 flex items-center justify-between">
                <div>
                    <div class="text-[10px] font-bold text-[#34D399] uppercase tracking-wider">Pengaturan Paket &amp; Uji Coba Klien</div>
                    <h3 class="text-sm font-bold" x-text="activateTarget ? activateTarget.name : ''"></h3>
                </div>
                <button type="button" @click="showActivateModal = false" class="w-7 h-7 inline-flex items-center justify-center rounded-md text-xs text-[#CBD5E1] hover:text-white leading-none transition">✕</button>
            </div>
            <form @submit.prevent="submitActivateModal()" class="p-5 space-y-4 text-xs">
                <p class="text-[#475569] leading-relaxed">
                    Karena payment gateway Midtrans belum aktif, Anda dapat langsung mengaktifkan paket atau mode <b>Uji Coba (Trial)</b> untuk klien ini. Sisa masa aktif sebelumnya otomatis diakumulasikan.
                </p>

                <div>
                    <label class="block font-bold text-[#0D2620] mb-1.5">1. Pilih Paket POS</label>
                    <div class="space-y-1.5">
                        <template x-for="pl in adminPlans" :key="'act-' + pl.id">
                            <button type="button" @click="activateForm.plan_id = pl.id"
                                class="w-full p-2.5 rounded-md border text-left flex items-center justify-between transition"
                                :class="String(activateForm.plan_id) === String(pl.id) ? 'bg-[#E6F4EF] border-[#0D7A5F] text-[#0D2620]' : 'bg-white border-[rgba(13,38,32,0.14)] text-[#475569] hover:border-[#0D7A5F]/50'">
                                <div>
                                    <div class="font-bold text-[#0D2620]" x-text="'Paket ' + pl.name"></div>
                                    <div class="text-[10px]" x-text="'Maks ' + pl.max_outlets + ' Outlet • ' + pl.max_users + ' Staf • ' + pl.max_products + ' Produk'"></div>
                                </div>
                                <span class="text-xs font-bold font-tabular text-[#0D7A5F]" x-text="String(activateForm.plan_id) === String(pl.id) ? '✓ Dipilih' : formatRupiah(pl.price_monthly)"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-[#0D2620] mb-1.5">2. Tipe Aktivasi</label>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="activateForm.status = 'trial'"
                            class="py-2 rounded-md border font-bold transition"
                            :class="activateForm.status === 'trial' ? 'bg-sky-600 border-sky-600 text-white' : 'bg-white border-[rgba(13,38,32,0.16)] text-[#0D2620]'">
                            Uji Coba (Trial)
                        </button>
                        <button type="button" @click="activateForm.status = 'active'"
                            class="py-2 rounded-md border font-bold transition"
                            :class="activateForm.status === 'active' ? 'bg-[#0D7A5F] border-[#0D7A5F] text-white' : 'bg-white border-[rgba(13,38,32,0.16)] text-[#0D2620]'">
                            Langganan Aktif
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-[#0D2620] mb-1.5">3. Durasi Masa Aktif</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5">
                        <template x-for="opt in adminDurationOptions" :key="'ad-' + opt.days">
                            <button type="button" @click="activateForm.days = opt.days"
                                class="py-2 rounded-md border font-bold transition text-[11px]"
                                :class="activateForm.days === opt.days ? 'bg-[#0D2620] border-[#0D2620] text-[#34D399]' : 'bg-white border-[rgba(13,38,32,0.16)] text-[#0D2620]'"
                                x-text="opt.label"></button>
                        </template>
                    </div>
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="button" @click="showActivateModal = false" class="flex-1 py-2 bg-[#E2E8F0] text-[#0D2620] rounded font-semibold">Batal</button>
                    <button type="submit" class="flex-1 py-2 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded font-bold transition">Aktifkan Sekarang</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Floating Action Popover Menu for Tagihan Langganan -->
    <div x-show="showPayActionPopup" @click="showPayActionPopup = false" class="fixed inset-0 z-[60] bg-[#061813]/45 backdrop-blur-[2px] sm:bg-transparent sm:backdrop-blur-none" x-cloak></div>
    <div x-show="showPayActionPopup" x-transition.opacity.duration.120ms :style="payActionMenuStyle"
        class="tandha-modal-card tandha-action-sheet fixed z-[70] w-56 bg-white rounded-lg border py-1.5 text-xs" x-cloak>
        <div class="px-3 py-1.5 border-b border-slate-100">
            <div class="font-semibold text-slate-900 truncate font-tabular" x-text="actionPayment ? actionPayment.invoice_number : ''"></div>
            <div class="text-[10px] text-slate-400 truncate font-tabular" x-text="actionPayment ? (formatRupiah(actionPayment.amount) + ' · ' + (actionPayment.status || '').toUpperCase()) : ''"></div>
        </div>
        <button type="button" x-show="actionPayment && actionPayment.status === 'verified'" @click="runPayAction('receipt')"
            class="w-full px-3 py-2 text-left text-slate-700 hover:bg-slate-50 flex items-center justify-between transition">
            <span>Lihat &amp; Cetak Nota Lunas</span>
        </button>
        <button type="button" x-show="actionPayment && actionPayment.status === 'pending'" @click="runPayAction('check')"
            class="w-full px-3 py-2 text-left text-slate-700 hover:bg-slate-50 flex items-center justify-between transition">
            <span>Cek Status Pembayaran</span>
        </button>
        <button type="button" x-show="actionPayment && actionPayment.status === 'rejected'" @click="showPayActionPopup = false"
            class="w-full px-3 py-2 text-left text-slate-400 cursor-default">
            <span>Tagihan Ditutup / Digantikan</span>
        </button>
    </div>

    <!-- Modal Nota / Kwitansi Resmi Pembayaran Langganan -->
    <div x-show="showSubReceiptModal" @click.self="showSubReceiptModal = false" class="tandha-print-overlay fixed inset-0 bg-[#0D2620]/80 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-cloak>
        <div class="tandha-modal-card bg-[#F7FAF9] rounded-xl max-w-xl w-full border overflow-hidden flex flex-col max-h-[90vh]">
            <div class="bg-[#0D2620] text-white px-5 py-3.5 flex items-center justify-between shrink-0">
                <div>
                    <div class="text-[10px] font-bold uppercase tracking-wider text-[#34D399]">Bukti Pembayaran Resmi</div>
                    <h3 class="text-sm font-bold" x-text="'Nota Lunas ' + (activeReceipt.receipt_number || '')"></h3>
                </div>
                <button type="button" @click="showSubReceiptModal = false" class="w-7 h-7 inline-flex items-center justify-center rounded-md text-slate-300 hover:text-white text-sm leading-none transition">✕</button>
            </div>
            <div class="flex-1 overflow-y-auto custom-scrollbar p-5 tandha-print-scroll-reset">
                <div id="printable-sub-receipt" class="bg-white border border-slate-200 rounded-lg p-6 space-y-4 text-xs text-slate-800">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-200 pb-4">
                        <div>
                            <div class="text-base font-bold text-[#0D2620]" x-text="activeReceipt.issuer_name || 'TANDHA by SEKA GROUP'"></div>
                            <div class="text-[11px] text-slate-500" x-text="activeReceipt.issuer_tagline || ''"></div>
                        </div>
                        <div class="text-right">
                            <span class="inline-flex px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[10px] uppercase tracking-wider" x-text="activeReceipt.status || 'LUNAS'"></span>
                            <div class="font-tabular font-bold text-slate-900 mt-1" x-text="activeReceipt.receipt_number"></div>
                            <div class="text-[10px] text-slate-400 font-tabular" x-text="'Ref Invoice: ' + (activeReceipt.invoice_number || '-')"></div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-[11px] bg-slate-50 p-3.5 rounded border border-slate-200">
                        <div class="space-y-1">
                            <div class="text-slate-400 uppercase font-semibold text-[10px]">Diterima Dari</div>
                            <div class="font-bold text-slate-900" x-text="activeReceipt.business_name"></div>
                            <div x-text="'PIC: ' + (activeReceipt.owner_name || '-')"></div>
                            <div class="text-slate-600" x-text="activeReceipt.owner_email"></div>
                        </div>
                        <div class="space-y-1 sm:text-right">
                            <div class="text-slate-400 uppercase font-semibold text-[10px]">Detail Transaksi</div>
                            <div x-text="'Tanggal Lunas: ' + (activeReceipt.paid_at_formatted || '-')"></div>
                            <div x-text="'Metode: ' + (activeReceipt.payment_method || '-')"></div>
                            <div x-text="'NPWP: ' + (activeReceipt.npwp || '-')"></div>
                        </div>
                    </div>

                    <div class="border border-slate-200 rounded overflow-hidden">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 text-[11px]">
                                <tr>
                                    <th class="py-2 px-3">Layanan Paket &amp; Durasi</th>
                                    <th class="py-2 px-3">Masa Aktif</th>
                                    <th class="py-2 px-3 text-right">Nominal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="py-3 px-3">
                                        <div class="font-semibold text-slate-900" x-text="'Sewa Paket ' + (activeReceipt.plan_name || '-') + ' (' + (activeReceipt.duration_label || ((activeReceipt.duration_months || 1) + ' Bulan')) + ')'"></div>
                                        <div class="text-[11px] text-slate-500 font-tabular" x-show="activeReceipt.plan_limits"
                                            x-text="activeReceipt.plan_limits ? ('Maks. ' + activeReceipt.plan_limits.max_outlets + ' Outlet · ' + activeReceipt.plan_limits.max_users + ' Staf · ' + activeReceipt.plan_limits.max_products + ' Produk') : ''"></div>
                                    </td>
                                    <td class="py-3 px-3 text-[11px] font-tabular text-slate-600"
                                        x-text="(activeReceipt.billing_starts_at_formatted || '-') + ' s.d. ' + (activeReceipt.billing_expires_at_formatted || '-')"></td>
                                    <td class="py-3 px-3 text-right font-tabular font-bold text-slate-900" x-text="formatRupiah(activeReceipt.amount)"></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t border-slate-200">
                        <span class="font-bold text-slate-700">TOTAL DIBAYAR</span>
                        <span class="text-lg font-bold font-tabular text-[#0D7A5F]" x-text="formatRupiah(activeReceipt.amount)"></span>
                    </div>

                    <div class="text-[10px] text-slate-400 text-center pt-2 border-t border-dashed border-slate-200">
                        Nota pembayaran ini diterbitkan secara elektronik oleh sistem TANDHA by SEKA GROUP dan sah tanpa tanda tangan basah.
                    </div>
                </div>
            </div>
            <div class="px-5 py-3.5 bg-white border-t border-slate-200 flex justify-end gap-2 shrink-0">
                <button type="button" @click="showSubReceiptModal = false" class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-md text-xs font-medium">Tutup</button>
                <button type="button" @click="window.print()" class="px-4 py-2 bg-[#0D7A5F] hover:bg-[#095C47] text-white rounded-md text-xs font-bold">Cetak / Simpan PDF</button>
            </div>
        </div>
    </div>

    <!-- Modal Overlay Studio: Preview Layar Kasir POS (Desktop & Mobile Portrait + Branch Live Telemetry) -->
    <div x-show="showPosPreviewModal" @click.self="closePosPreviewModal()" @keydown.window.escape="if (showPosPreviewModal) closePosPreviewModal()"
        class="tandha-keep-centered fixed inset-0 bg-[#0D2620]/85 backdrop-blur-xs z-[80] flex items-center justify-center p-2 sm:p-5" x-cloak>
        <div class="tandha-modal-card bg-white rounded-xl w-full max-w-[1440px] h-[93vh] overflow-hidden border flex flex-col">
            <div class="shrink-0 bg-[#0D2620] text-white px-4 sm:px-5 py-3 flex flex-wrap items-center justify-between gap-3 border-b border-[rgba(51,65,85,0.75)]">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-8 h-8 rounded-md bg-[#143B32] border border-[rgba(51,65,85,0.75)] flex items-center justify-center text-[#34D399] shrink-0">
                        <i data-lucide="monitor-smartphone" class="w-4 h-4"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-sm font-bold text-white leading-none">Studio Preview Layar Kasir</span>
                            <span class="px-2 py-0.5 rounded bg-amber-300 text-slate-950 text-[10px] font-bold uppercase tracking-wider">Mode Tinjau Pemilik</span>
                        </div>
                        <p class="text-[11px] text-[#CBD5E1] mt-1 truncate">Simulasikan tampilan kasir cabang pada layar meja maupun perangkat mobile sebelum dipakai kasir.</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 w-full lg:w-auto lg:shrink-0">
                    <!-- Viewport Switcher: Desktop vs HP/Tablet -->
                    <div class="inline-flex bg-[#143B32] border border-[rgba(51,65,85,0.75)] rounded-md p-0.5 text-[11px]">
                        <button type="button" @click="previewDevice = 'desktop'"
                            class="px-2.5 py-1 rounded font-medium inline-flex items-center justify-center gap-1 transition"
                            :class="previewDevice === 'desktop' ? 'bg-[#34D399] text-[#0D2620] font-bold' : 'text-[#CBD5E1] hover:text-white'">
                            <i data-lucide="monitor" class="w-3.5 h-3.5 shrink-0"></i>
                            <span class="hidden sm:inline">Desktop</span>
                        </button>
                        <button type="button" @click="previewDevice = 'mobile'"
                            class="px-2.5 py-1 rounded font-medium inline-flex items-center justify-center gap-1 transition"
                            :class="previewDevice === 'mobile' ? 'bg-[#34D399] text-[#0D2620] font-bold' : 'text-[#CBD5E1] hover:text-white'">
                            <i data-lucide="smartphone" class="w-3.5 h-3.5 shrink-0"></i>
                            <span class="hidden sm:inline">Mobile APK</span>
                        </button>
                    </div>

                    <div x-show="outlets.length > 0" class="relative" @click.outside="if (openDropdown === 'previewOutlet') openDropdown = null">
                        <button type="button" @click="toggleDropdown('previewOutlet')"
                            class="inline-flex items-center justify-center gap-2 h-8 px-3 bg-[#143B32] border border-[rgba(51,65,85,0.75)] hover:border-[#34D399] rounded-md text-xs font-medium text-white transition">
                            <span class="text-[#CBD5E1] hidden sm:inline">Cabang:</span>
                            <span class="font-semibold text-[#34D399] truncate max-w-[150px]" x-text="activePreviewOutletLabel"></span>
                            <svg class="w-3.5 h-3.5 text-[#CBD5E1] shrink-0 transition-transform" :class="openDropdown === 'previewOutlet' ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div x-show="openDropdown === 'previewOutlet'" x-transition class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-60 bg-white border border-slate-200 rounded-lg shadow-xl z-50 py-1 max-h-60 overflow-y-auto custom-scrollbar">
                            <div class="px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 border-b border-slate-100">Pilih Cabang Preview</div>
                            <template x-for="out in outlets" :key="'mprev-' + out.id">
                                <button type="button" @click="selectPosPreviewOutlet(out.id)"
                                    class="w-full px-3 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50"
                                    :class="String(previewModalOutletId) === String(out.id) ? 'bg-slate-50 font-semibold text-emerald-700' : 'text-slate-700'">
                                    <span class="truncate" x-text="out.name"></span>
                                    <span x-show="String(previewModalOutletId) === String(out.id)">✓</span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <button type="button" @click="reloadPosPreview()"
                        class="inline-flex items-center justify-center gap-1.5 h-8 px-3 bg-[#143B32] border border-[rgba(51,65,85,0.75)] hover:border-[#34D399] text-[#CBD5E1] hover:text-white rounded-md text-xs font-medium transition"
                        title="Muat ulang preview cabang">
                        <svg class="w-3.5 h-3.5 shrink-0" :class="previewIframeLoading ? 'animate-spin' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
                        <span class="hidden sm:inline">Muat Ulang</span>
                    </button>
                    <button type="button" @click="closePosPreviewModal()"
                        class="inline-flex items-center justify-center gap-1.5 h-8 px-3.5 bg-[#34D399] hover:bg-[#10B981] text-[#0D2620] rounded-md text-xs font-bold transition">
                        <i data-lucide="x" class="w-3.5 h-3.5 shrink-0"></i>
                        <span>Tutup</span>
                    </button>
                </div>
            </div>
            <!-- Live Config Summary Strip -->
            <div class="shrink-0 bg-slate-50 border-b border-slate-200 px-4 sm:px-5 py-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2 py-0.5 rounded bg-white border border-slate-200 font-semibold text-slate-800 font-tabular" x-text="'Pajak Aktif: ' + activePreviewBranchTax + '%'"></span>
                    <span class="px-2 py-0.5 rounded bg-white border border-slate-200 font-medium" x-text="(activePreviewOutletObj && (activePreviewOutletObj.receipt_header || activePreviewOutletObj.receipt_footer)) ? 'Struk Kustom Cabang' : 'Struk Standar Pusat'"></span>
                    <span class="px-2 py-0.5 rounded font-medium" :class="featureSettingsForm.pos_allow_discount ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500 border border-slate-200'" x-text="featureSettingsForm.pos_allow_discount ? 'Diskon Kasir: Aktif' : 'Diskon Kasir: Nonaktif'"></span>
                    <span class="px-2 py-0.5 rounded font-medium" :class="featureSettingsForm.pos_require_shift ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500 border border-slate-200'" x-text="featureSettingsForm.pos_require_shift ? 'Wajib Buka Shift' : 'Tanpa Shift'"></span>
                </div>
                <span class="text-slate-500 hidden md:inline">Perubahan profil cabang atau tombol fitur langsung terlihat di layar tinjauan ini.</span>
            </div>
            <!-- Stage Frame + Loading Shimmer -->
            <div class="flex-1 min-h-0 bg-slate-100 relative flex items-center justify-center p-2 sm:p-4 overflow-hidden">
                <div x-show="previewIframeLoading" x-transition.opacity class="absolute inset-0 z-10 bg-slate-100/90 flex flex-col items-center justify-center gap-2.5">
                    <svg class="w-6 h-6 animate-spin text-[#0D7A5F]" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"/></svg>
                    <span class="text-xs font-semibold text-slate-700">Memuat layar kasir cabang...</span>
                </div>
                <div :class="previewDevice === 'mobile' ? 'w-full max-w-[440px] h-full rounded-[26px] border-[8px] border-[#0D2620] shadow-2xl bg-white overflow-hidden transition-all duration-200' : 'w-full h-full rounded-lg border border-slate-200 bg-white overflow-hidden transition-all duration-200'">
                    <template x-if="showPosPreviewModal">
                        <iframe :src="posPreviewIframeUrl" @load="finishPosPreviewLoad()" title="Preview Layar Kasir POS" class="w-full h-full border-0 bg-[#F7FAF9]"></iframe>
                    </template>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function localDateOffsetDash(days) {
    const d = new Date();
    d.setDate(d.getDate() + Number(days || 0));
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
}
function dashboardApp() {
    return {
        isBooting: true,
        isFetching: 0,
        isRefreshing: false,
        isSaving: false,
        mobileMenuOpen: false,
        initialServerTab: @json($initialTab ?? ''),
        token: localStorage.getItem('pos_token') || '',
        user: (() => { try { return JSON.parse(localStorage.getItem('pos_user') || '{}') || {}; } catch (_) { localStorage.removeItem('pos_user'); return {}; } })(),
        business: {},
        outlets: [],
        selectedOutletId: '',
        openDropdown: null,
        tab: 'overview',
        tabTitles: {
            overview: 'Ringkasan Bisnis & Analitik',
            products: 'Manajemen Produk, Gambar & Kategori',
            inventory: 'Inventori & Audit Mutasi Stok',
            reports: 'Laporan Penjualan & Laba',
            staff: 'Manajemen Tim, Staf & Kuota Paket',
            outlets: 'Manajemen Outlet & Profil Bisnis',
            settings: 'Pengaturan Fitur Bisnis, Menu & Kasir',
            billing: 'Langganan Paket & Riwayat Tagihan',
            consultation: 'Konsultasi & Request Penambahan Fitur',
            expenses: 'Kas Laci & Biaya Operasional',
            purchases: 'Supplier & Pembelian Stok (PO)',
            locked: 'Akses Modul Terkunci',
            admin_platform: 'Monitoring Platform Pusat',
            cs_inbox: 'Inbox Live Chat Customer Service',
        },
        adminDurationOptions: [
            { days: 7, label: '7 Hari' },
            { days: 14, label: '14 Hari' },
            { days: 30, label: '1 Bln' },
            { days: 90, label: '3 Bln' },
            { days: 180, label: '6 Bln' },
            { days: 365, label: '1 Thn' },
            { days: 730, label: '2 Thn' },
            { days: 1095, label: '3 Thn' },
        ],
        billingLoading: false,
        billingLoaded: false,
        billingSummary: null,
        billingUsage: { outlets_count: 0, users_count: 0, products_count: 0 },
        billingPlans: [],
        billingPeriods: [
            { months: 1, label: '1 Bulan', days: 30 },
            { months: 3, label: '3 Bulan', days: 90 },
            { months: 6, label: '6 Bulan', days: 180 },
            { months: 12, label: '1 Tahun', days: 365 },
            { months: 24, label: '2 Tahun', days: 730 },
            { months: 36, label: '3 Tahun', days: 1095 },
        ],
        billingDurationMonths: 1,
        selectedPlanId: null,
        pendingPayment: null,
        paymentHistory: [],
        billingProjects: [],
        consultationGuard: { can_submit: true, reason: null, weekly_used: 0, weekly_limit: 2, active_whatsapp_url: null },
        submittingRent: false,
        submittingConsult: false,
        checkingPayment: false,
        pollTimer: null,
        showPayActionPopup: false,
        actionPayment: null,
        payActionMenuStyle: 'top: 120px; right: 32px;',
        showSubReceiptModal: false,
        activeReceipt: {},
        payPage: 1,
        payPerPage: 10,
        paySearch: '',
        payStatusFilter: 'all',
        payStatusOptions: [
            { value: 'all', label: 'Semua Status' },
            { value: 'verified', label: 'Verified (Lunas)' },
            { value: 'pending', label: 'Pending' },
            { value: 'rejected', label: 'Rejected' },
        ],
        businessTypeOptions: [
            'F&B / Restoran / Kafe',
            'Retail / Minimarket / Grosir',
            'Apotek / Klinik / Kesehatan',
            'Fashion / Butik',
            'Jasa / Bengkel / Barbershop',
            'Distribusi / Multi-Gudang',
            'Lainnya',
        ],
        scaleOptions: [
            { value: '1 Outlet', label: '1 Outlet' },
            { value: '2-5 Cabang', label: '2–5 Cabang' },
            { value: 'Lebih dari 5 Cabang', label: 'Lebih dari 5 Cabang' },
        ],
        consultTimeSlots: ['09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00'],
        minConsultDate: localDateOffsetDash(3),
        maxConsultDate: localDateOffsetDash(90),
        consultTouchedSector: false,
        consultTouchedScale: false,
        consultForm: {
            business_type: 'F&B / Restoran / Kafe',
            business_type_other: '',
            scale: '1 Outlet',
            phone: '',
            preferred_date: localDateOffsetDash(3),
            preferred_time: '10:00',
            template_gap_notes: '',
        },
        adminSubTab: 'clients',
        adminSubFilter: 'all',
        adminSearch: '',
        adminPage: 1,
        adminPerPage: 10,
        consultSearch: '',
        consultStatusFilter: 'all',
        consultPage: 1,
        consultPerPage: 10,
        consultStatusOptions: [
            { value: 'all', label: 'Semua Status Pengingat' },
            { value: 'wa_pending', label: 'Menunggu WA SEKA GROUP' },
            { value: 'sent_from_sekayasa', label: 'Sudah Terkirim WA (SEKA GROUP)' },
            { value: 'completed', label: 'Selesai / Terjawab' },
        ],
        adminLogBusinessFilter: '',
        adminLogCategoryFilter: 'all',
        adminLogSearch: '',
        adminLogPage: 1,
        adminLogPerPage: 10,
        adminFilterOptions: [
            { value: 'all', label: 'Semua Status Langganan', dot: 'bg-slate-400' },
            { value: 'active', label: 'Langganan Aktif', dot: 'bg-emerald-500' },
            { value: 'trial', label: 'Sedang Uji Coba (Trial)', dot: 'bg-sky-500' },
            { value: 'expiring_soon', label: 'Segera Habis (<= 7 Hari)', dot: 'bg-amber-500' },
            { value: 'expired', label: 'Kedaluwarsa', dot: 'bg-rose-500' },
            { value: 'none', label: 'Belum Berlangganan', dot: 'bg-slate-300' },
            { value: 'suspended', label: 'Login Dibekukan', dot: 'bg-rose-700' },
        ],
        adminLogCategoryOptions: [
            { value: 'all', label: 'Semua Kategori Event' },
            { value: 'errors', label: 'Error, Exception & Void' },
            { value: 'auth', label: 'Login, Gagal Login & Register' },
            { value: 'pos', label: 'Kasir Checkout & Shift' },
            { value: 'admin_billing', label: 'Stok, Langganan & Admin' },
        ],
        adminMetrics: {},
        adminPlans: [],
        adminBusinesses: [],
        adminConsultations: [],
        adminErrorLogs: [],
        adminActivityLogs: [],
        adminRecentTransactions: [],
        csFilter: 'open',
        csSearch: '',
        csChats: [],
        csCounts: { waiting: 0, active: 0, open: 0, resolved: 0, total_unread: 0 },
        activeCsChat: null,
        activeCsMessages: [],
        csReplyInput: '',
        csSendingReply: false,
        csResolving: false,
        csLoadingChats: false,
        csPollTimer: null,
        csTypingClearTimer: null,
        csLastTypingPingAt: 0,
        csIsTypingActive: false,
        csNotifBaselineSynced: false,
        csLastVisitorMsgId: 0,
        csNotifPermission: (typeof Notification !== 'undefined' ? Notification.permission : 'default'),
        csNotifPollTimer: null,
        isStandaloneWebApp: typeof window !== 'undefined' && ((window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || (window.navigator && window.navigator.standalone === true)),
        csReplyTemplates: [
            { id: 'greet', label: 'Sapaan Awal', text: 'Halo Kak {name}, terima kasih telah menghubungi Customer Service TANDHA. Ada yang bisa kami bantu hari ini?' },
            { id: 'register', label: 'Cara Daftar & OTP', text: 'Halo Kak {name}, silakan daftar akun melalui menu Masuk / Daftar (/login?tab=register). Data 38 Provinsi & 514 Kota/Kab. sudah tersedia otomatis. Bila kode OTP belum masuk ke Inbox, mohon cek folder Spam/Promosi atau gunakan Login Google.' },
            { id: 'pricing', label: 'Rincian Paket', text: 'Halo Kak {name}, tersedia 3 paket TANDHA POS:\n• Starter (Rp 99.000/bln): 1 outlet, 2 staf, 150 SKU\n• Business (Rp 199.000/bln): 3 outlet, 6 staf, 1.000 SKU\n• Pro Enterprise (Rp 399.000/bln): 10 outlet, 25 staf, 10.000 SKU\nSelengkapnya dapat dilihat di menu Harga atau diaktifkan lewat Dashboard Billing.' },
            { id: 'apk', label: 'Setup .APK & Printer', text: 'Halo Kak {name}, setelah paket aktif Anda dapat mengunduh installer Android (.APK) atau melihat panduan WebAPK di Dashboard Pemilik. Terminal kasir mendukung cetak printer thermal 58mm/80mm USB maupun Bluetooth.' },
            { id: 'billing', label: 'Konfirmasi Bayar', text: 'Halo Kak {name}, pembayaran yang sudah terverifikasi otomatis mengaktifkan seluruh modul kasir, cabang, serta nota lunas digital di Dashboard → Langganan & Tagihan.' },
            { id: 'consult', label: 'Konsultasi Custom (WA)', text: 'Halo Kak {name}, khusus untuk konsultasi penambahan fitur custom atau penyesuaian alur bisnis, silakan jadwalkan sesi Konsultasi WhatsApp melalui halaman Kontak (/contact) atau tab Konsultasi Fitur.' },
        ],
        csAgentsList: [],
        showCsAgentModal: false,
        newCsAgent: { name: '', email: '', phone: '', password: '' },
        showActionPopup: false,
        actionContext: 'client',
        actionTarget: null,
        actionMenuStyle: 'top: 120px; right: 32px;',
        showClientDetailModal: false,
        clientDetailTab: 'logs',
        selectedClientDetail: { business: { outlets: [] }, subscription_summary: {}, activity_logs: [], users: [], payments: [], transactions: [] },
        extendForm: { plan_id: '', days: 30, status: 'active' },
        showActivateModal: false,
        activateTarget: null,
        activateForm: { plan_id: '', days: 14, status: 'trial' },
        showPosPreviewModal: false,
        previewModalOutletId: '',
        previewModalVersion: 0,
        previewDevice: 'desktop',
        previewIframeLoading: true,
        dashboardData: {},
        salesChartInstance: null,
        profitChartInstance: null,
        productSubTab: 'products',
        productList: [],
        categories: [],
        prodTypeFilter: 'all',
        productSearch: '',
        prodCatFilter: '',
        prodStockFilter: 'all',
        prodStockFilterOptions: [
            { value: 'all', label: 'Semua Kondisi Stok' },
            { value: 'in_stock', label: 'Stok Aman (> 5)' },
            { value: 'low', label: 'Stok Menipis (1–5)' },
            { value: 'empty', label: 'Stok Habis (0)' },
        ],
        ingredientList: [],
        ingredientMovements: [],
        ingSubView: 'stock',
        ingSearch: '',
        showIngredientModal: false,
        ingredientForm: { id: null, name: '', sku: '', unit_name: 'gram', cost_per_unit: 0, min_stock_alert: 0, initial_stock: 0 },
        showIngAdjModal: false,
        ingAdjForm: { outlet_id: '', ingredient_id: '', type: 'adjustment_add', quantity: 10, reason: '' },
        showRecipeModal: false,
        recipeForm: { product_id: null, product_name: '', sell_price: 0, uses_recipe: true, sync_buy_price: true, items: [] },
        catSearch: '',
        catStatusFilter: 'all',
        catStatusFilterOptions: [
            { value: 'all', label: 'Semua Kategori' },
            { value: 'has_products', label: 'Sudah Memiliki Produk' },
            { value: 'empty', label: 'Masih Kosong (0 Produk)' },
        ],
        catPage: 1,
        catPerPage: 10,
        showCategoryModal: false,
        categoryForm: { id: null, name: '', description: '' },
        showCreateProductModal: false,
        newProduct: { name: '', item_type: 'product', uses_recipe: false, category_id: '', sku: '', barcode: '', buy_price: 0, sell_price: 0, initial_stock: 50 },
        newProductFile: null,
        newProductPreview: '',
        showEditProductModal: false,
        editProduct: { id: null, name: '', item_type: 'product', uses_recipe: false, category_id: '', sku: '', barcode: '', buy_price: 0, sell_price: 0 },
        editProductFile: null,
        editProductPreview: '',
        staffMembers: [],
        staffLimits: {},
        staffSearch: '',
        staffRoleFilter: 'all',
        staffOutletFilter: '',
        staffRoleFilterOptions: [
            { value: 'all', label: 'Semua Role Staf' },
            { value: 'owner', label: 'Pemilik (Owner)' },
            { value: 'admin', label: 'Admin (Opsional)' },
            { value: 'cashier', label: 'Kasir POS' },
        ],
        showCreateStaffModal: false,
        newStaff: { name: '', email: '', phone: '', role: 'cashier', outlet_id: '', service_commission_rate: 0, password: '' },
        showEditStaffModal: false,
        editStaff: { id: null, name: '', role: 'cashier', outlet_id: '', service_commission_rate: 0, is_active: true, password: '' },
        showCreateOutletModal: false,
        newOutlet: { name: '', outlet_code: '', city: '', phone: '', address: '' },
        showEditOutletModal: false,
        editOutletForm: {
            id: null,
            name: '',
            outlet_code: '',
            city: '',
            phone: '',
            address: '',
            is_active: true,
            receipt_header: '',
            receipt_footer: '',
            tax_percentage: '',
            service_charge_percentage: 0,
            rounding_mode: 'none',
            feature_overrides: {},
        },
        commissionData: { summary: {}, staff_commissions: [] },
        commissionSearch: '',
        receivablesList: [],
        receivablesTotalDue: 0,
        receivableSearch: '',
        expensesList: [],
        expenseSummary: {},
        expenseTypeFilter: 'all',
        expenseTypeFilterOptions: [
            { value: 'all', label: 'Semua Jenis Kas' },
            { value: 'expense', label: 'Biaya Operasional' },
            { value: 'cash_in', label: 'Kas Masuk Laci' },
            { value: 'cash_out', label: 'Kas Keluar Laci' },
        ],
        expenseGroupFilter: 'all',
        expenseGroupFilterOptions: [
            { value: 'all', label: 'Semua Kelompok Biaya' },
            { value: 'payroll', label: 'Gaji & Tunjangan Karyawan' },
            { value: 'utilities', label: 'Listrik, Air & Internet' },
            { value: 'rent', label: 'Sewa Tempat & Gedung' },
            { value: 'supplies', label: 'Kemasan & Perlengkapan' },
            { value: 'maintenance', label: 'Perawatan & Servis' },
            { value: 'marketing', label: 'Pemasaran & Promosi' },
            { value: 'logistics', label: 'Transportasi & Ongkir' },
            { value: 'tax_admin', label: 'Pajak, Bank & Retribusi' },
            { value: 'other', label: 'Biaya Operasional Lainnya' },
        ],
        expensePresetOptions: [
            { category: 'Gaji Karyawan', cost_group: 'payroll' },
            { category: 'Bonus & Lembur Staf', cost_group: 'payroll' },
            { category: 'Listrik & PLN', cost_group: 'utilities' },
            { category: 'Air (PDAM)', cost_group: 'utilities' },
            { category: 'Internet & Wi-Fi', cost_group: 'utilities' },
            { category: 'Gas & Bahan Bakar', cost_group: 'utilities' },
            { category: 'Sewa Tempat / Ruko', cost_group: 'rent' },
            { category: 'Keamanan & Kebersihan', cost_group: 'rent' },
            { category: 'Kemasan & Perlengkapan', cost_group: 'supplies' },
            { category: 'Perawatan & Servis Alat', cost_group: 'maintenance' },
            { category: 'Pemasaran & Iklan', cost_group: 'marketing' },
            { category: 'Transportasi & Ongkir', cost_group: 'logistics' },
            { category: 'Pajak, Bank & Retribusi', cost_group: 'tax_admin' },
            { category: 'Stok Rusak / Kedaluwarsa', cost_group: 'other' },
            { category: 'Operasional Lainnya', cost_group: 'other' },
        ],
        expensePaymentSourceOptions: [
            { value: 'cash', label: 'Tunai / Kas' },
            { value: 'bank_transfer', label: 'Transfer Bank' },
            { value: 'ewallet', label: 'E-Wallet' },
            { value: 'other', label: 'Lainnya' },
        ],
        expenseSearch: '',
        purchaseSubTab: 'orders',
        poStatusFilter: 'all',
        poStatusFilterOptions: [
            { value: 'all', label: 'Semua Status PO' },
            { value: 'received', label: 'Sudah Diterima' },
            { value: 'ordered', label: 'Menunggu Datang' },
        ],
        purchaseSearch: '',
        suppliersList: [],
        purchasesList: [],
        showTransferModal: false,
        transferForm: { from_outlet_id: '', to_outlet_id: '', product_id: '', quantity: 1, reason: '' },
        showWholesaleModal: false,
        wholesaleForm: { product_id: null, product_name: '', sell_price: 0, tiers: [] },
        showBulkImportModal: false,
        bulkImportFile: null,
        showExpenseModal: false,
        expenseForm: { id: null, outlet_id: '', type: 'expense', category: 'Operasional', cost_group: 'other', amount: 0, payment_source: 'cash', reference_no: '', description: '', expense_date: localDateOffsetDash(0) },
        showSupplierModal: false,
        supplierForm: { name: '', contact_name: '', phone: '', address: '' },
        showPurchaseModal: false,
        purchaseForm: { supplier_id: '', outlet_id: '', status: 'received', sync_buy_price: true, notes: '', items: [] },
        showPayReceivableModal: false,
        payReceivableForm: { transaction_id: null, invoice_number: '', max_due: 0, payment_method: 'cash', amount_paid: 0, reference_number: '' },
        editBusinessMode: false,
        businessForm: { name: '', phone: '', address: '', tax_percentage: 11, receipt_footer: '' },
        businessLogoFile: null,
        businessLogoPreviewUrl: '',
        removeBusinessLogoFlag: false,
        posFocusModeForm: 'both',
        featureSettingsForm: {
            pos_allow_discount: true,
            pos_allow_customer: true,
            pos_allow_notes: true,
            pos_allow_barcode: true,
            pos_allow_history: true,
            pos_allow_void: true,
            pos_require_shift: true,
            pos_show_type_filter: true,
            pos_show_stock_badge: true,
            feature_bom_recipes: true,
            admin_view_dashboard: true,
            admin_manage_products: true,
            admin_manage_categories: true,
            admin_manage_inventory: true,
            admin_manage_ingredients: true,
            admin_view_sales_report: true,
            admin_view_shift_history: true,
            feature_expenses_cashflow: false,
            pos_auto_queue_number: false,
            pos_whatsapp_receipt: false,
            pos_kitchen_ticket: false,
            feature_stock_transfer: false,
            feature_supplier_purchases: false,
            feature_staff_commission: false,
            feature_service_charge: false,
            feature_wholesale_pricing: false,
            feature_export_reports: false,
            feature_bulk_import_products: false,
            feature_split_payment: false,
            feature_customer_receivables: false,
        },
        tieredOptInToggleMeta: [
            { key: 'feature_expenses_cashflow', min_rank: 1, plan_label: 'Starter+', title: 'Pengeluaran Toko & Kas Laci (Laba Bersih)', desc: 'Catat biaya sewa/listrik/operasional serta kas masuk-keluar shift agar muncul laporan Laba Bersih.' },
            { key: 'pos_auto_queue_number', min_rank: 1, plan_label: 'Starter+', title: 'Nomor Pesanan Otomatis (#001)', desc: 'Cetak nomor pesanan harian otomatis (Pesanan #001, #002, dst.) di nota struk kasir.' },
            { key: 'pos_whatsapp_receipt', min_rank: 1, plan_label: 'Starter+', title: 'Kirim Struk Ringkas via WhatsApp', desc: 'Tampilkan tombol cepat kirim rincian struk ke WhatsApp pelanggan di modal struk kasir.' },
            { key: 'pos_kitchen_ticket', min_rank: 1, plan_label: 'Starter+', title: 'Cetak Nota Dapur / Work Order', desc: 'Tombol cetak tiket pesanan ringkas tanpa harga untuk bagian dapur, kapster, atau produksi.' },
            { key: 'feature_stock_transfer', min_rank: 2, plan_label: 'Business+', title: 'Transfer Stok Antar-Cabang', desc: 'Aktifkan menu transfer perpindahan stok barang dari satu cabang ke cabang lainnya.' },
            { key: 'feature_supplier_purchases', min_rank: 2, plan_label: 'Business+', title: 'Pembelian Supplier & Kulakan (PO)', desc: 'Kelola daftar supplier dan catat faktur kulakan stok produk maupun bahan baku.' },
            { key: 'feature_staff_commission', min_rank: 2, plan_label: 'Business+', title: 'Komisi & Pelaksana Layanan Jasa', desc: 'Pilih petugas/kapster/mekanik per item jasa di kasir beserta laporan rekap komisi bulanan.' },
            { key: 'feature_service_charge', min_rank: 2, plan_label: 'Business+', title: 'Biaya Layanan (Service Charge %) & Pembulatan', desc: 'Atur biaya layanan cabang dan pembulatan otomatis total tagihan (Rp 100 / Rp 500).' },
            { key: 'feature_wholesale_pricing', min_rank: 2, plan_label: 'Business+', title: 'Harga Grosir Bertingkat per Produk', desc: 'Harga satuan otomatis turun saat pelanggan membeli dalam kuantitas grosir.' },
            { key: 'feature_export_reports', min_rank: 3, plan_label: 'Pro Enterprise', title: 'Ekspor Laporan Penjualan, Laba, Stok & Shift (CSV)', desc: 'Unduh file CSV/Excel siap olah untuk laporan penjualan, Laba Bersih/HPP, mutasi stok, dan shift.' },
            { key: 'feature_bulk_import_products', min_rank: 3, plan_label: 'Pro Enterprise', title: 'Import Katalog Produk Massal (CSV)', desc: 'Unggah ratusan hingga ribuan SKU produk & jasa sekaligus menggunakan file CSV.' },
            { key: 'feature_split_payment', min_rank: 3, plan_label: 'Pro Enterprise', title: 'Split Payment (2 Metode Bayar di Kasir)', desc: 'Izinkan kasir membagi satu tagihan nota menjadi dua metode bayar (misal Tunai + QRIS).' },
            { key: 'feature_customer_receivables', min_rank: 3, plan_label: 'Pro Enterprise', title: 'DP / Uang Muka & Kasbon Piutang Pelanggan', desc: 'Terima pembayaran sebagian (DP), catat piutang pelanggan, dan terima pelunasan kasbon.' },
        ],
        cashierFeatureToggleMeta: [
            { key: 'pos_require_shift', title: 'Wajib Buka Shift & Kas Awal', desc: 'Kasir harus membuka shift & mengisi modal kas awal laci sebelum transaksi.' },
            { key: 'pos_allow_discount', title: 'Tombol Diskon Transaksi', desc: 'Izinkan kasir memberikan potongan diskon persen atau nominal pada nota.' },
            { key: 'pos_allow_customer', title: 'Pemilih & Tambah Pelanggan', desc: 'Tampilkan pilihan nama pelanggan dan tombol tambah pelanggan di POS.' },
            { key: 'pos_allow_notes', title: 'Kolom Catatan Pesanan / Meja', desc: 'Tampilkan kolom catatan nomor meja atau instruksi pesanan khusus.' },
            { key: 'pos_allow_barcode', title: 'Kotak Scan Barcode Cepat', desc: 'Tampilkan kolom input scan barcode kilat di bagian atas katalog POS.' },
            { key: 'pos_show_type_filter', title: 'Filter Cepat Produk / Jasa di Kasir', desc: 'Tampilkan tombol filter Semua / Produk / Jasa saat mode gabungan aktif.' },
            { key: 'pos_show_stock_badge', title: 'Badge Info Stok / Porsi di Kartu Kasir', desc: 'Tampilkan sisa stok, porsi resep, atau label Jasa pada kartu katalog POS.' },
            { key: 'pos_allow_history', title: 'Menu Riwayat Transaksi Kasir', desc: 'Izinkan kasir membuka riwayat transaksi outlet & cetak ulang struk.' },
            { key: 'pos_allow_void', title: 'Tombol Void / Batalkan Transaksi', desc: 'Izinkan kasir membatalkan transaksi yang sudah dibayar dari riwayat kasir.' },
        ],
        adminFeatureToggleMeta: [
            { key: 'admin_view_dashboard', title: 'Akses Menu Ringkasan & Analitik', desc: 'Tampilkan menu dashboard omset harian dan grafik tren untuk Admin.' },
            { key: 'admin_manage_products', title: 'Kelola Data Item, Jasa & Gambar', desc: 'Izinkan Admin menambah, mengubah harga jual/stok awal, dan mengarsipkan item.' },
            { key: 'admin_manage_categories', title: 'Kelola Kategori Kustom', desc: 'Izinkan Admin membuat, mengubah, dan menghapus kategori bisnis.' },
            { key: 'admin_manage_inventory', title: 'Kelola Inventori & Penyesuaian Stok', desc: 'Izinkan Admin memantau mutasi stok dan melakukan opname penyesuaian stok.' },
            { key: 'admin_manage_ingredients', title: 'Kelola Bahan Baku & Resep (BoM)', desc: 'Izinkan Admin kelola stok bahan mentah & susun takaran resep (HPP tetap tersembunyi).' },
            { key: 'admin_view_sales_report', title: 'Laporan Transaksi Penjualan', desc: 'Izinkan Admin melihat daftar penjualan outlet (nominal laba Owner tetap tersembunyi).' },
            { key: 'admin_view_shift_history', title: 'Riwayat Buka/Tutup Shift Kasir', desc: 'Izinkan Admin memantau histori kas awal, kas aktual, dan selisih shift kasir.' },
        ],
        stockMovements: [],
        invSearch: '',
        invTypeFilter: 'all',
        invProdFilter: '',
        invTypeFilterOptions: [
            { value: 'all', label: 'Semua Jenis Mutasi' },
            { value: 'adjustment_add', label: 'Penambahan Stok (+)' },
            { value: 'adjustment_sub', label: 'Pengurangan Stok (-)' },
            { value: 'purchase_in', label: 'Kulakan PO (+)' },
            { value: 'transfer_in', label: 'Transfer Masuk (+)' },
            { value: 'transfer_out', label: 'Transfer Keluar (-)' },
            { value: 'sale', label: 'Penjualan Kasir (-)' },
            { value: 'void', label: 'Void / Batal Nota (+)' },
            { value: 'initial', label: 'Stok Awal' },
        ],
        showAdjustmentModal: false,
        adjOutletId: '',
        adjProduct: '',
        adjType: 'adjustment_add',
        adjQty: 10,
        adjReason: '',
        reportStartDate: (() => { const d = new Date(); d.setDate(1); return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().split('T')[0]; })(),
        reportEndDate: (() => { const d = new Date(); return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().split('T')[0]; })(),
        reportSubTab: 'summary',
        repSearch: '',
        repPayFilter: 'all',
        repPayFilterOptions: [
            { value: 'all', label: 'Semua Pembayaran' },
            { value: 'cash', label: 'Tunai (Cash)' },
            { value: 'qris', label: 'QRIS' },
            { value: 'transfer', label: 'Transfer Bank' },
            { value: 'ewallet', label: 'E-Wallet' },
        ],
        shiftSearch: '',
        shiftStatusFilter: 'all',
        shiftStatusFilterOptions: [
            { value: 'all', label: 'Semua Status Shift' },
            { value: 'open', label: 'Sedang Buka (Aktif)' },
            { value: 'closed', label: 'Sudah Ditutup' },
        ],
        profitData: {},
        salesReportData: {},
        shiftHistory: [],
        prodPage: 1,
        prodPerPage: 10,
        invPage: 1,
        invPerPage: 10,
        repPage: 1,
        repPerPage: 10,
        staffPage: 1,
        staffPerPage: 10,
        shiftPage: 1,
        shiftPerPage: 10,

        defaultFeatureSettings() {
            return {
                pos_allow_discount: true,
                pos_allow_customer: true,
                pos_allow_notes: true,
                pos_allow_barcode: true,
                pos_allow_history: true,
                pos_allow_void: true,
                pos_require_shift: true,
                pos_show_type_filter: true,
                pos_show_stock_badge: true,
                feature_bom_recipes: true,
                admin_view_dashboard: true,
                admin_manage_products: true,
                admin_manage_categories: true,
                admin_manage_inventory: true,
                admin_manage_ingredients: true,
                admin_view_sales_report: true,
                admin_view_shift_history: true,
                feature_expenses_cashflow: false,
                pos_auto_queue_number: false,
                pos_whatsapp_receipt: false,
                pos_kitchen_ticket: false,
                feature_stock_transfer: false,
                feature_supplier_purchases: false,
                feature_staff_commission: false,
                feature_service_charge: false,
                feature_wholesale_pricing: false,
                feature_export_reports: false,
                feature_bulk_import_products: false,
                feature_split_payment: false,
                feature_customer_receivables: false,
            };
        },
        isPlanFeatureEligible(key) {
            const sum = this.business && this.business.subscription_summary;
            if (sum && sum.eligible_features && sum.eligible_features[key] !== undefined) {
                return Boolean(sum.eligible_features[key]);
            }
            const meta = (this.tieredOptInToggleMeta || []).find((m) => m.key === key);
            if (!meta) return true;
            const rank = Number((sum && sum.plan_tier_rank) || 0);
            return rank >= Number(meta.min_rank || 1);
        },
        isOptInFeatureActive(key) {
            return this.isPlanFeatureEligible(key) && this.isModuleEnabled(key);
        },
        hasFeature(key) {
            if (!this.user || this.user.role === 'owner' || this.user.role === 'superadmin') return true;
            const settings = (this.business && this.business.feature_settings) ? this.business.feature_settings : {};
            return settings[key] === undefined ? true : Boolean(settings[key]);
        },
        isModuleEnabled(key) {
            const settings = (this.business && this.business.feature_settings) ? this.business.feature_settings : {};
            return settings[key] === undefined ? true : Boolean(settings[key]);
        },
        get businessFocusMode() {
            const mode = this.business && this.business.pos_focus_mode;
            return ['product', 'service', 'both'].includes(mode) ? mode : 'both';
        },
        get isBomModuleActive() {
            return this.businessFocusMode !== 'service' && this.isModuleEnabled('feature_bom_recipes');
        },
        get canManageIngredients() {
            return this.isBomModuleActive && Boolean(this.user && (this.user.role === 'owner' || this.hasFeature('admin_manage_ingredients')));
        },
        get stockableProductsList() {
            return (this.productList || []).filter((p) => p.item_type !== 'service' && !p.uses_active_recipe && !p.uses_recipe);
        },
        formatMovementType(type) {
            const labels = {
                adjustment_add: 'Penambahan (+)',
                adjustment_sub: 'Pengurangan (-)',
                purchase_in: 'Kulakan PO',
                transfer_in: 'Transfer Masuk',
                transfer_out: 'Transfer Keluar',
                sale: 'Penjualan POS',
                void: 'Void Nota (+)',
                refund: 'Refund (+)',
                initial: 'Stok Awal',
            };
            return labels[type] || String(type || '-').replace(/_/g, ' ');
        },
        movementBadgeClass(type) {
            if (['adjustment_add', 'purchase_in', 'transfer_in', 'void', 'refund', 'initial'].includes(type)) {
                return 'bg-emerald-50 text-[#0D7A5F] border border-emerald-200';
            }
            if (type === 'transfer_out') {
                return 'bg-amber-50 text-amber-800 border border-amber-200';
            }
            return 'bg-rose-50 text-rose-700 border border-rose-200';
        },
        get overviewPl() {
            return (this.dashboardData && this.dashboardData.monthly_profit_loss) ? this.dashboardData.monthly_profit_loss : {};
        },
        get plSummary() {
            return (this.profitData && this.profitData.summary) ? this.profitData.summary : {};
        },
        get plExpenseGroups() {
            return (this.profitData && Array.isArray(this.profitData.expense_by_group)) ? this.profitData.expense_by_group : [];
        },
        get plExpenseCategories() {
            return (this.profitData && Array.isArray(this.profitData.expense_by_category)) ? this.profitData.expense_by_category : [];
        },
        get plOutletBreakdown() {
            return (this.profitData && Array.isArray(this.profitData.outlet_breakdown)) ? this.profitData.outlet_breakdown : [];
        },
        get activeExpenseTypeLabel() {
            const f = (this.expenseTypeFilterOptions || []).find((o) => o.value === this.expenseTypeFilter);
            return f ? f.label : 'Semua Jenis Kas';
        },
        get activeExpenseGroupLabel() {
            const f = (this.expenseGroupFilterOptions || []).find((o) => o.value === this.expenseGroupFilter);
            return f ? f.label : 'Semua Kelompok Biaya';
        },
        get selectedExpenseGroupLabel() {
            const f = (this.expenseGroupFilterOptions || []).find((o) => o.value === this.expenseForm.cost_group);
            return f ? f.label : 'Biaya Operasional Lainnya';
        },
        expenseTabGroupTotal(groupKey) {
            const groups = (this.expenseSummary && Array.isArray(this.expenseSummary.by_cost_group)) ? this.expenseSummary.by_cost_group : [];
            const found = groups.find((g) => g.cost_group === groupKey);
            return found ? Number(found.total || 0) : 0;
        },
        get filteredExpensesList() {
            const q = (this.expenseSearch || '').trim().toLowerCase();
            return (this.expensesList || []).filter((ex) => {
                if (this.expenseTypeFilter !== 'all' && ex.type !== this.expenseTypeFilter) return false;
                if (this.expenseGroupFilter !== 'all' && (ex.cost_group || 'other') !== this.expenseGroupFilter) return false;
                if (!q) return true;
                return (ex.category || '').toLowerCase().includes(q) ||
                    (ex.cost_group_label || '').toLowerCase().includes(q) ||
                    (ex.description || '').toLowerCase().includes(q) ||
                    ((ex.outlet && ex.outlet.name) || '').toLowerCase().includes(q) ||
                    ((ex.user && ex.user.name) || '').toLowerCase().includes(q);
            });
        },
        get activePoStatusLabel() {
            const f = (this.poStatusFilterOptions || []).find((o) => o.value === this.poStatusFilter);
            return f ? f.label : 'Semua Status PO';
        },
        get filteredPurchasesList() {
            const q = (this.purchaseSearch || '').trim().toLowerCase();
            return (this.purchasesList || []).filter((po) => {
                if (this.poStatusFilter !== 'all' && po.status !== this.poStatusFilter) return false;
                if (!q) return true;
                const itemNames = (po.items || []).map((it) => ((it.product && it.product.name) || (it.ingredient && it.ingredient.name) || '').toLowerCase()).join(' ');
                return (po.po_number || '').toLowerCase().includes(q) ||
                    ((po.supplier && po.supplier.name) || '').toLowerCase().includes(q) ||
                    ((po.outlet && po.outlet.name) || '').toLowerCase().includes(q) ||
                    itemNames.includes(q);
            });
        },
        get filteredSuppliersList() {
            const q = (this.purchaseSearch || '').trim().toLowerCase();
            return (this.suppliersList || []).filter((sp) => {
                if (!q) return true;
                return (sp.name || '').toLowerCase().includes(q) ||
                    (sp.contact_name || '').toLowerCase().includes(q) ||
                    (sp.phone || '').toLowerCase().includes(q) ||
                    (sp.address || '').toLowerCase().includes(q);
            });
        },
        get filteredCommissionRows() {
            const q = (this.commissionSearch || '').trim().toLowerCase();
            return ((this.commissionData && this.commissionData.staff_commissions) || []).filter((cm) => {
                if (!q) return true;
                return (cm.staff_name || '').toLowerCase().includes(q) ||
                    (cm.job_title || '').toLowerCase().includes(q);
            });
        },
        get filteredReceivablesList() {
            const q = (this.receivableSearch || '').trim().toLowerCase();
            return (this.receivablesList || []).filter((rc) => {
                if (!q) return true;
                return (rc.invoice_number || '').toLowerCase().includes(q) ||
                    ((rc.customer && rc.customer.name) || '').toLowerCase().includes(q) ||
                    ((rc.customer && rc.customer.phone) || '').toLowerCase().includes(q);
            });
        },
        get selectedTransferFromLabel() {
            const o = (this.outlets || []).find((x) => String(x.id) === String(this.transferForm.from_outlet_id));
            return o ? o.name : 'Pilih Cabang Asal';
        },
        get selectedTransferToLabel() {
            const o = (this.outlets || []).find((x) => String(x.id) === String(this.transferForm.to_outlet_id));
            return o ? o.name : 'Pilih Cabang Tujuan';
        },
        get selectedTransferProductLabel() {
            const p = (this.stockableProductsList || []).find((x) => String(x.id) === String(this.transferForm.product_id));
            return p ? p.name : 'Pilih Produk Fisik';
        },
        get selectedExpenseOutletLabel() {
            const o = (this.outlets || []).find((x) => String(x.id) === String(this.expenseForm.outlet_id));
            return o ? o.name : 'Pilih Outlet';
        },
        get selectedPurchaseSupplierLabel() {
            const s = (this.suppliersList || []).find((x) => String(x.id) === String(this.purchaseForm.supplier_id));
            return s ? s.name : '-- Pilih Supplier --';
        },
        get selectedPurchaseOutletLabel() {
            const o = (this.outlets || []).find((x) => String(x.id) === String(this.purchaseForm.outlet_id));
            return o ? o.name : 'Pilih Outlet';
        },
        get purchaseLiveTotal() {
            return (this.purchaseForm.items || []).reduce((sum, it) => sum + (Number(it.quantity || 0) * Number(it.buy_price || 0)), 0);
        },
        getPageNumbers(current, total) {
            const t = Math.max(1, Number(total || 1));
            const c = Math.min(Math.max(1, Number(current || 1)), t);
            if (t <= 7) return Array.from({ length: t }, (_, i) => i + 1);
            const pages = [1];
            if (c > 3) pages.push('...');
            for (let i = Math.max(2, c - 1); i <= Math.min(t - 1, c + 1); i++) pages.push(i);
            if (c < t - 2) pages.push('...');
            pages.push(t);
            return pages;
        },

        get selectedCreateProdCatLabel() {
            if (!this.newProduct.category_id) return this.categories.length === 0 ? 'Belum ada kategori' : 'Tanpa Kategori';
            const f = this.categories.find((c) => String(c.id) === String(this.newProduct.category_id));
            return f ? f.name : (this.categories.length === 0 ? 'Belum ada kategori' : 'Tanpa Kategori');
        },
        get selectedEditProdCatLabel() {
            if (!this.editProduct.category_id) return this.categories.length === 0 ? 'Belum ada kategori' : 'Tanpa Kategori';
            const f = this.categories.find((c) => String(c.id) === String(this.editProduct.category_id));
            return f ? f.name : (this.categories.length === 0 ? 'Belum ada kategori' : 'Tanpa Kategori');
        },
        get selectedCreateStaffOutletLabel() {
            const f = this.outlets.find((o) => String(o.id) === String(this.newStaff.outlet_id));
            return f ? f.name : (this.outlets[0] ? this.outlets[0].name : 'Pilih Outlet');
        },
        get selectedEditStaffOutletLabel() {
            const f = this.outlets.find((o) => String(o.id) === String(this.editStaff.outlet_id));
            return f ? f.name : (this.outlets[0] ? this.outlets[0].name : 'Pilih Outlet');
        },
        get activeProdCatFilterLabel() {
            if (!this.prodCatFilter) return 'Semua Kategori';
            if (this.prodCatFilter === 'none') return 'Belum Dikategorikan';
            const found = this.categories.find((c) => String(c.id) === String(this.prodCatFilter));
            return found ? found.name : 'Semua Kategori';
        },
        get activeProdStockFilterLabel() {
            const f = this.prodStockFilterOptions.find((o) => o.value === this.prodStockFilter);
            return f ? f.label : 'Semua Kondisi Stok';
        },
        get filteredProductsList() {
            const q = (this.productSearch || '').trim().toLowerCase();
            return this.productList.filter((p) => {
                if (this.businessFocusMode === 'both' && this.prodTypeFilter !== 'all') {
                    const pType = p.item_type || 'product';
                    if (pType !== this.prodTypeFilter) return false;
                }
                if (this.prodCatFilter === 'none' && p.category_id) return false;
                if (this.prodCatFilter && this.prodCatFilter !== 'none' && String(p.category_id || '') !== String(this.prodCatFilter)) return false;
                if (this.businessFocusMode !== 'service' && this.prodStockFilter !== 'all') {
                    if (p.item_type === 'service') return false;
                    const stock = Number(p.current_stock || 0);
                    if (this.prodStockFilter === 'in_stock' && stock <= 5) return false;
                    if (this.prodStockFilter === 'low' && (stock <= 0 || stock > 5)) return false;
                    if (this.prodStockFilter === 'empty' && stock > 0) return false;
                }
                if (!q) return true;
                return (p.name || '').toLowerCase().includes(q) ||
                    (p.sku || '').toLowerCase().includes(q) ||
                    (p.barcode || '').toLowerCase().includes(q) ||
                    ((p.category && p.category.name) || '').toLowerCase().includes(q);
            });
        },
        get filteredIngredientsList() {
            const q = (this.ingSearch || '').trim().toLowerCase();
            return (this.ingredientList || []).filter((ing) => {
                if (!q) return true;
                return (ing.name || '').toLowerCase().includes(q) ||
                    (ing.sku || '').toLowerCase().includes(q) ||
                    (ing.unit_name || '').toLowerCase().includes(q);
            });
        },
        get filteredIngredientMovements() {
            const q = (this.ingSearch || '').trim().toLowerCase();
            return (this.ingredientMovements || []).filter((mv) => {
                if (!q) return true;
                return ((mv.ingredient && mv.ingredient.name) || '').toLowerCase().includes(q) ||
                    (mv.reason || '').toLowerCase().includes(q) ||
                    (mv.type || '').toLowerCase().includes(q) ||
                    ((mv.user && mv.user.name) || '').toLowerCase().includes(q);
            });
        },
        get recipeLiveTotalHpp() {
            return (this.recipeForm.items || []).reduce((sum, row) => {
                const ing = (this.ingredientList || []).find((i) => String(i.id) === String(row.ingredient_id));
                const qty = Number(row.quantity_required || 0);
                if (!ing || qty <= 0) return sum;
                return sum + (Number(ing.cost_per_unit || 0) * qty);
            }, 0);
        },
        get recipeLiveMinPortions() {
            const validRows = (this.recipeForm.items || []).filter((r) => r.ingredient_id && Number(r.quantity_required || 0) > 0);
            if (validRows.length === 0) return 0;
            let minPortions = null;
            for (const row of validRows) {
                const ing = (this.ingredientList || []).find((i) => String(i.id) === String(row.ingredient_id));
                const stock = ing ? Number(ing.current_stock || 0) : 0;
                const p = Math.floor((stock + 0.00001) / Number(row.quantity_required));
                minPortions = minPortions === null ? p : Math.min(minPortions, p);
            }
            return Math.max(0, minPortions ?? 0);
        },
        get prodTotalPages() { return Math.max(1, Math.ceil(this.filteredProductsList.length / this.prodPerPage)); },
        get paginatedProducts() {
            const s = (Math.min(this.prodPage, this.prodTotalPages) - 1) * this.prodPerPage;
            return this.filteredProductsList.slice(s, s + this.prodPerPage);
        },
        get prodPaginationRangeLabel() {
            const total = this.filteredProductsList.length;
            if (total === 0) return '0 produk';
            const safe = Math.min(this.prodPage, this.prodTotalPages);
            return `Menampilkan ${(safe - 1) * this.prodPerPage + 1}–${Math.min(total, safe * this.prodPerPage)} dari ${total} produk`;
        },
        get activeCatStatusFilterLabel() {
            const f = this.catStatusFilterOptions.find((o) => o.value === this.catStatusFilter);
            return f ? f.label : 'Semua Kategori';
        },
        get filteredCategoriesList() {
            const q = (this.catSearch || '').trim().toLowerCase();
            return this.categories.filter((c) => {
                const count = Number(c.products_count ?? (c.products ? c.products.length : 0));
                if (this.catStatusFilter === 'has_products' && count === 0) return false;
                if (this.catStatusFilter === 'empty' && count > 0) return false;
                if (!q) return true;
                const prodNames = (c.products || []).map((cp) => (cp.name || '').toLowerCase()).join(' ');
                return (c.name || '').toLowerCase().includes(q) ||
                    (c.description || '').toLowerCase().includes(q) ||
                    prodNames.includes(q);
            });
        },
        get catTotalPages() { return Math.max(1, Math.ceil(this.filteredCategoriesList.length / this.catPerPage)); },
        get paginatedCategories() {
            const s = (Math.min(this.catPage, this.catTotalPages) - 1) * this.catPerPage;
            return this.filteredCategoriesList.slice(s, s + this.catPerPage);
        },
        get catPaginationRangeLabel() {
            const total = this.filteredCategoriesList.length;
            if (total === 0) return '0 kategori';
            const safe = Math.min(this.catPage, this.catTotalPages);
            return `Menampilkan ${(safe - 1) * this.catPerPage + 1}–${Math.min(total, safe * this.catPerPage)} dari ${total} kategori`;
        },
        get activeInvTypeLabel() {
            const f = this.invTypeFilterOptions.find((o) => o.value === this.invTypeFilter);
            return f ? f.label : 'Semua Jenis Mutasi';
        },
        get activeInvProdLabel() {
            if (!this.invProdFilter) return 'Semua Produk';
            const f = this.productList.find((p) => String(p.id) === String(this.invProdFilter));
            return f ? f.name : 'Semua Produk';
        },
        get filteredMovements() {
            const q = (this.invSearch || '').trim().toLowerCase();
            return this.stockMovements.filter((m) => {
                if (this.invTypeFilter !== 'all' && m.type !== this.invTypeFilter) return false;
                if (this.invProdFilter && String(m.product_id || (m.product ? m.product.id : '')) !== String(this.invProdFilter)) return false;
                if (!q) return true;
                return ((m.product && m.product.name) || '').toLowerCase().includes(q) ||
                    (m.reason || '').toLowerCase().includes(q) ||
                    (m.type || '').toLowerCase().includes(q) ||
                    ((m.user && m.user.name) || '').toLowerCase().includes(q);
            });
        },
        get invTotalPages() { return Math.max(1, Math.ceil(this.filteredMovements.length / this.invPerPage)); },
        get paginatedMovements() {
            const s = (Math.min(this.invPage, this.invTotalPages) - 1) * this.invPerPage;
            return this.filteredMovements.slice(s, s + this.invPerPage);
        },
        get invPaginationRangeLabel() {
            const total = this.filteredMovements.length;
            if (total === 0) return '0 mutasi';
            const safe = Math.min(this.invPage, this.invTotalPages);
            return `Menampilkan ${(safe - 1) * this.invPerPage + 1}–${Math.min(total, safe * this.invPerPage)} dari ${total} mutasi`;
        },
        get activeReportRows() {
            if (this.user && this.user.role === 'owner') return this.profitData.products || [];
            if (Array.isArray(this.salesReportData.transactions)) return this.salesReportData.transactions;
            return (this.salesReportData.transactions && this.salesReportData.transactions.data) ? this.salesReportData.transactions.data : [];
        },
        get activeRepPayLabel() {
            const f = this.repPayFilterOptions.find((o) => o.value === this.repPayFilter);
            return f ? f.label : 'Semua Pembayaran';
        },
        get filteredReportRows() {
            const q = (this.repSearch || '').trim().toLowerCase();
            return this.activeReportRows.filter((row) => {
                if (this.user && this.user.role === 'admin' && this.repPayFilter !== 'all') {
                    const pm = (row.payment && row.payment.payment_method) ? String(row.payment.payment_method).toLowerCase() : '';
                    if (pm !== this.repPayFilter) return false;
                }
                if (!q) return true;
                if (this.user && this.user.role === 'owner') {
                    return (row.product_name || '').toLowerCase().includes(q);
                }
                return (row.invoice_number || '').toLowerCase().includes(q) ||
                    ((row.cashier && row.cashier.name) || '').toLowerCase().includes(q) ||
                    ((row.outlet && row.outlet.name) || '').toLowerCase().includes(q);
            });
        },
        get repTotalPages() { return Math.max(1, Math.ceil(this.filteredReportRows.length / this.repPerPage)); },
        get paginatedReportRows() {
            const s = (Math.min(this.repPage, this.repTotalPages) - 1) * this.repPerPage;
            return this.filteredReportRows.slice(s, s + this.repPerPage);
        },
        get repPaginationRangeLabel() {
            const total = this.filteredReportRows.length;
            if (total === 0) return '0 baris';
            const safe = Math.min(this.repPage, this.repTotalPages);
            return `Menampilkan ${(safe - 1) * this.repPerPage + 1}–${Math.min(total, safe * this.repPerPage)} dari ${total} data`;
        },
        get activeStaffRoleFilterLabel() {
            const f = this.staffRoleFilterOptions.find((o) => o.value === this.staffRoleFilter);
            return f ? f.label : 'Semua Role Staf';
        },
        get activeStaffOutletFilterLabel() {
            if (!this.staffOutletFilter) return 'Semua Outlet';
            const f = this.outlets.find((o) => String(o.id) === String(this.staffOutletFilter));
            return f ? f.name : 'Semua Outlet';
        },
        get filteredStaffMembers() {
            const q = (this.staffSearch || '').trim().toLowerCase();
            return this.staffMembers.filter((m) => {
                if (this.staffRoleFilter !== 'all' && m.role !== this.staffRoleFilter) return false;
                if (this.staffOutletFilter && String(m.outlet_id || '') !== String(this.staffOutletFilter)) return false;
                if (!q) return true;
                return (m.name || '').toLowerCase().includes(q) ||
                    (m.email || '').toLowerCase().includes(q) ||
                    (m.phone || '').toLowerCase().includes(q);
            });
        },
        get staffTotalPages() { return Math.max(1, Math.ceil(this.filteredStaffMembers.length / this.staffPerPage)); },
        get paginatedStaffMembers() {
            const s = (Math.min(this.staffPage, this.staffTotalPages) - 1) * this.staffPerPage;
            return this.filteredStaffMembers.slice(s, s + this.staffPerPage);
        },
        get staffPaginationRangeLabel() {
            const total = this.filteredStaffMembers.length;
            if (total === 0) return '0 pengguna';
            const safe = Math.min(this.staffPage, this.staffTotalPages);
            return `Menampilkan ${(safe - 1) * this.staffPerPage + 1}–${Math.min(total, safe * this.staffPerPage)} dari ${total} akun`;
        },
        get activeShiftStatusLabel() {
            const f = this.shiftStatusFilterOptions.find((o) => o.value === this.shiftStatusFilter);
            return f ? f.label : 'Semua Status Shift';
        },
        get filteredShiftHistory() {
            const q = (this.shiftSearch || '').trim().toLowerCase();
            return this.shiftHistory.filter((sh) => {
                if (this.shiftStatusFilter !== 'all' && sh.status !== this.shiftStatusFilter) return false;
                if (!q) return true;
                return ((sh.cashier && sh.cashier.name) || '').toLowerCase().includes(q) ||
                    ((sh.outlet && sh.outlet.name) || '').toLowerCase().includes(q) ||
                    (sh.notes || '').toLowerCase().includes(q);
            });
        },
        get shiftTotalPages() { return Math.max(1, Math.ceil(this.filteredShiftHistory.length / this.shiftPerPage)); },
        get paginatedShiftHistory() {
            const s = (Math.min(this.shiftPage, this.shiftTotalPages) - 1) * this.shiftPerPage;
            return this.filteredShiftHistory.slice(s, s + this.shiftPerPage);
        },
        get shiftPaginationRangeLabel() {
            const total = this.filteredShiftHistory.length;
            if (total === 0) return '0 shift';
            const safe = Math.min(this.shiftPage, this.shiftTotalPages);
            return `Menampilkan ${(safe - 1) * this.shiftPerPage + 1}–${Math.min(total, safe * this.shiftPerPage)} dari ${total} shift`;
        },
        get activeConsultStatusLabel() {
            const f = this.consultStatusOptions.find((o) => o.value === this.consultStatusFilter);
            return f ? f.label : 'Semua Status Pengingat';
        },
        get filteredConsultations() {
            const q = (this.consultSearch || '').trim().toLowerCase();
            return this.adminConsultations.filter((c) => {
                if (this.consultStatusFilter === 'wa_pending' && ['sent_from_sekayasa', 'completed'].includes(String(c.whatsapp_status || ''))) return false;
                if (this.consultStatusFilter === 'sent_from_sekayasa' && String(c.whatsapp_status || '') !== 'sent_from_sekayasa') return false;
                if (this.consultStatusFilter === 'completed' && String(c.whatsapp_status || '') !== 'completed') return false;
                if (!q) return true;
                return (c.business_name || '').toLowerCase().includes(q) ||
                    (c.client_name || '').toLowerCase().includes(q) ||
                    (c.business_type || '').toLowerCase().includes(q) ||
                    (c.phone || '').toLowerCase().includes(q) ||
                    (c.email || '').toLowerCase().includes(q) ||
                    (c.reminder_notes || '').toLowerCase().includes(q) ||
                    (c.template_gap_notes || c.notes || '').toLowerCase().includes(q);
            });
        },
        get consultTotalPages() { return Math.max(1, Math.ceil(this.filteredConsultations.length / this.consultPerPage)); },
        get paginatedConsultations() {
            const s = (Math.min(this.consultPage, this.consultTotalPages) - 1) * this.consultPerPage;
            return this.filteredConsultations.slice(s, s + this.consultPerPage);
        },
        get consultPaginationRangeLabel() {
            const total = this.filteredConsultations.length;
            if (total === 0) return '0 konsultasi';
            const safe = Math.min(this.consultPage, this.consultTotalPages);
            return `Menampilkan ${(safe - 1) * this.consultPerPage + 1}–${Math.min(total, safe * this.consultPerPage)} dari ${total} konsultasi`;
        },

        get activeHeaderTitle() {
            if (this.tab === 'cs_inbox') {
                return 'Inbox Live Chat Customer Service TANDHA';
            }
            if (this.tab === 'admin_platform') {
                const map = {
                    clients: 'Monitoring Semua Klien & Langganan',
                    billing: 'Konsultasi & Request Update Fitur',
                    logs: 'Lacak Error Server & Audit Aktivitas',
                };
                return map[this.adminSubTab] || 'Monitoring Semua Klien';
            }
            return this.tabTitles[this.tab] || 'Dashboard';
        },

        get selectedOutletLabel() {
            if (!this.selectedOutletId) return 'Semua Outlet';
            const found = this.outlets.find((o) => String(o.id) === String(this.selectedOutletId));
            return found ? found.name : 'Semua Outlet';
        },

        get activeFilterOption() {
            return this.adminFilterOptions.find((o) => o.value === this.adminSubFilter) || this.adminFilterOptions[0];
        },

        get activeLogBusinessLabel() {
            if (!this.adminLogBusinessFilter) return 'Semua Bisnis Klien';
            const found = this.adminBusinesses.find((b) => String(b.id) === String(this.adminLogBusinessFilter));
            return found ? found.name : 'Semua Bisnis Klien';
        },

        get activeLogCategoryLabel() {
            const found = this.adminLogCategoryOptions.find((c) => c.value === this.adminLogCategoryFilter);
            return found ? found.label : 'Semua Kategori Event';
        },

        get hasUnlockedWorkspace() {
            if (!this.user) return false;
            if (this.user.role === 'superadmin') return true;
            const sum = this.business && this.business.subscription_summary;
            return Boolean(
                (this.business && (this.business.has_active_subscription || this.business.can_install_apk)) ||
                (sum && (sum.has_active_subscription || sum.can_install_apk))
            );
        },

        get activePreviewOutletLabel() {
            const out = this.activePreviewOutletObj;
            return out ? out.name : 'Outlet Utama';
        },
        get activePreviewOutletObj() {
            const list = this.outlets || [];
            return list.find((o) => String(o.id) === String(this.previewModalOutletId)) || list[0] || null;
        },
        get activePreviewBranchTax() {
            const out = this.activePreviewOutletObj;
            if (out && out.tax_percentage !== null && out.tax_percentage !== undefined) {
                return Number(out.tax_percentage);
            }
            return Number((this.business && this.business.tax_percentage) ?? 11);
        },
        get selectedConsultScaleLabel() {
            const f = this.scaleOptions.find((o) => o.value === this.consultForm.scale);
            return f ? f.label : this.consultForm.scale;
        },
        get activePayStatusLabel() {
            const f = this.payStatusOptions.find((o) => o.value === this.payStatusFilter);
            return f ? f.label : 'Semua Status';
        },
        get filteredBillingHistory() {
            const q = (this.paySearch || '').trim().toLowerCase();
            return this.paymentHistory.filter((ph) => {
                if (this.payStatusFilter !== 'all' && String(ph.status || '') !== this.payStatusFilter) return false;
                if (!q) return true;
                return (ph.invoice_number || '').toLowerCase().includes(q) ||
                    ((ph.plan && ph.plan.name) || ph.plan_name_snapshot || '').toLowerCase().includes(q) ||
                    (ph.status || '').toLowerCase().includes(q);
            });
        },
        get payTotalPages() {
            return Math.max(1, Math.ceil(this.filteredBillingHistory.length / this.payPerPage));
        },
        get paginatedBillingHistory() {
            const safe = Math.min(this.payPage, this.payTotalPages);
            const start = (safe - 1) * this.payPerPage;
            return this.filteredBillingHistory.slice(start, start + this.payPerPage);
        },
        get payPaginationRangeLabel() {
            const total = this.filteredBillingHistory.length;
            if (total === 0) return '0 tagihan';
            const safe = Math.min(this.payPage, this.payTotalPages);
            return `Menampilkan ${(safe - 1) * this.payPerPage + 1}–${Math.min(total, safe * this.payPerPage)} dari ${total} tagihan`;
        },
        get selectedBillingPlanObj() {
            return (this.billingPlans || []).find((p) => String(p.id) === String(this.selectedPlanId)) || null;
        },
        get selectedBillingPeriodObj() {
            return (this.billingPeriods || []).find((p) => Number(p.months) === Number(this.billingDurationMonths)) || { months: 1, label: '1 Bulan', days: 30 };
        },
        get selectedBillingPeriodLabel() {
            return this.selectedBillingPeriodObj ? this.selectedBillingPeriodObj.label : '1 Bulan';
        },
        get selectedPlanSummaryText() {
            const pl = this.selectedBillingPlanObj;
            return pl ? `Paket ${pl.name}` : 'Pilih Paket';
        },
        get computedBillingAmount() {
            const pl = this.selectedBillingPlanObj;
            const months = Number(this.billingDurationMonths || 1);
            return pl ? Number(pl.price_monthly || 0) * months : 0;
        },
        get selectedAdjOutletLabel() {
            const found = this.outlets.find((o) => String(o.id) === String(this.adjOutletId));
            return found ? found.name : 'Pilih Outlet Cabang';
        },
        get selectedAdjProductLabel() {
            const found = this.stockableProductsList.find((p) => String(p.id) === String(this.adjProduct));
            return found ? `${found.name} (Stok: ${found.current_stock})` : 'Pilih Produk';
        },

        get filteredAdminBusinesses() {
            const q = (this.adminSearch || '').trim().toLowerCase();
            return this.adminBusinesses.filter((b) => {
                const subStatus = b.subscription_summary ? b.subscription_summary.lifecycle_status : 'none';
                if (this.adminSubFilter === 'suspended' && b.is_active) return false;
                if (this.adminSubFilter !== 'all' && this.adminSubFilter !== 'suspended' && subStatus !== this.adminSubFilter) return false;
                if (!q) return true;
                return (b.name || '').toLowerCase().includes(q) ||
                    (b.owner_name || '').toLowerCase().includes(q) ||
                    (b.email || '').toLowerCase().includes(q) ||
                    (b.city || '').toLowerCase().includes(q) ||
                    (b.business_category || '').toLowerCase().includes(q) ||
                    ((b.subscription_summary && b.subscription_summary.plan_name) || '').toLowerCase().includes(q);
            });
        },

        get adminTotalPages() {
            return Math.max(1, Math.ceil(this.filteredAdminBusinesses.length / this.adminPerPage));
        },

        get paginatedAdminBusinesses() {
            const safePage = Math.min(this.adminPage, this.adminTotalPages);
            const start = (safePage - 1) * this.adminPerPage;
            return this.filteredAdminBusinesses.slice(start, start + this.adminPerPage);
        },

        get adminPaginationRangeLabel() {
            const total = this.filteredAdminBusinesses.length;
            if (total === 0) return '0 klien';
            const safePage = Math.min(this.adminPage, this.adminTotalPages);
            const from = (safePage - 1) * this.adminPerPage + 1;
            const to = Math.min(total, safePage * this.adminPerPage);
            return `Menampilkan ${from}–${to} dari ${total} klien`;
        },

        get filteredAdminActivityLogs() {
            const bizId = this.adminLogBusinessFilter ? String(this.adminLogBusinessFilter) : '';
            const cat = this.adminLogCategoryFilter || 'all';
            const q = (this.adminLogSearch || '').trim().toLowerCase();
            const categoryMap = {
                errors: ['login_failed', 'pos_checkout_failed', 'pos_void_transaction', 'system_exception'],
                auth: ['register_business', 'login_success', 'login_failed', 'logout'],
                pos: ['pos_checkout', 'pos_checkout_failed', 'pos_void_transaction', 'shift_opened', 'shift_closed'],
                admin_billing: ['inventory_adjusted', 'inventory_transferred', 'subscription_invoice_created', 'custom_consultation_submitted', 'admin_extend_subscription', 'admin_activate_business', 'admin_suspend_business', 'admin_delete_business'],
            };
            return this.adminActivityLogs.filter((log) => {
                if (bizId && String(log.business_id || '') !== bizId) return false;
                if (cat !== 'all' && !(categoryMap[cat] || []).includes(log.action)) return false;
                if (!q) return true;
                return (log.action || '').toLowerCase().includes(q) ||
                    ((log.business && log.business.name) || '').toLowerCase().includes(q) ||
                    ((log.user && log.user.name) || '').toLowerCase().includes(q) ||
                    ((log.user && log.user.email) || '').toLowerCase().includes(q) ||
                    (log.ip_address || '').toLowerCase().includes(q) ||
                    JSON.stringify(log.payload || {}).toLowerCase().includes(q);
            });
        },

        get adminLogTotalPages() {
            return Math.max(1, Math.ceil(this.filteredAdminActivityLogs.length / this.adminLogPerPage));
        },

        get paginatedAdminActivityLogs() {
            const safePage = Math.min(this.adminLogPage, this.adminLogTotalPages);
            const start = (safePage - 1) * this.adminLogPerPage;
            return this.filteredAdminActivityLogs.slice(start, start + this.adminLogPerPage);
        },

        get adminLogPaginationRangeLabel() {
            const total = this.filteredAdminActivityLogs.length;
            if (total === 0) return '0 log';
            const safePage = Math.min(this.adminLogPage, this.adminLogTotalPages);
            const from = (safePage - 1) * this.adminLogPerPage + 1;
            const to = Math.min(total, safePage * this.adminLogPerPage);
            return `Menampilkan ${from}–${to} dari ${total} log`;
        },

        toggleDropdown(name) {
            this.openDropdown = this.openDropdown === name ? null : name;
        },

        get actionTargetTitle() {
            if (!this.actionTarget) return '';
            if (this.actionContext === 'consultation') return this.actionTarget.business_name || this.actionTarget.client_name || '-';
            return this.actionTarget.name || '-';
        },

        get actionTargetSubtitle() {
            const t = this.actionTarget;
            if (!t) return '';
            if (this.actionContext === 'client') return t.subscription_summary ? t.subscription_summary.plan_name : '';
            if (this.actionContext === 'product') {
                const stockLabel = t.item_type === 'service'
                    ? 'Jasa Non-Stok'
                    : (t.uses_active_recipe ? `Resep · ${t.current_stock ?? 0} porsi` : `Stok ${t.current_stock ?? 0}`);
                return `${this.formatRupiah(t.sell_price)} · ${stockLabel}`;
            }
            if (this.actionContext === 'category') return `${t.products_count || 0} item produk`;
            if (this.actionContext === 'staff') return `${t.role === 'admin' ? 'Admin (Opsional)' : 'Kasir POS'} · ${t.email || ''}`;
            if (this.actionContext === 'outlet') return `${t.outlet_code || 'Outlet'}${t.city ? ' · ' + t.city : ''}`;
            if (this.actionContext === 'consultation') return `${t.client_name || '-'} · ${t.consultation_time_slot || ''}`;
            return '';
        },

        openActionPopup(contextOrObj, targetOrEvt, maybeEvt) {
            let context = 'client';
            let targetObj = contextOrObj;
            let evt = targetOrEvt;
            if (typeof contextOrObj === 'string') {
                context = contextOrObj;
                targetObj = targetOrEvt;
                evt = maybeEvt;
            }
            this.actionContext = context;
            this.actionTarget = targetObj;
            if (evt && evt.currentTarget) {
                const rect = evt.currentTarget.getBoundingClientRect();
                const heightMap = { client: 205, consultation: 205, category: 170, product: 185, staff: 140, outlet: 140 };
                const menuHeight = heightMap[context] || 180;
                const openAbove = (window.innerHeight - rect.bottom) < menuHeight;
                const top = openAbove ? Math.max(12, rect.top - menuHeight - 6) : (rect.bottom + 6);
                const right = Math.max(12, window.innerWidth - rect.right);
                this.actionMenuStyle = `top: ${Math.round(top)}px; right: ${Math.round(right)}px;`;
            }
            this.showActionPopup = true;
        },

        runActionFromPopup(kind) {
            const target = this.actionTarget;
            this.showActionPopup = false;
            if (!target) return;
            if (kind === 'activate') return this.openActivateModal(target);
            if (kind === 'detail') return this.openClientDetail(target.id);
            if (kind === 'toggle') return this.confirmToggleBusinessStatus(target);
            if (kind === 'delete') return this.confirmDeleteBusiness(target);
            if (kind === 'recipe_product') return this.openRecipeModal(target);
            if (kind === 'wholesale_product') return this.openWholesaleModal(target);
            if (kind === 'edit_product') return this.openEditProductModal(target);
            if (kind === 'archive_product') return this.archiveProduct(target.id);
            if (kind === 'view_category_products') return this.filterProductsByCategory(target.id);
            if (kind === 'edit_category') return this.openEditCategoryModal(target);
            if (kind === 'delete_category') return this.deleteCategory(target);
            if (kind === 'edit_staff') return this.openEditStaffModal(target);
            if (kind === 'delete_staff') return this.deleteStaffMember(target);
            if (kind === 'preview_outlet') return this.openPosPreviewModal(target.id);
            if (kind === 'edit_outlet') return this.openEditOutletModal(target);
            if (kind === 'wa_client') return this.openConsultationWhatsappClient(target);
            if (kind === 'mark_wa_sent') return this.markConsultationWhatsappStatus(target, 'sent_from_sekayasa');
            if (kind === 'mark_wa_completed') return this.markConsultationWhatsappStatus(target, 'completed');
            if (kind === 'consultation_detail' && target.business_id) return this.openClientDetail(target.business_id);
        },

        openConsultationWhatsappClient(lead) {
            if (!lead || !lead.whatsapp_client_url) {
                Swal.fire({ icon: 'warning', title: 'Nomor WhatsApp Kosong', text: 'Klien ini tidak mencantumkan nomor WhatsApp.', confirmButtonColor: '#0D7A5F' });
                return;
            }
            window.open(lead.whatsapp_client_url, '_blank', 'noopener');
        },

        async markConsultationWhatsappStatus(lead, status) {
            const isSent = status === 'sent_from_sekayasa';
            const { value: notes, isConfirmed } = await Swal.fire({
                icon: 'info',
                title: isSent ? 'Tandai Sudah Terkirim di WA (SEKA GROUP)' : 'Tandai Konsultasi Selesai / Terjawab',
                input: 'text',
                inputLabel: 'Catatan Pengingat / Ringkasan Balasan WhatsApp (Opsional)',
                inputValue: lead.reminder_notes || (isSent ? 'Sudah dikirim balasan konfirmasi jadwal & estimasi via WhatsApp SEKA GROUP' : 'Konsultasi telah terjawab & selesai dibahas'),
                showCancelButton: true,
                confirmButtonText: 'Simpan Status Pengingat',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#0D7A5F',
            });
            if (!isConfirmed) return;

            const res = await this.authFetch(`/api/admin/consultations/${lead.id}/whatsapp-status`, {
                method: 'POST',
                body: JSON.stringify({
                    whatsapp_status: status,
                    reminder_notes: (notes || '').trim() || null,
                }),
            });
            const result = await res.json();
            if (res.ok) {
                Swal.fire({ icon: 'success', title: 'Pengingat Diperbarui', text: result.message, timer: 1600, showConfirmButton: false });
                await this.loadAdminPlatform();
            } else {
                Swal.fire({ icon: 'error', title: 'Gagal', text: result.message || 'Gagal memperbarui status WhatsApp.', confirmButtonColor: '#0D7A5F' });
            }
        },

        firstPermittedTab() {
            if (!this.user || this.user.role === 'superadmin') return 'admin_platform';
            if (this.user.role === 'customer_service') return 'cs_inbox';
            if (this.user.role === 'owner') {
                const qp = new URLSearchParams(window.location.search).get('tab');
                const cand = qp || this.initialServerTab;
                if (!this.hasUnlockedWorkspace) {
                    if (cand === 'consultation' || (this.business && this.business.service_type === 'custom_pos' && cand !== 'billing')) {
                        return 'consultation';
                    }
                    return 'billing';
                }
                if (['overview', 'products', 'inventory', 'reports', 'expenses', 'purchases', 'staff', 'outlets', 'settings', 'billing', 'consultation'].includes(cand)) {
                    if (cand === 'inventory' && this.businessFocusMode === 'service') return 'overview';
                    return cand;
                }
                if (this.business && this.business.service_type === 'custom_pos') return 'consultation';
                return 'overview';
            }
            if (!this.hasUnlockedWorkspace) return 'locked';
            if (this.hasFeature('admin_view_dashboard')) return 'overview';
            if (this.hasFeature('admin_manage_products') || this.hasFeature('admin_manage_categories') || this.canManageIngredients) return 'products';
            if (this.businessFocusMode !== 'service' && this.hasFeature('admin_manage_inventory')) return 'inventory';
            if (this.hasFeature('admin_view_sales_report') || this.hasFeature('admin_view_shift_history')) return 'reports';
            return 'locked_permissions';
        },

        async initDashboard() {
            if (typeof this.$watch === 'function' && typeof document !== 'undefined' && document.body) {
                this.$watch('mobileMenuOpen', (open) => {
                    document.body.classList.toggle('tandha-drawer-open', Boolean(open));
                });
            }
            const urlParams = new URLSearchParams((typeof window !== 'undefined' && window.location && window.location.search) ? window.location.search : '');
            const requestedTab = urlParams.get('tab');
            const requestedChatId = Number(urlParams.get('chat_id') || 0);
            const requestedCsApp = urlParams.get('app') === 'cs' || requestedTab === 'cs_inbox';
            const openWebApkGuide = urlParams.get('webapk') === '1';
            if (!this.token) {
                window.location.href = requestedCsApp ? this.csLoginUrl() : '/login';
                return;
            }
            try {
                await this.loadInitialProfile();
                if (this.user && this.user.role === 'cashier') {
                    window.location.href = '/pos';
                    return;
                }
                if (this.user && this.user.role === 'superadmin') {
                    if (requestedTab === 'cs_inbox' || requestedChatId > 0 || requestedCsApp) {
                        await this.setTab('cs_inbox');
                    } else {
                        this.loadCsChats();
                        this.setTab('admin_platform');
                    }
                } else if (this.user && this.user.role === 'customer_service') {
                    await this.setTab('cs_inbox');
                } else {
                    const startTab = this.firstPermittedTab();
                    if (this.hasUnlockedWorkspace) {
                        await Promise.all([
                            this.loadCategories(),
                            this.user && this.user.role === 'owner' ? this.loadStaffData() : Promise.resolve(),
                        ]);
                    }
                    this.setTab(startTab);
                }
                if (this.user && ['superadmin', 'customer_service'].includes(this.user.role)) {
                    this.startGlobalCsNotificationWatch();
                    if (requestedChatId > 0 && this.tab === 'cs_inbox') {
                        await this.openCsChat(requestedChatId);
                    }
                    if (openWebApkGuide && this.tab === 'cs_inbox') {
                        this.installCsWebApk();
                    }
                }
            } catch (err) {
                if (!err || err.message !== 'Expired') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Memuat Dashboard',
                        text: (err && err.message) ? err.message : 'Koneksi ke server TANDHA POS gagal atau port sedang bentrok dengan aplikasi lain.',
                        showCancelButton: true,
                        confirmButtonText: 'Muat Ulang',
                        cancelButtonText: 'Login Ulang',
                        confirmButtonColor: '#0D7A5F',
                    }).then((r) => {
                        if (r.isConfirmed) {
                            window.location.reload();
                        } else if (r.dismiss === Swal.DismissReason.cancel) {
                            localStorage.removeItem('pos_token');
                            window.location.href = '/login';
                        }
                    });
                }
            } finally {
                this.isBooting = false;
            }
        },
        setAdminSubTab(sub) {
            this.mobileMenuOpen = false;
            this.adminSubTab = sub;
            if (this.tab !== 'admin_platform') {
                this.setTab('admin_platform');
            } else {
                this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
            }
        },
        async openClientDetail(businessId) {
            this.mobileMenuOpen = false;
            this.selectedClientDetail = { business: { outlets: [] }, subscription_summary: {}, activity_logs: [], users: [], payments: [], transactions: [] };
            this.clientDetailTab = 'logs';
            this.showClientDetailModal = true;
            try {
                const res = await this.authFetch(`/api/admin/businesses/${businessId}`);
                const result = await res.json().catch(() => ({}));
                if (res.ok && result.data) {
                    this.selectedClientDetail = result.data;
                    const currentPlanId = result.data.subscription_summary?.plan_id || (this.adminPlans[0]?.id || '');
                    this.extendForm = { plan_id: currentPlanId, days: 30, status: 'active' };
                } else {
                    this.showClientDetailModal = false;
                    Swal.fire({ icon: 'error', title: 'Gagal Memuat Detail', text: result.message || 'Data bisnis tidak dapat dimuat.', confirmButtonColor: '#0D7A5F' });
                }
            } catch (e) {
                this.showClientDetailModal = false;
                Swal.fire({ icon: 'error', title: 'Gagal Memuat Detail', text: e.message || 'Koneksi ke server terputus.', confirmButtonColor: '#0D7A5F' });
            }
        },
        openActivateModal(businessObj) {
            this.activateTarget = businessObj;
            const currentPlanId = businessObj.subscription_summary?.plan_id || (this.adminPlans[0]?.id || '');
            const isAlreadyActive = businessObj.subscription_summary && businessObj.subscription_summary.is_active;
            this.activateForm = {
                plan_id: currentPlanId,
                days: isAlreadyActive ? 30 : 14,
                status: isAlreadyActive ? 'active' : 'trial',
            };
            this.showActivateModal = true;
        },
        async applyClientSubscription(bizId, payload) {
            const res = await this.authFetch(`/api/admin/businesses/${bizId}/extend-subscription`, {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            const result = await res.json();
            if (res.ok) {
                Swal.fire({ icon: 'success', title: 'Langganan Diaktifkan', text: result.message, confirmButtonColor: '#0D7A5F' });
                await this.loadAdminPlatform();
                return true;
            }
            Swal.fire({ icon: 'error', title: 'Gagal Mengaktifkan', text: result.message || 'Terjadi kesalahan', confirmButtonColor: '#0D7A5F' });
            return false;
        },
        async submitActivateModal() {
            if (!this.activateTarget) return;
            const ok = await this.applyClientSubscription(this.activateTarget.id, this.activateForm);
            if (ok) this.showActivateModal = false;
        },
        async submitExtendSubscription() {
            if (!this.selectedClientDetail.business) return;
            const bizId = this.selectedClientDetail.business.id;
            const ok = await this.applyClientSubscription(bizId, this.extendForm);
            if (ok) await this.openClientDetail(bizId);
        },
        async confirmToggleBusinessStatus(businessObj) {
            const willFreeze = Boolean(businessObj.is_active);
            const safeName = window.tandhaEscapeHtml(businessObj.name);
            const { isConfirmed } = await Swal.fire({
                icon: 'warning',
                title: willFreeze ? 'Peringatan: Bekukan Akses Login?' : 'Buka Blokir Akses Login?',
                html: willFreeze
                    ? `<div style="text-align:left;font-size:13px;line-height:1.5">Membekukan <b>${safeName}</b> akan memblokir <b>${Number(businessObj.users_count || 0)} akun pengguna</b> (owner &amp; kasir) sehingga mereka tidak bisa login ke kasir POS maupun dashboard sampai Anda membukanya lagi.</div>`
                    : `<div style="text-align:left;font-size:13px;line-height:1.5">Akses login untuk seluruh akun bisnis <b>${safeName}</b> akan diizinkan masuk kembali ke sistem.</div>`,
                showCancelButton: true,
                confirmButtonText: willFreeze ? 'Ya, Bekukan Akses' : 'Ya, Buka Blokir',
                cancelButtonText: 'Batal',
                confirmButtonColor: willFreeze ? '#D97706' : '#0D7A5F',
            });
            if (!isConfirmed || this.isSaving) return;
            this.isSaving = true;
            try {
                const res = await this.authFetch(`/api/admin/businesses/${businessObj.id}/toggle-status`, { method: 'POST' });
                const result = await res.json().catch(() => ({}));
                if (res.ok) {
                    Swal.fire({ icon: 'success', title: 'Akses Login Diperbarui', text: result.message, confirmButtonColor: '#0D7A5F' });
                    await this.loadAdminPlatform();
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal Mengubah Status', text: result.message || 'Terjadi kesalahan saat mengubah status bisnis.', confirmButtonColor: '#0D7A5F' });
                }
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'Gagal Mengubah Status', text: e.message || 'Koneksi ke server terputus.', confirmButtonColor: '#0D7A5F' });
            } finally {
                this.isSaving = false;
            }
        },
        async confirmDeleteBusiness(businessObj) {
            const safeName = window.tandhaEscapeHtml(businessObj.name);
            const { value: typedName, isConfirmed } = await Swal.fire({
                icon: 'warning',
                title: 'Peringatan: Hapus Permanen Klien!',
                html: `<div style="text-align:left;font-size:13px;line-height:1.5">
                    Anda akan menghapus permanen bisnis <b>${safeName}</b>.<br><br>
                    Semua data terkait (<b>${Number(businessObj.outlets_count || 0)} outlet</b>, <b>${Number(businessObj.users_count || 0)} akun staf/owner</b>, <b>${Number(businessObj.products_count || 0)} produk</b>, <b>${Number(businessObj.transactions_count || 0)} transaksi</b>, serta riwayat langganan &amp; konsultasi) akan terhapus dan <b>tidak dapat dikembalikan</b>.<br><br>
                    Ketik nama bisnis persis <code style="background:#f1f5f9;padding:2px 6px;border-radius:4px;font-weight:700">${safeName}</code> untuk konfirmasi:
                </div>`,
                input: 'text',
                inputPlaceholder: businessObj.name,
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus Permanen',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#DC2626',
                preConfirm: (val) => {
                    if ((val || '').trim() !== businessObj.name) {
                        Swal.showValidationMessage(`Ketik "${businessObj.name}" persis untuk melanjutkan penghapusan.`);
                        return false;
                    }
                    return val;
                },
            });
            if (!isConfirmed || !typedName) return;

            const res = await this.authFetch(`/api/admin/businesses/${businessObj.id}`, { method: 'DELETE' });
            const result = await res.json();
            if (res.ok) {
                Swal.fire({ icon: 'success', title: 'Klien Dihapus', text: result.message, confirmButtonColor: '#0D7A5F' });
                await this.loadAdminPlatform();
            } else {
                Swal.fire({ icon: 'error', title: 'Gagal Menghapus', text: result.message || 'Gagal menghapus data klien.', confirmButtonColor: '#0D7A5F' });
            }
        },
        async toggleBusinessStatus(businessId) {
            const biz = this.adminBusinesses.find((b) => b.id === businessId) || { id: businessId, name: 'klien ini', is_active: true };
            await this.confirmToggleBusinessStatus(biz);
        },
        async authFetch(url, options = {}) {
            const { silent = false, ...fetchOptions } = options;
            const isFormData = fetchOptions.body instanceof FormData;
            const defaultHeaders = { 'Authorization': `Bearer ${this.token}`, 'Accept': 'application/json' };
            if (!isFormData) defaultHeaders['Content-Type'] = 'application/json';
            fetchOptions.headers = { ...defaultHeaders, ...fetchOptions.headers };
            if (!silent) this.isFetching += 1;
            try {
                const res = await fetch(url, fetchOptions);
                if (res.status === 401) {
                    localStorage.removeItem('pos_token');
                    window.location.href = this.isCsWebAppContext() ? this.csLoginUrl() : '/login';
                    throw new Error('Expired');
                }
                return res;
            } finally {
                if (!silent) this.isFetching = Math.max(0, this.isFetching - 1);
            }
        },
        async loadInitialProfile() {
            const res = await this.authFetch('/api/me');
            const data = await res.json().catch(() => null);
            if (!res.ok || !data || data.status !== 'success' || !data.data) {
                throw new Error((data && data.message) ? data.message : `Respon server tidak valid (HTTP ${res.status}). Pastikan port server tidak bentrok dengan proyek lain.`);
            }
            this.user = data.data;
            localStorage.setItem('pos_user', JSON.stringify(data.data));
            this.business = data.data.business || {};
            this.outlets = this.business.outlets || [];
            window.__tandhaCanInstallApk = Boolean(this.business && this.business.can_install_apk);
            this.businessForm = {
                name: this.business.name || '',
                phone: this.business.phone || '',
                address: this.business.address || '',
                tax_percentage: Number(this.business.tax_percentage ?? 11),
                receipt_footer: this.business.receipt_footer || '',
            };
            this.posFocusModeForm = ['product', 'service', 'both'].includes(this.business.pos_focus_mode)
                ? this.business.pos_focus_mode
                : 'both';
            this.featureSettingsForm = {
                ...this.defaultFeatureSettings(),
                ...(this.business.feature_settings || {}),
            };
            this.syncConsultDefaultsFromBusiness();
            this.syncCsWebApkMeta();
        },
        syncConsultDefaultsFromBusiness() {
            if (!this.business) return;
            if (!this.consultTouchedSector && this.business.business_category) {
                const rawCat = String(this.business.business_category).trim();
                const aliasMap = {
                    'Apotek / Klinik / Farmasi': 'Apotek / Klinik / Kesehatan',
                    'Apotek / Kesehatan': 'Apotek / Klinik / Kesehatan',
                    'Apotek / Klinik': 'Apotek / Klinik / Kesehatan',
                    'Retail / Toko / Grosir': 'Retail / Minimarket / Grosir',
                };
                const mapped = aliasMap[rawCat] || rawCat;
                if (/^lainnya\s*:/i.test(mapped)) {
                    this.consultForm.business_type = 'Lainnya';
                    this.consultForm.business_type_other = mapped.replace(/^lainnya\s*:\s*/i, '').trim();
                } else if (this.businessTypeOptions.includes(mapped)) {
                    this.consultForm.business_type = mapped;
                    this.consultForm.business_type_other = '';
                } else if (mapped) {
                    this.consultForm.business_type = 'Lainnya';
                    this.consultForm.business_type_other = mapped;
                }
            }
            if (!this.consultTouchedScale && this.business.outlet_count_estimate) {
                const rawScale = String(this.business.outlet_count_estimate).trim().replace('–', '-');
                if (this.scaleOptions.some((o) => o.value === rawScale)) {
                    this.consultForm.scale = rawScale;
                }
            }
        },
        setTab(t) {
            this.mobileMenuOpen = false;
            if (t === 'cs_inbox' && (!this.user || !['customer_service', 'superadmin'].includes(this.user.role))) {
                t = this.firstPermittedTab();
            }
            if ((t === 'staff' || t === 'outlets' || t === 'settings' || t === 'billing' || t === 'consultation') && (!this.user || this.user.role !== 'owner')) {
                t = this.firstPermittedTab();
            }
            if (this.user && this.user.role === 'owner' && !this.hasUnlockedWorkspace && !['billing', 'consultation'].includes(t)) {
                t = 'billing';
            }
            if (t === 'inventory' && this.businessFocusMode === 'service') {
                t = this.firstPermittedTab();
                if (t === 'inventory') t = 'overview';
            }
            if (this.user && this.user.role === 'admin') {
                if (!this.hasUnlockedWorkspace) {
                    this.tab = 'locked';
                    this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
                    return;
                }
                if (t === 'overview' && !this.hasFeature('admin_view_dashboard')) t = this.firstPermittedTab();
                if (t === 'products' && !this.hasFeature('admin_manage_products') && !this.hasFeature('admin_manage_categories') && !this.canManageIngredients) t = this.firstPermittedTab();
                if (t === 'inventory' && (!this.hasFeature('admin_manage_inventory') || this.businessFocusMode === 'service')) t = this.firstPermittedTab();
                if (t === 'reports' && !this.hasFeature('admin_view_sales_report') && !this.hasFeature('admin_view_shift_history')) t = this.firstPermittedTab();
            }
            this.tab = t;
            const tasks = [];
            if (t === 'overview') tasks.push(this.loadOverview());
            if (t === 'products') {
                if (this.productSubTab === 'ingredients' && !this.canManageIngredients) {
                    this.productSubTab = 'products';
                }
                if (this.user && this.user.role === 'admin' && !this.hasFeature('admin_manage_products')) {
                    if (this.hasFeature('admin_manage_categories')) this.productSubTab = 'categories';
                    else if (this.canManageIngredients) this.productSubTab = 'ingredients';
                }
                if (this.user.role === 'owner' || this.hasFeature('admin_manage_products')) tasks.push(this.loadProductsTable());
                tasks.push(this.loadCategories());
                if (this.canManageIngredients) {
                    tasks.push(this.loadIngredients());
                    if (this.productSubTab === 'ingredients' && this.ingSubView === 'movements') {
                        tasks.push(this.loadIngredientMovements());
                    }
                }
            }
            if (t === 'inventory') tasks.push(this.loadInventoryData());
            if (t === 'expenses') tasks.push(this.loadExpenses());
            if (t === 'purchases') tasks.push(this.loadPurchasesData());
            if (t === 'reports') {
                if (this.user && this.user.role === 'admin' && !this.hasFeature('admin_view_sales_report') && this.hasFeature('admin_view_shift_history')) {
                    this.reportSubTab = 'shifts';
                }
                tasks.push(this.loadReports());
                if (this.isOptInFeatureActive('feature_customer_receivables')) {
                    tasks.push(this.loadReceivables());
                }
                if (this.reportSubTab === 'commissions' && this.user && this.user.role === 'owner' && this.isOptInFeatureActive('feature_staff_commission')) {
                    tasks.push(this.loadCommissionReport());
                }
            }
            if (t === 'staff') tasks.push(this.loadStaffData());
            if (t === 'settings') {
                this.posFocusModeForm = ['product', 'service', 'both'].includes(this.business.pos_focus_mode)
                    ? this.business.pos_focus_mode
                    : 'both';
                this.featureSettingsForm = {
                    ...this.defaultFeatureSettings(),
                    ...(this.business.feature_settings || {}),
                };
            }
            if (t === 'billing' || t === 'consultation') {
                tasks.push(this.loadClientPortalData());
            }
            if (t === 'admin_platform') {
                this.stopDashboardCsPolling();
                tasks.push(this.loadAdminPlatform());
            } else if (t === 'cs_inbox') {
                this.syncCsWebApkMeta(true);
                tasks.push(this.loadCsChats());
                if (this.user && this.user.role === 'superadmin') {
                    tasks.push(this.loadCsAgents());
                }
                this.startDashboardCsPolling();
            } else {
                this.stopDashboardCsPolling();
            }
            this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
            return Promise.all(tasks);
        },
        setCsFilter(filter) {
            this.csFilter = filter;
            if (this.tab !== 'cs_inbox') {
                return this.setTab('cs_inbox');
            }
            return this.loadCsChats();
        },
        async loadCsChats(opts = {}) {
            if (!this.user || !['customer_service', 'superadmin'].includes(this.user.role)) return;
            const isSilent = Boolean(opts && opts.silent);
            if (!isSilent) this.csLoadingChats = true;
            try {
                const params = new URLSearchParams({ status: this.csFilter || 'open' });
                if ((this.csSearch || '').trim()) params.set('q', this.csSearch.trim());
                const res = await this.authFetch('/api/cs/chats?' + params.toString(), { silent: isSilent });
                const result = await res.json().catch(() => ({}));
                if (res.ok && result.data) {
                    this.csChats = result.data.chats || [];
                    this.csCounts = result.data.counts || { waiting: 0, active: 0, open: 0, resolved: 0, total_unread: 0 };
                    if (this.activeCsChat) {
                        const updated = this.csChats.find((c) => c.id === this.activeCsChat.id);
                        if (updated) this.activeCsChat = { ...this.activeCsChat, ...updated };
                    }
                }
            } finally {
                this.csLoadingChats = false;
            }
        },
        async openCsChat(chatId) {
            if (this.activeCsChat && this.activeCsChat.id !== chatId) {
                this.pingCsTyping(false);
            }
            const res = await this.authFetch(`/api/cs/chats/${chatId}`);
            const result = await res.json().catch(() => ({}));
            if (res.ok && result.data) {
                this.activeCsChat = result.data.chat;
                this.activeCsMessages = result.data.messages || [];
                const target = this.csChats.find((c) => c.id === chatId);
                if (target) target.unread_for_cs = 0;
                this.scrollCsInboxToBottom();
                this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
            }
        },
        applyCsReplyTemplate(tpl) {
            if (!tpl) return;
            const rawName = (this.activeCsChat && this.activeCsChat.visitor_name) ? String(this.activeCsChat.visitor_name).trim() : 'Kak';
            const cleanName = rawName === 'Pengunjung TANDHA' ? '' : rawName;
            const replaced = cleanName
                ? String(tpl.text || '').replace(/Kak \{name\}/g, 'Kak ' + cleanName)
                : String(tpl.text || '').replace(/Kak \{name\}/g, 'Kak');
            this.csReplyInput = replaced;
            this.onCsReplyInput();
            this.$nextTick(() => {
                const ta = document.getElementById('cs-inbox-reply-input');
                if (ta && typeof ta.focus === 'function') ta.focus();
            });
        },
        onCsReplyInput() {
            if (!this.activeCsChat || this.tab !== 'cs_inbox') return;
            const hasText = Boolean((this.csReplyInput || '').trim());
            if (!hasText) {
                this.pingCsTyping(false);
                return;
            }
            const now = Date.now();
            if (!this.csIsTypingActive || (now - this.csLastTypingPingAt >= 2400)) {
                this.pingCsTyping(true);
            }
            if (this.csTypingClearTimer) clearTimeout(this.csTypingClearTimer);
            this.csTypingClearTimer = setTimeout(() => {
                this.pingCsTyping(false);
            }, 4000);
        },
        async pingCsTyping(isTyping) {
            if (!this.activeCsChat) return;
            if (!isTyping && this.csTypingClearTimer) {
                clearTimeout(this.csTypingClearTimer);
                this.csTypingClearTimer = null;
            }
            if (!isTyping && !this.csIsTypingActive) return;
            this.csIsTypingActive = Boolean(isTyping);
            if (isTyping) this.csLastTypingPingAt = Date.now();
            try {
                await this.authFetch(`/api/cs/chats/${this.activeCsChat.id}/typing`, {
                    silent: true,
                    method: 'POST',
                    body: JSON.stringify({ is_typing: Boolean(isTyping) }),
                });
            } catch (_) {}
        },
        async sendCsReply() {
            if (!this.activeCsChat || this.csSendingReply) return;
            const msg = (this.csReplyInput || '').trim();
            if (!msg) return;
            if (this.csTypingClearTimer) {
                clearTimeout(this.csTypingClearTimer);
                this.csTypingClearTimer = null;
            }
            this.csIsTypingActive = false;
            this.csSendingReply = true;
            try {
                const res = await this.authFetch(`/api/cs/chats/${this.activeCsChat.id}/reply`, {
                    method: 'POST',
                    body: JSON.stringify({ message: msg }),
                });
                const result = await res.json().catch(() => ({}));
                if (res.ok && result.data) {
                    this.csReplyInput = '';
                    if (result.data.message) this.activeCsMessages.push(result.data.message);
                    if (result.data.chat) this.activeCsChat = result.data.chat;
                    await this.loadCsChats();
                    this.scrollCsInboxToBottom();
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal Mengirim', text: result.message || 'Gagal mengirim balasan CS.', confirmButtonColor: '#0D7A5F' });
                }
            } finally {
                this.csSendingReply = false;
            }
        },
        async resolveCsChat(chatId) {
            if (this.csResolving) return;
            this.csResolving = true;
            try {
                const res = await this.authFetch(`/api/cs/chats/${chatId}/resolve`, { method: 'POST' });
                const result = await res.json().catch(() => ({}));
                if (res.ok && result.data) {
                    this.activeCsChat = result.data.chat;
                    this.activeCsMessages = result.data.messages || [];
                    await this.loadCsChats();
                    this.scrollCsInboxToBottom();
                }
            } finally {
                this.csResolving = false;
            }
        },
        scrollCsInboxToBottom() {
            this.$nextTick(() => {
                const el = document.getElementById('cs-inbox-thread-scroll');
                if (el) el.scrollTop = el.scrollHeight;
            });
        },
        startDashboardCsPolling() {
            this.stopDashboardCsPolling();
            this.csPollTimer = setInterval(async () => {
                if (this.tab !== 'cs_inbox') return;
                await this.loadCsChats({ silent: true });
                if (this.activeCsChat) {
                    const prevLen = this.activeCsMessages.length;
                    const res = await this.authFetch(`/api/cs/chats/${this.activeCsChat.id}`, { silent: true });
                    const result = await res.json().catch(() => ({}));
                    if (res.ok && result.data) {
                        this.activeCsChat = result.data.chat;
                        this.activeCsMessages = result.data.messages || [];
                        if (this.activeCsMessages.length !== prevLen) {
                            this.scrollCsInboxToBottom();
                        }
                    }
                }
            }, 5000);
        },
        stopDashboardCsPolling() {
            this.pingCsTyping(false);
            if (this.csPollTimer) {
                clearInterval(this.csPollTimer);
                this.csPollTimer = null;
            }
        },
        isCsWebAppContext() {
            const search = (typeof window !== 'undefined' && window.location && window.location.search) ? window.location.search : '';
            const sp = new URLSearchParams(search);
            return Boolean(
                (this.user && this.user.role === 'customer_service') ||
                sp.get('app') === 'cs' ||
                sp.get('tab') === 'cs_inbox'
            );
        },
        csLoginUrl() {
            return '/login?app=cs&redirect=' + encodeURIComponent('/dashboard?tab=cs_inbox&app=cs');
        },
        syncCsWebApkMeta(forceCs = false) {
            this.isStandaloneWebApp = typeof window !== 'undefined' && (
                (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) ||
                (window.navigator && window.navigator.standalone === true)
            );
            const enableCs = Boolean(forceCs || this.tab === 'cs_inbox' || (this.user && this.user.role === 'customer_service'));
            if (typeof window !== 'undefined' && typeof window.syncTandhaCsWebApkMeta === 'function') {
                window.syncTandhaCsWebApkMeta(enableCs);
            }
            if (enableCs && typeof window !== 'undefined' && window.location && window.location.pathname === '/dashboard' && window.history && typeof window.history.replaceState === 'function') {
                const sp = new URLSearchParams(window.location.search);
                if (this.user && this.user.role === 'customer_service' && (sp.get('tab') !== 'cs_inbox' || sp.get('app') !== 'cs')) {
                    sp.set('tab', 'cs_inbox');
                    sp.set('app', 'cs');
                    sp.delete('webapk');
                    window.history.replaceState({}, document.title, window.location.pathname + '?' + sp.toString());
                }
            }
        },
        async requestCsNotificationPermission() {
            if (typeof Notification === 'undefined') {
                if (typeof Swal !== 'undefined') {
                    const res = await Swal.fire({
                        icon: 'info',
                        title: 'Pasang WebAPK CS Terlebih Dahulu',
                        html: '<p class="text-sm text-slate-600 leading-relaxed">Pada Safari iPhone, izin notifikasi Web App (<b>iOS 16.4+</b>) baru tersedia setelah Anda memasang <b>TANDHA CS</b> ke Layar Utama (WebAPK). Saat tab Inbox CS terbuka, bunyi penanda pesan baru tetap aktif otomatis.</p>',
                        showCancelButton: true,
                        confirmButtonText: 'Cara Pasang WebAPK CS',
                        cancelButtonText: 'Tutup',
                        confirmButtonColor: '#0D7A5F',
                    });
                    if (res && res.isConfirmed) {
                        this.installCsWebApk();
                    }
                }
                return;
            }
            try {
                const perm = await Notification.requestPermission();
                this.csNotifPermission = perm;
                if (perm === 'granted') {
                    this.playCsNotificationChime();
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Notifikasi Diaktifkan',
                            text: 'Anda akan mendapat bunyi dan popup notifikasi setiap ada chat pelanggan baru.',
                            timer: 1800,
                            showConfirmButton: false,
                        });
                    }
                } else if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Izin Notifikasi Ditolak',
                        text: 'Aktifkan izin Notifikasi pada pengaturan situs / WebAPK browser agar alert chat masuk muncul.',
                        confirmButtonColor: '#0D7A5F',
                    });
                }
            } catch (_) {}
        },
        playCsNotificationChime() {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                const ctx = new AudioCtx();
                const now = ctx.currentTime;
                const playTone = (freq, startOffset, duration) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(freq, now + startOffset);
                    gain.gain.setValueAtTime(0.0001, now + startOffset);
                    gain.gain.exponentialRampToValueAtTime(0.14, now + startOffset + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.0001, now + startOffset + duration);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(now + startOffset);
                    osc.stop(now + startOffset + duration + 0.02);
                };
                playTone(784, 0, 0.16);
                playTone(1046.5, 0.14, 0.24);
                setTimeout(() => { try { ctx.close(); } catch (_) {} }, 600);
            } catch (_) {}
        },
        async checkCsNotificationSummary(silentInit = false) {
            if (!this.user || !['customer_service', 'superadmin'].includes(this.user.role) || !this.token) return;
            try {
                const res = await this.authFetch('/api/cs/notifications/summary', { silent: true });
                const result = await res.json().catch(() => ({}));
                if (!res.ok || !result.data) return;
                const summary = result.data;
                this.csCounts = {
                    waiting: Number(summary.waiting_count || 0),
                    active: Number(summary.active_count || 0),
                    queued: Number((this.csCounts && this.csCounts.queued) || 0),
                    open: Number(summary.open_count || 0),
                    resolved: Number((this.csCounts && this.csCounts.resolved) || 0),
                    total_unread: Number(summary.total_unread || 0),
                };
                const latest = summary.latest_visitor_message;
                const latestId = (latest && latest.message_id) ? Number(latest.message_id) : 0;
                if (silentInit || !this.csNotifBaselineSynced) {
                    this.csNotifBaselineSynced = true;
                    this.csLastVisitorMsgId = latestId;
                    return;
                }
                if (latest && latestId > this.csLastVisitorMsgId) {
                    this.csLastVisitorMsgId = latestId;
                    const visitorName = latest.visitor_name || 'Pengunjung TANDHA';
                    const title = 'Pesan Baru dari ' + visitorName;
                    const body = String(latest.message || 'Butuh bantuan CS TANDHA');
                    const chatId = Number(latest.chat_id || 0);
                    if (this.tab === 'cs_inbox') {
                        this.loadCsChats({ silent: true });
                        if (this.activeCsChat && this.activeCsChat.id === chatId) {
                            this.openCsChat(chatId);
                        }
                    }
                    this.playCsNotificationChime();
                    this.dispatchCsWebNotification(title, body, chatId);
                }
            } catch (_) {}
        },
        dispatchCsWebNotification(title, body, chatId) {
            if (typeof Notification === 'undefined' || Notification.permission !== 'granted') return;
            const opts = {
                body: body,
                icon: '/tandha-icon-192.png?v=5',
                tag: 'tandha-cs-' + chatId,
                data: { url: '/dashboard?tab=cs_inbox&app=cs&chat_id=' + chatId },
            };
            const navSw = (typeof navigator !== 'undefined' && navigator.serviceWorker) ? navigator.serviceWorker : null;
            if (navSw && navSw.controller && typeof navSw.getRegistration === 'function') {
                navSw.getRegistration().then((reg) => {
                    if (reg && typeof reg.showNotification === 'function') {
                        return reg.showNotification(title, opts);
                    }
                    throw new Error('no-reg');
                }).catch(() => {
                    try { new Notification(title, opts); } catch (_) {}
                });
                return;
            }
            try {
                const notif = new Notification(title, opts);
                notif.onclick = () => {
                    try { window.focus(); } catch (_) {}
                    this.setTab('cs_inbox').then(() => {
                        if (chatId > 0) this.openCsChat(chatId);
                    });
                    if (typeof notif.close === 'function') notif.close();
                };
            } catch (_) {}
        },
        startGlobalCsNotificationWatch() {
            this.stopGlobalCsNotificationWatch();
            if (!this.user || !['customer_service', 'superadmin'].includes(this.user.role)) return;
            this.checkCsNotificationSummary(true);
            this.csNotifPollTimer = setInterval(() => {
                this.checkCsNotificationSummary(false);
            }, 7000);
        },
        stopGlobalCsNotificationWatch() {
            if (this.csNotifPollTimer) {
                clearInterval(this.csNotifPollTimer);
                this.csNotifPollTimer = null;
            }
        },
        installCsWebApk() {
            if (typeof window !== 'undefined' && typeof window.triggerTandhaInstallCsWebApk === 'function') {
                window.triggerTandhaInstallCsWebApk();
                return;
            }
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'info',
                    title: 'Panduan Pasang WebAPK TANDHA CS',
                    text: 'Di Safari iPhone: ketuk Bagikan (Share) -> Tambahkan ke Layar Utama (Add to Home Screen). Di Chrome: ketuk menu titik tiga -> Install App.',
                    confirmButtonColor: '#0D7A5F',
                });
            }
        },
        openCsAgentModal() {
            this.newCsAgent = { name: '', email: '', phone: '', password: '' };
            this.showCsAgentModal = true;
            this.loadCsAgents();
        },
        async loadCsAgents() {
            if (!this.user || this.user.role !== 'superadmin') return;
            const res = await this.authFetch('/api/admin/cs-agents');
            const result = await res.json().catch(() => ({}));
            if (res.ok && Array.isArray(result.data)) {
                this.csAgentsList = result.data;
            }
        },
        async submitCsAgent() {
            if (this.isSaving) return;
            this.isSaving = true;
            try {
                const res = await this.authFetch('/api/admin/cs-agents', {
                    method: 'POST',
                    body: JSON.stringify(this.newCsAgent),
                });
                const result = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.newCsAgent = { name: '', email: '', phone: '', password: '' };
                    await this.loadCsAgents();
                    Swal.fire({ icon: 'success', title: 'User CS Ditambahkan', text: result.message, timer: 1400, showConfirmButton: false });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: result.message || 'Periksa email dan password akun CS.', confirmButtonColor: '#0D7A5F' });
                }
            } finally {
                this.isSaving = false;
            }
        },
        async toggleCsAgent(agentId) {
            const res = await this.authFetch(`/api/admin/cs-agents/${agentId}/toggle`, { method: 'POST' });
            const result = await res.json().catch(() => ({}));
            if (res.ok) {
                await this.loadCsAgents();
            } else {
                Swal.fire({ icon: 'error', title: 'Gagal', text: result.message || 'Gagal mengubah status user CS.', confirmButtonColor: '#0D7A5F' });
            }
        },
        async loadAdminPlatform() {
            const res = await this.authFetch('/api/admin/platform-overview');
            const data = await res.json();
            if (data.status === 'success') {
                this.adminMetrics = data.data.metrics || {};
                this.adminPlans = data.data.plans || [];
                this.adminBusinesses = data.data.businesses || [];
                this.adminConsultations = data.data.consultations || [];
                this.adminErrorLogs = data.data.error_logs || [];
                this.adminActivityLogs = data.data.activity_logs || [];
                this.adminRecentTransactions = data.data.recent_transactions || [];
            }
        },
        onOutletChange() { this.refreshData(); },
        async refreshData() {
            if (this.isRefreshing) return;
            this.isRefreshing = true;
            try {
                await Promise.all([
                    this.loadInitialProfile(),
                    this.setTab(this.tab),
                ]);
            } finally {
                this.isRefreshing = false;
            }
        },

        async loadOverview() {
            const url = `/api/reports/dashboard${this.selectedOutletId ? '?outlet_id=' + this.selectedOutletId : ''}`;
            const res = await this.authFetch(url);
            const result = await res.json();
            if (result.status === 'success') { this.dashboardData = result.data; this.renderChart(result.data.sales_trend); }
        },
        renderChart(trend) {
            if (!trend || typeof window.Chart === 'undefined') return;
            const ctx = document.getElementById('salesTrendChart');
            if (!ctx) return;
            if (this.salesChartInstance) this.salesChartInstance.destroy();
            this.salesChartInstance = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: trend.map(t => t.date),
                    datasets: [{
                        label: 'Omset (Rp)',
                        data: trend.map(t => t.total),
                        borderColor: '#0D7A5F',
                        backgroundColor: 'rgba(13, 122, 95, 0.14)',
                        fill: true,
                        tension: 0.25,
                        borderWidth: 2.5,
                        pointBackgroundColor: '#0D2620',
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { callbacks: { label: (c) => (c.dataset.label || '') + ': ' + this.formatRupiah(c.parsed.y) } }
                    },
                    scales: { y: { beginAtZero: true, ticks: { callback: (val) => this.formatRupiah(val) } } }
                }
            });
        },
        async loadCategories() {
            const res = await this.authFetch('/api/categories');
            const data = await res.json();
            if (data.status === 'success') this.categories = data.data || [];
        },
        openCreateCategoryModal() {
            this.categoryForm = { id: null, name: '', description: '' };
            this.showCategoryModal = true;
        },
        openEditCategoryModal(cat) {
            this.categoryForm = { id: cat.id, name: cat.name || '', description: cat.description || '' };
            this.showCategoryModal = true;
        },
        async submitCategoryForm() {
            const isEdit = Boolean(this.categoryForm.id);
            const url = isEdit ? `/api/categories/${this.categoryForm.id}` : '/api/categories';
            const res = await this.authFetch(url, {
                method: isEdit ? 'PUT' : 'POST',
                body: JSON.stringify({
                    name: this.categoryForm.name,
                    description: this.categoryForm.description || null,
                }),
            });
            const result = await res.json();
            if (res.ok) {
                this.showCategoryModal = false;
                await this.loadCategories();
                await this.loadProductsTable();
                this.showSaveSuccessWithPreview(isEdit ? 'Kategori Diperbarui' : 'Kategori Ditambahkan', result.message);
            } else {
                const firstErr = result.errors ? Object.values(result.errors).flat()[0] : null;
                Swal.fire({ icon: 'error', title: 'Gagal Menyimpan Kategori', text: firstErr || result.message, confirmButtonColor: '#0D7A5F' });
            }
        },
        async deleteCategory(cat) {
            const count = Number(cat.products_count ?? (cat.products ? cat.products.length : 0));
            const { isConfirmed } = await Swal.fire({
                icon: 'warning',
                title: `Hapus Kategori "${cat.name}"?`,
                text: count > 0
                    ? `${count} produk di kategori ini tidak akan terhapus, tetapi status kategorinya menjadi "Belum dikategorikan".`
                    : 'Kategori kosong ini akan dihapus permanen.',
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#DC2626',
            });
            if (!isConfirmed) return;
            const res = await this.authFetch(`/api/categories/${cat.id}`, { method: 'DELETE' });
            const result = await res.json();
            if (res.ok) {
                if (String(this.prodCatFilter) === String(cat.id)) this.prodCatFilter = '';
                await this.loadCategories();
                await this.loadProductsTable();
                Swal.fire({ icon: 'success', title: 'Kategori Dihapus', text: result.message, timer: 1400, showConfirmButton: false });
            } else {
                Swal.fire({ icon: 'error', title: 'Gagal Menghapus', text: result.message || 'Gagal menghapus kategori.', confirmButtonColor: '#0D7A5F' });
            }
        },
        filterProductsByCategory(catId) {
            this.prodCatFilter = String(catId);
            this.prodPage = 1;
            this.productSubTab = 'products';
        },
        async loadProductsTable() {
            let url = `/api/products?${this.selectedOutletId ? 'outlet_id=' + this.selectedOutletId : ''}`;
            const res = await this.authFetch(url);
            const data = await res.json();
            if (data.status === 'success') {
                this.productList = data.data || [];
                const firstStockable = this.stockableProductsList[0];
                if (firstStockable && (!this.adjProduct || !this.stockableProductsList.some((p) => String(p.id) === String(this.adjProduct)))) {
                    this.adjProduct = firstStockable.id;
                }
            }
        },
        openCreateProductModal() {
            if (this.newProductPreview && this.newProductPreview.startsWith('blob:')) {
                URL.revokeObjectURL(this.newProductPreview);
            }
            this.newProduct = {
                name: '',
                item_type: this.businessFocusMode === 'service' ? 'service' : 'product',
                uses_recipe: false,
                category_id: '',
                sku: '',
                barcode: '',
                buy_price: 0,
                sell_price: 0,
                initial_stock: 50,
            };
            this.newProductFile = null;
            this.newProductPreview = '';
            const input = document.getElementById('create-product-image');
            if (input) input.value = '';
            this.showCreateProductModal = true;
        },
        onCreateProductFileChange(evt) {
            const file = evt.target.files[0];
            if (this.newProductPreview && this.newProductPreview.startsWith('blob:')) {
                URL.revokeObjectURL(this.newProductPreview);
            }
            this.newProductFile = file || null;
            this.newProductPreview = file ? URL.createObjectURL(file) : '';
        },
        async submitCreateProduct() {
            if (this.isSaving) return;
            if (!this.newProductFile) {
                Swal.fire({ icon: 'warning', title: 'Gambar Wajib Diisi', text: 'Silakan unggah foto/gambar item terlebih dahulu.', confirmButtonColor: '#0D7A5F' });
                return;
            }
            this.isSaving = true;
            try {
                const itemType = this.businessFocusMode === 'service' ? 'service' : (this.businessFocusMode === 'product' ? 'product' : (this.newProduct.item_type || 'product'));
                const usesRecipe = itemType === 'product' && this.isBomModuleActive && Boolean(this.newProduct.uses_recipe);
                const fd = new FormData();
                fd.append('name', this.newProduct.name);
                fd.append('item_type', itemType);
                fd.append('uses_recipe', usesRecipe ? '1' : '0');
                if (this.newProduct.category_id) fd.append('category_id', this.newProduct.category_id);
                if (this.newProduct.sku) fd.append('sku', this.newProduct.sku);
                if (this.newProduct.barcode) fd.append('barcode', this.newProduct.barcode);
                if (this.user && this.user.role === 'owner' && !usesRecipe) {
                    fd.append('buy_price', String(this.newProduct.buy_price ?? 0));
                }
                fd.append('sell_price', String(this.newProduct.sell_price ?? 0));
                if (itemType === 'product' && !usesRecipe) {
                    fd.append('initial_stock', String(this.newProduct.initial_stock ?? 0));
                }
                fd.append('outlet_id', String(this.selectedOutletId || (this.outlets[0] ? this.outlets[0].id : 1)));
                fd.append('image', this.newProductFile);

                const res = await this.authFetch('/api/products', { method: 'POST', body: fd });
                const result = await res.json().catch(() => ({}));
                if (res.ok) {
                    const createdProduct = result.data || null;
                    this.showCreateProductModal = false;
                    this.newProductFile = null;
                    this.newProductPreview = '';
                    await this.loadProductsTable();
                    if (usesRecipe && createdProduct && this.canManageIngredients) {
                        await this.openRecipeModal(createdProduct);
                    } else {
                        this.showSaveSuccessWithPreview(itemType === 'service' ? 'Jasa Ditambahkan' : 'Produk Ditambahkan', result.message);
                    }
                } else {
                    const firstErr = result.errors ? Object.values(result.errors).flat()[0] : null;
                    Swal.fire({ icon: 'error', title: 'Gagal Menambah Item', text: firstErr || result.message || 'Periksa kembali data & gambar item.', confirmButtonColor: '#0D7A5F' });
                }
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'Gagal Menambah Item', text: e.message || 'Koneksi ke server terputus.', confirmButtonColor: '#0D7A5F' });
            } finally {
                this.isSaving = false;
            }
        },
        openEditProductModal(p) {
            if (this.editProductPreview && this.editProductPreview.startsWith('blob:')) {
                URL.revokeObjectURL(this.editProductPreview);
            }
            this.editProduct = {
                id: p.id,
                name: p.name || '',
                item_type: p.item_type || 'product',
                uses_recipe: Boolean(p.uses_recipe),
                category_id: p.category_id || '',
                sku: p.sku || '',
                barcode: p.barcode || '',
                buy_price: Number(p.buy_price ?? 0),
                sell_price: Number(p.sell_price ?? 0),
            };
            this.editProductFile = null;
            this.editProductPreview = p.image_url || '';
            const input = document.getElementById('edit-product-image');
            if (input) input.value = '';
            this.showEditProductModal = true;
        },
        onEditProductFileChange(evt) {
            const file = evt.target.files[0];
            if (this.editProductPreview && this.editProductPreview.startsWith('blob:')) {
                URL.revokeObjectURL(this.editProductPreview);
            }
            this.editProductFile = file || null;
            if (file) this.editProductPreview = URL.createObjectURL(file);
        },
        async submitEditProduct() {
            if (!this.editProduct.id || this.isSaving) return;
            this.isSaving = true;
            try {
                const itemType = this.businessFocusMode === 'service' ? 'service' : (this.businessFocusMode === 'product' ? 'product' : (this.editProduct.item_type || 'product'));
                const fd = new FormData();
                fd.append('name', this.editProduct.name);
                fd.append('item_type', itemType);
                if (itemType === 'service') fd.append('uses_recipe', '0');
                fd.append('category_id', this.editProduct.category_id ? String(this.editProduct.category_id) : '');
                fd.append('sku', this.editProduct.sku ? String(this.editProduct.sku) : '');
                fd.append('barcode', this.editProduct.barcode ? String(this.editProduct.barcode) : '');
                if (this.user && this.user.role === 'owner' && !this.editProduct.uses_recipe) {
                    fd.append('buy_price', String(this.editProduct.buy_price ?? 0));
                }
                fd.append('sell_price', String(this.editProduct.sell_price ?? 0));
                if (this.editProductFile) fd.append('image', this.editProductFile);

                const res = await this.authFetch(`/api/products/${this.editProduct.id}`, { method: 'POST', body: fd });
                const result = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.showEditProductModal = false;
                    await this.loadProductsTable();
                    this.showSaveSuccessWithPreview('Produk Diperbarui', result.message || 'Perubahan menu, harga, atau foto siap ditinjau di Kasir.');
                } else {
                    const firstErr = result.errors ? Object.values(result.errors).flat()[0] : null;
                    Swal.fire({ icon: 'error', title: 'Gagal Memperbarui', text: firstErr || result.message || 'Periksa kembali isian produk.', confirmButtonColor: '#0D7A5F' });
                }
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'Gagal Memperbarui', text: e.message || 'Koneksi ke server terputus.', confirmButtonColor: '#0D7A5F' });
            } finally {
                this.isSaving = false;
            }
        },
        async archiveProduct(id) {
            if (this.isSaving) return;
            const { isConfirmed } = await Swal.fire({ title: 'Arsipkan Produk?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#0D7A5F', cancelButtonText: 'Batal', confirmButtonText: 'Arsipkan' });
            if (!isConfirmed) return;
            this.isSaving = true;
            try {
                const res = await this.authFetch(`/api/products/${id}`, { method: 'DELETE' });
                const result = await res.json().catch(() => ({}));
                if (res.ok) {
                    await this.loadProductsTable();
                    Swal.fire({ icon: 'success', title: 'Produk Diarsipkan', timer: 1400, showConfirmButton: false });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal Mengarsipkan', text: result.message || 'Produk tidak dapat diarsipkan.', confirmButtonColor: '#0D7A5F' });
                }
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'Gagal Mengarsipkan', text: e.message || 'Koneksi ke server terputus.', confirmButtonColor: '#0D7A5F' });
            } finally {
                this.isSaving = false;
            }
        },
        async loadInventoryData() {
            if (this.businessFocusMode === 'service') return;
            await this.loadProductsTable();
            const url = `/api/inventory/movements${this.selectedOutletId ? '?outlet_id=' + this.selectedOutletId : ''}`;
            const res = await this.authFetch(url);
            const data = await res.json();
            if (data.status === 'success') this.stockMovements = data.data ? data.data.data : [];
        },
        openAdjustmentModal() {
            const activeOutlets = (this.outlets || []).filter((o) => o.is_active !== false);
            const fallbackOutlet = activeOutlets[0] || (this.outlets || [])[0];
            this.adjOutletId = this.selectedOutletId || (this.user && this.user.outlet_id) || (fallbackOutlet ? fallbackOutlet.id : '');
            if ((!this.adjProduct || !this.stockableProductsList.some((p) => String(p.id) === String(this.adjProduct))) && this.stockableProductsList.length > 0) {
                this.adjProduct = this.stockableProductsList[0].id;
            }
            this.showAdjustmentModal = true;
        },
        async submitAdjustment() {
            if (!this.adjOutletId || !this.adjProduct) {
                Swal.fire({ icon: 'warning', title: 'Data Belum Lengkap', text: 'Pilih outlet cabang dan produk terlebih dahulu.', confirmButtonColor: '#0D7A5F' });
                return;
            }
            try {
                const res = await this.authFetch('/api/inventory/adjust', {
                    method: 'POST',
                    body: JSON.stringify({ outlet_id: Number(this.adjOutletId), product_id: Number(this.adjProduct), type: this.adjType, quantity: this.adjQty, reason: this.adjReason }),
                });
                const data = await res.json();
                if (res.ok) {
                    this.showAdjustmentModal = false;
                    this.adjReason = '';
                    await this.loadInventoryData();
                    this.showSaveSuccessWithPreview('Stok Disesuaikan', 'Saldo stok outlet terbaru langsung tampil di terminal kasir.');
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal Menyesuaikan Stok', text: data.message || 'Periksa outlet dan produk yang dipilih.', confirmButtonColor: '#0D7A5F' });
                }
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'Gagal Menyesuaikan Stok', text: e.message || 'Koneksi ke server terputus.', confirmButtonColor: '#0D7A5F' });
            }
        },
        applyReportPreset(preset) {
            const now = new Date();
            const fmt = (d) => new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().split('T')[0];
            let start = new Date(now);
            let end = new Date(now);
            if (preset === '7d') {
                start.setDate(now.getDate() - 6);
            } else if (preset === 'month') {
                start = new Date(now.getFullYear(), now.getMonth(), 1);
            } else if (preset === 'last_month') {
                start = new Date(now.getFullYear(), now.getMonth() - 1, 1);
                end = new Date(now.getFullYear(), now.getMonth(), 0);
            } else if (preset === 'year') {
                start = new Date(now.getFullYear(), 0, 1);
            }
            this.reportStartDate = fmt(start);
            this.reportEndDate = fmt(end);
            this.repPage = 1;
            if (this.reportSubTab === 'commissions') {
                this.loadCommissionReport();
            } else {
                this.loadReports();
            }
        },
        renderProfitChart(daily) {
            if (!Array.isArray(daily) || daily.length === 0 || typeof window.Chart === 'undefined') return;
            const ctx = document.getElementById('profitTrendChart');
            if (!ctx) return;
            if (this.profitChartInstance) this.profitChartInstance.destroy();
            this.profitChartInstance = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: daily.map((d) => d.label || d.date),
                    datasets: [
                        {
                            label: 'Laba Kotor',
                            data: daily.map((d) => Number(d.gross_profit || 0)),
                            backgroundColor: 'rgba(13, 122, 95, 0.78)',
                            borderRadius: 4,
                        },
                        {
                            label: 'Biaya & Beban',
                            data: daily.map((d) => Number(d.total_expenses || 0) + Number(d.total_commission || 0) + Number(d.waste_loss || 0)),
                            backgroundColor: 'rgba(225, 29, 72, 0.72)',
                            borderRadius: 4,
                        },
                        {
                            label: 'Laba/Rugi Bersih',
                            type: 'line',
                            data: daily.map((d) => Number(d.net_profit || 0)),
                            borderColor: '#0D2620',
                            backgroundColor: '#0D2620',
                            borderWidth: 2,
                            tension: 0.25,
                            pointRadius: 3,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } },
                        tooltip: { callbacks: { label: (c) => (c.dataset.label || '') + ': ' + this.formatRupiah(c.parsed.y) } },
                    },
                    scales: { y: { ticks: { callback: (val) => this.formatRupiah(val) } } },
                },
            });
        },
        async loadReports() {
            const qs = `start_date=${this.reportStartDate}&end_date=${this.reportEndDate}${this.selectedOutletId ? '&outlet_id=' + this.selectedOutletId : ''}`;
            if (this.user && this.user.role === 'owner') {
                const res = await this.authFetch(`/api/reports/profit?${qs}`);
                const data = await res.json();
                if (data.status === 'success') {
                    this.profitData = data.data;
                    this.$nextTick(() => this.renderProfitChart((data.data && data.data.daily_breakdown) || []));
                }
                if (this.reportSubTab === 'shifts') await this.loadShiftHistory();
            } else {
                if (this.hasFeature('admin_view_sales_report')) {
                    const res = await this.authFetch(`/api/reports/sales?${qs}`);
                    const data = await res.json();
                    if (data.status === 'success') this.salesReportData = data.data;
                }
                if (this.reportSubTab === 'shifts' && this.hasFeature('admin_view_shift_history')) {
                    await this.loadShiftHistory();
                }
            }
        },
        async loadShiftHistory() {
            if (!this.user || (this.user.role !== 'owner' && !this.hasFeature('admin_view_shift_history'))) return;
            const url = `/api/shifts/history${this.selectedOutletId ? '?outlet_id=' + this.selectedOutletId : ''}`;
            const res = await this.authFetch(url);
            const data = await res.json();
            if (data.status === 'success') {
                this.shiftHistory = data.data ? (data.data.data || []) : [];
                this.shiftPage = 1;
            }
        },
        async loadStaffData() {
            if (!this.user || this.user.role !== 'owner') return;
            const res = await this.authFetch('/api/staff');
            const data = await res.json();
            if (data.status === 'success' && data.data) {
                this.staffMembers = data.data.members || [];
                this.staffLimits = data.data.limits || {};
            }
        },
        openCreateStaffModal() {
            if ((this.staffLimits.remaining_users || 0) <= 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Kuota Staf Paket Penuh',
                    text: `Paket ${this.staffLimits.plan_name || ''} maksimal ${this.staffLimits.max_users || 0} pengguna. Upgrade paket Anda untuk menambah akun kasir/admin baru.`,
                    confirmButtonText: 'Kelola Paket',
                    showCancelButton: true,
                    confirmButtonColor: '#0D7A5F',
                }).then((r) => {
                    if (r.isConfirmed) this.setTab('billing');
                });
                return;
            }
            this.newStaff = {
                name: '',
                email: '',
                phone: '',
                role: 'cashier',
                outlet_id: this.outlets[0] ? this.outlets[0].id : '',
                service_commission_rate: 0,
                password: '',
            };
            this.showCreateStaffModal = true;
        },
        async submitCreateStaff() {
            if (this.isSaving) return;
            this.isSaving = true;
            try {
                const res = await this.authFetch('/api/staff', {
                    method: 'POST',
                    body: JSON.stringify(this.newStaff),
                });
                const result = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.showCreateStaffModal = false;
                    await this.loadStaffData();
                    Swal.fire({ icon: 'success', title: 'Akun Staf Dibuat', text: result.message, confirmButtonColor: '#0D7A5F' });
                } else {
                    const firstErr = result.errors ? Object.values(result.errors).flat()[0] : null;
                    Swal.fire({ icon: 'error', title: 'Gagal Menambah Staf', text: firstErr || result.message || 'Gagal menyimpan akun staf.', confirmButtonColor: '#0D7A5F' });
                }
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'Gagal Menambah Staf', text: e.message || 'Koneksi ke server terputus.', confirmButtonColor: '#0D7A5F' });
            } finally {
                this.isSaving = false;
            }
        },
        openEditStaffModal(member) {
            this.editStaff = {
                id: member.id,
                name: member.name,
                role: member.role,
                outlet_id: member.outlet_id || (this.outlets[0] ? this.outlets[0].id : ''),
                service_commission_rate: Number(member.service_commission_rate ?? 0),
                is_active: Boolean(member.is_active),
                password: '',
            };
            this.showEditStaffModal = true;
        },
        async submitEditStaff() {
            if (this.isSaving) return;
            this.isSaving = true;
            try {
                const payload = {
                    name: this.editStaff.name,
                    role: this.editStaff.role,
                    outlet_id: this.editStaff.outlet_id,
                    service_commission_rate: Number(this.editStaff.service_commission_rate ?? 0),
                    is_active: this.editStaff.is_active,
                };
                if (this.editStaff.password) payload.password = this.editStaff.password;
                const res = await this.authFetch(`/api/staff/${this.editStaff.id}`, {
                    method: 'PUT',
                    body: JSON.stringify(payload),
                });
                const result = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.showEditStaffModal = false;
                    await this.loadStaffData();
                    Swal.fire({ icon: 'success', title: 'Staf Diperbarui', text: result.message, timer: 1500, showConfirmButton: false });
                } else {
                    const firstErr = result.errors ? Object.values(result.errors).flat()[0] : null;
                    Swal.fire({ icon: 'error', title: 'Gagal', text: firstErr || result.message || 'Gagal memperbarui akun staf.', confirmButtonColor: '#0D7A5F' });
                }
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'Gagal', text: e.message || 'Koneksi ke server terputus.', confirmButtonColor: '#0D7A5F' });
            } finally {
                this.isSaving = false;
            }
        },
        async deleteStaffMember(member) {
            const { isConfirmed } = await Swal.fire({
                icon: 'warning',
                title: `Hapus akun ${member.name}?`,
                text: 'Akun staf ini tidak lagi dapat login ke sistem POS maupun dashboard.',
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus Staf',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#DC2626',
            });
            if (!isConfirmed || this.isSaving) return;
            this.isSaving = true;
            try {
                const res = await this.authFetch(`/api/staff/${member.id}`, { method: 'DELETE' });
                const result = await res.json().catch(() => ({}));
                if (res.ok) {
                    await this.loadStaffData();
                    Swal.fire({ icon: 'success', title: 'Staf Dihapus', timer: 1400, showConfirmButton: false });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal Menghapus Staf', text: result.message || 'Akun staf tidak dapat dihapus.', confirmButtonColor: '#0D7A5F' });
                }
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'Gagal Menghapus Staf', text: e.message || 'Koneksi ke server terputus.', confirmButtonColor: '#0D7A5F' });
            } finally {
                this.isSaving = false;
            }
        },
        async submitCreateOutlet() {
            if (this.isSaving) return;
            this.isSaving = true;
            try {
                const res = await this.authFetch('/api/outlets', {
                    method: 'POST',
                    body: JSON.stringify(this.newOutlet),
                });
                const result = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.showCreateOutletModal = false;
                    this.newOutlet = { name: '', outlet_code: '', city: '', phone: '', address: '' };
                    await this.loadInitialProfile();
                    Swal.fire({ icon: 'success', title: 'Outlet Ditambahkan', text: result.message, confirmButtonColor: '#0D7A5F' });
                } else {
                    const firstErr = result.errors ? Object.values(result.errors).flat()[0] : null;
                    Swal.fire({ icon: 'error', title: 'Gagal Menambah Outlet', text: firstErr || result.message || 'Gagal menambah outlet cabang.', confirmButtonColor: '#0D7A5F' });
                }
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'Gagal Menambah Outlet', text: e.message || 'Koneksi ke server terputus.', confirmButtonColor: '#0D7A5F' });
            } finally {
                this.isSaving = false;
            }
        },
        openEditOutletModal(out) {
            const overrides = {};
            const rawOverrides = (out && out.feature_overrides) ? out.feature_overrides : {};
            for (const item of this.cashierFeatureToggleMeta) {
                overrides[item.key] = (rawOverrides[item.key] === undefined) ? null : rawOverrides[item.key];
            }
            this.editOutletForm = {
                id: out.id,
                name: out.name || '',
                outlet_code: out.outlet_code || '',
                city: out.city || '',
                phone: out.phone || '',
                address: out.address || '',
                is_active: Boolean(out.is_active),
                receipt_header: out.receipt_header || '',
                receipt_footer: out.receipt_footer || '',
                tax_percentage: (out.tax_percentage !== null && out.tax_percentage !== undefined) ? String(out.tax_percentage) : '',
                service_charge_percentage: Number(out.service_charge_percentage ?? 0),
                rounding_mode: out.rounding_mode || 'none',
                feature_overrides: overrides,
            };
            this.showEditOutletModal = true;
        },
        async submitEditOutlet() {
            if (!this.editOutletForm.id || this.isSaving) return;
            this.isSaving = true;
            try {
                const cleanedOverrides = {};
                for (const item of this.cashierFeatureToggleMeta) {
                    const val = this.editOutletForm.feature_overrides[item.key];
                    if (val === true || val === false) cleanedOverrides[item.key] = val;
                }
                const payload = {
                    name: this.editOutletForm.name,
                    outlet_code: this.editOutletForm.outlet_code || null,
                    city: this.editOutletForm.city || null,
                    phone: this.editOutletForm.phone || null,
                    address: this.editOutletForm.address || null,
                    is_active: Boolean(this.editOutletForm.is_active),
                    receipt_header: this.editOutletForm.receipt_header || null,
                    receipt_footer: this.editOutletForm.receipt_footer || null,
                    tax_percentage: (this.editOutletForm.tax_percentage !== '' && this.editOutletForm.tax_percentage !== null) ? Number(this.editOutletForm.tax_percentage) : null,
                    service_charge_percentage: Number(this.editOutletForm.service_charge_percentage ?? 0),
                    rounding_mode: this.editOutletForm.rounding_mode || 'none',
                    feature_overrides: cleanedOverrides,
                };
                const res = await this.authFetch(`/api/outlets/${this.editOutletForm.id}`, {
                    method: 'PUT',
                    body: JSON.stringify(payload),
                });
                const result = await res.json().catch(() => ({}));
                if (res.ok) {
                    const savedOutletId = this.editOutletForm.id;
                    this.showEditOutletModal = false;
                    await this.loadInitialProfile();
                    this.showSaveSuccessWithPreview('Pengaturan Cabang Disimpan', result.message, savedOutletId);
                } else {
                    const firstErr = result.errors ? Object.values(result.errors).flat()[0] : null;
                    Swal.fire({ icon: 'error', title: 'Gagal Memperbarui Cabang', text: firstErr || result.message || 'Gagal memperbarui cabang.', confirmButtonColor: '#0D7A5F' });
                }
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'Gagal Memperbarui Cabang', text: e.message || 'Koneksi ke server terputus.', confirmButtonColor: '#0D7A5F' });
            } finally {
                this.isSaving = false;
            }
        },
        resetFeatureSettings() {
            this.posFocusModeForm = 'both';
            this.featureSettingsForm = this.defaultFeatureSettings();
            Swal.fire({
                icon: 'info',
                title: 'Reset ke Default',
                text: 'Mode fokus, modul tambahan Owner/Admin, dan pengaturan kasir telah dikembalikan ke setelan awal. Klik "Simpan Pengaturan Fitur" untuk menerapkan.',
                confirmButtonColor: '#0D7A5F',
            });
        },
        async saveFeatureSettings() {
            this.isSaving = true;
            try {
                const res = await this.authFetch('/api/business/settings', {
                    method: 'PUT',
                    body: JSON.stringify({
                        pos_focus_mode: this.posFocusModeForm,
                        feature_settings: this.featureSettingsForm,
                    }),
                });
                const result = await res.json();
                if (res.ok) {
                    await this.loadInitialProfile();
                    if (!this.canManageIngredients && this.productSubTab === 'ingredients') {
                        this.productSubTab = 'products';
                    }
                    Swal.fire({
                        icon: 'success',
                        title: 'Pengaturan Fitur Disimpan',
                        text: result.message,
                        confirmButtonText: 'Selesai',
                        confirmButtonColor: '#0D7A5F',
                        timer: 3500,
                        timerProgressBar: true,
                    });
                } else {
                    const firstErr = result.errors ? Object.values(result.errors).flat()[0] : null;
                    Swal.fire({ icon: 'error', title: 'Gagal Menyimpan Pengaturan', text: firstErr || result.message, confirmButtonColor: '#0D7A5F' });
                }
            } finally {
                this.isSaving = false;
            }
        },
        get activeBusinessLogoPreview() {
            if (this.removeBusinessLogoFlag) return '';
            if (this.businessLogoPreviewUrl) return this.businessLogoPreviewUrl;
            return (this.business && this.business.logo_url) ? this.business.logo_url : '';
        },
        handleBusinessLogoFile(ev) {
            const file = ev && ev.target && ev.target.files ? ev.target.files[0] : null;
            if (!file) return;
            if (file.size > 2 * 1024 * 1024) {
                Swal.fire({ icon: 'warning', title: 'Ukuran Terlalu Besar', text: 'Ukuran file logo usaha maksimal 2 MB.', confirmButtonColor: '#0D7A5F' });
                if (ev && ev.target) ev.target.value = '';
                return;
            }
            if (this.businessLogoPreviewUrl && this.businessLogoPreviewUrl.startsWith('blob:')) {
                URL.revokeObjectURL(this.businessLogoPreviewUrl);
            }
            this.businessLogoFile = file;
            this.businessLogoPreviewUrl = URL.createObjectURL(file);
            this.removeBusinessLogoFlag = false;
        },
        clearBusinessLogoSelection() {
            if (this.businessLogoPreviewUrl && this.businessLogoPreviewUrl.startsWith('blob:')) {
                URL.revokeObjectURL(this.businessLogoPreviewUrl);
            }
            this.businessLogoFile = null;
            this.businessLogoPreviewUrl = '';
            this.removeBusinessLogoFlag = true;
            if (this.$refs && this.$refs.businessLogoInput) {
                this.$refs.businessLogoInput.value = '';
            }
        },
        async saveBusinessProfile() {
            this.isSaving = true;
            try {
                const fd = new FormData();
                fd.append('name', this.businessForm.name || '');
                fd.append('phone', this.businessForm.phone || '');
                fd.append('address', this.businessForm.address || '');
                fd.append('tax_percentage', String(this.businessForm.tax_percentage ?? 0));
                fd.append('receipt_footer', this.businessForm.receipt_footer || '');
                if (this.businessLogoFile) {
                    fd.append('logo', this.businessLogoFile);
                } else if (this.removeBusinessLogoFlag) {
                    fd.append('remove_logo', '1');
                }
                const res = await this.authFetch('/api/business/profile', {
                    method: 'POST',
                    body: fd,
                });
                const result = await res.json();
                if (res.ok) {
                    if (this.businessLogoPreviewUrl && this.businessLogoPreviewUrl.startsWith('blob:')) {
                        URL.revokeObjectURL(this.businessLogoPreviewUrl);
                    }
                    this.businessLogoFile = null;
                    this.businessLogoPreviewUrl = '';
                    this.removeBusinessLogoFlag = false;
                    if (this.$refs && this.$refs.businessLogoInput) this.$refs.businessLogoInput.value = '';
                    this.editBusinessMode = false;
                    await this.loadInitialProfile();
                    this.showSaveSuccessWithPreview('Profil Disimpan', result.message);
                } else {
                    const firstErr = result.errors ? Object.values(result.errors).flat()[0] : null;
                    Swal.fire({ icon: 'error', title: 'Gagal Menyimpan', text: firstErr || result.message, confirmButtonColor: '#0D7A5F' });
                }
            } finally {
                this.isSaving = false;
            }
        },
        async loadClientPortalData() {
            if (!this.user || this.user.role !== 'owner') return;
            this.billingLoading = true;
            try {
                const res = await this.authFetch('/api/client/overview');
                const result = await res.json();
                if (res.ok && result.data) {
                    this.billingSummary = result.data.subscription_summary || null;
                    this.billingUsage = result.data.usage || { outlets_count: 0, users_count: 0, products_count: 0 };
                    this.billingPlans = result.data.plans || [];
                    if (Array.isArray(result.data.billing_periods) && result.data.billing_periods.length > 0) {
                        this.billingPeriods = result.data.billing_periods;
                    }
                    this.billingProjects = result.data.projects || [];
                    this.pendingPayment = result.data.pending_payment || null;
                    this.paymentHistory = result.data.payment_history || [];
                    this.consultationGuard = result.data.consultation_guard || { can_submit: true, reason: null, weekly_used: 0, weekly_limit: 2, active_whatsapp_url: null };
                    if (this.user && !this.consultForm.phone) this.consultForm.phone = this.user.phone || '';
                    if (this.billingPlans.length > 0 && !this.selectedPlanId) {
                        const requestedPlan = new URLSearchParams(window.location.search).get('plan');
                        const matchedPlan = requestedPlan
                            ? this.billingPlans.find((pl) => String(pl.id) === String(requestedPlan) || String(pl.slug || '').toLowerCase() === String(requestedPlan).toLowerCase())
                            : null;
                        const sub = this.business && this.business.current_subscription;
                        this.selectedPlanId = matchedPlan
                            ? matchedPlan.id
                            : ((sub && sub.plan_id) ? sub.plan_id : this.billingPlans[0].id);
                    }
                    if (result.data.can_install_apk !== undefined) {
                        this.business.can_install_apk = Boolean(result.data.can_install_apk);
                        window.__tandhaCanInstallApk = Boolean(result.data.can_install_apk);
                    }
                    if (this.pendingPayment) {
                        this.startPaymentPolling();
                    } else {
                        this.stopPaymentPolling();
                    }
                    this.billingLoaded = true;
                }
            } finally {
                this.billingLoading = false;
            }
        },
        startPaymentPolling() {
            this.stopPaymentPolling();
            if (!this.pendingPayment) return;
            this.pollTimer = setInterval(() => this.checkPaymentStatus(false), 3000);
        },
        stopPaymentPolling() {
            if (this.pollTimer) {
                clearInterval(this.pollTimer);
                this.pollTimer = null;
            }
        },
        async manualCheckPayment() {
            this.checkingPayment = true;
            try {
                await this.checkPaymentStatus(true);
            } finally {
                this.checkingPayment = false;
            }
        },
        async checkPaymentStatus(showPendingAlert = false) {
            if (!this.pendingPayment) return;
            try {
                const res = await this.authFetch(`/api/client/payments/${this.pendingPayment.id}/status`, { silent: !showPendingAlert });
                const result = await res.json().catch(() => ({}));
                if (res.ok && result.data) {
                    if (result.data.payment_status === 'verified') {
                        this.stopPaymentPolling();
                        const paidId = this.pendingPayment.id;
                        this.pendingPayment = null;
                        const dlg = await Swal.fire({
                            icon: 'success',
                            title: 'Pembayaran Terverifikasi',
                            text: 'Paket langganan Anda kini aktif dan Nota Pembayaran Resmi telah diterbitkan.',
                            showCancelButton: true,
                            confirmButtonText: 'Lihat Nota Lunas',
                            cancelButtonText: 'Tutup',
                            confirmButtonColor: '#0D7A5F',
                        });
                        await Promise.all([this.loadInitialProfile(), this.loadClientPortalData(), this.loadStaffData()]);
                        if (dlg.isConfirmed) {
                            await this.openPaymentReceiptModal(paidId);
                        }
                    } else if (result.data.payment_status === 'expired' || result.data.payment_status === 'rejected') {
                        this.stopPaymentPolling();
                        const rejected = result.data.payment_status === 'rejected';
                        this.pendingPayment = null;
                        await Promise.all([this.loadInitialProfile(), this.loadClientPortalData()]);
                        Swal.fire({
                            icon: 'warning',
                            title: rejected ? 'Pembayaran Dibatalkan / Ditolak' : 'Invoice Kedaluwarsa',
                            text: 'Silakan buat pengajuan pembayaran baru jika ingin mengaktifkan paket langganan.',
                            confirmButtonColor: '#0D7A5F',
                        });
                    } else if (showPendingAlert) {
                        Swal.fire({
                            icon: 'info',
                            title: 'Menunggu Verifikasi',
                            text: 'Tagihan masih menunggu konfirmasi Admin atau penyelesaian pembayaran.',
                            confirmButtonColor: '#0D7A5F',
                        });
                    }
                }
            } catch (_) {
                if (showPendingAlert) {
                    Swal.fire({ icon: 'error', title: 'Gagal Memeriksa Status', text: 'Koneksi ke server terputus. Coba sesaat lagi.', confirmButtonColor: '#0D7A5F' });
                }
            }
        },
        async rentTemplateAction() {
            if (!this.selectedPlanId) return;
            this.submittingRent = true;
            try {
                const res = await this.authFetch('/api/client/rent-template', {
                    method: 'POST',
                    body: JSON.stringify({
                        plan_id: this.selectedPlanId,
                        duration_months: Number(this.billingDurationMonths || 1),
                    }),
                });
                const result = await res.json();
                if (res.ok) {
                    this.pendingPayment = result.data.payment;
                    this.startPaymentPolling();
                    await this.loadClientPortalData();
                    Swal.fire({
                        icon: 'success',
                        title: 'Tagihan Langganan Dibuat',
                        text: `Invoice ${this.pendingPayment.invoice_number} (${this.selectedBillingPeriodLabel}) berhasil dibuat dan menunggu konfirmasi.`,
                        confirmButtonColor: '#0D7A5F',
                    });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal Membuat Tagihan', text: result.message || 'Periksa kembali pilihan paket Anda.', confirmButtonColor: '#0D7A5F' });
                }
            } finally {
                this.submittingRent = false;
            }
        },
        openPayActionPopup(paymentObj, evt) {
            this.actionPayment = paymentObj;
            if (evt && evt.currentTarget) {
                const rect = evt.currentTarget.getBoundingClientRect();
                const menuHeight = 110;
                const openAbove = (window.innerHeight - rect.bottom) < menuHeight;
                const top = openAbove ? Math.max(12, rect.top - menuHeight - 6) : (rect.bottom + 6);
                const right = Math.max(12, window.innerWidth - rect.right);
                this.payActionMenuStyle = `top: ${Math.round(top)}px; right: ${Math.round(right)}px;`;
            }
            this.showPayActionPopup = true;
        },
        runPayAction(kind) {
            const p = this.actionPayment;
            this.showPayActionPopup = false;
            if (!p) return;
            if (kind === 'receipt') return this.openPaymentReceiptModal(p.id);
            if (kind === 'check') {
                this.pendingPayment = p;
                return this.manualCheckPayment();
            }
        },
        async openPaymentReceiptModal(paymentId) {
            const res = await this.authFetch(`/api/client/payments/${paymentId}/receipt`);
            const result = await res.json();
            if (res.ok && result.data) {
                this.activeReceipt = result.data;
                this.showSubReceiptModal = true;
            } else {
                Swal.fire({ icon: 'error', title: 'Nota Tidak Tersedia', text: result.message || 'Nota hanya tersedia untuk tagihan yang sudah lunas.', confirmButtonColor: '#0D7A5F' });
            }
        },
        async submitConsultation() {
            if (this.consultationGuard && !this.consultationGuard.can_submit) {
                Swal.fire({ icon: 'info', title: 'Pengajuan Aktif Sedang Diproses', text: this.consultationGuard.reason, confirmButtonColor: '#0D7A5F' });
                return;
            }
            if (this.consultForm.business_type === 'Lainnya' && (this.consultForm.business_type_other || '').trim().length < 3) {
                Swal.fire({ icon: 'warning', title: 'Bidang Usaha Lainnya Wajib Diisi', text: 'Tulis nama sektor atau bidang usaha Anda minimal 3 karakter.', confirmButtonColor: '#0D7A5F' });
                return;
            }
            this.submittingConsult = true;
            try {
                const res = await this.authFetch('/api/client/consultations', {
                    method: 'POST',
                    body: JSON.stringify(this.consultForm),
                });
                const result = await res.json();
                if (res.ok) {
                    const waUrl = result.whatsapp_url || (result.data && result.data.whatsapp_url);
                    if (waUrl) {
                        window.open(waUrl, '_blank', 'noopener');
                    }
                    this.consultForm.template_gap_notes = '';
                    this.consultTouchedSector = false;
                    this.consultTouchedScale = false;
                    this.syncConsultDefaultsFromBusiness();
                    await this.loadClientPortalData();
                    const ask = await Swal.fire({
                        icon: 'success',
                        title: 'Jadwal Konsultasi Disimpan',
                        text: result.message,
                        showCancelButton: Boolean(waUrl),
                        confirmButtonText: waUrl ? 'Buka WhatsApp SEKA GROUP →' : 'Selesai',
                        cancelButtonText: 'Tutup',
                        confirmButtonColor: '#0D7A5F',
                    });
                    if (ask.isConfirmed && waUrl) {
                        window.open(waUrl, '_blank', 'noopener');
                    }
                } else {
                    const firstErr = result.errors ? Object.values(result.errors).flat()[0] : null;
                    Swal.fire({ icon: 'error', title: 'Tidak Dapat Mengirim', text: firstErr || result.message || 'Periksa kembali isian Anda.', confirmButtonColor: '#0D7A5F' });
                    if (res.status === 429) await this.loadClientPortalData();
                }
            } finally {
                this.submittingConsult = false;
            }
        },
        async submitClientUat(tcId, status) {
            if (this.isSaving) return;
            this.isSaving = true;
            try {
                const res = await this.authFetch(`/api/client/uat/${tcId}`, {
                    method: 'POST',
                    body: JSON.stringify({ status }),
                });
                const result = await res.json().catch(() => ({}));
                if (res.ok) {
                    await this.loadClientPortalData();
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal Mengirim UAT', text: result.message || 'Status pengujian UAT gagal disimpan.', confirmButtonColor: '#0D7A5F' });
                }
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'Gagal Mengirim UAT', text: e.message || 'Koneksi ke server terputus.', confirmButtonColor: '#0D7A5F' });
            } finally {
                this.isSaving = false;
            }
        },
        formatConsultStatus(st) {
            const map = {
                new_lead: 'Pengajuan Baru',
                consultation_scheduled: 'Konsultasi Terjadwal',
                discovery: 'Analisis Kebutuhan Usaha',
                proposal_sent: 'Proposal Dikirim',
                payment_pending: 'Menunggu Pembayaran',
                ready_for_dev: 'Siap Dikerjakan',
                in_dev: 'Sedang Dikembangkan',
                client_uat: 'Pengujian UAT Anda',
                ready_to_deploy: 'Siap Rilis Produksi',
                live: 'Aktif Produksi',
                monthly_service_active: 'Layanan Bulanan Aktif',
            };
            return map[st] || st;
        },
        showSaveSuccessWithPreview(title, text = '', outletId = null) {
            if (!this.user || this.user.role !== 'owner') {
                Swal.fire({ icon: 'success', title, text, timer: 1500, showConfirmButton: false });
                return;
            }
            Swal.fire({
                icon: 'success',
                title,
                text,
                showDenyButton: true,
                confirmButtonText: 'Selesai',
                denyButtonText: 'Lihat di Preview Kasir',
                confirmButtonColor: '#0D7A5F',
                denyButtonColor: '#0D2620',
                timer: 7000,
                timerProgressBar: true,
            }).then((res) => {
                if (res.isDenied) {
                    this.openPosPreviewModal(outletId || this.selectedOutletId || null);
                }
            });
        },
        get posPreviewIframeUrl() {
            const oid = this.previewModalOutletId ? `&outlet_id=${encodeURIComponent(this.previewModalOutletId)}` : '';
            return `/pos?preview=1&embed=1${oid}&v=${this.previewModalVersion}`;
        },
        previewIframeTimer: null,
        startPosPreviewLoad() {
            this.previewIframeLoading = true;
            if (this.previewIframeTimer) clearTimeout(this.previewIframeTimer);
            this.previewIframeTimer = setTimeout(() => { this.previewIframeLoading = false; }, 8000);
        },
        finishPosPreviewLoad() {
            if (this.previewIframeTimer) { clearTimeout(this.previewIframeTimer); this.previewIframeTimer = null; }
            this.previewIframeLoading = false;
        },
        openPosPreviewModal(outletId = null) {
            if (!this.user || this.user.role !== 'owner') return;
            this.mobileMenuOpen = false;
            const list = this.outlets || [];
            const fallbackId = this.selectedOutletId || (list[0] ? list[0].id : '');
            this.previewModalOutletId = outletId ? String(outletId) : String(fallbackId || '');
            this.startPosPreviewLoad();
            this.previewModalVersion += 1;
            this.openDropdown = null;
            this.showPosPreviewModal = true;
            this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
        },
        selectPosPreviewOutlet(outletId) {
            this.previewModalOutletId = String(outletId || '');
            this.openDropdown = null;
            this.startPosPreviewLoad();
            this.previewModalVersion += 1;
        },
        reloadPosPreview() {
            this.startPosPreviewLoad();
            this.previewModalVersion += 1;
        },
        closePosPreviewModal() {
            if (this.previewIframeTimer) { clearTimeout(this.previewIframeTimer); this.previewIframeTimer = null; }
            this.showPosPreviewModal = false;
            this.previewIframeLoading = false;
            if (this.openDropdown === 'previewOutlet') this.openDropdown = null;
        },
        installKasirApk(mode = 'webapk') {
            if (!this.user || this.user.role !== 'owner') return;
            if (!this.business || !this.business.can_install_apk) {
                Swal.fire({
                    icon: 'info',
                    title: 'Paket Langganan Belum Aktif',
                    text: 'Aktifkan paket langganan terlebih dahulu di menu Langganan & Tagihan untuk memasang aplikasi kasir pada perangkat outlet.',
                    confirmButtonText: 'Buka Langganan & Tagihan',
                    showCancelButton: true,
                    cancelButtonText: 'Tutup',
                    confirmButtonColor: '#0D7A5F',
                }).then((res) => {
                    if (res.isConfirmed) this.setTab('billing');
                });
                return;
            }
            if (typeof window.triggerTandhaInstallApk === 'function') {
                return window.triggerTandhaInstallApk(mode);
            }
        },
        formatDecimalQty(val) {
            const n = Number(val || 0);
            if (Number.isInteger(n)) return n.toLocaleString('id-ID');
            return n.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 3 });
        },
        async loadIngredients() {
            if (!this.canManageIngredients) {
                this.ingredientList = [];
                return;
            }
            const outletParam = this.selectedOutletId || (this.user && this.user.outlet_id) || (this.outlets[0] ? this.outlets[0].id : '');
            const url = `/api/ingredients${outletParam ? '?outlet_id=' + outletParam : ''}`;
            const res = await this.authFetch(url);
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.status === 'success') {
                this.ingredientList = data.data || [];
            }
        },
        async loadIngredientMovements() {
            if (!this.canManageIngredients) {
                this.ingredientMovements = [];
                return;
            }
            const url = `/api/ingredients/movements${this.selectedOutletId ? '?outlet_id=' + this.selectedOutletId : ''}`;
            const res = await this.authFetch(url);
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.status === 'success') {
                this.ingredientMovements = data.data ? (data.data.data || []) : [];
            }
        },
        openCreateIngredientModal() {
            this.ingredientForm = { id: null, name: '', sku: '', unit_name: 'gram', cost_per_unit: 0, min_stock_alert: 100, initial_stock: 0 };
            this.showIngredientModal = true;
        },
        openEditIngredientModal(ing) {
            this.ingredientForm = {
                id: ing.id,
                name: ing.name || '',
                sku: ing.sku || '',
                unit_name: ing.unit_name || 'gram',
                cost_per_unit: Number(ing.cost_per_unit ?? 0),
                min_stock_alert: Number(ing.min_stock_alert ?? 0),
                initial_stock: Number(ing.current_stock ?? 0),
            };
            this.showIngredientModal = true;
        },
        async submitIngredientForm() {
            if (this.isSaving) return;
            this.isSaving = true;
            try {
                const isEdit = Boolean(this.ingredientForm.id);
                const payload = {
                    name: this.ingredientForm.name,
                    sku: this.ingredientForm.sku || null,
                    unit_name: this.ingredientForm.unit_name,
                    min_stock_alert: Number(this.ingredientForm.min_stock_alert ?? 0),
                };
                if (this.user && this.user.role === 'owner') {
                    payload.cost_per_unit = Number(this.ingredientForm.cost_per_unit ?? 0);
                }
                if (!isEdit) {
                    payload.initial_stock = Number(this.ingredientForm.initial_stock ?? 0);
                    payload.outlet_id = Number(this.selectedOutletId || (this.user && this.user.outlet_id) || (this.outlets[0] ? this.outlets[0].id : 1));
                }
                const res = await this.authFetch(isEdit ? `/api/ingredients/${this.ingredientForm.id}` : '/api/ingredients', {
                    method: isEdit ? 'PUT' : 'POST',
                    body: JSON.stringify(payload),
                });
                const result = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.showIngredientModal = false;
                    await Promise.all([this.loadIngredients(), this.loadProductsTable(), this.loadIngredientMovements()]);
                    Swal.fire({ icon: 'success', title: isEdit ? 'Bahan Diperbarui' : 'Bahan Ditambahkan', text: result.message, timer: 1500, showConfirmButton: false });
                } else {
                    const firstErr = result.errors ? Object.values(result.errors).flat()[0] : null;
                    Swal.fire({ icon: 'error', title: 'Gagal Menyimpan Bahan', text: firstErr || result.message || 'Periksa kembali data bahan baku.', confirmButtonColor: '#0D7A5F' });
                }
            } finally {
                this.isSaving = false;
            }
        },
        async archiveIngredient(ing) {
            if (this.isSaving) return;
            const { isConfirmed } = await Swal.fire({
                icon: 'warning',
                title: `Arsipkan Bahan "${ing.name}"?`,
                text: 'Bahan baku yang sedang dipakai pada resep aktif harus dilepas terlebih dahulu.',
                showCancelButton: true,
                confirmButtonText: 'Ya, Arsipkan',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#DC2626',
            });
            if (!isConfirmed) return;
            this.isSaving = true;
            try {
                const res = await this.authFetch(`/api/ingredients/${ing.id}`, { method: 'DELETE' });
                const result = await res.json().catch(() => ({}));
                if (res.ok) {
                    await this.loadIngredients();
                    Swal.fire({ icon: 'success', title: 'Bahan Diarsipkan', timer: 1400, showConfirmButton: false });
                } else {
                    Swal.fire({ icon: 'error', title: 'Tidak Dapat Diarsipkan', text: result.message || 'Bahan baku sedang digunakan.', confirmButtonColor: '#0D7A5F' });
                }
            } finally {
                this.isSaving = false;
            }
        },
        openIngAdjModal(ing = null) {
            const activeOutlets = (this.outlets || []).filter((o) => o.is_active !== false);
            const fallbackOutlet = activeOutlets[0] || (this.outlets || [])[0];
            this.ingAdjForm = {
                outlet_id: this.selectedOutletId || (this.user && this.user.outlet_id) || (fallbackOutlet ? fallbackOutlet.id : ''),
                ingredient_id: ing ? ing.id : (this.ingredientList[0] ? this.ingredientList[0].id : ''),
                type: 'adjustment_add',
                quantity: 100,
                reason: '',
            };
            this.showIngAdjModal = true;
        },
        async submitIngAdj() {
            if (this.isSaving || !this.ingAdjForm.outlet_id || !this.ingAdjForm.ingredient_id) return;
            this.isSaving = true;
            try {
                const res = await this.authFetch('/api/ingredients/adjust', {
                    method: 'POST',
                    body: JSON.stringify({
                        outlet_id: Number(this.ingAdjForm.outlet_id),
                        ingredient_id: Number(this.ingAdjForm.ingredient_id),
                        type: this.ingAdjForm.type,
                        quantity: Number(this.ingAdjForm.quantity),
                        reason: this.ingAdjForm.reason,
                    }),
                });
                const result = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.showIngAdjModal = false;
                    await Promise.all([this.loadIngredients(), this.loadIngredientMovements(), this.loadProductsTable()]);
                    this.showSaveSuccessWithPreview('Stok Bahan Diperbarui', result.message);
                } else {
                    const firstErr = result.errors ? Object.values(result.errors).flat()[0] : null;
                    Swal.fire({ icon: 'error', title: 'Gagal Penyesuaian Stok', text: firstErr || result.message || 'Periksa outlet, jumlah, dan alasan.', confirmButtonColor: '#0D7A5F' });
                }
            } finally {
                this.isSaving = false;
            }
        },
        async openRecipeModal(p) {
            if (!p || !this.canManageIngredients) return;
            await this.loadIngredients();
            const outletParam = this.selectedOutletId || (this.user && this.user.outlet_id) || (this.outlets[0] ? this.outlets[0].id : '');
            const res = await this.authFetch(`/api/products/${p.id}/recipe${outletParam ? '?outlet_id=' + outletParam : ''}`);
            const result = await res.json().catch(() => ({}));
            if (res.ok && result.data) {
                const items = (result.data.items || []).map((it) => ({
                    ingredient_id: String(it.ingredient_id),
                    quantity_required: Number(it.quantity_required),
                }));
                this.recipeForm = {
                    product_id: p.id,
                    product_name: p.name,
                    sell_price: Number(p.sell_price || 0),
                    uses_recipe: items.length > 0 ? Boolean(result.data.uses_recipe) : true,
                    sync_buy_price: true,
                    items: items.length > 0 ? items : [{ ingredient_id: this.ingredientList[0] ? String(this.ingredientList[0].id) : '', quantity_required: 1 }],
                };
                this.showRecipeModal = true;
            } else {
                Swal.fire({ icon: 'error', title: 'Gagal Memuat Resep', text: result.message || 'Tidak dapat memuat resep produk.', confirmButtonColor: '#0D7A5F' });
            }
        },
        addRecipeRow() {
            this.recipeForm.items.push({
                ingredient_id: this.ingredientList[0] ? String(this.ingredientList[0].id) : '',
                quantity_required: 1,
            });
        },
        removeRecipeRow(idx) {
            this.recipeForm.items.splice(idx, 1);
        },
        async saveProductRecipe() {
            if (this.isSaving || !this.recipeForm.product_id) return;
            const validItems = (this.recipeForm.items || [])
                .filter((r) => r.ingredient_id && Number(r.quantity_required) > 0)
                .map((r) => ({
                    ingredient_id: Number(r.ingredient_id),
                    quantity_required: Number(r.quantity_required),
                }));
            if (this.recipeForm.uses_recipe && validItems.length === 0) {
                Swal.fire({ icon: 'warning', title: 'Bahan Belum Dipilih', text: 'Tambahkan minimal 1 bahan baku dengan takaran > 0 untuk mengaktifkan resep.', confirmButtonColor: '#0D7A5F' });
                return;
            }
            this.isSaving = true;
            try {
                const res = await this.authFetch(`/api/products/${this.recipeForm.product_id}/recipe`, {
                    method: 'PUT',
                    body: JSON.stringify({
                        uses_recipe: Boolean(this.recipeForm.uses_recipe),
                        sync_buy_price: Boolean(this.recipeForm.sync_buy_price),
                        items: validItems,
                    }),
                });
                const result = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.showRecipeModal = false;
                    await Promise.all([this.loadProductsTable(), this.loadIngredients()]);
                    this.showSaveSuccessWithPreview('Resep & HPP Disimpan', result.message);
                } else {
                    const firstErr = result.errors ? Object.values(result.errors).flat()[0] : null;
                    Swal.fire({ icon: 'error', title: 'Gagal Menyimpan Resep', text: firstErr || result.message || 'Periksa komposisi bahan.', confirmButtonColor: '#0D7A5F' });
                }
            } finally {
                this.isSaving = false;
            }
        },
        openTransferModal() {
            const list = this.outlets || [];
            this.transferForm = {
                from_outlet_id: this.selectedOutletId || (list[0] ? list[0].id : ''),
                to_outlet_id: list[1] ? list[1].id : (list[0] ? list[0].id : ''),
                product_id: this.stockableProductsList[0] ? this.stockableProductsList[0].id : '',
                quantity: 1,
                reason: '',
            };
            this.showTransferModal = true;
        },
        async submitTransferStock() {
            if (this.isSaving) return;
            this.isSaving = true;
            try {
                const res = await this.authFetch('/api/inventory/transfer', {
                    method: 'POST',
                    body: JSON.stringify({
                        from_outlet_id: Number(this.transferForm.from_outlet_id),
                        to_outlet_id: Number(this.transferForm.to_outlet_id),
                        product_id: Number(this.transferForm.product_id),
                        quantity: Number(this.transferForm.quantity),
                        reason: this.transferForm.reason || null,
                    }),
                });
                const result = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.showTransferModal = false;
                    await this.loadInventoryData();
                    Swal.fire({ icon: 'success', title: 'Transfer Stok Berhasil', text: result.message, timer: 1600, showConfirmButton: false });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal Transfer Stok', text: result.message || 'Periksa cabang asal, tujuan, dan stok produk.', confirmButtonColor: '#0D7A5F' });
                }
            } finally {
                this.isSaving = false;
            }
        },
        openWholesaleModal(p) {
            if (!p) return;
            this.wholesaleForm = {
                product_id: p.id,
                product_name: p.name,
                sell_price: Number(p.sell_price || 0),
                tiers: Array.isArray(p.wholesale_tiers) ? p.wholesale_tiers.map((t) => ({ min_qty: Number(t.min_qty), unit_price: Number(t.unit_price) })) : [],
            };
            this.showWholesaleModal = true;
        },
        async saveWholesaleTiers() {
            if (this.isSaving || !this.wholesaleForm.product_id) return;
            this.isSaving = true;
            try {
                const res = await this.authFetch(`/api/products/${this.wholesaleForm.product_id}/wholesale-tiers`, {
                    method: 'PUT',
                    body: JSON.stringify({ tiers: this.wholesaleForm.tiers }),
                });
                const result = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.showWholesaleModal = false;
                    await this.loadProductsTable();
                    Swal.fire({ icon: 'success', title: 'Harga Grosir Disimpan', text: result.message, timer: 1500, showConfirmButton: false });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: result.message || 'Periksa tingkatan harga grosir.', confirmButtonColor: '#0D7A5F' });
                }
            } finally {
                this.isSaving = false;
            }
        },
        openBulkImportModal() {
            this.bulkImportFile = null;
            const el = document.getElementById('bulk-import-csv-file');
            if (el) el.value = '';
            this.showBulkImportModal = true;
        },
        downloadCsvImportTemplate() {
            const sample = 'name,sell_price,buy_price,initial_stock,category_name,sku,barcode,item_type\nEs Teh Manis,8000,2500,100,Minuman,SKU-001,899000111,product\n';
            const blob = new Blob([sample], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'template-import-tandha.csv';
            a.click();
            URL.revokeObjectURL(url);
        },
        async submitBulkImportCsv() {
            if (this.isSaving) return;
            if (!this.bulkImportFile) {
                Swal.fire({ icon: 'warning', title: 'File CSV Belum Dipilih', text: 'Silakan pilih file CSV katalog produk terlebih dahulu.', confirmButtonColor: '#0D7A5F' });
                return;
            }
            this.isSaving = true;
            try {
                const fd = new FormData();
                fd.append('file', this.bulkImportFile);
                if (this.selectedOutletId) fd.append('outlet_id', String(this.selectedOutletId));
                const res = await this.authFetch('/api/products/import-csv', { method: 'POST', body: fd });
                const result = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.showBulkImportModal = false;
                    await Promise.all([this.loadProductsTable(), this.loadCategories()]);
                    Swal.fire({ icon: 'success', title: 'Import Selesai', text: result.message, confirmButtonColor: '#0D7A5F' });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal Import CSV', text: result.message || 'Periksa format CSV Anda.', confirmButtonColor: '#0D7A5F' });
                }
            } finally {
                this.isSaving = false;
            }
        },
        async exportCsvReport(type) {
            const qs = `type=${encodeURIComponent(type)}&start_date=${this.reportStartDate}&end_date=${this.reportEndDate}${this.selectedOutletId ? '&outlet_id=' + this.selectedOutletId : ''}`;
            const res = await this.authFetch(`/api/reports/export?${qs}`);
            if (!res.ok) {
                const err = await res.json().catch(() => ({}));
                Swal.fire({ icon: 'error', title: 'Gagal Ekspor CSV', text: err.message || 'Ekspor tidak tersedia.', confirmButtonColor: '#0D7A5F' });
                return;
            }
            const blob = await res.blob();
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `tandha-laporan-${type}.csv`;
            a.click();
            URL.revokeObjectURL(url);
        },
        async loadCommissionReport() {
            if (!this.user || this.user.role !== 'owner' || !this.isOptInFeatureActive('feature_staff_commission')) return;
            const qs = `start_date=${this.reportStartDate}&end_date=${this.reportEndDate}${this.selectedOutletId ? '&outlet_id=' + this.selectedOutletId : ''}`;
            const res = await this.authFetch(`/api/reports/commissions?${qs}`);
            const result = await res.json().catch(() => ({}));
            if (res.ok && result.data) this.commissionData = result.data;
        },
        async loadReceivables() {
            if (!this.isOptInFeatureActive('feature_customer_receivables')) return;
            const res = await this.authFetch(`/api/pos/receivables${this.selectedOutletId ? '?outlet_id=' + this.selectedOutletId : ''}`);
            const result = await res.json().catch(() => ({}));
            if (res.ok && result.data) {
                this.receivablesList = result.data.receivables || [];
                this.receivablesTotalDue = Number(result.data.total_due || 0);
            }
        },
        openPayReceivableModal(rc) {
            this.payReceivableForm = {
                transaction_id: rc.id,
                invoice_number: rc.invoice_number,
                max_due: Number(rc.due_amount || 0),
                payment_method: 'cash',
                amount_paid: Number(rc.due_amount || 0),
                reference_number: '',
            };
            this.showPayReceivableModal = true;
        },
        async submitPayReceivable() {
            if (this.isSaving || !this.payReceivableForm.transaction_id) return;
            this.isSaving = true;
            try {
                const res = await this.authFetch(`/api/pos/receivables/${this.payReceivableForm.transaction_id}/pay`, {
                    method: 'POST',
                    body: JSON.stringify({
                        payment_method: this.payReceivableForm.payment_method,
                        amount_paid: Number(this.payReceivableForm.amount_paid),
                        reference_number: this.payReceivableForm.reference_number || null,
                    }),
                });
                const result = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.showPayReceivableModal = false;
                    await Promise.all([this.loadReceivables(), this.loadReports()]);
                    Swal.fire({ icon: 'success', title: 'Pembayaran Kasbon Dicatat', text: result.message, timer: 1600, showConfirmButton: false });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: result.message || 'Gagal mencatat pembayaran kasbon.', confirmButtonColor: '#0D7A5F' });
                }
            } finally {
                this.isSaving = false;
            }
        },
        inferExpenseGroup(categoryText) {
            const cat = String(categoryText || '').toLowerCase().trim();
            if (!cat) return 'other';
            if (/(gaji|karyawan|staf|pegawai|upah|bonus|lembur|tunjangan|bpjs|thr|payroll)/.test(cat)) return 'payroll';
            if (/(listrik|pln|token|air|pdam|internet|wifi|wi-fi|telepon|pulsa|gas|lpg)/.test(cat)) return 'utilities';
            if (/(sewa|kontrak|ruko|kios|booth|tempat|gedung|lapak|keamanan|kebersihan|sampah)/.test(cat)) return 'rent';
            if (/(kemasan|packaging|plastik|kertas|struk|thermal|atk|perlengkapan|sabun|tisu|cup)/.test(cat)) return 'supplies';
            if (/(servis|service|perawatan|perbaikan|renovasi|maintenance|teknisi|sparepart)/.test(cat)) return 'maintenance';
            if (/(iklan|promo|marketing|pemasaran|spanduk|brosur|ads|sosmed|endorse)/.test(cat)) return 'marketing';
            if (/(transport|bensin|bbm|ongkir|ekspedisi|kurir|parkir|tol|kirim)/.test(cat)) return 'logistics';
            if (/(pajak|pph|retribusi|admin|bank|qris|materai)/.test(cat)) return 'tax_admin';
            return 'other';
        },
        applyExpensePreset(category, costGroup) {
            this.expenseForm.type = 'expense';
            this.expenseForm.category = category;
            this.expenseForm.cost_group = costGroup || this.inferExpenseGroup(category);
        },
        async enableExpensesCashflowFeature(presetToOpen = null) {
            if (!this.isPlanFeatureEligible('feature_expenses_cashflow')) {
                Swal.fire({
                    icon: 'info',
                    title: 'Fitur Paket Starter+',
                    text: 'Aktifkan paket berlangganan aktif untuk mencatat biaya listrik, gaji karyawan, sewa & laba bersih.',
                    confirmButtonText: 'Lihat Paket',
                    showCancelButton: true,
                    confirmButtonColor: '#0D7A5F',
                }).then((r) => { if (r.isConfirmed) this.setTab('billing'); });
                return;
            }
            const res = await this.authFetch('/api/business/settings', {
                method: 'PUT',
                body: JSON.stringify({ feature_settings: { feature_expenses_cashflow: true } }),
            });
            if (res.ok) {
                this.featureSettingsForm.feature_expenses_cashflow = true;
                await Promise.all([this.loadInitialProfile(), this.loadReports()]);
                if (presetToOpen) {
                    this.openExpenseModal(presetToOpen.category, presetToOpen.costGroup);
                } else {
                    Swal.fire({ icon: 'success', title: 'Pencatatan Biaya Aktif', text: 'Sekarang Anda bisa mencatat listrik, gaji karyawan, air, dan sewa untuk menghitung Laba/Rugi Bersih.', confirmButtonColor: '#0D7A5F' });
                }
            } else {
                const err = await res.json().catch(() => ({}));
                Swal.fire({ icon: 'error', title: 'Gagal Mengaktifkan', text: err.message || 'Tidak dapat mengaktifkan modul biaya operasional.', confirmButtonColor: '#0D7A5F' });
            }
        },
        async openExpenseModalWithPreset(category, costGroup) {
            if (!this.isOptInFeatureActive('feature_expenses_cashflow')) {
                await this.enableExpensesCashflowFeature({ category, costGroup });
                return;
            }
            this.openExpenseModal(category, costGroup);
        },
        printProfitLossReport() {
            const s = this.plSummary || {};
            const esc = (v) => String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            const fmt = (n) => this.formatRupiah(n || 0);
            const bizName = esc((this.business && this.business.name) ? this.business.name : 'Usaha TANDHA POS');
            const groupsHtml = (this.plExpenseGroups || []).map((g) => `
                <tr><td style="padding:6px 0 6px 14px;color:#334155;">${esc(g.label)} (${Number(g.count || 0)} catatan)</td><td style="text-align:right;font-variant-numeric:tabular-nums;color:#b91c1c;">- ${esc(fmt(g.total))}</td></tr>
            `).join('') || '<tr><td style="padding:6px 0 6px 14px;color:#64748b;" colspan="2">Belum ada biaya operasional tercatat pada periode ini.</td></tr>';
            const outletHtml = (this.plOutletBreakdown || []).length > 1 ? `
                <h3 style="margin:18px 0 8px;font-size:12px;text-transform:uppercase;letter-spacing:.05em;color:#0f172a;">Perbandingan Performa Outlet</h3>
                <table style="width:100%;border-collapse:collapse;font-size:12px;">
                    <thead><tr style="border-bottom:1px solid #cbd5e1;color:#475569;"><th style="text-align:left;padding:6px 4px;">Outlet</th><th style="text-align:right;padding:6px 4px;">Omset</th><th style="text-align:right;padding:6px 4px;">HPP</th><th style="text-align:right;padding:6px 4px;">Beban</th><th style="text-align:right;padding:6px 4px;">Laba/Rugi</th></tr></thead>
                    <tbody>${(this.plOutletBreakdown || []).map((o) => `<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:6px 4px;">${esc(o.outlet_name)}</td><td style="text-align:right;padding:6px 4px;">${esc(fmt(o.net_revenue))}</td><td style="text-align:right;padding:6px 4px;">${esc(fmt(o.total_cogs))}</td><td style="text-align:right;padding:6px 4px;">${esc(fmt(Number(o.total_expenses || 0) + Number(o.total_commission || 0) + Number(o.waste_loss || 0)))}</td><td style="text-align:right;padding:6px 4px;font-weight:700;">${esc(fmt(o.net_profit))}</td></tr>`).join('')}</tbody>
                </table>` : '';
            const w = window.open('', '_blank', 'width=840,height=900');
            if (!w) return;
            w.document.write(`<!doctype html><html><head><meta charset="utf-8"><title>Laporan Laba Rugi - ${bizName}</title></head><body style="font-family:Inter,Arial,sans-serif;color:#0f172a;padding:28px;max-width:760px;margin:0 auto;">
                <div style="border-bottom:2px solid #0D2620;padding-bottom:12px;margin-bottom:16px;display:flex;justify-content:space-between;align-items:flex-end;">
                    <div><div style="font-size:11px;font-weight:700;color:#0D7A5F;text-transform:uppercase;">Laporan Laba Rugi (Profit & Loss)</div><h1 style="margin:2px 0;font-size:20px;">${bizName}</h1></div>
                    <div style="text-align:right;font-size:12px;color:#475569;">Periode: <strong>${esc(s.start_date || this.reportStartDate)}</strong> s/d <strong>${esc(s.end_date || this.reportEndDate)}</strong><br>Status: <strong>${esc(s.profit_status_label || '-')}</strong></div>
                </div>
                <table style="width:100%;border-collapse:collapse;font-size:13px;">
                    <tbody>
                        <tr style="border-bottom:1px solid #e2e8f0;"><td style="padding:7px 0;">1. Penjualan Kotor (${Number(s.transaction_count || 0)} transaksi lunas)</td><td style="text-align:right;">${esc(fmt(s.gross_sales))}</td></tr>
                        <tr style="border-bottom:1px solid #e2e8f0;"><td style="padding:7px 0;">2. Potongan / Diskon</td><td style="text-align:right;color:#b45309;">- ${esc(fmt(s.total_discount))}</td></tr>
                        <tr style="border-bottom:1px solid #cbd5e1;background:#f8fafc;font-weight:700;"><td style="padding:8px 6px;">A. Omset Usaha Bersih (Net Sales)</td><td style="text-align:right;padding:8px 6px;">${esc(fmt(s.total_revenue))}</td></tr>
                        <tr style="border-bottom:1px solid #e2e8f0;"><td style="padding:7px 0;">B. Harga Pokok Penjualan (HPP / Modal)</td><td style="text-align:right;color:#b91c1c;">- ${esc(fmt(s.total_cogs))}</td></tr>
                        <tr style="border-bottom:2px solid #0D7A5F;background:#ecfdf5;font-weight:700;"><td style="padding:8px 6px;color:#0D7A5F;">C. Laba Kotor (${Number(s.gross_margin_percentage ?? 0)}%)</td><td style="text-align:right;padding:8px 6px;color:#0D7A5F;">${esc(fmt(s.total_gross_profit))}</td></tr>
                        <tr><td colspan="2" style="padding:10px 0 4px;font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;">D. Biaya Operasional & Overhead</td></tr>
                        ${groupsHtml}
                        ${Number(s.total_commission || 0) > 0 ? `<tr><td style="padding:6px 0 6px 14px;">Komisi Layanan Jasa Staf</td><td style="text-align:right;color:#b45309;">- ${esc(fmt(s.total_commission))}</td></tr>` : ''}
                        ${Number(s.waste_loss || 0) > 0 ? `<tr><td style="padding:6px 0 6px 14px;">Kerugian Bahan Terbuang / Waste</td><td style="text-align:right;color:#b91c1c;">- ${esc(fmt(s.waste_loss))}</td></tr>` : ''}
                        <tr style="border-top:2px solid #0D2620;background:${Number(s.net_profit || 0) < 0 ? '#fff1f2' : '#0D2620'};color:${Number(s.net_profit || 0) < 0 ? '#9f1239' : '#ffffff'};font-weight:800;font-size:15px;">
                            <td style="padding:10px 8px;">E. ${Number(s.net_profit || 0) < 0 ? 'KERUGIAN BERSIH USAHA' : 'KEUNTUNGAN BERSIH USAHA'} (${Number(s.net_margin_percentage ?? 0)}%)</td>
                            <td style="text-align:right;padding:10px 8px;">${esc(fmt(s.net_profit))}</td>
                        </tr>
                    </tbody>
                </table>
                ${outletHtml}
                <div style="margin-top:16px;padding:10px;background:#f8fafc;border:1px solid #e2e8f0;font-size:11px;color:#475569;">
                    Catatan Non-Laba: Pajak Terkumpul (Titipan) ${esc(fmt(s.total_tax_collected))} · Service Charge ${esc(fmt(s.total_service_charge))} · Piutang Kasbon Belum Lunas ${esc(fmt(s.total_receivable_outstanding))} · Nota Void ${Number(s.void_count || 0)} (${esc(fmt(s.void_amount))}).
                </div>
            </body></html>`);
            w.document.close();
            w.focus();
            setTimeout(() => w.print(), 250);
        },
        async loadExpenses() {
            if (!this.isOptInFeatureActive('feature_expenses_cashflow')) return;
            const qs = `start_date=${this.reportStartDate}&end_date=${this.reportEndDate}${this.selectedOutletId ? '&outlet_id=' + this.selectedOutletId : ''}`;
            const res = await this.authFetch(`/api/expenses?${qs}`);
            const result = await res.json().catch(() => ({}));
            if (res.ok && result.data) {
                this.expensesList = result.data.expenses || [];
                this.expenseSummary = result.data.summary || {};
            }
        },
        openExpenseModal(presetCategory = 'Operasional', presetGroup = null) {
            const cat = presetCategory || 'Operasional';
            this.expenseForm = {
                id: null,
                outlet_id: this.selectedOutletId || (this.outlets[0] ? this.outlets[0].id : ''),
                type: 'expense',
                category: cat,
                cost_group: presetGroup || this.inferExpenseGroup(cat),
                amount: 0,
                payment_source: 'cash',
                reference_no: '',
                description: '',
                expense_date: localDateOffsetDash(0),
            };
            this.showExpenseModal = true;
        },
        openEditExpenseModal(ex) {
            this.expenseForm = {
                id: ex.id,
                outlet_id: ex.outlet_id || (this.outlets[0] ? this.outlets[0].id : ''),
                type: ex.type || 'expense',
                category: ex.category || 'Operasional',
                cost_group: ex.cost_group || this.inferExpenseGroup(ex.category),
                amount: Number(ex.amount || 0),
                payment_source: ex.payment_source || 'cash',
                reference_no: ex.reference_no || '',
                description: ex.description || '',
                expense_date: ex.expense_date || localDateOffsetDash(0),
            };
            this.showExpenseModal = true;
        },
        async submitExpenseForm() {
            if (this.isSaving) return;
            this.isSaving = true;
            try {
                const isEdit = Boolean(this.expenseForm.id);
                const payload = Object.assign({}, this.expenseForm);
                delete payload.id;
                if (!payload.cost_group && payload.type === 'expense') {
                    payload.cost_group = this.inferExpenseGroup(payload.category);
                }
                const url = isEdit ? `/api/expenses/${this.expenseForm.id}` : '/api/expenses';
                const res = await this.authFetch(url, {
                    method: isEdit ? 'PUT' : 'POST',
                    body: JSON.stringify(payload),
                });
                const result = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.showExpenseModal = false;
                    await Promise.all([
                        this.loadExpenses(),
                        (this.user && this.user.role === 'owner') ? Promise.all([this.loadReports(), this.loadOverview()]) : Promise.resolve(),
                    ]);
                    Swal.fire({ icon: 'success', title: isEdit ? 'Catatan Diperbarui' : 'Berhasil Disimpan', text: result.message, timer: 1500, showConfirmButton: false });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: result.message || 'Periksa nominal dan keterangan.', confirmButtonColor: '#0D7A5F' });
                }
            } finally {
                this.isSaving = false;
            }
        },
        async copyPreviousMonthExpenses() {
            const { isConfirmed } = await Swal.fire({
                title: 'Salin Biaya Rutin Bulan Lalu?',
                text: 'Menyalin pos Gaji Karyawan, Listrik, Air, Wi-Fi, dan Sewa dari bulan sebelumnya ke bulan berjalan (duplikat dilewati).',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#0D7A5F',
                confirmButtonText: 'Salin Sekarang',
                cancelButtonText: 'Batal',
            });
            if (!isConfirmed) return;
            const targetMonth = String(this.reportEndDate || localDateOffsetDash(0)).slice(0, 7);
            const res = await this.authFetch('/api/expenses/copy-previous-month', {
                method: 'POST',
                body: JSON.stringify({
                    outlet_id: this.selectedOutletId ? Number(this.selectedOutletId) : null,
                    target_month: targetMonth,
                }),
            });
            const result = await res.json().catch(() => ({}));
            if (res.ok) {
                await Promise.all([
                    this.loadExpenses(),
                    (this.user && this.user.role === 'owner') ? Promise.all([this.loadReports(), this.loadOverview()]) : Promise.resolve(),
                ]);
                Swal.fire({ icon: 'success', title: 'Selesai', text: result.message, confirmButtonColor: '#0D7A5F' });
            } else {
                Swal.fire({ icon: 'error', title: 'Gagal Menyalin', text: result.message || 'Gagal menyalin biaya rutin.', confirmButtonColor: '#0D7A5F' });
            }
        },
        async deleteExpense(id) {
            const { isConfirmed } = await Swal.fire({ title: 'Hapus catatan ini?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#DC2626', confirmButtonText: 'Hapus', cancelButtonText: 'Batal' });
            if (!isConfirmed) return;
            const res = await this.authFetch(`/api/expenses/${id}`, { method: 'DELETE' });
            if (res.ok) {
                await Promise.all([
                    this.loadExpenses(),
                    (this.user && this.user.role === 'owner') ? Promise.all([this.loadReports(), this.loadOverview()]) : Promise.resolve(),
                ]);
            }
        },
        async loadPurchasesData() {
            if (!this.isOptInFeatureActive('feature_supplier_purchases')) return;
            const tasks = [
                this.authFetch('/api/suppliers').then((r) => r.json()).then((d) => { if (d.status === 'success') this.suppliersList = d.data || []; }),
                this.authFetch(`/api/purchases${this.selectedOutletId ? '?outlet_id=' + this.selectedOutletId : ''}`).then((r) => r.json()).then((d) => { if (d.status === 'success') this.purchasesList = d.data || []; }),
                this.loadProductsTable(),
            ];
            if (this.canManageIngredients) tasks.push(this.loadIngredients());
            await Promise.all(tasks);
        },
        openSupplierModal() {
            this.supplierForm = { name: '', contact_name: '', phone: '', address: '' };
            this.showSupplierModal = true;
        },
        async submitSupplierForm() {
            if (this.isSaving) return;
            this.isSaving = true;
            try {
                const res = await this.authFetch('/api/suppliers', { method: 'POST', body: JSON.stringify(this.supplierForm) });
                const result = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.showSupplierModal = false;
                    await this.loadPurchasesData();
                    Swal.fire({ icon: 'success', title: 'Supplier Ditambahkan', timer: 1400, showConfirmButton: false });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: result.message || 'Gagal menambah supplier.', confirmButtonColor: '#0D7A5F' });
                }
            } finally {
                this.isSaving = false;
            }
        },
        async deleteSupplier(id) {
            const { isConfirmed } = await Swal.fire({
                title: 'Hapus data supplier ini?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#DC2626',
                confirmButtonText: 'Hapus',
                cancelButtonText: 'Batal',
            });
            if (!isConfirmed) return;
            const res = await this.authFetch(`/api/suppliers/${id}`, { method: 'DELETE' });
            const result = await res.json().catch(() => ({}));
            if (res.ok) {
                await this.loadPurchasesData();
                Swal.fire({ icon: 'success', title: 'Supplier Dihapus', timer: 1300, showConfirmButton: false });
            } else {
                Swal.fire({ icon: 'error', title: 'Tidak Dapat Dihapus', text: result.message || 'Supplier memiliki riwayat PO.', confirmButtonColor: '#0D7A5F' });
            }
        },
        openPurchaseModal() {
            if (this.suppliersList.length === 0) {
                this.openSupplierModal();
                return;
            }
            this.purchaseForm = {
                supplier_id: this.suppliersList[0] ? this.suppliersList[0].id : '',
                outlet_id: this.selectedOutletId || (this.outlets[0] ? this.outlets[0].id : ''),
                status: 'received',
                sync_buy_price: true,
                notes: '',
                items: [{ target_type: 'product', product_id: this.stockableProductsList[0] ? String(this.stockableProductsList[0].id) : '', ingredient_id: '', quantity: 10, buy_price: 0 }],
            };
            this.showPurchaseModal = true;
        },
        addPurchaseRow() {
            this.purchaseForm.items.push({ target_type: 'product', product_id: this.stockableProductsList[0] ? String(this.stockableProductsList[0].id) : '', ingredient_id: '', quantity: 1, buy_price: 0 });
        },
        async submitPurchaseForm() {
            if (this.isSaving) return;
            this.isSaving = true;
            try {
                const res = await this.authFetch('/api/purchases', {
                    method: 'POST',
                    body: JSON.stringify({
                        supplier_id: Number(this.purchaseForm.supplier_id),
                        outlet_id: Number(this.purchaseForm.outlet_id),
                        status: this.purchaseForm.status,
                        sync_buy_price: Boolean(this.purchaseForm.sync_buy_price),
                        notes: this.purchaseForm.notes || null,
                        items: (this.purchaseForm.items || []).map((it) => ({
                            target_type: it.target_type,
                            product_id: it.target_type === 'product' ? Number(it.product_id) : null,
                            ingredient_id: it.target_type === 'ingredient' ? Number(it.ingredient_id) : null,
                            quantity: Number(it.quantity),
                            buy_price: Number(it.buy_price || 0),
                        })),
                    }),
                });
                const result = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.showPurchaseModal = false;
                    await this.loadPurchasesData();
                    this.showSaveSuccessWithPreview('Pembelian Disimpan', result.message);
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal Menyimpan PO', text: result.message || 'Periksa supplier dan rincian item.', confirmButtonColor: '#0D7A5F' });
                }
            } finally {
                this.isSaving = false;
            }
        },
        async receivePurchaseOrder(id) {
            const res = await this.authFetch(`/api/purchases/${id}/receive`, { method: 'POST', body: JSON.stringify({ sync_buy_price: true }) });
            const result = await res.json().catch(() => ({}));
            if (res.ok) {
                await this.loadPurchasesData();
                Swal.fire({ icon: 'success', title: 'Stok Diterima', text: result.message, timer: 1500, showConfirmButton: false });
            } else {
                Swal.fire({ icon: 'error', title: 'Gagal', text: result.message || 'Gagal menerima PO.', confirmButtonColor: '#0D7A5F' });
            }
        },
        logout() {
            this.stopDashboardCsPolling();
            this.stopGlobalCsNotificationWatch();
            const nextLoginUrl = this.isCsWebAppContext() ? this.csLoginUrl() : '/login';
            localStorage.removeItem('pos_token');
            localStorage.removeItem('pos_user');
            window.location.href = nextLoginUrl;
        },
        moneyInput(num, maxDecimals = 0) {
            if (typeof window !== 'undefined' && typeof window.tandhaFormatDots === 'function') {
                return window.tandhaFormatDots(num, false, maxDecimals);
            }
            const parsed = Number(num || 0);
            if (!Number.isFinite(parsed) || parsed === 0) return '';
            return Math.round(parsed).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        },
        onMoney(ev, applyFn) {
            if (typeof window !== 'undefined' && typeof window.tandhaHandleMoneyInput === 'function') {
                window.tandhaHandleMoneyInput(ev, applyFn);
                return;
            }
            const raw = String((ev && ev.target && ev.target.value) || '').replace(/\D+/g, '');
            const num = raw === '' ? 0 : parseInt(raw, 10);
            if (typeof applyFn === 'function') applyFn(num);
            if (ev && ev.target) ev.target.value = raw === '' ? '' : num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        },
        onMoneyDecimal(ev, applyFn) {
            if (typeof window !== 'undefined' && typeof window.tandhaHandleDecimalMoneyInput === 'function') {
                window.tandhaHandleDecimalMoneyInput(ev, applyFn);
                return;
            }
            const raw = String((ev && ev.target && ev.target.value) || '').replace(/[^\d,]/g, '').replace(',', '.');
            const num = raw === '' ? 0 : parseFloat(raw);
            if (typeof applyFn === 'function') applyFn(Number.isFinite(num) ? num : 0);
        },
        formatRupiah(num) {
            if (typeof window !== 'undefined' && typeof window.tandhaFormatRupiah === 'function') {
                return window.tandhaFormatRupiah(num);
            }
            const n = Number(num || 0);
            const neg = n < 0 ? '-' : '';
            const parts = String(Math.round(Math.abs(n) * 100) / 100).split('.');
            return 'Rp ' + neg + parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.') + (parts[1] ? ',' + parts[1] : '');
        },
        formatDate(str) { return str ? new Date(str).toLocaleDateString('id-ID', { hour: '2-digit', minute: '2-digit' }) : '-'; }
    }
}


</script>
@endpush
