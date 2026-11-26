<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - Rodeo Laundry Malang</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- TAMBAHAN: Google Fonts Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* Paksa semua teks pakai font ini */
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
    <!-- ========================================= -->

    <script>
        window.pesananData = {
            orders: @json($orders),
            activeOrders: @json($activeOrders ?? []),
            completedOrders: @json($completedOrders ?? []),
            monthlyArchives: @json($monthlyArchives ?? []),
        };
    </script>
</head>
<body class="bg-[#D8E1F0] text-[#1A1743] font-sans antialiased min-h-screen flex flex-col justify-between"
      x-data="{
        activeTab: 'active', // 'active' = Sedang Diproses, 'history' = Arsip Riwayat Selesai
        orders: window.pesananData.orders || [],
        activeOrders: window.pesananData.activeOrders || [],
        completedOrders: window.pesananData.completedOrders || [],
        monthlyArchives: window.pesananData.monthlyArchives || [],
        openFolders: {}, // { 'November 2026': true }
        selectedMonthFilter: 'all',
        copiedOrderRekId: null,
        showTransferModal: false,
        showQrisModal: false,
        selectedOrder: null,

        openTransferModal(order) {
            this.selectedOrder = order;
            this.showTransferModal = true;
        },

        openQrisModal(order) {
            this.selectedOrder = order;
            this.showQrisModal = true;
        },

        copyRekening(text, orderId) {
            const strText = String(text);
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(strText);
            } else {
                const textArea = document.createElement('textarea');
                textArea.value = strText;
                textArea.style.position = 'fixed';
                textArea.style.left = '-999999px';
                document.body.appendChild(textArea);
                textArea.focus();
                textArea.select();
                try { document.execCommand('copy'); } catch (err) {}
                document.body.removeChild(textArea);
            }
            this.copiedOrderRekId = orderId;
            setTimeout(() => { this.copiedOrderRekId = null; }, 2000);
        },

        init() {
            // Otomatis buka folder bulan pertama/terbaru
            if (this.monthlyArchives && this.monthlyArchives.length > 0) {
                this.openFolders[this.monthlyArchives[0].month_label] = true;
            }
        },

        toggleFolder(label) {
            this.openFolders[label] = !this.openFolders[label];
        },

        expandAllFolders() {
            this.monthlyArchives.forEach(m => this.openFolders[m.month_label] = true);
        },

        collapseAllFolders() {
            this.openFolders = {};
        },

        get filteredArchives() {
            if (this.selectedMonthFilter === 'all') {
                return this.monthlyArchives;
            }
            return this.monthlyArchives.filter(m => m.month_key === this.selectedMonthFilter);
        },

        get hasOrders() { return this.orders.length > 0; },
        get hasActiveOrders() { return this.activeOrders.length > 0; },
        get hasCompletedOrders() { return this.completedOrders.length > 0; },

        formatRp(n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); },
        statusColor(status) {
            return {
                'pending':    { bg: 'bg-[#EAEDFF]', text: 'text-[#1A1743]', dot: 'bg-[#1A1743]' },
                'processing': { bg: 'bg-[#EAEDFF]', text: 'text-[#1A1743]', dot: 'bg-[#1A1743]' },
                'ready':      { bg: 'bg-[#C2F43B]', text: 'text-[#4E6700]', dot: 'bg-[#4E6700]' },
                'completed':  { bg: 'bg-emerald-100', text: 'text-emerald-800', dot: 'bg-emerald-600' },
                'cancelled':  { bg: 'bg-rose-100',   text: 'text-rose-700',   dot: 'bg-rose-500' },
            }[status] || { bg: 'bg-gray-100', text: 'text-gray-700', dot: 'bg-gray-500' };
        },
        stepIndex(status) {
            return { 'pending': 0, 'processing': 1, 'ready': 2, 'completed': 3, 'cancelled': -1 }[status] ?? 0;
        },
        async cancelOrder(id) {
            if (!confirm('Apakah Anda yakin ingin membatalkan pesanan ini?')) return;
            const res = await fetch('/orders/' + id + '/cancel', {
                method: 'PATCH',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            });
            window.location.reload();
        }
      }">

    <!-- ================= HEADER ================= -->
    <header class="fixed top-0 w-full h-16 md:h-20 bg-white/90 backdrop-blur-md shadow-sm z-50 border-b border-slate-200/80"
            x-data="{ mobileOpen: false }">
        <div class="max-w-[1440px] mx-auto h-full px-4 md:px-6 flex items-center justify-between">

            <!-- Logo -->
            <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                <img src="{{ asset('images/logo-rodeo.png') }}" alt="Logo Rodeo Laundry" width="44" height="44" class="w-10 h-10 md:w-11 md:h-11 rounded-full object-contain shadow-xs shrink-0 bg-white">
                <div>
                    <div class="text-base md:text-lg font-semibold leading-none">
                        Rodeo Laundry<span class="text-[#bff108ff]">.</span>
                    </div>
                    <div class="text-[9px] md:text-[10px] font-bold uppercase tracking-wider text-[#47464E] mt-1">Batu</div>
                </div>
            </a>

            <!-- Nav Desktop -->
            <nav class="hidden md:flex items-center gap-1.5 bg-[#E0E6FD] p-1.5 rounded-full border border-[#BAC7FA] shadow-inner">
                <a href="{{ url('/') }}" class="px-4 md:px-5 py-2 text-sm font-bold text-[#1A1743] hover:text-white hover:bg-[#1A1743] hover:shadow-md rounded-full transition-all duration-200 cursor-pointer active:scale-95">Beranda</a>
                <a href="{{ route('pemesanan') }}" class="px-4 md:px-5 py-2 text-sm font-bold text-[#1A1743] hover:text-white hover:bg-[#1A1743] hover:shadow-md rounded-full transition-all duration-200 cursor-pointer active:scale-95">Layanan</a>
                <a href="{{ route('pesanan.index') }}" class="inline-flex items-center gap-1.5 px-4 md:px-5 py-2 bg-[#1A1743] text-white rounded-full text-sm font-extrabold shadow-md ring-2 ring-[#BFF108]/50 transition-all duration-200 cursor-default">
                    <span class="w-2 h-2 rounded-full bg-[#BFF108] shadow-[0_0_8px_#BFF108] shrink-0"></span>
                    <span>Pesanan</span>
                </a>
            </nav>

            <!-- Right Side -->
            <div class="flex items-center gap-2 md:gap-3">
                <a href="https://wa.me/6281358055257" target="_blank" class="hidden sm:flex items-center gap-2 px-3 md:px-4 py-2 bg-[#EAEDFF] hover:bg-[#dfe4ff] hover:shadow-xs active:scale-95 rounded-full text-xs md:text-sm font-semibold text-[#131B2E] transition-all duration-200">
                    <i class="fa-brands fa-whatsapp text-sm md:text-base text-[#25D366]"></i> WhatsApp
                </a>

                @auth
                    <div class="flex items-center gap-2">
                        <a href="{{ route('profile.edit') }}" class="w-8 h-8 md:w-9 md:h-9 bg-[#1A1743] hover:bg-[#2F2D59] hover:scale-105 active:scale-95 text-white rounded-full flex items-center justify-center transition shadow-sm shrink-0" title="{{ Auth::user()->username }}">
                            <i class="fa-regular fa-user text-xs md:text-sm"></i>
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button type="submit" 
                                    class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-extrabold text-slate-700 bg-white hover:bg-rose-600 hover:text-white hover:border-rose-600 border border-slate-300 shadow-sm hover:shadow-md transition-all duration-200 cursor-pointer active:scale-95" 
                                    title="Keluar dari akun">
                                <i class="fa-solid fa-arrow-right-from-bracket text-[11px]"></i>
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="px-4 md:px-5 py-2 bg-[#1A1743] text-white rounded-full text-xs md:text-sm font-bold hover:bg-[#2F2D59] shadow-sm transition">
                        Masuk
                    </a>
                @endauth

                <!-- Hamburger -->
                <button @click="mobileOpen = !mobileOpen"
                        class="md:hidden w-9 h-9 flex items-center justify-center rounded-full bg-[#F2F3FF] hover:bg-[#EAEDFF] transition"
                        aria-label="Toggle menu">
                    <svg x-show="!mobileOpen" class="w-5 h-5 text-[#1A1743]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <svg x-show="mobileOpen" class="w-5 h-5 text-[#1A1743]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Dropdown Mobile -->
        <div x-show="mobileOpen" 
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
            @click.outside="mobileOpen = false"
            class="md:hidden absolute top-full left-0 right-0 bg-white shadow-xl border-t border-[#E2E7FF] z-40">
            <div class="px-4 py-3 space-y-1">
                <a href="{{ url('/') }}" class="flex items-center px-4 py-3 rounded-xl text-sm font-semibold text-[#47464E] hover:bg-[#F2F3FF] hover:text-[#1A1743] transition">
                    <i class="fa-solid fa-house w-5 text-center text-[#9895C8] mr-2"></i> Beranda
                </a>
                <a href="{{ route('pemesanan') }}" class="flex items-center px-4 py-3 rounded-xl text-sm font-semibold text-[#47464E] hover:bg-[#F2F3FF] hover:text-[#1A1743] transition">
                    <i class="fa-solid fa-layer-group w-5 text-center text-[#9895C8] mr-2"></i> Layanan
                </a>
                <a href="{{ route('pesanan.index') }}" class="flex items-center px-4 py-3 rounded-xl text-sm font-bold bg-[#EAEDFF] text-[#1A1743]">
                    <i class="fa-solid fa-receipt w-5 text-center text-[#1A1743] mr-2"></i> Pesanan
                </a>
                <a href="https://wa.me/6281358055257" target="_blank" class="flex items-center px-4 py-3 rounded-xl text-sm font-semibold text-[#47464E] hover:bg-[#F2F3FF] hover:text-[#1A1743] transition">
                    <i class="fa-brands fa-whatsapp w-5 text-center text-[#25D366] mr-2"></i> Hubungi WhatsApp
                </a>
                @auth
                    <form method="POST" action="{{ route('logout') }}" class="pt-2 border-t border-[#E2E7FF]">
                        @csrf
                        <button type="submit" class="w-full flex items-center px-4 py-3 rounded-xl text-sm font-semibold text-red-600 hover:bg-red-50 transition">
                            <i class="fa-solid fa-arrow-right-from-bracket w-5 text-center text-red-500 mr-2"></i> Keluar
                        </button>
                    </form>
                @endauth
            </div>
        </div>
    </header>

    <main class="pt-24 md:pt-28 max-w-[1440px] w-full mx-auto px-4 md:px-6 pb-16 flex-1">

        <!-- ================= HERO ================= -->
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4 mb-6 md:mb-8">
            <div>
                <h1 class="text-2xl md:text-4xl lg:text-5xl font-extrabold leading-tight mb-2">Pesanan Saya</h1>
                <p class="text-xs md:text-sm text-[#47464E] max-w-lg">Pantau status cucian Anda secara real-time, mulai dari penjemputan sampai kembali ke lemari.</p>
            </div>
            <a href="{{ route('pemesanan') }}"
               class="inline-flex items-center gap-2 px-5 md:px-6 py-2.5 md:py-3 bg-[#1A1743] text-white font-bold rounded-full text-xs md:text-sm self-start md:self-end
                      transition-all duration-300 ease-out
                      hover:shadow-[0_15px_35px_-8px_rgba(26,23,67,0.5)]
                      hover:-translate-y-1">
                <i class="fa-solid fa-plus text-xs"></i> Pesanan Baru
            </a>
        </div>

        <!-- ================= TABS NAVIGATION ================= -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div class="inline-flex items-center p-1.5 bg-white/90 backdrop-blur-md rounded-2xl border border-slate-200/90 shadow-xs max-w-md w-full">
                <!-- Tab: Sedang Diproses -->
                <button @click="activeTab = 'active'"
                        type="button"
                        class="flex-1 py-2.5 px-4 rounded-xl font-bold text-xs md:text-sm flex items-center justify-center gap-2 transition-all duration-200 cursor-pointer"
                        :class="activeTab === 'active' 
                            ? 'bg-[#1A1743] text-white shadow-md' 
                            : 'text-slate-600 hover:text-[#1A1743] hover:bg-slate-100'">
                    <i class="fa-solid fa-arrows-rotate text-xs" :class="activeOrders.length > 0 ? 'fa-spin' : ''"></i>
                    <span>Sedang Diproses</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black transition-colors"
                          :class="activeTab === 'active' ? 'bg-[#BFF138] text-[#1A1743]' : 'bg-slate-200 text-slate-700'"
                          x-text="activeOrders.length"></span>
                </button>

                <!-- Tab: Arsip Riwayat -->
                <button @click="activeTab = 'history'"
                        type="button"
                        class="flex-1 py-2.5 px-4 rounded-xl font-bold text-xs md:text-sm flex items-center justify-center gap-2 transition-all duration-200 cursor-pointer"
                        :class="activeTab === 'history' 
                            ? 'bg-[#1A1743] text-white shadow-md' 
                            : 'text-slate-600 hover:text-[#1A1743] hover:bg-slate-100'">
                    <i class="fa-solid fa-folder-closed text-xs"></i>
                    <span>Arsip Riwayat</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black transition-colors"
                          :class="activeTab === 'history' ? 'bg-[#BFF138] text-[#1A1743]' : 'bg-slate-200 text-slate-700'"
                          x-text="completedOrders.length"></span>
                </button>
            </div>

            <!-- Total ringkasan info -->
            <div class="text-xs text-[#47464E] hidden sm:block">
                <span x-show="activeTab === 'active'">
                    Menampilkan <strong class="text-[#1A1743]" x-text="activeOrders.length"></strong> cucian yang sedang dikerjakan
                </span>
                <span x-show="activeTab === 'history'">
                    Total <strong class="text-[#1A1743]" x-text="completedOrders.length"></strong> riwayat pesanan dalam <strong class="text-[#1A1743]" x-text="monthlyArchives.length"></strong> folder bulanan
                </span>
            </div>
        </div>

        <!-- ================= TAB 1: SEDANG DIPROSES ================= -->
        <div x-show="activeTab === 'active'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="space-y-6">

            <!-- Empty State Pesanan Aktif -->
            <template x-if="!hasActiveOrders">
                <div class="text-center py-16 md:py-20 bg-white rounded-[24px] md:rounded-[32px] border border-dashed border-slate-200 p-6 shadow-sm">
                    <div class="w-16 h-16 bg-emerald-50 text-emerald-600 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl shadow-inner">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <h3 class="text-base md:text-lg font-bold mb-1">Tidak Ada Pesanan yang Sedang Diproses</h3>
                    <p class="text-xs md:text-sm text-[#47464E] mb-6 max-w-md mx-auto">
                        Semua cucian Anda saat ini sudah selesai diproses dan tersimpan rapi dalam arsip. Ingin mencuci pakaian lagi?
                    </p>
                    <div class="flex flex-wrap items-center justify-center gap-3">
                        <a href="{{ route('pemesanan') }}" class="inline-flex items-center gap-2 px-6 py-3 bg-[#BFF138] text-[#131B2E] font-bold rounded-full text-xs md:text-sm transition-all duration-300 hover:shadow-[0_15px_35px_rgba(204,255,70,0.5)]">
                            Mulai Pesan Layanan
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </a>
                        <template x-if="hasCompletedOrders">
                            <button @click="activeTab = 'history'" type="button" class="inline-flex items-center gap-2 px-6 py-3 bg-[#EAEDFF] hover:bg-[#dfe4ff] text-[#1A1743] font-bold rounded-full text-xs md:text-sm transition cursor-pointer">
                                <i class="fa-solid fa-folder-open text-amber-500"></i>
                                <span>Buka Arsip Riwayat (<span x-text="completedOrders.length"></span>)</span>
                            </button>
                        </template>
                    </div>
                </div>
            </template>

            <!-- List Pesanan Aktif -->
            <template x-for="order in activeOrders" :key="order.id">
                <div class="bg-white rounded-[24px] md:rounded-[28px] border border-slate-300/80 overflow-hidden shadow-[0_10px_30px_-5px_rgba(26,23,67,0.08),0_4px_12px_rgba(0,0,0,0.03)]
                            transition-all duration-300 hover:shadow-[0_20px_45px_-12px_rgba(26,23,67,0.16)] hover:-translate-y-0.5">

                    <!-- Header Kartu -->
                    <div class="px-4 md:px-8 pt-5 md:pt-6 pb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-slate-50/70 border-b border-slate-200/80">
                        <div class="flex items-center gap-3 flex-wrap">
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-receipt text-[#1A1743]"></i>
                                <span class="font-bold text-sm md:text-base text-[#1A1743]" x-text="'#' + order.id"></span>
                            </div>
                            <span class="text-[10px] md:text-xs text-[#47464E]" x-text="order.date"></span>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <!-- Badge Status Pembayaran -->
                            <span class="px-3 py-1 rounded-full text-[10px] md:text-xs font-bold flex items-center gap-1.5"
                                  :class="order.payment_status === 'completed'
                                      ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                      : (order.payment_status === 'failed'
                                          ? 'bg-red-50 text-red-600 border border-red-200'
                                          : 'bg-amber-50 text-amber-700 border border-amber-200')">
                                <span class="w-1.5 h-1.5 rounded-full"
                                      :class="order.payment_status === 'completed'
                                          ? 'bg-emerald-500'
                                          : (order.payment_status === 'failed' ? 'bg-red-500' : 'bg-amber-500')"></span>
                                <span x-text="order.payment_status_label || (order.payment_status === 'completed' ? 'Lunas' : 'Menunggu Pembayaran')"></span>
                            </span>

                            <!-- Badge Status Cucian -->
                            <span class="px-3 py-1 rounded-full text-[10px] md:text-xs font-bold flex items-center gap-1.5"
                                  :class="statusColor(order.status).bg + ' ' + statusColor(order.status).text">
                                <span class="w-1.5 h-1.5 rounded-full" :class="statusColor(order.status).dot"></span>
                                <span x-text="order.statusLabel"></span>
                            </span>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <template x-if="order.status !== 'cancelled'">
                        <div class="px-4 md:px-8 py-5 bg-[#F8FAFC] border-b border-slate-100">
                            <div class="flex items-center justify-between relative">
                                <div class="absolute top-3 left-3 right-3 h-0.5 bg-[#E2E7FF]"></div>
                                <div class="absolute top-3 left-3 h-0.5 bg-[#BFF138] transition-all duration-500"
                                     :style="'width: calc(' + (stepIndex(order.status) / 3) * 100 + '% - ' + (stepIndex(order.status) === 0 ? '0px' : '24px') + ')'"></div>

                                <div class="flex flex-col items-center gap-2 z-10" style="min-width: 60px;">
                                    <div class="w-6 h-6 rounded-full flex items-center justify-center bg-[#BFF138] text-[#1A1743] text-[10px]">
                                        <i class="fa-solid fa-clock"></i>
                                    </div>
                                    <span class="text-[10px] md:text-xs font-bold text-[#1A1743]">Diterima</span>
                                </div>

                                <div class="flex flex-col items-center gap-2 z-10" style="min-width: 60px;">
                                    <div class="w-6 h-6 rounded-full flex items-center justify-center transition-colors text-[10px]"
                                         :class="stepIndex(order.status) >= 1 ? 'bg-[#BFF138] text-[#1A1743]' : 'bg-white border-2 border-[#E2E7FF] text-transparent'">
                                        <i class="fa-solid fa-gear" :class="stepIndex(order.status) === 1 ? 'fa-spin' : ''"></i>
                                    </div>
                                    <span class="text-[10px] md:text-xs font-bold" :class="stepIndex(order.status) >= 1 ? 'text-[#1A1743]' : 'text-[#9895C8]'">Dicuci</span>
                                </div>

                                <div class="flex flex-col items-center gap-2 z-10" style="min-width: 60px;">
                                    <div class="w-6 h-6 rounded-full flex items-center justify-center transition-colors text-[10px]"
                                         :class="stepIndex(order.status) >= 2 ? 'bg-[#BFF138] text-[#1A1743]' : 'bg-white border-2 border-[#E2E7FF] text-transparent'">
                                        <i class="fa-solid" :class="order.isSelf ? 'fa-store' : 'fa-truck-fast'"></i>
                                    </div>
                                    <span class="text-[10px] md:text-xs font-bold" :class="stepIndex(order.status) >= 2 ? 'text-[#1A1743]' : 'text-[#9895C8]'"
                                          x-text="order.isSelf ? 'Siap Ambil' : 'Diantar'"></span>
                                </div>

                                <div class="flex flex-col items-center gap-2 z-10" style="min-width: 60px;">
                                    <div class="w-6 h-6 rounded-full flex items-center justify-center transition-colors text-[10px]"
                                         :class="stepIndex(order.status) >= 3 ? 'bg-[#BFF138] text-[#1A1743]' : 'bg-white border-2 border-[#E2E7FF] text-transparent'">
                                        <i class="fa-solid fa-check"></i>
                                    </div>
                                    <span class="text-[10px] md:text-xs font-bold" :class="stepIndex(order.status) >= 3 ? 'text-[#1A1743]' : 'text-[#9895C8]'">Selesai</span>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Body Kartu -->
                    <div class="px-4 md:px-8 py-5 grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
                        <div>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-[#47464E] mb-3">Layanan Dipesan</h4>
                            <div class="space-y-2">
                                <template x-for="item in order.items" :key="item.name">
                                    <div class="flex justify-between items-start text-xs md:text-sm">
                                        <div class="flex-1 min-w-0 pr-3">
                                            <p class="font-bold text-[#1A1743] truncate" x-text="item.name"></p>
                                            <p class="text-[10px] md:text-xs text-[#47464E]" x-text="item.qty + ' ' + item.unit"></p>
                                        </div>
                                        <span class="font-semibold text-[#1A1743] shrink-0" x-text="formatRp(item.price)"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-[#47464E] mb-3">Alamat / Lokasi</h4>
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div class="flex items-start gap-2 min-w-0 flex-1">
                                    <i class="fa-solid fa-location-dot text-[#1A1743] mt-0.5 shrink-0 text-sm"></i>
                                    <p class="text-xs md:text-sm text-[#47464E]" x-text="order.address"></p>
                                </div>
                                <template x-if="order.address && (order.address.toLowerCase().includes('outlet') || order.address.toLowerCase().includes('rodeo') || order.address.toLowerCase().includes('ambil'))">
                                    <div class="shrink-0 pl-6 sm:pl-0">
                                        <a href="https://maps.app.goo.gl/VNZ24TUTkq7HTJbp9" 
                                           target="_blank" 
                                           rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-[#EAEDFF] hover:bg-[#dfe4ff] text-[#1A1743] rounded-full text-xs font-bold transition shadow-2xs">
                                            <i class="fa-solid fa-diamond-turn-right text-emerald-600 text-xs"></i>
                                            <span>Buka Maps</span>
                                            <i class="fa-solid fa-arrow-up-right-from-square text-[9px] text-[#717082]"></i>
                                        </a>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Box Petunjuk Pembayaran Transfer Bank Jatim (Khusus Menunggu Pembayaran via Transfer) -->
                    <template x-if="order.payment_status === 'pending' && (order.payment_method === 'transfer' || (order.payment_method_label && order.payment_method_label.toLowerCase().includes('transfer')))">
                        <div class="mx-4 md:mx-8 mb-5 p-4 md:p-5 rounded-2xl bg-gradient-to-r from-indigo-50/90 via-blue-50/80 to-slate-50 border-2 border-indigo-200/90 shadow-xs">
                            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                                <div class="flex items-start gap-3.5 min-w-0">
                                    <div class="w-10 h-10 rounded-xl bg-[#1A1743] text-white flex items-center justify-center shrink-0 shadow-xs mt-0.5">
                                        <i class="fa-solid fa-building-columns text-sm text-[#BFF138]"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2 flex-wrap mb-1">
                                            <span class="font-extrabold text-[#1A1743] text-sm md:text-base">Instruksi Transfer Bank Jatim</span>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800 border border-amber-200">
                                                Menunggu Transfer
                                            </span>
                                        </div>
                                        <div class="flex items-center gap-2 flex-wrap text-xs text-[#1A1743] mt-1">
                                            <span class="font-medium text-slate-600">Bank: <strong class="text-[#1A1743]">Bank Jatim</strong></span>
                                            <span class="text-slate-300">•</span>
                                            <span class="font-medium text-slate-600">No. Rek: <strong class="text-[#1A1743] tracking-widest font-mono text-sm bg-white px-2 py-0.5 rounded-md border border-slate-200">0402667320</strong></span>
                                            <span class="text-slate-300">•</span>
                                            <span class="font-medium text-slate-600">a.n <strong class="text-[#1A1743]">Dzauq Bachrul 'Ulum</strong></span>
                                        </div>
                                        <p class="text-[11px] text-[#47464E] mt-1.5 leading-relaxed">
                                            Silakan transfer tepat sebesar <strong class="text-[#1A1743]" x-text="formatRp(order.total)"></strong>, lalu kirim bukti transfer ke WhatsApp admin kami agar pesanan segera dicuci.
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0 flex-wrap sm:flex-nowrap">
                                    <!-- Tombol Popup Detail Lengkap -->
                                    <button type="button"
                                            @click="openTransferModal(order)"
                                            class="px-3.5 py-2 bg-[#1A1743] hover:bg-[#2A2655] text-white rounded-xl text-xs font-bold transition flex items-center gap-1.5 shadow-2xs cursor-pointer active:scale-95">
                                        <i class="fa-solid fa-receipt text-[#BFF138] text-xs"></i>
                                        <span>Buka Petunjuk</span>
                                    </button>

                                    <!-- Tombol Salin No Rekening -->
                                    <button type="button"
                                            @click="copyRekening('0402667320', order.id)"
                                            class="px-3.5 py-2 bg-white border border-slate-300 hover:border-[#1A1743] text-[#1A1743] rounded-xl text-xs font-bold transition flex items-center gap-1.5 shadow-2xs cursor-pointer active:scale-95">
                                        <i :class="copiedOrderRekId === order.id ? 'fa-solid fa-check text-emerald-600' : 'fa-regular fa-copy'"></i>
                                        <span x-text="copiedOrderRekId === order.id ? 'Tersalin!' : 'Salin Rekening'"></span>
                                    </button>

                                    <!-- Tombol Kirim Bukti ke WhatsApp -->
                                    <a :href="'https://wa.me/6281358055257?text=' + encodeURIComponent('Halo Admin Rodeo Laundry, saya ingin konfirmasi pembayaran transfer untuk pesanan #' + order.id + ' sebesar ' + formatRp(order.total) + ' ke Bank Jatim (0402667320 a.n Dzauq Bachrul \'Ulum). Berikut bukti transfer saya:')"
                                       target="_blank"
                                       class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-extrabold transition flex items-center gap-1.5 shadow-xs active:scale-95">
                                        <i class="fa-brands fa-whatsapp text-sm"></i>
                                        <span>Kirim Bukti Transfer</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Box Petunjuk Pembayaran QRIS (Khusus Menunggu Pembayaran via QRIS / E-Wallet) -->
                    <template x-if="order.payment_status === 'pending' && (order.payment_method === 'e-wallet' || (order.payment_method_label && order.payment_method_label.toLowerCase().includes('qris')))">
                        <div class="mx-4 md:mx-8 mb-5 p-4 md:p-5 rounded-2xl bg-gradient-to-r from-indigo-50/90 via-blue-50/80 to-slate-50 border-2 border-indigo-200/90 shadow-xs">
                            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                                <div class="flex items-start gap-3.5 min-w-0">
                                    <div class="w-10 h-10 rounded-xl bg-[#1A1743] text-white flex items-center justify-center shrink-0 shadow-xs mt-0.5">
                                        <i class="fa-solid fa-qrcode text-sm text-[#BFF138]"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2 flex-wrap mb-1">
                                            <span class="font-extrabold text-[#1A1743] text-sm md:text-base">Instruksi Pembayaran QRIS</span>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800 border border-amber-200">
                                                Menunggu Pembayaran
                                            </span>
                                        </div>
                                        <p class="text-[11px] text-[#47464E] mt-1 leading-relaxed">
                                            Silakan scan QRIS resmi Rodeo Laundry tepat sebesar <strong class="text-[#1A1743]" x-text="formatRp(order.total)"></strong>, lalu kirim bukti pembayaran ke WhatsApp admin kami agar pesanan segera dicuci.
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0 flex-wrap sm:flex-nowrap">
                                    <button type="button"
                                            @click="openQrisModal(order)"
                                            class="px-3.5 py-2 bg-[#1A1743] hover:bg-[#2A2655] text-white rounded-xl text-xs font-bold transition flex items-center gap-1.5 shadow-2xs cursor-pointer active:scale-95">
                                        <i class="fa-solid fa-qrcode text-[#BFF138] text-xs"></i>
                                        <span>Lihat Kode QRIS</span>
                                    </button>

                                    <a :href="'https://wa.me/6281358055257?text=' + encodeURIComponent('Halo Admin Rodeo Laundry, saya ingin konfirmasi pembayaran QRIS untuk pesanan #' + order.id + ' sebesar ' + formatRp(order.total) + '. Berikut bukti pembayaran QRIS saya:')"
                                       target="_blank"
                                       class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-extrabold transition flex items-center gap-1.5 shadow-xs active:scale-95">
                                        <i class="fa-brands fa-whatsapp text-sm"></i>
                                        <span>Kirim Bukti QRIS</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Footer Kartu -->
                    <div class="px-4 md:px-8 py-4 bg-slate-50/80 border-t border-slate-200/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-[10px] md:text-xs text-[#47464E]">Total Pembayaran</span>
                                <template x-if="order.payment_method_label && order.payment_method_label !== '-'">
                                    <span class="text-[10px] md:text-xs text-[#717082]" x-text="'(' + order.payment_method_label + ')'"></span>
                                </template>
                            </div>
                            <div class="text-lg md:text-xl font-extrabold text-[#1A1743]" x-text="formatRp(order.total)"></div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <template x-if="order.payment_status === 'pending' && (order.payment_method === 'transfer' || (order.payment_method_label && order.payment_method_label.toLowerCase().includes('transfer')))">
                                <button type="button"
                                        @click="openTransferModal(order)"
                                        class="px-3.5 md:px-4 py-2 bg-[#BFF138] hover:brightness-105 text-[#131B2E] rounded-full text-xs font-black transition flex items-center gap-1.5 shadow-xs cursor-pointer active:scale-95">
                                    <i class="fa-solid fa-building-columns text-xs"></i>
                                    <span>Petunjuk Transfer</span>
                                </button>
                            </template>

                            <template x-if="order.payment_status === 'pending' && (order.payment_method === 'e-wallet' || (order.payment_method_label && order.payment_method_label.toLowerCase().includes('qris')))">
                                <button type="button"
                                        @click="openQrisModal(order)"
                                        class="px-3.5 md:px-4 py-2 bg-[#BFF138] hover:brightness-105 text-[#131B2E] rounded-full text-xs font-black transition flex items-center gap-1.5 shadow-xs cursor-pointer active:scale-95">
                                    <i class="fa-solid fa-qrcode text-xs"></i>
                                    <span>Lihat QRIS</span>
                                </button>
                            </template>

                            <template x-if="order.canCancel">
                                <button @click="cancelOrder(order.raw_id)" class="px-3 md:px-4 py-2 bg-white border border-red-200 hover:border-red-400 hover:bg-red-50 text-red-600 rounded-full text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                                    <i class="fa-solid fa-xmark"></i>
                                    Batalkan Pesanan
                                </button>
                            </template>

                            <a :href="'https://wa.me/6281358055257?text=' + encodeURIComponent('Halo Admin Rodeo Laundry, saya ingin menanyakan pesanan #' + order.id)"
                               target="_blank"
                               class="px-3 md:px-4 py-2 bg-[#EAEDFF] hover:bg-[#dfe4ff] text-[#1A1743] rounded-full text-xs font-bold transition flex items-center gap-1.5">
                                <i class="fa-brands fa-whatsapp text-[#25D366]"></i>
                                Tanya Admin
                            </a>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <!-- ================= TAB 2: ARSIP RIWAYAT (FOLDER BULANAN) ================= -->
        <div x-show="activeTab === 'history'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="space-y-6">

            <!-- Empty State Riwayat Selesai -->
            <template x-if="!hasCompletedOrders">
                <div class="text-center py-16 md:py-20 bg-white rounded-[24px] md:rounded-[32px] border border-dashed border-slate-200 p-6 shadow-sm">
                    <div class="w-16 h-16 bg-amber-50 text-amber-500 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl shadow-inner">
                        <i class="fa-solid fa-folder-open"></i>
                    </div>
                    <h3 class="text-base md:text-lg font-bold mb-1">Belum Ada Riwayat Pesanan Selesai</h3>
                    <p class="text-xs md:text-sm text-[#47464E] mb-6 max-w-md mx-auto">
                        Pesanan Anda yang sudah selesai dicuci dan diterima akan otomatis diarsipkan di folder bulanan di sini agar tidak menumpuk.
                    </p>
                    <button @click="activeTab = 'active'" type="button" class="inline-flex items-center gap-2 px-6 py-3 bg-[#1A1743] text-white font-bold rounded-full text-xs md:text-sm transition hover:bg-[#2A2655]">
                        <i class="fa-solid fa-arrows-rotate text-xs"></i>
                        <span>Lihat Pesanan yang Sedang Diproses</span>
                    </button>
                </div>
            </template>

            <!-- Kontrol & Filter Arsip Bulanan -->
            <template x-if="hasCompletedOrders">
                <div class="space-y-6">
                    <!-- Filter Toolbar -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white/70 p-3.5 rounded-2xl border border-slate-200/80">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-xs font-bold text-[#47464E] flex items-center gap-1.5 mr-1">
                                <i class="fa-solid fa-filter text-[#1A1743]"></i> Filter Bulan:
                            </span>
                            <select x-model="selectedMonthFilter"
                                    class="text-xs font-bold bg-white border border-slate-200 rounded-xl px-3 py-1.5 text-[#1A1743] focus:ring-2 focus:ring-[#1A1743] focus:outline-hidden">
                                <option value="all">Semua Bulan</option>
                                <template x-for="m in monthlyArchives" :key="m.month_key">
                                    <option :value="m.month_key" x-text="m.month_label + ' (' + m.total_orders + ')'"></option>
                                </template>
                            </select>
                        </div>

                        <div class="flex items-center gap-2">
                            <button @click="expandAllFolders()" type="button" class="text-[11px] font-bold text-[#1A1743] hover:underline cursor-pointer px-2 py-1">
                                <i class="fa-solid fa-chevron-down mr-1"></i> Buka Semua
                            </button>
                            <span class="text-slate-300">|</span>
                            <button @click="collapseAllFolders()" type="button" class="text-[11px] font-bold text-[#1A1743] hover:underline cursor-pointer px-2 py-1">
                                <i class="fa-solid fa-chevron-up mr-1"></i> Tutup Semua
                            </button>
                        </div>
                    </div>

                    <!-- Daftar Folder Bulanan -->
                    <div class="space-y-4">
                        <template x-for="archive in filteredArchives" :key="archive.month_label">
                            <div class="bg-white rounded-[24px] border border-slate-200 overflow-hidden shadow-xs transition-all duration-200">

                                <!-- Header Folder (Clickable Accordion) -->
                                <button @click="toggleFolder(archive.month_label)"
                                        type="button"
                                        class="w-full text-left px-5 md:px-8 py-4.5 flex items-center justify-between gap-4 transition-colors duration-150 cursor-pointer"
                                        :class="openFolders[archive.month_label] ? 'bg-amber-50/60 border-b border-amber-100' : 'hover:bg-slate-50/80'">
                                    
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <!-- Folder Icon -->
                                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-colors shadow-2xs"
                                             :class="openFolders[archive.month_label] ? 'bg-amber-100 text-amber-600' : 'bg-slate-100 text-amber-500'">
                                            <i class="fa-solid text-lg" :class="openFolders[archive.month_label] ? 'fa-folder-open' : 'fa-folder'"></i>
                                        </div>

                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <h3 class="text-base md:text-lg font-black text-[#1A1743]" x-text="archive.month_label"></h3>
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-[#1A1743] text-white"
                                                      x-text="archive.total_orders + ' Pesanan'"></span>
                                            </div>
                                            <p class="text-[11px] md:text-xs text-[#47464E] mt-0.5">
                                                Total belanja: <strong class="text-[#1A1743]" x-text="formatRp(archive.total_amount)"></strong>
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Chevron Indicator -->
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="text-xs font-bold text-slate-500 hidden sm:inline"
                                              x-text="openFolders[archive.month_label] ? 'Tutup Folder' : 'Buka Folder'"></span>
                                        <div class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center text-slate-600 transition-transform duration-300"
                                             :class="openFolders[archive.month_label] ? 'rotate-180 bg-amber-200 text-amber-800' : ''">
                                            <i class="fa-solid fa-chevron-down text-xs"></i>
                                        </div>
                                    </div>
                                </button>

                                <!-- Isi Folder (Daftar Pesanan di Bulan Ini) -->
                                <div x-show="openFolders[archive.month_label]" 
                                     x-transition:enter="transition ease-out duration-200" 
                                     x-transition:enter-start="opacity-0 -translate-y-2" 
                                     x-transition:enter-end="opacity-100 translate-y-0"
                                     class="p-4 md:p-6 bg-slate-50/50 space-y-4">

                                    <template x-for="order in archive.orders" :key="order.id">
                                        <div class="bg-white rounded-2xl border border-slate-200/90 overflow-hidden shadow-2xs hover:shadow-md transition">

                                            <!-- Header Item Pesanan Arsip -->
                                            <div class="px-4 md:px-6 py-3.5 bg-slate-50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100">
                                                <div class="flex items-center gap-3">
                                                    <span class="font-bold text-sm text-[#1A1743]" x-text="'#' + order.id"></span>
                                                    <span class="text-[10px] md:text-xs text-[#717082]" x-text="order.date"></span>
                                                </div>

                                                <div class="flex items-center gap-2">
                                                    <!-- Badge Pembayaran -->
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold"
                                                          :class="order.payment_status === 'completed'
                                                              ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                                              : 'bg-slate-100 text-slate-600'">
                                                        <span x-text="order.payment_status_label || (order.payment_status === 'completed' ? 'Lunas' : 'Menunggu Pembayaran')"></span>
                                                    </span>

                                                    <!-- Badge Status Selesai / Dibatalkan -->
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold flex items-center gap-1.5"
                                                          :class="statusColor(order.status).bg + ' ' + statusColor(order.status).text">
                                                        <span class="w-1.5 h-1.5 rounded-full" :class="statusColor(order.status).dot"></span>
                                                        <span x-text="order.statusLabel"></span>
                                                    </span>
                                                </div>
                                            </div>

                                            <!-- Rincian Layanan & Alamat -->
                                            <div class="px-4 md:px-6 py-4 grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                                                <div>
                                                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#717082] block mb-1.5">Layanan Selesai</span>
                                                    <div class="space-y-1.5">
                                                        <template x-for="item in order.items" :key="item.name">
                                                            <div class="flex justify-between items-center text-xs">
                                                                <span class="font-semibold text-[#1A1743]" x-text="item.name + ' (' + item.qty + ' ' + item.unit + ')'"></span>
                                                                <span class="text-slate-600 font-medium" x-text="formatRp(item.price)"></span>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </div>

                                                <div>
                                                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#717082] block mb-1.5">Lokasi / Pengambilan</span>
                                                    <p class="text-xs text-[#47464E] flex items-start gap-1.5">
                                                        <i class="fa-solid fa-location-dot text-[#1A1743] mt-0.5 shrink-0 text-xs"></i>
                                                        <span x-text="order.address"></span>
                                                    </p>
                                                </div>
                                            </div>

                                            <!-- Footer Item Pesanan Arsip -->
                                            <div class="px-4 md:px-6 py-3 bg-slate-50/70 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                                <div class="flex items-center gap-2">
                                                    <span class="text-xs text-[#717082]">Total Tagihan:</span>
                                                    <strong class="text-sm font-extrabold text-[#1A1743]" x-text="formatRp(order.total)"></strong>
                                                    <template x-if="order.payment_method_label && order.payment_method_label !== '-'">
                                                        <span class="text-[11px] text-[#717082]" x-text="'(' + order.payment_method_label + ')'"></span>
                                                    </template>
                                                </div>

                                                <div class="flex items-center gap-2">
                                                    <a :href="'https://wa.me/6281358055257?text=' + encodeURIComponent('Halo Admin Rodeo Laundry, saya ingin menanyakan riwayat pesanan #' + order.id)"
                                                       target="_blank"
                                                       class="px-3 py-1.5 bg-[#EAEDFF] hover:bg-[#dfe4ff] text-[#1A1743] rounded-full text-xs font-bold transition flex items-center gap-1.5">
                                                        <i class="fa-brands fa-whatsapp text-[#25D366]"></i>
                                                        <span>Tanya Admin</span>
                                                    </a>
                                                    <a href="{{ route('pemesanan') }}" 
                                                       class="px-3 py-1.5 bg-[#1A1743] hover:bg-[#2A2655] text-white rounded-full text-xs font-bold transition flex items-center gap-1.5">
                                                        <i class="fa-solid fa-repeat text-[10px]"></i>
                                                        <span>Pesan Lagi</span>
                                                    </a>
                                                </div>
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
    </main>

    <!-- ================= MODAL PETUNJUK TRANSFER BANK JATIM ================= -->
    <div x-show="showTransferModal"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-[#0E0E1B]/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 overflow-y-auto"
         style="display: none;">
        
        <div @click.outside="showTransferModal = false"
             class="w-full max-w-[480px] bg-white rounded-[28px] p-6 sm:p-7 shadow-2xl relative text-[#1A1743] my-8 max-h-[92vh] overflow-y-auto">

            <!-- Close Button -->
            <button @click="showTransferModal = false"
                    class="absolute top-5 right-5 text-gray-400 hover:text-gray-700 transition w-8 h-8 rounded-full flex items-center justify-center bg-gray-100 cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>

            <!-- Modal Header -->
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <div class="w-8 h-8 rounded-xl bg-[#1A1743] text-[#BFF138] flex items-center justify-center text-xs shadow-xs">
                        <i class="fa-solid fa-building-columns"></i>
                    </div>
                    <h3 class="text-xl font-extrabold text-[#1A1743]">Transfer Bank Jatim</h3>
                    <span class="px-2.5 py-0.5 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-full text-[11px] font-extrabold">Bank Jatim</span>
                </div>
                <p class="text-xs text-[#717082]">Silakan transfer sesuai total tagihan ke rekening resmi Rodeo Laundry di bawah ini</p>
            </div>

            <!-- Bank Account Card -->
            <div class="bg-gradient-to-br from-[#1A1743] to-[#2B276B] rounded-2xl p-5 text-white shadow-md mt-4 relative overflow-hidden">
                <div class="absolute -right-6 -bottom-6 w-32 h-32 rounded-full bg-white/5 pointer-events-none"></div>

                <div class="flex items-center justify-between gap-2 mb-3">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-1 rounded-lg bg-white/15 text-white text-xs font-black tracking-wider uppercase border border-white/10">
                            Bank Jatim
                        </span>
                        <span class="text-[10px] text-white/70">Cabang Batu / Malang</span>
                    </div>
                    <span class="text-[10px] font-bold text-[#BFF138] flex items-center gap-1">
                        <i class="fa-solid fa-shield-halved"></i> Rekening Resmi
                    </span>
                </div>

                <div class="text-[11px] text-white/75 font-medium uppercase tracking-wider mb-1">Nomor Rekening Tujuan</div>
                <div class="flex items-center justify-between gap-3 bg-white/10 rounded-xl px-3.5 py-2.5 backdrop-blur-xs border border-white/10">
                    <span class="font-mono text-xl sm:text-2xl font-black tracking-widest text-[#BFF138]">0402667320</span>
                    <button type="button"
                            @click="copyRekening('0402667320', selectedOrder ? selectedOrder.id : 'modal')"
                            class="px-3 py-1.5 rounded-lg text-xs font-extrabold transition flex items-center gap-1.5 cursor-pointer shadow-xs active:scale-95"
                            :class="copiedOrderRekId === (selectedOrder ? selectedOrder.id : 'modal') ? 'bg-emerald-500 text-white' : 'bg-white text-[#1A1743] hover:bg-slate-100'">
                        <i :class="copiedOrderRekId === (selectedOrder ? selectedOrder.id : 'modal') ? 'fa-solid fa-check' : 'fa-regular fa-copy'"></i>
                        <span x-text="copiedOrderRekId === (selectedOrder ? selectedOrder.id : 'modal') ? 'Tersalin!' : 'Salin'"></span>
                    </button>
                </div>

                <div class="mt-3 flex items-center justify-between text-xs pt-2.5 border-t border-white/10">
                    <div>
                        <div class="text-[10px] text-white/70 uppercase tracking-wider">Atas Nama (a.n)</div>
                        <div class="font-bold text-sm text-white tracking-wide">Dzauq Bachrul 'Ulum</div>
                    </div>
                    <div class="text-right">
                        <div class="text-[10px] text-white/70 uppercase tracking-wider">Jaringan</div>
                        <div class="font-bold text-xs text-white">m-Banking / ATM / BI-FAST</div>
                    </div>
                </div>
            </div>

            <!-- Details Section (Nominal & Order) -->
            <template x-if="selectedOrder">
                <div class="mt-4 p-3.5 bg-[#FAF8FF] border border-[#E2E7FF] rounded-2xl space-y-2 text-xs">
                    <div class="flex justify-between items-center">
                        <span class="text-[#717082] font-medium">Total yang Harus Ditransfer</span>
                        <span class="text-base font-black text-[#1A1743]" x-text="formatRp(selectedOrder.total)"></span>
                    </div>
                    <div class="flex justify-between items-center pt-2 border-t border-[#E2E7FF]/70">
                        <span class="text-[#717082]">Nomor Pesanan</span>
                        <span class="font-bold text-[#1A1743]" x-text="'#' + selectedOrder.id"></span>
                    </div>
                </div>
            </template>

            <!-- WA Confirmation Button -->
            <template x-if="selectedOrder">
                <a :href="'https://wa.me/6281358055257?text=' + encodeURIComponent('Halo Admin Rodeo Laundry, saya ingin konfirmasi pembayaran transfer untuk pesanan #' + selectedOrder.id + ' sebesar ' + formatRp(selectedOrder.total) + ' ke Bank Jatim (0402667320 a.n Dzauq Bachrul \'Ulum). Berikut bukti transfer saya:')"
                   target="_blank"
                   class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold rounded-2xl py-3.5 flex items-center justify-center gap-2 mt-5 transition text-xs shadow-sm cursor-pointer">
                    <i class="fa-brands fa-whatsapp text-base"></i>
                    <span>Kirim Bukti Transfer via WhatsApp Admin</span>
                </a>
            </template>

            <!-- Close Button -->
            <button type="button"
                    @click="showTransferModal = false"
                    class="w-full text-center text-xs font-semibold text-[#717082] hover:text-[#1A1743] mt-3 transition cursor-pointer">
                Tutup
            </button>
        </div>
    </div>

    <!-- ================= MODAL PETUNJUK QRIS ================= -->
    <div x-show="showQrisModal"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-[#0E0E1B]/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 overflow-y-auto"
         style="display: none;">

        <div @click.outside="showQrisModal = false"
             class="w-full max-w-[460px] bg-white rounded-[28px] p-6 sm:p-7 shadow-2xl relative text-[#1A1743] my-8 max-h-[92vh] overflow-y-auto">

            <button @click="showQrisModal = false"
                    class="absolute top-5 right-5 text-gray-400 hover:text-gray-700 transition w-8 h-8 rounded-full flex items-center justify-center bg-gray-100 cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>

            <div>
                <div class="flex items-center gap-2 mb-1">
                    <div class="w-8 h-8 rounded-xl bg-[#1A1743] text-[#BFF138] flex items-center justify-center text-xs shadow-xs">
                        <i class="fa-solid fa-qrcode"></i>
                    </div>
                    <h3 class="text-xl font-extrabold text-[#1A1743]">Pembayaran QRIS</h3>
                    <span class="px-2.5 py-0.5 bg-[#EAEDFF] rounded-full text-[11px] font-bold text-[#1A1743]">QRIS</span>
                </div>
                <p class="text-xs text-[#717082]">Scan kode QR resmi Rodeo Laundry dengan m-Banking atau E-Wallet apa saja</p>
            </div>

            <div class="bg-[#F6F7FB] rounded-2xl p-5 flex flex-col items-center mt-4">
                <div class="w-72 sm:w-80 bg-white rounded-2xl p-5 shadow-sm border border-[#E2E7FF] flex flex-col items-center">
                    <img src="{{ asset('images/qris-rodeo.jpg') }}" alt="QRIS Pembayaran Rodeo Laundry" class="w-full h-full object-contain rounded-lg">
                </div>
                <a href="{{ asset('images/qris-rodeo.jpg') }}"
                   download="QRIS-Rodeo-Laundry.jpg"
                   class="mt-3 px-4 py-1.5 bg-white border border-[#E2E7FF] rounded-lg text-xs font-bold text-[#1A1743] hover:bg-gray-50 flex items-center gap-1.5 shadow-2xs transition">
                    <i class="fa-solid fa-arrow-down-to-bracket text-xs"></i>
                    <span>Unduh QR</span>
                </a>
            </div>

            <template x-if="selectedOrder">
                <div class="mt-4 p-3.5 bg-[#FAF8FF] border border-[#E2E7FF] rounded-2xl space-y-2 text-xs">
                    <div class="flex justify-between items-center">
                        <span class="text-[#717082] font-medium">Total Tagihan</span>
                        <span class="text-base font-black text-[#1A1743]" x-text="formatRp(selectedOrder.total)"></span>
                    </div>
                    <div class="flex justify-between items-center pt-2 border-t border-[#E2E7FF]/70">
                        <span class="text-[#717082]">Nomor Pesanan</span>
                        <span class="font-bold text-[#1A1743]" x-text="'#' + selectedOrder.id"></span>
                    </div>
                </div>
            </template>

            <template x-if="selectedOrder">
                <a :href="'https://wa.me/6281358055257?text=' + encodeURIComponent('Halo Admin Rodeo Laundry, saya ingin konfirmasi pembayaran QRIS untuk pesanan #' + selectedOrder.id + ' sebesar ' + formatRp(selectedOrder.total) + '. Berikut bukti pembayaran QRIS saya:')"
                   target="_blank"
                   class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold rounded-2xl py-3.5 flex items-center justify-center gap-2 mt-5 transition text-xs shadow-sm cursor-pointer">
                    <i class="fa-brands fa-whatsapp text-base"></i>
                    <span>Kirim Bukti QRIS via WhatsApp Admin</span>
                </a>
            </template>

            <button type="button"
                    @click="showQrisModal = false"
                    class="w-full text-center text-xs font-semibold text-[#717082] hover:text-[#1A1743] mt-3 transition cursor-pointer">
                Tutup
            </button>
        </div>
    </div>

    <!-- ================= FOOTER ================= -->
    <footer class="bg-[#17143A] text-white border-t border-[#2A2655] mt-12 md:mt-16">
        <div class="max-w-[1440px] mx-auto px-4 md:px-6 py-12 md:py-16">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-8 md:gap-12 mb-10 md:mb-12">
                <div>
                    <div class="flex items-center gap-2.5 mb-4">
                        <img src="{{ asset('images/logo-rodeo.png') }}" alt="Logo Rodeo Laundry" width="44" height="44" class="w-10 h-10 md:w-11 md:h-11 rounded-full object-contain shadow-lg shrink-0 bg-white p-0.5">
                        <span class="text-lg md:text-xl font-bold tracking-tight text-white">Rodeo Laundry<span class="text-[#BFF108]">.</span></span>
                    </div>
                    <p class="text-slate-300 text-xs md:text-sm mb-5 leading-relaxed">
                        Laundry profesional, cepat, bersih, dan wangi di Malang & Batu. Layanan antar-jemput ekspres untuk kenyamanan pakaian higienis Anda.
                    </p>
                </div>

                <div>
                    <h4 class="font-bold text-xs md:text-sm uppercase tracking-wider mb-3 md:mb-4 text-white">Sitemap</h4>
                    <ul class="space-y-2.5 text-xs md:text-sm text-slate-300">
                        <li><a href="{{ url('/') }}" class="hover:text-[#BFF108] transition">Beranda</a></li>
                        <li><a href="{{ route('pemesanan') }}" class="hover:text-[#BFF108] transition">Layanan</a></li>
                        <li><a href="{{ route('pesanan.index') }}" class="hover:text-[#BFF108] transition">Pesanan Saya</a></li>
                        <li><a href="#" class="hover:text-[#BFF108] transition">Pertanyaan Umum (FAQ)</a></li>
                        <li><a href="#" class="hover:text-[#BFF108] transition">Syarat & Ketentuan</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="font-bold text-xs md:text-sm uppercase tracking-wider mb-3 md:mb-4 text-white">Layanan Kami</h4>
                    <ul class="space-y-2.5 text-xs md:text-sm text-slate-300">
                        <li><a href="{{ route('pemesanan') }}" class="hover:text-[#BFF108] transition">Cuci Setrika Kiloan</a></li>
                        <li><a href="{{ route('pemesanan') }}" class="hover:text-[#BFF108] transition">Cuci Gorden</a></li>
                        <li><a href="{{ route('pemesanan') }}" class="hover:text-[#BFF108] transition">Cuci Boneka & Bantal</a></li>
                        <li><a href="{{ route('pemesanan') }}" class="hover:text-[#BFF108] transition">Cuci Sepatu Premium</a></li>
                        <li><a href="{{ route('pemesanan') }}" class="hover:text-[#BFF108] transition">Cuci Tas & Ransel</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="font-bold text-xs md:text-sm uppercase tracking-wider mb-3 md:mb-4 text-white">Kontak & Area</h4>
                    <div class="space-y-2.5 text-xs md:text-sm text-slate-300">
                        <p class="flex items-start gap-2.5">
                            <i class="fa-solid fa-location-dot text-[#BFF108] mt-1 shrink-0"></i>
                            <span>Gg. Rodeo, RT.04/RW.10, Sumberejo, Kec. Batu, Kota Batu, Jawa Timur 65318</span>
                        </p>
                        <p class="flex items-center gap-2.5">
                            <i class="fa-regular fa-clock text-[#BFF108] shrink-0"></i>
                            <span>Buka Setiap Hari: 07.00 - 21.00 WIB</span>
                        </p>
                        <p class="flex items-center gap-2.5">
                            <i class="fa-brands fa-whatsapp text-[#25D366] shrink-0"></i>
                            <span class="text-white font-medium">WhatsApp: +62 813-5805-5257</span>
                        </p>
                        <div class="mt-3 pt-3 border-t border-white/10">
                            <p class="flex items-center gap-2 text-white font-semibold mb-1">
                                <i class="fa-solid fa-truck-fast text-[#BFF108]"></i> Area Penjemputan:
                            </p>
                            <p class="text-xs text-slate-400">Khusus melayani Area Kota Batu dan sekitarnya.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-6 border-t border-white/10 flex flex-col md:flex-row justify-between items-center gap-3 md:gap-4 text-[10px] md:text-xs text-slate-400">
                <p class="text-center md:text-left">© 2025 Rodeo Laundry. Hak Cipta Dilindungi Undang-Undang.</p>
                <div class="flex gap-4 sm:gap-6 flex-wrap justify-center">
                    <span class="flex items-center gap-1.5 font-bold text-white">
                        <i class="fa-solid fa-shield-halved text-[#BFF108]"></i> Garansi Bersih Higienis
                    </span>
                </div>
            </div>
        </div>
    </footer>

</body>
</html>