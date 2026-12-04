// Lightweight Local Conversational FAQ Engine for TANDHA POS (Zero server/LLM overhead)
// Escalates unmatched/live-support questions directly to in-system Customer Service TANDHA (not WhatsApp).
(function (global) {
    const SYNONYMS = {
        brp: 'berapa',
        gmn: 'bagaimana',
        gmna: 'bagaimana',
        gimana: 'bagaimana',
        bgmn: 'bagaimana',
        kpn: 'kapan',
        dpt: 'dapat',
        bs: 'bisa',
        gak: 'tidak',
        ga: 'tidak',
        ngga: 'tidak',
        nggak: 'tidak',
        tdk: 'tidak',
        blm: 'belum',
        sdh: 'sudah',
        udah: 'sudah',
        bln: 'bulan',
        thn: 'tahun',
        nomer: 'nomor',
        telp: 'telepon',
        tlp: 'telepon',
        no: 'nomor',
        donlot: 'download',
        instal: 'install',
        daftarnya: 'daftar',
        registrasinya: 'registrasi',
        harganya: 'harga',
        paketnya: 'paket',
        fiturnya: 'fitur',
        caranya: 'cara',
        cabangnya: 'cabang',
        outletnya: 'outlet',
        stafnya: 'staf',
        kasirnya: 'kasir',
        struknya: 'struk',
        bahannya: 'bahan',
        resepnya: 'resep',
        apknya: 'apk',
        otpnya: 'otp',
        bayarnya: 'bayar',
        pembayarannya: 'pembayaran',
        makasi: 'makasih',
        mksh: 'makasih',
        thx: 'thanks',
        tq: 'thanks',
        trims: 'makasih',
        baju: 'fashion',
        pakaian: 'fashion',
        butik: 'fashion',
        makanan: 'kuliner',
        minuman: 'kuliner',
        hp: 'handphone',
        hape: 'handphone',
        cs: 'customer_service',
        agent: 'customer_service',
        operator: 'customer_service',
        orang: 'customer_service',
        manusia: 'customer_service',
    };

    const VERTICAL_MATCHERS = [
        {
            name: 'F&B, Kafe & Restoran',
            words: ['cafe', 'kafe', 'kopi', 'coffee', 'resto', 'restoran', 'kuliner', 'warung', 'bakery', 'roti', 'minuman', 'makanan', 'fnb', 'boba', 'martabak', 'katering'],
            topicId: 'focus_bom',
            lead: 'Sangat cocok untuk bisnis Kafe, Resto & Kuliner! TANDHA POS mendukung penjualan menu sekaligus pemotongan stok bahan baku per resep otomatis.',
            tip: 'Aktifkan fitur Nota Dapur / Work Order (mulai paket Starter) dan Bedah Bahan Baku (BOM) agar HPP tiap porsi terhitung otomatis.',
        },
        {
            name: 'Jasa, Barbershop, Salon & Bengkel',
            words: ['barbershop', 'pangkas', 'cukur', 'salon', 'spa', 'bengkel', 'servis', 'service', 'klinik', 'dokter', 'laundry', 'cuci', 'carwash', 'potong', 'jasa', 'terapis', 'kapster'],
            topicId: 'focus_bom',
            lead: 'Ideal untuk usaha Jasa seperti Barbershop, Salon, Bengkel, Klinik, maupun Laundry! Anda dapat mengaktifkan Mode Jasa tanpa kewajiban stok barang fisik.',
            tip: 'Tersedia Nomor Antrean Otomatis, Work Order, dan Komisi Kapster/Teknisi (Business+) di Pengaturan Fitur.',
        },
        {
            name: 'Retail, Toko & Grosir',
            words: ['retail', 'toko', 'minimarket', 'kelontong', 'sembako', 'grosir', 'fashion', 'baju', 'sepatu', 'aksesoris', 'kosmetik', 'apotek', 'obat', 'elektronik', 'material', 'bangunan'],
            topicId: 'focus_bom',
            lead: 'TANDHA POS siap dipakai untuk toko Retail, Minimarket, Butik, Apotek, hingga Grosir! Kelola SKU, stok cabang, dan harga bertingkat dalam satu panel.',
            tip: 'Gunakan Harga Grosir Bertingkat & PO Supplier (Business+) serta Import Produk CSV (Pro) untuk ribuan SKU.',
        },
    ];

    function getTopics() {
        return [
            {
                id: 'pricing',
                badge: 'PAKET & HARGA',
                label: 'Harga & Paket Langganan',
                shortLabel: 'Harga & Paket',
                icon: 'tag',
                title: '3 Pilihan Paket TANDHA POS',
                phrases: ['berapa harga', 'daftar harga', 'biaya sewa', 'paket starter', 'paket business', 'paket pro', 'bedanya starter', 'beda paket', 'per bulan', 'per tahun'],
                keywords: ['harga', 'paket', 'biaya', 'langganan', 'sewa', 'starter', 'business', 'pro', 'enterprise', 'bulan', 'tahun', 'mahal', 'murah', 'kuota', 'batas', 'tarif', 'budget', 'rupiah', 'rb', 'ribu'],
                answer: 'Pilih paket sesuai jumlah outlet dan skala tim Anda (tersedia durasi 1 bulan hingga 36 bulan):',
                highlights: [
                    { label: 'Starter', value: 'Rp 99.000/bln', sub: '1 outlet • 2 akun staf • 150 SKU • kasir & stok dasar' },
                    { label: 'Business', value: 'Rp 199.000/bln', sub: 'Maks. 3 outlet • 6 staf • 1.000 SKU • laba rugi, PO, komisi, grosir' },
                    { label: 'Pro Enterprise', value: 'Rp 399.000/bln', sub: 'Maks. 10 outlet • 25 staf • 10.000 SKU • CSV, split payment, kasbon' },
                ],
                tip: 'Pendaftaran akun bisnis gratis — Anda bebas masuk Dashboard Owner sebelum membuat tagihan.',
                action: { label: 'Bandingkan Paket Lengkap →', href: '/harga' },
                suggestions: ['trial_demo', 'payment_billing', 'contact_custom'],
            },
            {
                id: 'focus_bom',
                badge: 'MODE USAHA & STOK',
                label: 'Produk, Jasa & Resep Bahan',
                shortLabel: 'Produk & Jasa',
                icon: 'layers',
                title: 'Fleksibel untuk Produk, Jasa & Resep (BOM)',
                phrases: ['bedah bahan', 'bahan baku', 'stok minus', 'mode jasa', 'produk dan jasa', 'hitung hpp', 'cocok untuk', 'bisa buat'],
                keywords: ['jasa', 'produk', 'layanan', 'resep', 'bahan', 'baku', 'bedah', 'takaran', 'hpp', 'bom', 'stok', 'gram', 'ml', 'menu', 'varian', 'komposisi'],
                answer: 'Atur orientasi kasir dari Dashboard Owner → Pengaturan Fitur sesuai alur usaha Anda:',
                highlights: [
                    { label: 'Mode Jasa Non-Stok', value: 'Tanpa Stok', sub: 'Cocok untuk barbershop, bengkel, klinik, salon & laundry' },
                    { label: 'Mode Produk & Resep', value: 'Auto-Potong Bahan', sub: 'Takaran bahan baku & HPP terhitung otomatis setiap transaksi' },
                    { label: 'Mode Campuran', value: 'Produk + Jasa', sub: 'Jual barang fisik sekaligus layanan dalam 1 struk transaksi' },
                ],
                tip: 'Butuh penyesuaian alur khusus? Ajukan Konsultasi Custom lewat halaman Kontak/Dashboard.',
                action: { label: 'Pelajari Fitur POS →', href: '/fitur' },
                suggestions: ['optin_features', 'pricing', 'branches_staff'],
            },
            {
                id: 'optin_features',
                badge: 'MODUL OPSIONAL',
                label: 'Fitur Tambahan Per Paket',
                shortLabel: 'Fitur Opsional',
                icon: 'sparkles',
                title: 'Layar Kasir Ringkas, Fitur Aktif Sesuai Kebutuhan',
                phrases: ['split payment', 'harga grosir', 'nota dapur', 'work order', 'kasbon pelanggan', 'transfer stok', 'ekspor csv', 'import csv'],
                keywords: ['tambahan', 'opsional', 'kasbon', 'dp', 'split', 'payment', 'grosir', 'bertingkat', 'komisi', 'kapster', 'terapis', 'work', 'order', 'dapur', 'kitchen', 'antrean', 'pengeluaran', 'cashflow', 'kulakan', 'po', 'supplier', 'csv', 'import', 'export', 'ekspor', 'pembulatan', 'service'],
                answer: 'Semua modul lanjutan bawaannya nonaktif agar layar kasir tetap bersih, dan bisa diaktifkan 1 klik dari Dashboard Owner:',
                highlights: [
                    { label: 'Mulai Starter+', value: '4 Modul', sub: 'Kas & Pengeluaran, Antrean Otomatis, Struk WhatsApp, Nota Dapur / Work Order' },
                    { label: 'Mulai Business+', value: '5 Modul', sub: 'Transfer Stok Cabang, PO Supplier, Komisi Staf, Biaya Layanan/Pembulatan, Harga Grosir' },
                    { label: 'Pro Enterprise', value: '4 Modul', sub: 'Ekspor CSV, Import Produk CSV, Split Payment 2 Metode, DP & Kasbon' },
                ],
                tip: 'Perubahan pengaturan fitur berlaku seketika tanpa update ulang aplikasi kasir.',
                action: { label: 'Atur di Dashboard Owner →', href: '/dashboard' },
                suggestions: ['focus_bom', 'pricing', 'printer_offline'],
            },
            {
                id: 'register_otp',
                badge: 'PENDAFTARAN & OTP',
                label: 'Cara Daftar & Kode OTP',
                shortLabel: 'Daftar & OTP',
                icon: 'user',
                title: 'Daftar Akun Bisnis dalam 4 Langkah Ringkas',
                phrases: ['cara daftar', 'buat akun', 'kode otp', 'otp tidak masuk', 'lupa password', 'login google', 'daftar akun'],
                keywords: ['daftar', 'register', 'registrasi', 'akun', 'otp', 'kode', 'verifikasi', 'email', 'spam', 'nik', 'google', 'lupa', 'password', 'sandi', 'provinsi', 'kota', 'kabupaten', 'alamat', 'login', 'masuk'],
                answer: '38 Provinsi & 514 Kota/Kabupaten Indonesia sudah tersedia otomatis tanpa perlu mengetik manual:',
                highlights: [
                    { label: '1–2. Identitas & Alamat PIC', value: 'OTP / Google', sub: 'Nama, NIK, WA, Email diverifikasi OTP 6 digit atau Google' },
                    { label: '3–4. Perusahaan & Outlet', value: 'Siap Pakai', sub: 'Data perusahaan + pembuatan Outlet Utama' },
                    { label: 'OTP Belum Masuk?', value: 'Cek Spam', sub: 'Periksa folder Spam/Promosi atau klik Hubungkan Google' },
                ],
                tip: '1 NIK, 1 email, dan 1 nomor aktif berlaku unik untuk 1 akun pemilik bisnis.',
                action: { label: 'Buka Form Daftar Sekarang →', href: '/login?tab=register' },
                suggestions: ['trial_demo', 'payment_billing', 'apk_install'],
            },
            {
                id: 'apk_install',
                badge: 'APLIKASI KASIR',
                label: 'Install .APK / WebAPK Kasir',
                shortLabel: 'Install .APK',
                icon: 'smartphone',
                title: 'Pasang TANDHA Kasir di Android, Tablet & Desktop',
                phrases: ['cara install', 'install apk', 'download apk', 'pasang aplikasi', 'aplikasi kasir', 'pakai di hp', 'pakai di tablet', 'link download'],
                keywords: ['apk', 'android', 'install', 'pasang', 'download', 'unduh', 'webapk', 'pwa', 'tablet', 'hp', 'handphone', 'smartphone', 'laptop', 'pc', 'windows', 'ios', 'iphone', 'ipad', 'perangkat'],
                answer: 'Setelah langganan aktif, unduh aplikasi kasir langsung dari Dashboard Pemilik:',
                highlights: [
                    { label: 'Android (.APK Resmi)', value: 'Direct Download', sub: 'Unduh installer .APK langsung dari header atau menu Outlet' },
                    { label: 'WebAPK / PWA Lintas OS', value: 'Chrome & Safari', sub: 'Pasang pintasan aplikasi di Android, iPhone/iPad, maupun Desktop' },
                    { label: 'Akses Aplikasi Kasir', value: 'Khusus Kasir', sub: 'Aplikasi terpasang otomatis dikhususkan bagi login akun Kasir' },
                ],
                tip: 'Owner & Admin toko mengelola bisnis lewat web Dashboard, sedangkan staf bertransaksi dari terminal Kasir.',
                action: { label: 'Buka Dashboard Owner →', href: '/dashboard' },
                suggestions: ['branches_staff', 'printer_offline', 'payment_billing'],
            },
            {
                id: 'branches_staff',
                badge: 'CABANG & TIM',
                label: 'Tambah Cabang, Kasir & Hak Akses',
                shortLabel: 'Cabang & Kasir',
                icon: 'store',
                title: 'Kelola Banyak Cabang & Pisahkan Hak Akses Tim',
                phrases: ['tambah cabang', 'tambah outlet', 'multi outlet', 'buat akun kasir', 'akun kasir', 'tutup shift', 'hak akses', 'lihat laba'],
                keywords: ['cabang', 'outlet', 'staf', 'staff', 'karyawan', 'admin', 'kasir', 'role', 'hak', 'akses', 'shift', 'pegawai', 'karyawati', 'laba', 'rugi', 'omzet', 'laporan'],
                answer: 'Cabang tambahan dan akun staf dikelola terpusat oleh Pemilik dengan pemisahan hak akses:',
                highlights: [
                    { label: 'Tambah Outlet / Cabang', value: 'Setelah Aktif', sub: 'Outlet Utama otomatis dibuat saat daftar; cabang ke-2+ ditambah di Dashboard' },
                    { label: 'Pemisahan Peran (Role)', value: 'Aman', sub: 'Akun Kasir hanya membuka terminal POS & shift, tidak dapat melihat laba Owner' },
                    { label: 'Kontrol Shift Kasir', value: 'Real-time', sub: 'Catat modal awal & selisih kas saat tutup shift per outlet' },
                ],
                tip: 'Kuota cabang & staf mengikuti paket (Starter: 1/2, Business: 3/6, Pro: 10/25).',
                action: { label: 'Kelola Cabang & Staf →', href: '/dashboard' },
                suggestions: ['apk_install', 'pricing', 'security_data'],
            },
            {
                id: 'payment_billing',
                badge: 'TAGIHAN & AKTIVASI',
                label: 'Pembayaran, Tagihan & Aktivasi',
                shortLabel: 'Pembayaran',
                icon: 'creditCard',
                title: 'Proses Berlangganan & Nota Lunas Digital',
                phrases: ['cara bayar', 'cara berlangganan', 'aktivasi akun', 'tagihan langganan', 'nota lunas', 'perpanjang paket', 'transfer bank'],
                keywords: ['bayar', 'pembayaran', 'transfer', 'midtrans', 'qris', 'va', 'tagihan', 'invoice', 'lunas', 'aktivasi', 'perpanjang', 'upgrade', 'konfirmasi', 'rekening', 'bca', 'mandiri', 'ovo', 'dana'],
                answer: 'Aktivasi langganan TANDHA berlangsung di menu Langganan & Tagihan Dashboard Pemilik:',
                highlights: [
                    { label: '1. Buat Tagihan', value: '1–36 Bulan', sub: 'Pilih paket (Starter/Business/Pro) & durasi langganan' },
                    { label: '2. Verifikasi & Status', value: 'Otomatis / Admin', sub: 'Setelah pembayaran terverifikasi, status langganan langsung aktif' },
                    { label: '3. Nota Lunas Digital', value: 'PDF / Cetak', sub: 'Seluruh modul kasir, cabang, unduh .APK & bukti lunas langsung terbuka' },
                ],
                tip: 'Butuh bantuan tagihan atau konfirmasi pembayaran? Langsung chat Tim Customer Service di sini.',
                action: { label: 'Buka Tagihan & Aktivasi →', href: '/dashboard?tab=billing' },
                suggestions: ['pricing', 'apk_install', 'contact_custom'],
            },
            {
                id: 'printer_offline',
                badge: 'PRINTER & STRUK',
                label: 'Printer Thermal, Struk WA & Koneksi',
                shortLabel: 'Printer & Struk',
                icon: 'printer',
                title: 'Cetak Struk Thermal 58/80mm & Nota Digital',
                phrases: ['printer thermal', 'printer bluetooth', 'cetak struk', 'cetak nota', 'kertas struk', 'offline mode', 'tanpa internet'],
                keywords: ['printer', 'print', 'cetak', 'thermal', 'bluetooth', '58mm', '80mm', 'usb', 'struk', 'nota', 'kuitansi', 'bon', 'offline', 'internet', 'sinyal', 'wifi'],
                answer: 'Terminal kasir TANDHA mendukung printer kasir fisik maupun struk digital:',
                highlights: [
                    { label: 'Cetak Struk Thermal', value: '58mm & 80mm', sub: 'Mendukung printer thermal USB/Bluetooth melalui cetak browser/perangkat' },
                    { label: 'Struk Digital Ringkas', value: 'Paperless', sub: 'Kirim ringkasan belanja langsung ke pelanggan dari modal struk' },
                    { label: 'Cache WebAPK Ringan', value: 'Responsif', sub: 'Aset kasir di-cache lokal agar tetap gesit saat jaringan kurang stabil' },
                ],
                tip: 'Aktifkan opsi struk di Pengaturan Fitur Owner untuk menampilkan fitur kirim struk pelanggan.',
                action: { label: 'Lihat Terminal Kasir →', href: '/fitur#kasir' },
                suggestions: ['apk_install', 'optin_features', 'security_data'],
            },
            {
                id: 'trial_demo',
                badge: 'DEMO & UJI COBA',
                label: 'Coba Gratis, Demo & Simulasi',
                shortLabel: 'Demo & Uji Coba',
                icon: 'play',
                title: 'Coba Alur TANDHA Sebelum Berlangganan',
                phrases: ['uji coba', 'coba gratis', 'free trial', 'minta demo', 'cara coba', 'simulasi akun', 'lihat tampilan'],
                keywords: ['trial', 'demo', 'gratis', 'coba', 'simulasi', 'testing', 'test', 'preview', 'latihan', 'contoh'],
                answer: 'Anda dapat mencoba tampilan dan alur kerja TANDHA POS terlebih dahulu:',
                highlights: [
                    { label: 'Daftar Gratis', value: 'Rp 0', sub: 'Buat akun bisnis untuk melihat Dashboard Owner & mengatur profil usaha' },
                    { label: 'Simulasi Role Demo', value: 'Langsung', sub: 'Coba akun Owner, Admin, Kasir, maupun Customer Service di halaman Login' },
                    { label: 'Tanya Customer Service', value: 'Live Chat', sub: 'Butuh panduan tur singkat? Tanya langsung ke CS TANDHA di ruang chat ini' },
                ],
                tip: 'Jika ingin konsultasi proyek custom fitur, gunakan jadwal Konsultasi WhatsApp di halaman Kontak.',
                action: { label: 'Buka Halaman Login & Simulasi →', href: '/login' },
                suggestions: ['register_otp', 'pricing', 'contact_custom'],
            },
            {
                id: 'security_data',
                badge: 'KEAMANAN DATA',
                label: 'Keamanan & Isolasi Multi-Outlet',
                shortLabel: 'Keamanan Data',
                icon: 'shield',
                title: 'Isolasi Data Ketat Per Pemilik Bisnis & Cabang',
                phrases: ['keamanan data', 'data aman', 'data terpisah', 'anti bot', 'data bocor'],
                keywords: ['aman', 'keamanan', 'privasi', 'isolasi', 'terpisah', 'tenant', 'bocor', 'enkripsi', 'shield', 'bot', 'server'],
                answer: 'Setiap bisnis di TANDHA berjalan di ruang data terisolasi sehingga riwayat transaksi dan stok antar pemilik usaha tidak bercampur:',
                highlights: [
                    { label: 'Multi-Tenant Isolation', value: 'Terpisah Ketat', sub: 'Data transaksi & stok terkunci pada business_id dan outlet pemilik' },
                    { label: 'TANDHA Shield Anti-Bot', value: 'Terlindungi', sub: 'Melindungi login, pendaftaran, dan reset password dari bot otomatis' },
                    { label: 'Audit Peran & Token', value: 'Bearer Auth', sub: 'Akses API tervalidasi sesuai peran (Owner, Admin Toko, Kasir, CS)' },
                ],
                tip: 'Pelajari arsitektur & filosofi produk TANDHA selengkapnya di halaman Tentang Kami.',
                action: { label: 'Baca Tentang TANDHA →', href: '/about' },
                suggestions: ['branches_staff', 'register_otp', 'contact_custom'],
            },
            {
                id: 'contact_custom',
                badge: 'CS & KONSULTASI',
                label: 'Live Chat CS & Konsultasi Custom',
                shortLabel: 'Chat CS & Konsultasi',
                icon: 'phone',
                title: 'Dua Jalur Bantuan Resmi TANDHA by SEKA GROUP',
                phrases: ['customer service', 'hubungi admin', 'chat cs', 'chat admin', 'custom fitur', 'fitur khusus', 'konsultasi custom', 'buka jam berapa'],
                keywords: ['custom', 'khusus', 'konsultasi', 'kustom', 'request', 'kontak', 'admin', 'customer_service', 'hubungi', 'bantuan', 'surabaya', 'alamat', 'jam'],
                answer: 'TANDHA memisahkan jalur pertanyaan umum (Live Chat CS) dan konsultasi pengembangan fitur custom (WhatsApp):',
                highlights: [
                    { label: 'Chat Customer Service', value: 'Di Sini (Live)', sub: 'Untuk tanya paket, kendala login/OTP, tagihan, atau cara pakai langsung dijawab Tim CS TANDHA' },
                    { label: 'Konsultasi Fitur Custom', value: 'Khusus Konsultasi', sub: 'Untuk request alur/modul khusus via WhatsApp di halaman Kontak atau Dashboard Owner' },
                    { label: 'Jam Operasional Studio', value: '08.30 – 17.30 WIB', sub: 'Senin – Sabtu · Surabaya, Jawa Timur' },
                ],
                tip: 'Klik tombol "Chat Customer Service" di bawah untuk langsung terhubung ke staf CS kami di dalam sistem.',
                action: { label: 'Halaman Konsultasi & Kontak →', href: '/contact' },
                suggestions: ['pricing', 'trial_demo', 'focus_bom'],
                suggestLiveCs: true,
            },
        ];
    }

    const GREETINGS = new Set(['p', 'ping', 'halo', 'hai', 'hi', 'hello', 'hey', 'pagi', 'siang', 'sore', 'malam', 'assalamualaikum', 'permisi', 'min', 'admin', 'kak', 'mas', 'mbak', 'bro', 'gan']);
    const THANKS_OR_ACK = new Set(['makasih', 'terima', 'kasih', 'thanks', 'ok', 'oke', 'okay', 'siap', 'sip', 'mantap', 'baik', 'paham', 'jelas', 'bagus', 'keren', 'nice', 'noted', 'clear']);
    const BROAD_GUIDE_TRIGGERS = {
        howto: new Set(['cara', 'tutorial', 'panduan', 'langkah', 'step', 'petunjuk', 'mulai', 'pakai', 'menggunakan', 'penggunaan', 'pakainya']),
        overview: new Set(['tandha', 'pos', 'aplikasi', 'fitur', 'fungsi', 'kelebihan', 'kegunaan', 'cocok', 'rekomendasi', 'jelaskan', 'info', 'informasi', 'siapa', 'kamu', 'bot']),
        help: new Set(['bantu', 'bantuan', 'tolong', 'bingung', 'tanya', 'pertanyaan', 'help']),
    };

    function normalize(text) {
        const cleaned = String(text || '')
            .toLowerCase()
            .replace(/[^a-z0-9\s]/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
        if (!cleaned) return '';
        return cleaned
            .split(' ')
            .map((w) => SYNONYMS[w] || w)
            .join(' ');
    }

    function stemIndonesianWord(word) {
        let w = word;
        if (w.length <= 4) return w;
        w = w.replace(/^(meng|meny|mem|men|me|peng|peny|pem|pen|ber|ter|di|ke)/, '');
        w = w.replace(/(kannya|annya|kan|nya|an|i)$/, '');
        return w.length >= 3 ? w : word;
    }

    function detectVertical(words) {
        for (const v of VERTICAL_MATCHERS) {
            if (words.some((w) => v.words.includes(w) || v.words.includes(stemIndonesianWord(w)))) {
                return v;
            }
        }
        return null;
    }

    function scoreTopic(normInput, words, stemmedWords, topic) {
        if (!normInput) return 0;
        let score = 0;

        if (Array.isArray(topic.phrases)) {
            for (const phrase of topic.phrases) {
                if (normInput.includes(phrase.toLowerCase())) {
                    score += 5.5;
                }
            }
        }

        for (const kw of topic.keywords) {
            const k = kw.toLowerCase();
            if (words.includes(k)) {
                score += 3.5;
            } else if (stemmedWords.includes(k) || (k.length >= 4 && stemmedWords.includes(stemIndonesianWord(k)))) {
                score += 2.8;
            } else if (k.length >= 4 && normInput.includes(k)) {
                score += 1.8;
            }
        }

        return score;
    }

    function buildTopicReply(topic, overrides) {
        const extra = overrides || {};
        return {
            matched: true,
            topicId: topic.id,
            badge: extra.badge || topic.badge,
            title: extra.title || topic.title,
            text: extra.text || topic.answer,
            highlights: extra.highlights || topic.highlights || [],
            tip: extra.tip !== undefined ? extra.tip : (topic.tip || null),
            action: topic.action || null,
            suggestions: extra.suggestions || topic.suggestions || [],
            suggestLiveCs: extra.suggestLiveCs !== undefined ? extra.suggestLiveCs : Boolean(topic.suggestLiveCs),
        };
    }

    function reply(query) {
        const topics = getTopics();
        const clean = normalize(query);

        if (!clean) {
            return {
                matched: true,
                topicId: 'empty',
                badge: 'PANDUAN CEPAT',
                title: 'Ada yang ingin ditanyakan tentang TANDHA?',
                text: 'Ketik pertanyaan singkat Anda atau pilih salah satu topik di bawah ini.',
                highlights: [],
                tip: null,
                action: null,
                suggestions: ['pricing', 'register_otp', 'apk_install', 'contact_custom'],
                suggestLiveCs: false,
            };
        }

        const words = clean.split(' ');
        const stemmedWords = words.map(stemIndonesianWord);

        // 1. Direct request for Customer Service agent
        if (words.includes('customer_service') || clean.includes('customer service') || clean.includes('orang asli')) {
            const csTopic = topics.find((t) => t.id === 'contact_custom') || topics[topics.length - 1];
            return buildTopicReply(csTopic, {
                badge: 'HUBUNGI CUSTOMER SERVICE',
                title: 'Ingin Bicara dengan Customer Service TANDHA?',
                text: 'Anda dapat langsung terhubung ke Tim Customer Service TANDHA di dalam ruang chat ini tanpa meninggalkan website.',
                suggestLiveCs: true,
            });
        }

        // 2. Gratitude / acknowledgment
        const isThanksOnly = words.length <= 4 && words.every((w) => THANKS_OR_ACK.has(w) || GREETINGS.has(w)) && words.some((w) => THANKS_OR_ACK.has(w));
        if (isThanksOnly) {
            return {
                matched: true,
                topicId: 'thanks',
                badge: 'ASISTEN TANDHA',
                title: 'Sama-sama! Senang bisa membantu',
                text: 'Jika nanti ada pertanyaan lain atau butuh dibantu langsung oleh Customer Service TANDHA, tinggal klik tombol di bawah kapan saja.',
                highlights: [],
                tip: 'Untuk konsultasi penambahan fitur custom, silakan kunjungi halaman Kontak & Konsultasi.',
                action: { label: 'Lihat Harga & Paket →', href: '/harga' },
                suggestions: ['pricing', 'trial_demo', 'contact_custom'],
                suggestLiveCs: true,
            };
        }

        // 3. Specific business vertical tailoring
        const vertical = detectVertical(words);
        if (vertical && words.length <= 12) {
            const topic = topics.find((t) => t.id === vertical.topicId) || topics[1];
            const scorePricing = scoreTopic(clean, words, stemmedWords, topics[0]);
            if (scorePricing < 4) {
                return buildTopicReply(topic, {
                    badge: vertical.name.toUpperCase(),
                    title: `Solusi TANDHA untuk ${vertical.name}`,
                    text: vertical.lead,
                    tip: vertical.tip,
                });
            }
        }

        // 4. Weighted topic scoring
        let best = null;
        let bestScore = 0;
        for (const t of topics) {
            const s = scoreTopic(clean, words, stemmedWords, t);
            if (s > bestScore) {
                bestScore = s;
                best = t;
            }
        }

        if (best && bestScore >= 2.2) {
            return buildTopicReply(best, {
                suggestLiveCs: best.id === 'contact_custom' || bestScore < 3.2,
            });
        }

        // 5. Broad how-to guide ("cara")
        const isHowTo = words.some((w) => BROAD_GUIDE_TRIGGERS.howto.has(w) || BROAD_GUIDE_TRIGGERS.howto.has(stemIndonesianWord(w)));
        if (isHowTo && words.length <= 5) {
            return {
                matched: true,
                topicId: 'guide_howto',
                badge: 'PANDUAN MEMULAI',
                title: '4 Tahap Memulai TANDHA POS',
                text: 'Berikut ringkasan alur dari pendaftaran hingga meja kasir siap dipakai. Pilih topik di bawah untuk langkah lengkapnya:',
                highlights: [
                    { label: '1. Daftar Akun Bisnis', value: 'Gratis', sub: 'Isi 4 langkah pendaftaran + pilih 38 Provinsi/514 Kota otomatis' },
                    { label: '2. Pilih Paket / Fitur', value: 'Rp 99rb–399rb', sub: 'Aktifkan paket Starter, Business, atau Pro & atur Mode Usaha' },
                    { label: '3. Install Kasir (.APK)', value: 'Android & PWA', sub: 'Unduh installer .APK resmi atau pasang WebAPK di tablet/HP' },
                    { label: '4. Buka Shift & Jualan', value: 'Siap Pakai', sub: 'Login akun Kasir, cetak struk thermal 58/80mm atau kirim nota' },
                ],
                tip: 'Ketik lebih spesifik seperti "cara daftar", "cara bayar", atau "cara install apk".',
                action: { label: 'Mulai Daftar Akun →', href: '/login?tab=register' },
                suggestions: ['register_otp', 'payment_billing', 'apk_install', 'branches_staff'],
                suggestLiveCs: false,
            };
        }

        // 6. General product overview
        const isOverview = words.some((w) => BROAD_GUIDE_TRIGGERS.overview.has(w) || BROAD_GUIDE_TRIGGERS.help.has(w));
        if (isOverview && words.length <= 5) {
            return {
                matched: true,
                topicId: 'guide_overview',
                badge: 'TENTANG TANDHA POS',
                title: 'Satu Sistem untuk Kasir, Stok Cabang & Layanan CS',
                text: 'TANDHA by SEKA GROUP membantu pemilik usaha mengatur kasir, stok bahan per resep, dan multi-cabang dalam satu portal:',
                highlights: [
                    { label: 'Produk, Jasa & Resep', value: 'Fleksibel', sub: 'Cocok untuk F&B/Kafe, Retail/Grosir, hingga Barbershop/Bengkel' },
                    { label: 'Multi-Outlet Terisolasi', value: '1–10 Cabang', sub: 'Hak akses Owner, Admin Toko, Kasir, dan Customer Service terpisah' },
                    { label: 'Bantuan Live CS', value: 'Di Sistem', sub: 'Butuh bantuan langsung? Teruskan percakapan ini ke Tim CS TANDHA' },
                ],
                tip: 'Ingin lihat daftar fiturnya lengkap? Klik tombol di bawah.',
                action: { label: 'Jelajahi Semua Fitur →', href: '/fitur' },
                suggestions: ['pricing', 'focus_bom', 'optin_features', 'trial_demo'],
                suggestLiveCs: false,
            };
        }

        // 7. Greeting
        const isPureGreeting = words.length <= 4 && words.some((w) => GREETINGS.has(w));
        if (isPureGreeting) {
            return {
                matched: true,
                topicId: 'greeting',
                badge: 'HALO!',
                title: 'Selamat Datang di Asisten TANDHA',
                text: 'Saya siap menjawab pertanyaan seputar harga paket, kecocokan bidang usaha, cara daftar, hingga install .APK — atau sambungkan Anda langsung ke Customer Service TANDHA.',
                highlights: [
                    { label: 'Info Terpopuler', value: 'Instan', sub: 'Harga Starter Rp 99rb • Mode Resep Bahan & Jasa • Chat Live CS' },
                ],
                tip: 'Contoh ketik: "bisa buat cafe?", "cara install apk", atau "chat cs".',
                action: null,
                suggestions: ['pricing', 'focus_bom', 'register_otp', 'contact_custom'],
                suggestLiveCs: false,
            };
        }

        // 8. Fallback -> Escalate INSIDE TANDHA system to Customer Service (NO WhatsApp)
        return {
            matched: false,
            topicId: null,
            badge: 'ESKALASI CUSTOMER SERVICE',
            title: 'Teruskan ke Customer Service TANDHA',
            text: 'Pertanyaan Anda cukup spesifik. Agar mendapat jawaban yang akurat, langsung sambungkan percakapan ini ke staf Customer Service TANDHA di dalam sistem.',
            highlights: [
                { label: 'Live Chat Customer Service', value: 'Langsung di Sini', sub: 'Pertanyaan Anda tercatat otomatis dan dibalas Tim CS TANDHA di ruang chat ini' },
            ],
            tip: 'Khusus pengajuan proyek/fitur custom, gunakan jalur Konsultasi di halaman Kontak.',
            action: { label: 'Halaman Konsultasi Custom →', href: '/contact' },
            suggestions: ['pricing', 'focus_bom', 'contact_custom'],
            suggestLiveCs: true,
        };
    }

    global.TANDHA_CHATBOT_ENGINE = {
        get TOPICS() {
            return getTopics();
        },
        configure() {
            return {};
        },
        reply,
        buildTopicReply,
        getTopic(id) {
            const topics = getTopics();
            return topics.find((t) => t.id === id) || null;
        },
    };
})(typeof window !== 'undefined' ? window : globalThis);
