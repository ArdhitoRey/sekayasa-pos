<style>
    :where(#tandha-chatbot-root, #tandha-chatbot-root *, #tandha-chatbot-root *::before, #tandha-chatbot-root *::after) {
        box-sizing: border-box;
        border-style: solid;
        border-width: 0;
        border-color: #e2e8f0;
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    }
    :where(#tandha-chatbot-root button, #tandha-chatbot-root input, #tandha-chatbot-root textarea) {
        font-family: inherit;
        appearance: none;
        -webkit-appearance: none;
    }
    .tandha-cb-launcher {
        position: fixed;
        max-width: calc(100vw - 1.5rem);
        background: linear-gradient(135deg, #061A15 0%, #0D2620 52%, #114A3C 100%);
        border: 0;
        box-shadow: 0 14px 32px -8px rgba(6, 26, 21, 0.52);
        transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.22s ease, opacity 0.18s ease;
    }
    body.tandha-drawer-open .tandha-cb-launcher {
        opacity: 0 !important;
        pointer-events: none !important;
        transform: translateY(10px) !important;
    }
    .tandha-cb-launcher:hover {
        transform: translateY(-2px) scale(1.015);
        box-shadow: 0 20px 38px -8px rgba(6, 26, 21, 0.6);
    }
    .tandha-cb-launcher.tandha-cb-launcher-waiting {
        border: 2px solid #FACC15;
        box-shadow: 0 0 0 4px rgba(250, 204, 21, 0.36), 0 16px 34px -8px rgba(6, 26, 21, 0.56);
    }
    .tandha-cb-launcher.tandha-cb-launcher-waiting:hover {
        border-color: #FDE047;
        box-shadow: 0 0 0 5px rgba(250, 204, 21, 0.48), 0 20px 40px -8px rgba(6, 26, 21, 0.62);
    }
    .tandha-cb-launcher.tandha-cb-launcher-connected {
        border: 2px solid #34D399;
        box-shadow: 0 0 0 4px rgba(52, 211, 153, 0.36), 0 16px 34px -8px rgba(6, 26, 21, 0.56);
    }
    .tandha-cb-launcher.tandha-cb-launcher-connected:hover {
        border-color: #6EE7B7;
        box-shadow: 0 0 0 5px rgba(52, 211, 153, 0.48), 0 20px 40px -8px rgba(6, 26, 21, 0.62);
    }
    .tandha-cb-outer-ring {
        position: absolute;
        inset: -5px;
        border-radius: 9999px;
        pointer-events: none;
    }
    @keyframes tandha-cb-outer-pulse {
        0% { opacity: 0.92; transform: scale(1); }
        65% { opacity: 0.32; transform: scale(1.03, 1.12); }
        100% { opacity: 0.92; transform: scale(1); }
    }
    .tandha-cb-outer-waiting {
        border: 2px solid rgba(250, 204, 21, 0.88);
        animation: tandha-cb-outer-pulse 1.9s ease-in-out infinite;
    }
    .tandha-cb-outer-connected {
        border: 2px solid rgba(52, 211, 153, 0.88);
    }
    .tandha-cb-panel {
        width: 100%;
        height: min(84dvh, 640px);
        max-height: calc(100dvh - 1.5rem);
        background: linear-gradient(180deg, #081F19 0, #081F19 44px, #FFFFFF 44px, #FFFFFF 100%);
        border-radius: 22px 22px 0 0;
        border: 0 !important;
        outline: none !important;
        box-shadow: 0 -18px 48px -12px rgba(6, 26, 21, 0.44);
        transition: width 0.25s cubic-bezier(0.22, 1, 0.36, 1), height 0.25s cubic-bezier(0.22, 1, 0.36, 1);
    }
    @media (min-width: 640px) {
        .tandha-cb-panel {
            width: min(444px, calc(100vw - 2.5rem));
            height: min(580px, calc(100vh - 10.75rem));
            height: min(580px, calc(100dvh - 8.25rem));
            max-height: calc(100dvh - 7.5rem);
            border-radius: 22px;
            box-shadow: 0 28px 70px -14px rgba(6, 26, 21, 0.44);
        }
        .tandha-cb-panel.tandha-cb-panel-dashboard {
            height: min(620px, calc(100vh - 3rem));
            height: min(620px, calc(100dvh - 2.75rem));
            max-height: calc(100dvh - 2.5rem);
        }
        .tandha-cb-panel.tandha-cb-panel-expanded {
            width: min(560px, calc(100vw - 2.5rem));
            height: min(740px, calc(100dvh - 8.25rem));
        }
        .tandha-cb-panel.tandha-cb-panel-dashboard.tandha-cb-panel-expanded {
            height: min(760px, calc(100dvh - 2.75rem));
        }
    }
    .tandha-cb-header {
        background-color: #081F19;
        background-image:
            radial-gradient(rgba(52, 211, 153, 0.14) 1px, transparent 1px),
            radial-gradient(circle at 96% 6%, rgba(52, 211, 153, 0.24) 0%, transparent 48%),
            linear-gradient(135deg, #061813 0%, #0D2620 55%, #124639 100%);
        background-size: 16px 16px, 100% 100%, 100% 100%;
    }
    .tandha-cb-body {
        background: linear-gradient(180deg, #F0F7F4 0%, #F8FBFA 60%, #FFFFFF 100%);
        scrollbar-width: thin;
        scrollbar-color: rgba(13, 122, 95, 0.24) transparent;
    }
    .tandha-cb-body::-webkit-scrollbar {
        width: 4px;
    }
    .tandha-cb-body::-webkit-scrollbar-track {
        background: transparent;
    }
    .tandha-cb-body::-webkit-scrollbar-thumb {
        background: rgba(13, 122, 95, 0.24);
        border-radius: 999px;
    }
    .tandha-cb-bubble-user {
        background: linear-gradient(135deg, #0D7A5F 0%, #095C47 100%);
        color: #FFFFFF;
        border-radius: 16px 16px 4px 16px;
        box-shadow: 0 5px 14px -4px rgba(13, 122, 95, 0.32);
    }
    .tandha-cb-card-bot {
        background: #FFFFFF;
        color: #0D2620;
        border: 1px solid rgba(13, 38, 32, 0.09);
        border-radius: 16px 16px 16px 4px;
        box-shadow: 0 6px 20px -8px rgba(13, 38, 32, 0.12), 0 1px 3px rgba(13, 38, 32, 0.04);
    }
    .tandha-cb-card-cs {
        background: linear-gradient(135deg, #FFFFFF 0%, #ECFDF5 100%);
        color: #0D2620;
        border: 1px solid rgba(13, 122, 95, 0.28);
        border-radius: 16px 16px 16px 4px;
        box-shadow: 0 6px 18px -6px rgba(13, 122, 95, 0.18);
    }
    .tandha-cb-welcome-card {
        background: linear-gradient(135deg, #FFFFFF 0%, #F2FBF7 100%);
        border: 1px solid rgba(13, 122, 95, 0.18);
        border-radius: 16px;
        box-shadow: 0 8px 22px -12px rgba(13, 122, 95, 0.2);
    }
    .tandha-cb-text {
        display: block;
        margin: 0;
        white-space: pre-line;
        word-break: break-word;
    }
    @keyframes tandha-cb-ring {
        0% { transform: scale(0.95); opacity: 0.72; }
        75% { transform: scale(1.38); opacity: 0; }
        100% { transform: scale(1.38); opacity: 0; }
    }
    .tandha-cb-sonar {
        animation: tandha-cb-ring 2.4s cubic-bezier(0.22, 1, 0.36, 1) infinite;
    }
    @keyframes tandha-cb-msg-in {
        0% { opacity: 0; transform: translateY(8px) scale(0.985); }
        100% { opacity: 1; transform: translateY(0) scale(1); }
    }
    .tandha-cb-animate-in {
        animation: tandha-cb-msg-in 0.26s cubic-bezier(0.22, 1, 0.36, 1) both;
    }
    @keyframes tandha-cb-shimmer {
        0% { background-position: -200% 0; }
        100% { background-position: 200% 0; }
    }
    .tandha-cb-typing-card {
        background: linear-gradient(90deg, #FFFFFF 0%, #ECFAF4 45%, #FFFFFF 90%);
        background-size: 200% 100%;
        animation: tandha-cb-shimmer 1.6s infinite linear, tandha-cb-msg-in 0.2s cubic-bezier(0.22, 1, 0.36, 1) both;
        border: 1px solid rgba(13, 122, 95, 0.18);
        border-radius: 16px 16px 16px 4px;
        box-shadow: 0 4px 14px -6px rgba(13, 122, 95, 0.22);
    }
    @keyframes tandha-cb-wave {
        0%, 100% { transform: scale(0.65); opacity: 0.4; }
        50% { transform: scale(1.15); opacity: 1; }
    }
    .tandha-cb-wave-1 { animation: tandha-cb-wave 1.15s cubic-bezier(0.4, 0, 0.2, 1) infinite 0ms; }
    .tandha-cb-wave-2 { animation: tandha-cb-wave 1.15s cubic-bezier(0.4, 0, 0.2, 1) infinite 170ms; }
    .tandha-cb-wave-3 { animation: tandha-cb-wave 1.15s cubic-bezier(0.4, 0, 0.2, 1) infinite 340ms; }
</style>

<div id="tandha-chatbot-root" x-data="tandhaChatbotWidget()" x-init="initChatbot()" x-show="shouldShowChatbot" class="print:hidden" x-cloak>
    <!-- Single Clean Floating Launcher Pill (Public site & Login only; hidden on Dashboard so pagination & bottom controls are never covered) -->
    <button x-show="!isDashboardHost" type="button" @click="toggleChat()"
        aria-label="Buka Asisten Tanya TANDHA"
        :class="csLauncherState === 'waiting' ? 'tandha-cb-launcher-waiting' : (csLauncherState === 'connected' ? 'tandha-cb-launcher-connected' : '')"
        class="tandha-cb-launcher bottom-3 right-3 sm:bottom-5 sm:right-5 z-30 inline-flex items-center gap-2 sm:gap-3 h-10 sm:h-[50px] pl-2 pr-3 sm:pl-2.5 sm:pr-4 rounded-full text-white cursor-pointer">
        <!-- Outer Color Ring (Neutral by default; Yellow when CS waiting; Green when CS connected) -->
        <span x-show="!chatOpen && csLauncherState !== 'neutral'"
            :class="csLauncherState === 'waiting' ? 'tandha-cb-outer-waiting' : 'tandha-cb-outer-connected'"
            class="tandha-cb-outer-ring"></span>

        <span class="relative w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-[#114437] border flex items-center justify-center p-1 sm:p-1.5 shrink-0"
            :class="csLauncherState === 'waiting' ? 'border-amber-300/75' : (csLauncherState === 'connected' ? 'border-[#34D399]/75' : 'border-transparent')">
            <span x-show="!chatOpen && csLauncherState !== 'neutral'"
                :class="csLauncherState === 'waiting' ? 'border-amber-300/80' : 'border-[#34D399]/75'"
                class="tandha-cb-sonar absolute inset-0 rounded-full border pointer-events-none"></span>
            <img x-show="!chatOpen" src="/assets/Logo%20Tandha.svg" alt="TANDHA" class="w-full h-full object-contain relative z-10">
            <svg x-show="chatOpen" class="w-4 h-4 text-slate-100 relative z-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            <span x-show="!chatOpen && csLauncherState !== 'neutral'"
                :class="csLauncherState === 'waiting' ? 'bg-amber-400' : 'bg-[#34D399]'"
                class="absolute -top-0.5 -right-0.5 w-2.5 h-2.5 rounded-full border-2 border-[#0D2620] z-20"></span>
        </span>
        <span class="flex flex-col items-start leading-tight text-left relative z-10">
            <span class="text-[11px] sm:text-[12px] font-extrabold tracking-wide text-white" x-text="chatOpen ? 'TUTUP CHAT' : 'TANYA TANDHA'"></span>
            <span x-show="!chatOpen" class="hidden sm:block text-[10px] font-semibold"
                :class="csLauncherState === 'waiting' ? 'text-amber-300' : (csLauncherState === 'connected' ? 'text-[#34D399]' : 'text-slate-300')"
                x-text="csLauncherState === 'waiting' ? (csStatus === 'queued_offhours' ? ('Ditahan • Buka ' + csNextOpenShort) : 'Menunggu CS TANDHA...') : (csLauncherState === 'connected' ? (assignedCsName ? 'Terhubung • ' + assignedCsName : 'Live Chat CS Terhubung') : (csSchedule && !csSchedule.is_open ? ('FAQ 24 Jam • CS Buka ' + csNextOpenShort) : 'Asisten FAQ & Live CS'))"></span>
        </span>
        <span x-show="!chatOpen && csUnreadCount > 0"
            class="relative z-10 min-w-[20px] h-[20px] px-1.5 rounded-full bg-rose-500 text-white text-[10px] font-extrabold inline-flex items-center justify-center leading-none shadow-sm"
            x-text="csUnreadCount"></span>
    </button>

    <!-- Mobile Dimmed Backdrop (Clean Native Sheet Contrast on Phones) -->
    <div x-show="chatOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="chatOpen = false"
        class="fixed inset-0 z-[940] bg-[#061813]/45 backdrop-blur-[2px] sm:hidden"></div>

    <!-- Main Concierge Chat Panel (Mobile Bottom Sheet / Desktop Floating Popover) -->
    <div x-show="chatOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-3 sm:scale-95"
        @keydown.window.escape="if (chatOpen) chatOpen = false"
        :class="[(isExpanded ? 'tandha-cb-panel-expanded' : ''), (isDashboardHost ? 'tandha-cb-panel-dashboard sm:bottom-5' : 'sm:bottom-[5rem]')]"
        class="tandha-cb-panel fixed inset-x-0 bottom-0 sm:inset-x-auto sm:right-5 z-[950] flex flex-col overflow-hidden text-left">

        <!-- Atmospheric Emerald Hero Header (Borderless, zero white edge) -->
        <div class="tandha-cb-header shrink-0 px-3.5 pt-2 pb-3 sm:py-3 text-white">
            <div class="sm:hidden flex justify-center pb-2">
                <span class="w-10 h-1 rounded-full bg-white/25"></span>
            </div>
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                    <div class="relative w-9 h-9 rounded-xl bg-white/10 flex items-center justify-center p-1.5 shrink-0 backdrop-blur-md">
                        <img src="/assets/Logo%20Tandha.svg" alt="TANDHA" class="w-full h-full object-contain">
                        <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full border-2 border-[#09211B]"
                            :class="(chatMode !== 'bot' && (csIsWaitingOrQueued || (csSchedule && !csSchedule.is_open))) ? 'bg-amber-400' : 'bg-[#34D399]'"></span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-[12.5px] font-extrabold tracking-wide text-white whitespace-nowrap"
                                x-text="chatMode === 'cs_live' ? 'CS LIVE TANDHA' : (chatMode === 'cs_form' ? 'HUBUNGI CS TANDHA' : 'ASISTEN TANDHA')"></span>
                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full border text-[9px] font-extrabold uppercase tracking-wider shrink-0"
                                :class="(chatMode !== 'bot' && (csIsWaitingOrQueued || (csSchedule && !csSchedule.is_open)))
                                    ? 'bg-amber-400/15 border-amber-300/40 text-amber-300'
                                    : 'bg-[#34D399]/15 border-[#34D399]/40 text-[#34D399]'">
                                <span class="w-1.5 h-1.5 rounded-full" :class="(chatMode !== 'bot' && (csIsWaitingOrQueued || (csSchedule && !csSchedule.is_open))) ? 'bg-amber-300' : 'bg-[#34D399]'"></span>
                                <span x-text="chatMode === 'cs_live' ? (csStatus === 'queued_offhours' ? 'Ditahan' : (csStatus === 'waiting_cs' ? 'Antrean' : (csStatus === 'resolved' ? 'Selesai' : 'Terhubung'))) : (chatMode === 'cs_form' && csSchedule && !csSchedule.is_open ? 'Luar Jam' : 'Online')"></span>
                            </span>
                        </div>
                        <div class="text-[10.5px] text-emerald-100/80 truncate mt-0.5"
                            x-text="chatMode === 'cs_live' ? (csStatus === 'queued_offhours' ? ('Ditahan s/d ' + csNextOpenShort) : (csAgentTypingName ? (csAgentTypingName + ' sedang mengetik...') : (assignedCsName ? ('Dijawab oleh ' + assignedCsName) : 'Menunggu staf Customer Service TANDHA'))) : (csSchedule && !csSchedule.is_open ? ('FAQ 24 Jam • CS buka ' + csNextOpenShort) : 'by SEKA GROUP • FAQ & Customer Service')"></div>
                    </div>
                </div>
                <div class="flex items-center gap-1 shrink-0">
                    <button type="button" @click="toggleExpand()" :title="isExpanded ? 'Perkecil jendela' : 'Perluas jendela'"
                        class="hidden sm:inline-flex w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-white border-0 items-center justify-center transition cursor-pointer">
                        <svg x-show="!isExpanded" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" x2="14" y1="3" y2="10"/><line x1="3" x2="10" y1="21" y2="14"/></svg>
                        <svg x-show="isExpanded" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="4 14 10 14 10 20"/><polyline points="20 10 14 10 14 4"/><line x1="14" x2="21" y1="10" y2="3"/><line x1="3" x2="10" y1="21" y2="14"/></svg>
                    </button>
                    <button type="button" @click="resetChat()" title="Mulai ulang percakapan"
                        class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-white border-0 inline-flex items-center justify-center transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                    </button>
                    <button type="button" @click="chatOpen = false" aria-label="Tutup"
                        class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-white/90 hover:text-white flex items-center justify-center border-0 transition cursor-pointer">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>
            </div>

            <!-- Mode Switch Bar (FAQ vs Live Customer Service) -->
            <div x-show="chatMode !== 'bot' || supportChatToken" class="mt-2 pt-2 border-t border-emerald-950/60 flex items-center justify-between gap-2 text-[10.5px]">
                <button type="button" @click="switchToBotMode()"
                    class="px-2 py-0.5 rounded-md border-0 text-[10px] font-bold transition cursor-pointer"
                    :class="chatMode === 'bot' ? 'bg-[#34D399] text-[#061A15]' : 'bg-white/10 text-emerald-100 hover:bg-white/20'">
                    FAQ Cepat
                </button>
                <button type="button" @click="openCsMode()"
                    class="px-2 py-0.5 rounded-md border-0 text-[10px] font-bold transition cursor-pointer"
                    :class="chatMode !== 'bot' ? 'bg-[#34D399] text-[#061A15]' : 'bg-white/10 text-emerald-100 hover:bg-white/20'">
                    Live Chat CS TANDHA
                </button>
            </div>
        </div>

        <!-- BODY 1: BOT FAQ MODE -->
        <div x-show="chatMode === 'bot'" id="tandha-chat-body" class="tandha-cb-body flex-1 min-h-0 overflow-y-auto px-3.5 py-3 space-y-2.5">
            <!-- Concierge Welcome Hero -->
            <div x-show="messages.length === 1" class="space-y-2.5">
                <div class="tandha-cb-welcome-card p-3">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#0D7A5F]">ASISTEN RESMI TANDHA POS</span>
                        <span class="px-2 py-0.5 rounded-full bg-[#E6F4EF] text-[9.5px] font-bold text-[#0D7A5F]">FAQ &amp; Live CS</span>
                    </div>
                    <h4 class="text-[13px] font-extrabold text-[#0D2620] leading-snug">Ada yang ingin ditanyakan seputar TANDHA?</h4>
                    <p class="text-[11.5px] text-[#4B635D] leading-snug mt-0.5 mb-0">Pilih topik populer atau ketik bebas. Jika butuh bantuan lebih lanjut, Anda dapat langsung chat Tim Customer Service TANDHA di sini.</p>
                </div>

                <!-- 2-Column Compact Bento Topic Grid -->
                <div>
                    <div class="flex items-center justify-between px-0.5 mb-1.5">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Topik Populer</span>
                        <button type="button" @click="showAllTopics = !showAllTopics"
                            class="text-[10.5px] font-bold text-[#0D7A5F] hover:underline bg-transparent border-0 p-0 cursor-pointer"
                            x-text="showAllTopics ? 'Ringkas (6)' : 'Semua (' + quickTopics.length + ')'"></button>
                    </div>
                    <div class="grid grid-cols-2 gap-1.5">
                        <template x-for="tp in visibleWelcomeTopics" :key="'wg-' + tp.id">
                            <button type="button" @click="pickQuickTopic(tp)"
                                class="group flex items-center gap-2 p-2 rounded-xl bg-white hover:bg-[#E6F4EF]/80 text-left border border-slate-200/90 hover:border-[#0D7A5F]/50 shadow-sm transition cursor-pointer">
                                <span class="w-7 h-7 rounded-lg bg-[#E6F4EF] group-hover:bg-[#0D7A5F] text-[#0D7A5F] group-hover:text-white flex items-center justify-center shrink-0 transition">
                                    <svg x-show="tp.icon === 'tag'" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/></svg>
                                    <svg x-show="tp.icon === 'layers'" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/></svg>
                                    <svg x-show="tp.icon === 'sparkles'" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/></svg>
                                    <svg x-show="tp.icon === 'user'" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                    <svg x-show="tp.icon === 'smartphone'" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect width="14" height="20" x="5" y="2" rx="2" ry="2"/><path d="M12 18h.01"/></svg>
                                    <svg x-show="tp.icon === 'store'" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M2 7h20"/></svg>
                                    <svg x-show="tp.icon === 'creditCard'" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                                    <svg x-show="tp.icon === 'printer'" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/><rect x="6" y="14" width="12" height="8" rx="1"/></svg>
                                    <svg x-show="tp.icon === 'play'" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/></svg>
                                    <svg x-show="tp.icon === 'shield'" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
                                    <svg x-show="tp.icon === 'phone'" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                </span>
                                <span class="text-[11px] font-bold text-[#0D2620] leading-tight line-clamp-2" x-text="tp.shortLabel || tp.label"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Collapsible History Toggle -->
            <div x-show="hiddenHistoryCount > 0" class="flex justify-center pb-0.5">
                <button type="button" @click="showAllHistory = !showAllHistory"
                    class="px-3 py-1 rounded-full bg-white hover:bg-[#E6F4EF] border border-slate-200 text-[10.5px] font-bold text-[#0D7A5F] shadow-sm transition cursor-pointer"
                    x-text="showAllHistory ? 'Tampilkan pertanyaan terakhir saja' : 'Lihat ' + hiddenHistoryCount + ' pesan sebelumnya'"></button>
            </div>

            <!-- Deterministic Rendered Messages (Zero Leaking Buttons from Older Turns!) -->
            <template x-for="msg in renderedMessages" :key="msg.uid">
                <div :id="'tandha-cb-msg-' + msg.uid"
                    class="tandha-cb-animate-in flex flex-col gap-1"
                    :class="msg.sender === 'user' ? 'items-end' : 'items-start'">

                    <!-- User Bubble -->
                    <div x-show="msg.sender === 'user'" class="tandha-cb-bubble-user max-w-[85%] px-3.5 py-2 text-[12px] leading-snug font-semibold"><span class="tandha-cb-text" x-text="msg.text"></span></div>

                    <!-- Rich Compact Bot Response Card -->
                    <div x-show="msg.sender === 'bot'" class="tandha-cb-card-bot w-full max-w-[97%] p-3 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 text-[9.5px] font-extrabold uppercase tracking-wider text-[#0D7A5F]">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#0D7A5F]"></span>
                                <span x-text="msg.badge || 'ASISTEN TANDHA'"></span>
                            </span>
                        </div>

                        <div x-show="msg.title" class="text-[12.5px] font-extrabold text-[#0D2620] leading-snug" x-text="msg.title"></div>

                        <p class="tandha-cb-text text-[11.5px] leading-[1.48] text-[#3D544E]" x-text="msg.text"></p>

                        <!-- Compact Highlight List -->
                        <div x-show="msg.highlights && msg.highlights.length > 0" class="rounded-xl bg-[#F4FAF7] border border-[#0D7A5F]/15 divide-y divide-[#0D7A5F]/10 overflow-hidden">
                            <template x-for="(hl, hIdx) in (msg.highlights || [])" :key="'hl-' + msg.uid + '-' + hIdx">
                                <div class="px-2.5 py-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-[11px] font-extrabold text-[#0D2620]" x-text="hl.label"></span>
                                        <span class="px-1.5 py-0.5 rounded bg-[#E0F3EC] text-[#0D7A5F] text-[10px] font-extrabold shrink-0" x-text="hl.value"></span>
                                    </div>
                                    <div x-show="hl.sub" class="text-[10.5px] text-[#4D665F] leading-snug mt-0.5" x-text="hl.sub"></div>
                                </div>
                            </template>
                        </div>

                        <!-- Compact Tip Strip -->
                        <div x-show="msg.tip" class="flex items-start gap-1.5 px-2.5 py-1.5 rounded-lg bg-emerald-50/80 border border-emerald-900/10 text-[10.5px] text-[#144639] leading-snug">
                            <svg class="w-3.5 h-3.5 text-[#0D7A5F] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                            <span x-text="msg.tip"></span>
                        </div>
                    </div>

                    <!-- Inline Follow-up Chips + Page CTA + In-System Customer Service Escalation -->
                    <div x-show="msg.sender === 'bot' && ((msg.suggestions && msg.suggestions.length > 0) || msg.action || msg.suggestLiveCs)" class="flex flex-wrap items-center gap-1.5 max-w-[97%] pt-0.5">
                        <template x-for="sug in resolveSuggestions(msg.suggestions)" :key="'sug-' + msg.uid + '-' + sug.id">
                            <button type="button" @click="pickQuickTopic(sug)"
                                class="inline-flex items-center px-2.5 py-1 rounded-full bg-white hover:bg-[#0D7A5F] text-[#0D7A5F] hover:text-white border border-[#0D7A5F]/25 text-[10.5px] font-bold shadow-sm transition cursor-pointer">
                                <span x-text="sug.shortLabel || sug.label"></span>
                            </button>
                        </template>
                        <a x-show="msg.action" :href="msg.action ? msg.action.href : '#'"
                            class="inline-flex items-center px-2.5 py-1 rounded-lg bg-white hover:bg-[#E6F4EF] text-[#0D2620] hover:text-[#0D7A5F] border border-slate-200 hover:border-[#0D7A5F]/40 text-[10.5px] font-extrabold shadow-sm transition no-underline"
                            x-text="msg.action ? msg.action.label : ''"></a>
                        <button x-show="msg.suggestLiveCs" type="button" @click="startCsEscalation(msg.userQuery || '')"
                            class="inline-flex items-center justify-center gap-1 px-2.5 py-1 rounded-lg bg-[#0D2620] hover:bg-[#144337] text-[#34D399] border border-[#34D399]/35 text-[10.5px] font-extrabold shadow-sm transition cursor-pointer">
                            <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            <span>Chat Customer Service TANDHA →</span>
                        </button>
                    </div>
                </div>
            </template>

            <!-- Smooth Shimmer + Wave Typing Indicator -->
            <div x-show="isTyping" class="flex flex-col items-start">
                <div class="tandha-cb-typing-card px-3.5 py-2.5 inline-flex items-center gap-2.5">
                    <span class="inline-flex items-center gap-1">
                        <span class="tandha-cb-wave-1 w-2 h-2 rounded-full bg-[#0D7A5F]"></span>
                        <span class="tandha-cb-wave-2 w-2 h-2 rounded-full bg-[#10B981]"></span>
                        <span class="tandha-cb-wave-3 w-2 h-2 rounded-full bg-[#34D399]"></span>
                    </span>
                    <span class="text-[11px] font-semibold text-[#144639]">Menyiapkan jawaban terbaik...</span>
                </div>
            </div>
        </div>

        <!-- BODY 2: CS ESCALATION FORM (IN-SYSTEM, NO WHATSAPP) -->
        <div x-show="chatMode === 'cs_form'" class="tandha-cb-body flex-1 min-h-0 overflow-y-auto px-3.5 py-3.5 space-y-3">
            <div class="tandha-cb-welcome-card p-3.5 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#0D7A5F]">LIVE CHAT CUSTOMER SERVICE</span>
                    <button type="button" @click="switchToBotMode()" class="text-[10.5px] font-bold text-slate-500 hover:text-[#0D2620] bg-transparent border-0 p-0 cursor-pointer">← Kembali FAQ</button>
                </div>
                <div class="text-[13px] font-extrabold text-[#0D2620]">Terhubung Langsung dengan Tim CS TANDHA</div>
                <p class="text-[11.5px] text-[#4B635D] leading-snug mb-0">Percakapan tetap berada di dalam sistem TANDHA dan akan dijawab langsung oleh staf Customer Service kami.</p>

                <div x-show="csSchedule && !csSchedule.is_open" class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900 leading-snug space-y-0.5">
                    <div class="font-extrabold text-amber-950">Di Luar Jam Layanan CS (<span x-text="csSchedule ? csSchedule.hours_label : 'Senin – Sabtu, 08.30 – 17.30 WIB'"></span>)</div>
                    <div>Pesan Anda akan <strong>ditahan terlebih dahulu</strong> dan otomatis diteruskan ke antrean Customer Service mulai <strong x-text="csNextOpenLabel"></strong>.</div>
                </div>

                <form @submit.prevent="submitCsEscalation()" class="space-y-2.5 pt-1">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-600 mb-1">Nama Anda *</label>
                        <input type="text" x-model="csForm.name" required maxlength="120" placeholder="Nama lengkap / usaha Anda"
                            class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200 focus:border-[#0D7A5F] text-[12px] text-[#0D2620] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-600 mb-1">Email / No. HP (Opsional)</label>
                        <input type="text" x-model="csForm.contact" maxlength="120" placeholder="Agar CS mudah mengenali akun Anda"
                            class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200 focus:border-[#0D7A5F] text-[12px] text-[#0D2620] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-600 mb-1">Pertanyaan untuk Customer Service *</label>
                        <textarea x-model="csForm.question" required rows="3" maxlength="1500" placeholder="Jelaskan kendala atau hal yang ingin ditanyakan..."
                            class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200 focus:border-[#0D7A5F] text-[12px] text-[#0D2620] focus:outline-none resize-none"></textarea>
                    </div>
                    <button type="submit" :disabled="csConnecting"
                        class="w-full py-2.5 px-4 rounded-xl bg-[#0D7A5F] hover:bg-[#095C47] disabled:opacity-50 text-white text-[12px] font-extrabold transition cursor-pointer">
                        <span x-text="csConnecting ? 'Menyimpan ke Antrean CS...' : ((csSchedule && !csSchedule.is_open) ? ('Simpan & Tahan Chat s/d ' + csNextOpenShort + ' →') : 'Kirim & Sambungkan ke Customer Service →')"></span>
                    </button>
                </form>
            </div>
        </div>

        <!-- BODY 3: REAL DATABASE LIVE CHAT WITH CUSTOMER SERVICE -->
        <div x-show="chatMode === 'cs_live'" id="tandha-cs-live-body" class="tandha-cb-body flex-1 min-h-0 overflow-y-auto px-3.5 py-3 space-y-2.5">
            <template x-for="cm in csMessages" :key="'csm-' + cm.id">
                <div class="tandha-cb-animate-in flex flex-col gap-1"
                    :class="cm.sender_type === 'visitor' ? 'items-end' : 'items-start'">
                    <div x-show="cm.sender_type !== 'visitor'" class="flex items-center gap-1.5 px-1">
                        <span class="w-1.5 h-1.5 rounded-full" :class="cm.sender_type === 'customer_service' ? 'bg-[#0D7A5F]' : 'bg-slate-400'"></span>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider"
                            :class="cm.sender_type === 'customer_service' ? 'text-[#0D7A5F]' : 'text-slate-500'"
                            x-text="cm.sender_type === 'customer_service' ? ('CS • ' + cm.sender_name) : cm.sender_name"></span>
                    </div>
                    <div class="max-w-[88%] px-3.5 py-2.5 text-[12px] leading-relaxed"
                        :class="cm.sender_type === 'visitor'
                            ? 'tandha-cb-bubble-user font-medium'
                            : (cm.sender_type === 'customer_service' ? 'tandha-cb-card-cs font-medium' : 'tandha-cb-card-bot text-slate-600')"><span class="tandha-cb-text" x-text="cm.message"></span></div>
                </div>
            </template>

            <div x-show="csStatus === 'queued_offhours' && !csAgentTypingName" class="flex items-start gap-2 px-3 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900 leading-snug">
                <span class="w-2 h-2 rounded-full bg-amber-500 mt-1 shrink-0"></span>
                <span><strong>Chat Ditahan (Luar Jam Layanan):</strong> CS TANDHA buka <span x-text="csSchedule ? csSchedule.hours_label : 'Senin – Sabtu, 08.30 – 17.30 WIB'"></span>. Pesan Anda otomatis diteruskan ke tim CS mulai <strong x-text="csNextOpenLabel"></strong>.</span>
            </div>

            <div x-show="csStatus === 'waiting_cs' && !csAgentTypingName" class="flex items-center gap-2 px-3 py-2 rounded-xl bg-amber-50 border border-amber-200/80 text-[11px] text-amber-800">
                <span class="w-2 h-2 rounded-full bg-amber-500 tandha-cb-wave-2 shrink-0"></span>
                <span>Menunggu Customer Service TANDHA bergabung membalas chat Anda...</span>
            </div>

            <!-- Real-Time Admin / CS Typing Animation -->
            <div x-show="csAgentTypingName" class="flex flex-col items-start gap-1 tandha-cb-animate-in">
                <div class="flex items-center gap-1.5 px-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#0D7A5F]"></span>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#0D7A5F]" x-text="'CS • ' + csAgentTypingName"></span>
                </div>
                <div class="tandha-cb-typing-card px-3.5 py-2.5 inline-flex items-center gap-2.5">
                    <span class="inline-flex items-center gap-1">
                        <span class="tandha-cb-wave-1 w-2 h-2 rounded-full bg-[#0D7A5F]"></span>
                        <span class="tandha-cb-wave-2 w-2 h-2 rounded-full bg-[#10B981]"></span>
                        <span class="tandha-cb-wave-3 w-2 h-2 rounded-full bg-[#34D399]"></span>
                    </span>
                    <span class="text-[11px] font-semibold text-[#144639]" x-text="csAgentTypingName + ' sedang mengetik balasan...'"></span>
                </div>
            </div>
        </div>

        <!-- Expandable Quick-Topics Drawer (Bot Mode Only) -->
        <div x-show="chatMode === 'bot' && showTopicDrawer && messages.length > 1" x-transition.opacity.duration.150ms
            class="shrink-0 bg-[#F4F9F6] border-t border-slate-200/80 px-3 py-2.5">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#0D7A5F]">Pilih Topik Lain</span>
                <button type="button" @click="showTopicDrawer = false" class="text-[10.5px] font-bold text-slate-500 hover:text-[#0D2620] bg-transparent border-0 p-0 cursor-pointer">Tutup</button>
            </div>
            <div class="flex flex-wrap gap-1.5">
                <template x-for="tp in quickTopics" :key="'drw-' + tp.id">
                    <button type="button" @click="pickQuickTopic(tp); showTopicDrawer = false"
                        class="px-2.5 py-1 rounded-full bg-white hover:bg-[#0D7A5F] text-[#0D2620] hover:text-white border border-slate-200 hover:border-[#0D7A5F] text-[10.5px] font-bold transition cursor-pointer"
                        x-text="tp.shortLabel || tp.label"></button>
                </template>
            </div>
        </div>

        <!-- Composer (Shared cleanly for Bot Mode & Live CS Chat Mode!) -->
        <form x-show="chatMode !== 'cs_form'" @submit.prevent="chatMode === 'cs_live' ? sendCsLiveMessage() : sendUserQuestion()" class="shrink-0 px-3 pt-2 pb-2 bg-white border-t border-slate-200/80">
            <div class="flex items-center gap-1.5 p-1 pl-2.5 bg-[#F4F8F6] border border-slate-200 focus-within:bg-white focus-within:border-[#0D7A5F] focus-within:ring-2 focus-within:ring-[#0D7A5F]/15 rounded-2xl transition">
                <button x-show="chatMode === 'bot' && messages.length > 1" type="button" @click="showTopicDrawer = !showTopicDrawer"
                    title="Daftar topik cepat"
                    :class="showTopicDrawer ? 'bg-[#0D7A5F] text-white' : 'bg-white text-[#0D7A5F] hover:bg-[#E6F4EF]'"
                    class="shrink-0 h-8 px-2.5 rounded-xl border border-slate-200/80 text-[10.5px] font-extrabold inline-flex items-center gap-1 transition cursor-pointer">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" x2="21" y1="6" y2="6"/><line x1="8" x2="21" y1="12" y2="12"/><line x1="8" x2="21" y1="18" y2="18"/><line x1="3" x2="3.01" y1="6" y2="6"/><line x1="3" x2="3.01" y1="12" y2="12"/><line x1="3" x2="3.01" y1="18" y2="18"/></svg>
                    <span>Topik</span>
                </button>
                <input type="text" x-model="chatInput" maxlength="250"
                    :placeholder="chatMode === 'cs_live' ? ((csSchedule && !csSchedule.is_open) ? ('Titip pesan CS (ditahan s/d ' + csNextOpenShort + ')...') : 'Tulis pesan ke Customer Service TANDHA...') : 'Tulis pertanyaan... (cth: cafe, harga, cara)'"
                    class="flex-1 min-w-0 py-1.5 px-1 bg-transparent border-0 text-[12px] text-[#0D2620] placeholder-slate-400 focus:outline-none">
                <button type="submit" :disabled="!chatInput.trim() || isTyping || csSending" aria-label="Kirim pesan"
                    class="shrink-0 w-8 h-8 rounded-xl bg-gradient-to-br from-[#0D7A5F] to-[#095C47] hover:brightness-105 disabled:from-slate-300 disabled:to-slate-300 text-white flex items-center justify-center border-0 shadow-sm transition cursor-pointer disabled:cursor-not-allowed">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                </button>
            </div>
        </form>

        <!-- Trusted In-System Support Bar (CS Live Chat instead of WhatsApp; WhatsApp strictly for Consultation) -->
        <div class="shrink-0 px-3.5 pt-1.5 pb-[max(0.5rem,env(safe-area-inset-bottom))] sm:pb-1.5 bg-[#F8FBFA] border-t border-slate-200/70 flex items-center justify-between gap-2 text-[10.5px]">
            <a href="/contact" class="text-slate-500 hover:text-[#0D7A5F] font-semibold truncate no-underline">Butuh fitur custom? Konsultasi →</a>
            <button type="button" @click="openCsMode()"
                class="inline-flex items-center gap-1 font-extrabold text-[#0D7A5F] hover:text-[#095C47] bg-transparent border-0 p-0 cursor-pointer shrink-0">
                <span class="w-1.5 h-1.5 rounded-full" :class="(csStatus === 'queued_offhours' || (csSchedule && !csSchedule.is_open)) ? 'bg-amber-500' : 'bg-[#10B981]'"></span>
                <span x-text="chatMode === 'cs_live' ? (csStatus === 'queued_offhours' ? ('Ditahan (' + csNextOpenShort + ')') : 'Live Chat Aktif') : (csSchedule && !csSchedule.is_open ? 'Titip Pesan CS →' : 'Tanya CS TANDHA →')"></span>
            </button>
        </div>
    </div>
</div>

<script src="/js/tandha-chatbot.js?v=4"></script>
<script>
function tandhaChatbotWidget() {
    const engine = window.TANDHA_CHATBOT_ENGINE || {
        TOPICS: [],
        getTopic: () => null,
        buildTopicReply: (t) => t,
        reply: () => ({
            badge: 'CUSTOMER SERVICE TANDHA',
            title: 'Terhubung dengan Customer Service',
            text: 'Silakan lanjutkan percakapan ini ke staf Customer Service TANDHA di dalam sistem.',
            highlights: [],
            tip: null,
            action: null,
            suggestions: [],
            suggestLiveCs: true,
        }),
    };

    const SESSION_STORAGE_KEY = 'tandha_support_chat_token';
    const WIDGET_STATE_KEY = 'tandha_chatbot_state_v1';
    const STATE_TTL_MS = 24 * 60 * 60 * 1000;
    const INITIAL_SUPPORT_SCHEDULE = @json(\App\Models\SupportChat::scheduleSummary());

    const makeWelcome = () => ({
        uid: 'msg-welcome',
        sender: 'bot',
        badge: 'ASISTEN TANDHA',
        title: 'Ada yang ingin ditanyakan seputar TANDHA?',
        text: 'Pilih topik populer atau ketik pertanyaan Anda.',
        highlights: [],
        tip: null,
        action: null,
        suggestions: [],
        suggestLiveCs: false,
        userQuery: '',
    });

    let typingTimer = null;
    let pollTimer = null;
    let pollTick = 0;
    let msgCounter = 0;

    return {
        shouldShowChatbot: false,
        isDashboardHost: false,
        chatOpen: false,
        isExpanded: false,
        chatMode: 'bot', // 'bot' | 'cs_form' | 'cs_live'
        showAllTopics: false,
        showTopicDrawer: false,
        showAllHistory: false,
        isTyping: false,
        chatInput: '',
        quickTopics: engine.TOPICS || [],
        messages: [makeWelcome()],

        supportChatToken: '',
        csStatus: 'bot',
        assignedCsName: '',
        csAgentTypingName: '',
        csUnreadCount: 0,
        csQueuedUntil: '',
        csSchedule: INITIAL_SUPPORT_SCHEDULE,
        csMessages: [],
        csConnecting: false,
        csSending: false,
        csForm: {
            name: '',
            contact: '',
            question: '',
        },

        get csIsWaitingOrQueued() {
            return ['waiting_cs', 'queued_offhours'].includes(this.csStatus);
        },
        get csNextOpenShort() {
            return (this.csSchedule && this.csSchedule.next_open_short) ? this.csSchedule.next_open_short : 'Besok 08.30 WIB';
        },
        get csNextOpenLabel() {
            return (this.csSchedule && this.csSchedule.next_open_label) ? this.csSchedule.next_open_label : 'besok pukul 08.30 WIB';
        },
        get csLauncherState() {
            if (this.supportChatToken && ['waiting_cs', 'queued_offhours'].includes(this.csStatus)) return 'waiting';
            if (this.supportChatToken && this.csStatus === 'active_cs') return 'connected';
            return 'neutral';
        },
        get visibleWelcomeTopics() {
            return this.showAllTopics ? this.quickTopics : this.quickTopics.slice(0, 6);
        },
        get hiddenHistoryCount() {
            const keep = this.isTyping ? 1 : 2;
            return Math.max(0, this.messages.length - 1 - keep);
        },
        get renderedMessages() {
            if (this.messages.length <= 1) return [];
            const history = this.messages.slice(1);
            if (this.showAllHistory) return history;
            const keep = this.isTyping ? 1 : 2;
            return history.slice(-keep);
        },
        getAuthHeaders() {
            const token = typeof localStorage !== 'undefined' ? (localStorage.getItem('pos_token') || '') : '';
            const headers = { 'Accept': 'application/json', 'Content-Type': 'application/json' };
            if (token) headers['Authorization'] = `Bearer ${token}`;
            return headers;
        },
        saveLocalState() {
            if (typeof localStorage === 'undefined') return;
            try {
                const payload = {
                    savedAt: Date.now(),
                    chatMode: this.chatMode,
                    messages: Array.isArray(this.messages) ? this.messages.slice(-40) : [makeWelcome()],
                    showAllTopics: Boolean(this.showAllTopics),
                    showAllHistory: Boolean(this.showAllHistory),
                    csStatus: this.csStatus || 'bot',
                    assignedCsName: this.assignedCsName || '',
                    csQueuedUntil: this.csQueuedUntil || '',
                    csMessages: Array.isArray(this.csMessages) ? this.csMessages.slice(-80) : [],
                    csUnreadCount: Math.max(0, Number(this.csUnreadCount || 0)),
                    csForm: this.csForm || { name: '', contact: '', question: '' },
                };
                localStorage.setItem(WIDGET_STATE_KEY, JSON.stringify(payload));
            } catch (_) {}
        },
        loadLocalState() {
            if (typeof localStorage === 'undefined') return;
            try {
                const raw = localStorage.getItem(WIDGET_STATE_KEY);
                if (!raw) return;
                const saved = JSON.parse(raw);
                if (!saved || typeof saved !== 'object') return;
                const holdAnchorMs = (saved.csStatus === 'queued_offhours' && saved.csQueuedUntil)
                    ? Date.parse(saved.csQueuedUntil)
                    : Number(saved.savedAt || 0);
                if (holdAnchorMs > 0 && (Date.now() - holdAnchorMs) > STATE_TTL_MS) {
                    localStorage.removeItem(WIDGET_STATE_KEY);
                    localStorage.removeItem(SESSION_STORAGE_KEY);
                    return;
                }
                if (Array.isArray(saved.messages) && saved.messages.length > 0) {
                    this.messages = saved.messages;
                    for (const m of this.messages) {
                        const match = String((m && m.uid) || '').match(/^(?:usr|bot)-(\d+)$/);
                        if (match) msgCounter = Math.max(msgCounter, Number(match[1]));
                    }
                }
                if (['bot', 'cs_form', 'cs_live'].includes(saved.chatMode)) {
                    this.chatMode = saved.chatMode;
                }
                this.showAllTopics = Boolean(saved.showAllTopics);
                this.showAllHistory = Boolean(saved.showAllHistory);
                if (typeof saved.csStatus === 'string' && saved.csStatus) {
                    this.csStatus = saved.csStatus;
                }
                if (typeof saved.assignedCsName === 'string') {
                    this.assignedCsName = saved.assignedCsName;
                }
                if (typeof saved.csQueuedUntil === 'string') {
                    this.csQueuedUntil = saved.csQueuedUntil;
                }
                if (Array.isArray(saved.csMessages)) {
                    this.csMessages = saved.csMessages;
                }
                this.csUnreadCount = Math.max(0, Number(saved.csUnreadCount || 0));
                if (saved.csForm && typeof saved.csForm === 'object') {
                    this.csForm = {
                        name: String(saved.csForm.name || ''),
                        contact: String(saved.csForm.contact || ''),
                        question: String(saved.csForm.question || ''),
                    };
                }
            } catch (_) {}
        },
        clearSupportSession() {
            this.supportChatToken = '';
            this.csStatus = 'bot';
            this.assignedCsName = '';
            this.csQueuedUntil = '';
            this.csAgentTypingName = '';
            this.csUnreadCount = 0;
            this.csMessages = [];
            if (this.chatMode === 'cs_live') {
                this.chatMode = 'bot';
            }
            if (typeof localStorage !== 'undefined') {
                localStorage.removeItem(SESSION_STORAGE_KEY);
            }
            this.stopCsPolling();
            this.saveLocalState();
        },
        async refreshSupportHours() {
            if (typeof fetch !== 'function') return;
            try {
                const res = await fetch('/api/support-chats/hours', { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const result = await res.json().catch(() => ({}));
                if (result.data && typeof result.data.is_open === 'boolean') {
                    this.csSchedule = result.data;
                }
            } catch (_) {}
        },
        initChatbot() {
            const p = new URLSearchParams(window.location.search);
            const path = window.location.pathname || '';
            const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
            let loggedUser = {};
            try {
                loggedUser = JSON.parse((typeof localStorage !== 'undefined' && localStorage.getItem('pos_user')) || '{}') || {};
            } catch (_) {
                loggedUser = {};
            }
            const isCsRole = loggedUser && loggedUser.role === 'customer_service';
            const isKasirShell = path.startsWith('/pos') || p.get('app') === 'kasir' || p.get('embed') === '1' || isStandalone || isCsRole;
            this.isDashboardHost = path.startsWith('/dashboard') || path.startsWith('/client');
            this.shouldShowChatbot = !isKasirShell;

            if (!this.shouldShowChatbot) return;

            if (typeof window !== 'undefined' && typeof window.addEventListener === 'function') {
                window.addEventListener('tandha-open-chatbot', () => {
                    if (!this.chatOpen) {
                        this.toggleChat();
                    }
                });
            }

            this.loadLocalState();

            if (loggedUser && loggedUser.name) {
                if (!this.csForm.name) this.csForm.name = loggedUser.name;
                if (!this.csForm.contact) this.csForm.contact = loggedUser.email || loggedUser.phone || '';
            }

            const savedToken = typeof localStorage !== 'undefined' ? (localStorage.getItem(SESSION_STORAGE_KEY) || '') : '';
            if (savedToken) {
                this.supportChatToken = savedToken;
                if (['waiting_cs', 'active_cs', 'queued_offhours', 'resolved'].includes(this.csStatus) && this.csMessages.length > 0 && this.chatMode !== 'cs_form') {
                    this.chatMode = 'cs_live';
                }
                this.syncCsMessages(true);
                if (['waiting_cs', 'active_cs', 'queued_offhours'].includes(this.csStatus)) {
                    this.startCsPolling();
                }
            } else {
                this.csUnreadCount = 0;
                if (this.chatMode === 'cs_live') this.chatMode = 'bot';
                this.refreshSupportHours();
            }
        },
        resolveSuggestions(ids) {
            if (!Array.isArray(ids) || typeof engine.getTopic !== 'function') return [];
            return ids.map((id) => engine.getTopic(id)).filter(Boolean);
        },
        toggleChat() {
            this.chatOpen = !this.chatOpen;
            if (this.chatOpen) {
                if (this.supportChatToken && this.csMessages.length > 0 && ['waiting_cs', 'active_cs', 'queued_offhours'].includes(this.csStatus) && this.chatMode !== 'cs_form') {
                    this.chatMode = 'cs_live';
                }
                if (this.chatMode === 'cs_live' && this.supportChatToken) {
                    this.csUnreadCount = 0;
                    this.saveLocalState();
                    this.syncCsMessages(false);
                    this.startCsPolling();
                    this.scrollCsToBottom();
                } else {
                    this.refreshSupportHours();
                    this.scrollBotToBottom();
                }
            } else if (!['waiting_cs', 'active_cs', 'queued_offhours'].includes(this.csStatus)) {
                this.stopCsPolling();
            }
        },
        toggleExpand() {
            this.isExpanded = !this.isExpanded;
        },
        switchToBotMode() {
            this.chatMode = 'bot';
            this.saveLocalState();
            if (!['waiting_cs', 'active_cs', 'queued_offhours'].includes(this.csStatus)) {
                this.stopCsPolling();
            }
            this.scrollBotToBottom();
        },
        openCsMode() {
            if (this.supportChatToken && this.csMessages.length > 0 && ['waiting_cs', 'active_cs', 'queued_offhours', 'resolved'].includes(this.csStatus)) {
                this.chatMode = 'cs_live';
                this.csUnreadCount = 0;
                this.saveLocalState();
                this.startCsPolling();
                this.syncCsMessages(false);
                this.scrollCsToBottom();
                return;
            }
            this.startCsEscalation('');
        },
        startCsEscalation(prefillQuestion) {
            if (!this.csForm.name) {
                try {
                    const u = JSON.parse((typeof localStorage !== 'undefined' && localStorage.getItem('pos_user')) || '{}') || {};
                    if (u.name) this.csForm.name = u.name;
                    if (u.email || u.phone) this.csForm.contact = u.email || u.phone;
                } catch (_) {}
            }
            if (prefillQuestion && !this.csForm.question) {
                this.csForm.question = prefillQuestion;
            }
            this.chatMode = 'cs_form';
            this.saveLocalState();
        },
        async ensureServerSession() {
            if (this.supportChatToken) return this.supportChatToken;
            const res = await fetch('/api/support-chats/session', {
                method: 'POST',
                headers: this.getAuthHeaders(),
                body: JSON.stringify({
                    session_token: this.supportChatToken || null,
                    source_page: window.location.pathname || '/',
                }),
            });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.data && data.data.chat) {
                this.supportChatToken = data.data.chat.session_token;
                if (typeof localStorage !== 'undefined') {
                    localStorage.setItem(SESSION_STORAGE_KEY, this.supportChatToken);
                }
                this.saveLocalState();
                return this.supportChatToken;
            }
            throw new Error(data.message || 'Gagal membuka sesi chat Customer Service.');
        },
        async submitCsEscalation() {
            if (this.csConnecting) return;
            const q = (this.csForm.question || '').trim();
            if (!q) return;
            this.csConnecting = true;
            try {
                const token = await this.ensureServerSession();
                const history = this.messages.slice(1).slice(-4).map((m) => ({
                    sender: m.sender,
                    text: (m.title ? m.title + ' — ' : '') + (m.text || ''),
                }));
                const res = await fetch(`/api/support-chats/${encodeURIComponent(token)}/escalate`, {
                    method: 'POST',
                    headers: this.getAuthHeaders(),
                    body: JSON.stringify({
                        visitor_name: (this.csForm.name || '').trim() || 'Pengunjung TANDHA',
                        visitor_contact: (this.csForm.contact || '').trim() || '-',
                        question: q,
                        source_page: window.location.pathname || '/',
                        history,
                    }),
                });
                const result = await res.json().catch(() => ({}));
                if (res.ok && result.data) {
                    this.chatMode = 'cs_live';
                    this.csForm.question = '';
                    this.applyCsState(result.data.chat, result.data.messages || []);
                    this.startCsPolling();
                    this.scrollCsToBottom();
                }
            } finally {
                this.csConnecting = false;
            }
        },
        async sendCsLiveMessage() {
            const text = (this.chatInput || '').trim();
            if (!text || this.csSending) return;
            this.csSending = true;
            this.chatInput = '';
            try {
                const token = await this.ensureServerSession();
                let res = await fetch(`/api/support-chats/${encodeURIComponent(token)}/messages`, {
                    method: 'POST',
                    headers: this.getAuthHeaders(),
                    body: JSON.stringify({ message: text }),
                });
                if (res.status === 404) {
                    this.clearSupportSession();
                    const freshToken = await this.ensureServerSession();
                    res = await fetch(`/api/support-chats/${encodeURIComponent(freshToken)}/escalate`, {
                        method: 'POST',
                        headers: this.getAuthHeaders(),
                        body: JSON.stringify({
                            visitor_name: (this.csForm.name || '').trim() || 'Pengunjung TANDHA',
                            visitor_contact: (this.csForm.contact || '').trim() || '-',
                            question: text,
                            source_page: window.location.pathname || '/',
                        }),
                    });
                    const escResult = await res.json().catch(() => ({}));
                    if (res.ok && escResult.data) {
                        this.chatMode = 'cs_live';
                        this.applyCsState(escResult.data.chat, escResult.data.messages || []);
                        this.startCsPolling();
                        this.scrollCsToBottom();
                    }
                    return;
                }
                const result = await res.json().catch(() => ({}));
                if (res.ok && result.data) {
                    this.applyCsState(result.data.chat, result.data.messages || null);
                    if (!Array.isArray(result.data.messages) && result.data.message) {
                        this.csMessages.push(result.data.message);
                    }
                    this.startCsPolling();
                    this.saveLocalState();
                    this.scrollCsToBottom();
                }
            } finally {
                this.csSending = false;
            }
        },
        async syncCsMessages(background) {
            if (!this.supportChatToken || typeof fetch !== 'function') return;
            const isPeek = Boolean(background && !(this.chatOpen && this.chatMode === 'cs_live'));
            const url = `/api/support-chats/${encodeURIComponent(this.supportChatToken)}/messages` + (isPeek ? '?peek=1' : '');
            try {
                const res = await fetch(url, {
                    headers: this.getAuthHeaders(),
                });
                if (res.status === 404) {
                    this.clearSupportSession();
                    return;
                }
                if (!res.ok) return;
                const result = await res.json().catch(() => ({}));
                if (result.data && result.data.chat) {
                    const prevCount = this.csMessages.length;
                    const prevTyping = this.csAgentTypingName;
                    const prevStatus = this.csStatus;
                    this.applyCsState(result.data.chat, result.data.messages || []);
                    if (prevStatus !== 'resolved' && this.csStatus === 'resolved' && !this.chatOpen) {
                        this.stopCsPolling();
                    }
                    if (!isPeek && (this.csMessages.length !== prevCount || (this.csAgentTypingName && !prevTyping))) {
                        this.scrollCsToBottom();
                    }
                }
            } catch (_) {}
        },
        applyCsState(chat, messages) {
            if (chat) {
                this.csStatus = chat.status || 'waiting_cs';
                this.assignedCsName = chat.assigned_cs_name || '';
                this.csQueuedUntil = chat.queued_until || '';
                if (chat.support_hours && typeof chat.support_hours.is_open === 'boolean') {
                    this.csSchedule = chat.support_hours;
                }
                this.csAgentTypingName = (chat.cs_typing && chat.cs_typing.name) ? String(chat.cs_typing.name) : '';
                if (this.chatOpen && this.chatMode === 'cs_live') {
                    this.csUnreadCount = 0;
                } else {
                    this.csUnreadCount = Math.max(0, Number(chat.unread_for_visitor || 0));
                }
            }
            if (Array.isArray(messages)) {
                this.csMessages = messages;
            }
            this.saveLocalState();
        },
        startCsPolling() {
            this.stopCsPolling();
            if (!this.supportChatToken) return;
            pollTick = 0;
            pollTimer = setInterval(() => {
                pollTick += 1;
                if (!this.supportChatToken) {
                    this.stopCsPolling();
                    return;
                }
                if (this.chatOpen && this.chatMode === 'cs_live') {
                    this.syncCsMessages(false);
                } else if (['waiting_cs', 'active_cs'].includes(this.csStatus)) {
                    if (pollTick % 2 === 0) {
                        this.syncCsMessages(true);
                    }
                } else if (this.csStatus === 'queued_offhours') {
                    if (pollTick % 6 === 0) {
                        this.syncCsMessages(true);
                    }
                } else {
                    this.stopCsPolling();
                }
            }, 2500);
        },
        stopCsPolling() {
            if (pollTimer) {
                clearInterval(pollTimer);
                pollTimer = null;
            }
        },
        resetChat() {
            if (typingTimer) {
                clearTimeout(typingTimer);
                typingTimer = null;
            }
            this.isTyping = false;
            this.chatMode = 'bot';
            this.showTopicDrawer = false;
            this.showAllHistory = false;
            this.messages = [makeWelcome()];
            this.showAllTopics = false;
            this.chatInput = '';
            this.csForm.question = '';
            if (!['waiting_cs', 'active_cs', 'queued_offhours'].includes(this.csStatus)) {
                this.clearSupportSession();
            } else {
                this.saveLocalState();
            }
            this.scrollBotToBottom();
        },
        pushBotReply(replyObj, userQuery) {
            msgCounter += 1;
            this.messages.push({
                uid: 'bot-' + msgCounter,
                sender: 'bot',
                badge: replyObj.badge || 'ASISTEN TANDHA',
                title: replyObj.title || '',
                text: replyObj.text || '',
                highlights: Array.isArray(replyObj.highlights) ? replyObj.highlights : [],
                tip: replyObj.tip || null,
                action: replyObj.action || null,
                suggestions: Array.isArray(replyObj.suggestions) ? replyObj.suggestions : [],
                suggestLiveCs: Boolean(replyObj.suggestLiveCs),
                userQuery: userQuery || '',
            });
            this.isTyping = false;
            this.saveLocalState();
            this.scrollBotToBottom();
        },
        pickQuickTopic(topic) {
            if (!topic) return;
            if (typingTimer) clearTimeout(typingTimer);
            this.chatMode = 'bot';
            this.showTopicDrawer = false;
            this.showAllHistory = false;
            msgCounter += 1;
            this.messages.push({ uid: 'usr-' + msgCounter, sender: 'user', text: topic.label });
            this.isTyping = true;
            this.saveLocalState();
            this.scrollBotToBottom();

            const replyObj = typeof engine.buildTopicReply === 'function'
                ? engine.buildTopicReply(topic)
                : {
                    badge: topic.badge,
                    title: topic.title,
                    text: topic.answer,
                    highlights: topic.highlights,
                    tip: topic.tip,
                    action: topic.action,
                    suggestions: topic.suggestions,
                    suggestLiveCs: topic.id === 'contact_custom',
                };

            typingTimer = setTimeout(() => {
                typingTimer = null;
                this.pushBotReply(replyObj, topic.label);
            }, 320);
        },
        sendUserQuestion() {
            const text = (this.chatInput || '').trim();
            if (!text) return;
            if (typingTimer) clearTimeout(typingTimer);
            this.showTopicDrawer = false;
            this.showAllHistory = false;
            this.chatInput = '';
            msgCounter += 1;
            this.messages.push({ uid: 'usr-' + msgCounter, sender: 'user', text });
            this.isTyping = true;
            this.saveLocalState();
            this.scrollBotToBottom();

            const res = engine.reply(text);
            typingTimer = setTimeout(() => {
                typingTimer = null;
                this.pushBotReply(res, text);
            }, 340);
        },
        scrollBotToBottom() {
            this.$nextTick(() => {
                const body = document.getElementById('tandha-chat-body');
                if (!body) return;
                body.scrollTop = this.showAllHistory ? body.scrollHeight : 0;
            });
        },
        scrollCsToBottom() {
            this.$nextTick(() => {
                const body = document.getElementById('tandha-cs-live-body');
                if (body) body.scrollTop = body.scrollHeight;
            });
        },
    };
}
</script>
