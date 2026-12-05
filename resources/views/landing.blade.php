<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GERAK — Active & Healthy Life | Pelacak Aktivitas Fisik & Kebugaran</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo-gerak.png') }}">
    <meta name="description" content="Selamat Datang di GERAK — Platform kebugaran terintegrasi untuk memantau langkah harian, menghitung pembakaran kalori, mengatur jadwal olahraga, dan edukasi kesehatan.">

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        skybrand: {
                            50: '#F0F8FF',
                            100: '#E0F1FE',
                            200: '#B9E2FE',
                            400: '#38BDF8',
                            500: '#0EA5E9',
                            600: '#0284C7',
                            700: '#0369A1',
                            900: '#0C4A6E',
                        }
                    },
                    boxShadow: {
                        'soft': '0 20px 45px -15px rgba(2, 132, 199, 0.14)',
                        'phone': '0 25px 60px -15px rgba(15, 23, 42, 0.22)',
                        'glow': '0 12px 30px -6px rgba(14, 165, 233, 0.45)',
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #FFFFFF;
            color: #0F172A;
            overflow-x: hidden;
        }

        .glass-nav {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.78);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.9);
        }

        .hero-mesh {
            background-color: #FFFFFF;
            background-image:
                radial-gradient(at 85% 12%, rgba(14, 165, 233, 0.16) 0px, transparent 52%),
                radial-gradient(at 10% 35%, rgba(56, 189, 248, 0.12) 0px, transparent 48%),
                radial-gradient(at 70% 85%, rgba(2, 132, 199, 0.08) 0px, transparent 50%);
        }

        .phone-bezel {
            border: 7px solid #0F172A;
            border-radius: 2.25rem;
            background: #0F172A;
            overflow: hidden;
            transition: transform 0.4s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.4s ease;
        }

        .phone-bezel:hover {
            transform: translateY(-8px);
        }

        @keyframes floatSlow {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        @keyframes floatDelayed {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(8px); }
        }

        .animate-float {
            animation: floatSlow 5.5s ease-in-out infinite;
        }

        .animate-float-delayed {
            animation: floatDelayed 6.5s ease-in-out infinite;
        }
    </style>
</head>
<body class="antialiased selection:bg-skybrand-500 selection:text-white">

    @php
        // 1. Link Download File APK Android (public/downloads/GERAK-v1.0.apk)
        $apkDownloadUrl = asset('downloads/GERAK-v1.0.apk');

        // 2. Rute Login Web Peserta & Login Web Admin
        $userLoginUrl  = Route::has('login') ? route('login') : url('/login');
        $adminLoginUrl = Route::has('admin.login') ? route('admin.login') : url('/admin/login');

        // 3. Logo Aplikasi (public/assets/images/logo-gerak.png)
        $logoUrl = asset('assets/images/logo-gerak.png');

        // 4. 4 Gambar Tampilan Aplikasi (public/assets/images/landing/)
        $imgDashboard = asset('assets/images/landing/screen-dashboard.png');
        $imgTracking  = asset('assets/images/landing/screen-tracking.png');
        $imgKartu     = asset('assets/images/landing/screen-kartu.png');
        $imgLogin     = asset('assets/images/landing/screen-login.png');
    @endphp

    <!-- =====================================================================
         1. NAVBAR RESPONSIF
    ====================================================================== -->
    <header class="fixed top-0 inset-x-0 z-50 glass-nav border-b border-skybrand-100/80 transition-all">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">

                <!-- Logo GERAK (Kiri) -->
                <a href="#beranda" class="flex items-center gap-3 group">
                    <img src="{{ $logoUrl }}"
                         alt="Logo GERAK"
                         class="w-11 h-11 object-contain rounded-xl group-hover:scale-105 transition-transform duration-300">
                    <div class="flex flex-col">
                        <span class="text-xl font-extrabold tracking-tight text-slate-900 leading-none">
                            GERAK<span class="text-skybrand-500">.</span>
                        </span>
                        <span class="text-[10px] font-bold tracking-widest text-skybrand-600 uppercase mt-0.5">
                            Active & Healthy Life
                        </span>
                    </div>
                </a>

                <!-- Menu Navigasi Desktop (Tengah) -->
                <nav class="hidden md:flex items-center gap-8">
                    <a href="#beranda" class="text-sm font-semibold text-slate-600 hover:text-skybrand-600 transition-colors">
                        Beranda
                    </a>
                    <a href="#fitur" class="text-sm font-semibold text-slate-600 hover:text-skybrand-600 transition-colors">
                        Fitur Utama
                    </a>
                    <a href="#galeri" class="text-sm font-semibold text-slate-600 hover:text-skybrand-600 transition-colors">
                        Tampilan Aplikasi
                    </a>
                    <a href="#tentang" class="text-sm font-semibold text-slate-600 hover:text-skybrand-600 transition-colors">
                        Tentang GERAK
                    </a>
                </nav>

                <!-- Tombol Aksi Cepat Desktop (Kanan) -->
                <div class="hidden md:flex items-center gap-3">
                    <a href="{{ $adminLoginUrl }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200/80 border border-slate-200 transition-all duration-200">
                        <svg class="w-4 h-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                        Login Admin
                    </a>
                    <a href="{{ $userLoginUrl }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold text-skybrand-700 bg-skybrand-50 hover:bg-skybrand-100 border border-skybrand-200 transition-all duration-200">
                        Login Pengguna
                    </a>
                    <a href="{{ $apkDownloadUrl }}" download
                       class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-skybrand-500 to-skybrand-600 hover:from-skybrand-600 hover:to-skybrand-700 shadow-sm hover:shadow-glow transition-all duration-200">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Unduh APK
                    </a>
                </div>

                <!-- Tombol Hamburger Mobile -->
                <button id="mobile-menu-btn" type="button" aria-label="Buka Menu"
                        class="md:hidden inline-flex items-center justify-center p-2.5 rounded-xl text-slate-700 hover:bg-skybrand-50 focus:outline-none">
                    <svg id="icon-open" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <svg id="icon-close" class="w-6 h-6 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Dropdown Menu Mobile -->
        <div id="mobile-menu" class="hidden md:hidden bg-white border-t border-skybrand-100 px-4 pt-3 pb-6 space-y-3 shadow-xl">
            <a href="#beranda" class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-700 hover:bg-skybrand-50 hover:text-skybrand-600">Beranda</a>
            <a href="#fitur" class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-700 hover:bg-skybrand-50 hover:text-skybrand-600">Fitur Utama</a>
            <a href="#galeri" class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-700 hover:bg-skybrand-50 hover:text-skybrand-600">Tampilan Aplikasi</a>
            <a href="#tentang" class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-700 hover:bg-skybrand-50 hover:text-skybrand-600">Tentang GERAK</a>
            <div class="pt-3 border-t border-slate-100 grid grid-cols-1 gap-2.5">
                <a href="{{ $apkDownloadUrl }}" download
                   class="flex items-center justify-center gap-2 w-full py-3 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-skybrand-500 to-skybrand-600 shadow-md">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    Download Versi Mobile (APK)
                </a>
                <div class="grid grid-cols-2 gap-2.5">
                    <a href="{{ $userLoginUrl }}"
                       class="flex items-center justify-center gap-1.5 py-2.5 rounded-xl text-xs font-bold text-skybrand-700 bg-skybrand-50 border border-skybrand-200">
                        Login Pengguna
                    </a>
                    <a href="{{ $adminLoginUrl }}"
                       class="flex items-center justify-center gap-1.5 py-2.5 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 border border-slate-200">
                        Login Admin
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- =====================================================================
         2. HERO SECTION (KATA SAPAAN, DESKRIPSI, 3 CTA & 2 VISUAL UTAMA)
    ====================================================================== -->
    <section id="beranda" class="hero-mesh pt-28 pb-20 lg:pt-36 lg:pb-28 relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-8 items-center">

                <!-- Kolom Kiri: Teks & 3 Tombol CTA Utama -->
                <div class="lg:col-span-6 space-y-6 text-center lg:text-left">
                    <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-skybrand-50 border border-skybrand-200 text-skybrand-700 text-xs font-bold shadow-xs">
                        <span class="w-2 h-2 rounded-full bg-skybrand-500 animate-ping"></span>
                        Ekosistem Kebugaran Web & Android Terintegrasi
                    </div>

                    <h1 class="text-3xl sm:text-4xl lg:text-[44px] font-extrabold text-slate-900 tracking-tight leading-[1.18]">
                        Selamat Datang di <span class="text-transparent bg-clip-text bg-gradient-to-r from-skybrand-500 to-skybrand-700">GERAK</span> — Mulai Langkah Sehatmu Hari Ini!
                    </h1>

                    <p class="text-base sm:text-lg text-slate-600 leading-relaxed max-w-2xl mx-auto lg:mx-0">
                        Platform kebugaran terpadu yang menemani setiap aktivitas fisikmu. Pantau langkah harian dan rute lari secara <em>real-time</em>, hitung estimasi pembakaran kalori, atur jadwal latihan terstruktur, hingga akses artikel edukasi kesehatan dalam satu ekosistem Web & Mobile.
                    </p>

                    <!-- 3 TOMBOL CALL-TO-ACTION (CTA) UTAMA -->
                    <div class="pt-2 flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center justify-center lg:justify-start gap-3.5">

                        <!-- CTA 1: Download Versi Mobile (APK / Android) -->
                        <a href="{{ $apkDownloadUrl }}" download
                           class="group inline-flex items-center justify-center gap-3 px-6 py-4 rounded-2xl text-sm font-extrabold text-white bg-gradient-to-r from-skybrand-500 via-skybrand-600 to-blue-600 hover:from-skybrand-600 hover:to-blue-700 shadow-glow hover:-translate-y-0.5 transition-all duration-300">
                            <span class="w-8 h-8 rounded-xl bg-white/20 flex items-center justify-center group-hover:scale-110 transition-transform">
                                <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                            </span>
                            <div class="text-left">
                                <div class="text-[10px] font-semibold uppercase tracking-wider text-sky-100 leading-none">Android App</div>
                                <div class="text-sm font-extrabold leading-tight mt-0.5">Download Versi Mobile (APK)</div>
                            </div>
                        </a>

                        <!-- CTA 2: Login Pengguna (User Web) -->
                        <a href="{{ $userLoginUrl }}"
                           class="inline-flex items-center justify-center gap-2.5 px-6 py-4 rounded-2xl text-sm font-bold text-skybrand-700 bg-white hover:bg-skybrand-50 border-2 border-skybrand-200 hover:border-skybrand-400 shadow-sm hover:-translate-y-0.5 transition-all duration-300">
                            <svg class="w-5 h-5 text-skybrand-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            <span>Login Pengguna (Web)</span>
                        </a>

                        <!-- CTA 3: Login Admin -->
                        <a href="{{ $adminLoginUrl }}"
                           class="inline-flex items-center justify-center gap-2 px-5 py-4 rounded-2xl text-sm font-bold text-slate-700 bg-slate-100/90 hover:bg-slate-200/80 border border-slate-200 hover:-translate-y-0.5 transition-all duration-300">
                            <svg class="w-4 h-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                            <span>Login Admin</span>
                        </a>
                    </div>

                    <!-- Mini Info Sinkronisasi -->
                    <div class="pt-3 flex flex-wrap items-center justify-center lg:justify-start gap-6 text-xs font-semibold text-slate-500">
                        <div class="flex items-center gap-2">
                            <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center">✓</span>
                            Sinkronisasi Data Real-Time
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-5 h-5 rounded-full bg-skybrand-100 text-skybrand-600 flex items-center justify-center">✓</span>
                            Pelacakan Rute GPS Akurat
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-5 h-5 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center">✓</span>
                            Gratis & Mudah Digunakan
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Framing 2 Gambar Utama Aplikasi (Dashboard & Live Tracking) -->
                <div class="lg:col-span-6 relative flex items-center justify-center pt-4 lg:pt-0">
                    <!-- Dekorasi Lingkaran Cahaya Biru Langit -->
                    <div class="absolute w-72 h-72 sm:w-96 sm:h-96 rounded-full bg-gradient-to-tr from-skybrand-400/25 to-blue-300/20 blur-3xl -z-10"></div>

                    <div class="relative flex items-center justify-center gap-4 sm:gap-6 max-w-full">
                        <!-- Gambar 1: Dashboard Beranda GERAK -->
                        <div class="phone-bezel w-[175px] sm:w-[230px] shadow-phone animate-float z-20">
                            <img src="{{ $imgDashboard }}"
                                 alt="Tampilan Beranda Aplikasi GERAK"
                                 class="w-full h-auto object-cover block">
                        </div>

                        <!-- Gambar 2: Live GPS Tracking Sesi Berlari -->
                        <div class="phone-bezel w-[175px] sm:w-[230px] shadow-phone animate-float-delayed mt-12 sm:mt-16 z-10">
                            <img src="{{ $imgTracking }}"
                                 alt="Fitur Pelacak Rute GPS Real-Time GERAK"
                                 class="w-full h-auto object-cover block">
                        </div>

                        <!-- Glassmorphism Floating Badge Atas -->
                        <div class="hidden sm:flex items-center gap-3 px-4 py-3 rounded-2xl glass-card shadow-soft absolute -top-5 -left-6 z-30">
                            <div class="w-10 h-10 rounded-xl bg-skybrand-500 text-white flex items-center justify-center font-bold shadow-sm">
                                👟
                            </div>
                            <div>
                                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Target Harian</p>
                                <p class="text-sm font-extrabold text-slate-900">10.000 Langkah</p>
                            </div>
                        </div>

                        <!-- Glassmorphism Floating Badge Bawah -->
                        <div class="hidden sm:flex items-center gap-3 px-4 py-3 rounded-2xl glass-card shadow-soft absolute -bottom-4 right-2 z-30">
                            <div class="w-10 h-10 rounded-xl bg-amber-500 text-white flex items-center justify-center font-bold shadow-sm">
                                🔥
                            </div>
                            <div>
                                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">GPS Tracking</p>
                                <p class="text-sm font-extrabold text-slate-900">Durasi, Jarak & Pace</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- =====================================================================
         3. SECTION FITUR UNGGULAN (4 KARTU MODERN)
    ====================================================================== -->
    <section id="fitur" class="py-20 lg:py-24 bg-skybrand-50/60 border-y border-skybrand-100/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <!-- Header Section -->
            <div class="text-center max-w-2xl mx-auto mb-14 space-y-3">
                <span class="inline-block px-3.5 py-1 rounded-full bg-skybrand-100 text-skybrand-700 text-xs font-extrabold uppercase tracking-wider">
                    Fitur Unggulan
                </span>
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900 tracking-tight">
                    Semua Kebutuhan Kebugaran dalam Satu Aplikasi
                </h2>
                <p class="text-sm sm:text-base text-slate-600">
                    Dirancang untuk membantu kamu membangun kebiasaan hidup aktif secara konsisten, terukur, dan menyenangkan.
                </p>
            </div>

            <!-- Grid 4 Kartu Fitur -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">

                <!-- Kartu 1: Pelacak Langkah & Jarak -->
                <div class="group bg-white rounded-3xl p-7 border border-skybrand-100 shadow-sm hover:shadow-soft hover:-translate-y-1.5 transition-all duration-300">
                    <div class="w-14 h-14 rounded-2xl bg-skybrand-50 text-skybrand-600 group-hover:bg-skybrand-500 group-hover:text-white flex items-center justify-center mb-6 transition-colors duration-300">
                        <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-extrabold text-slate-900 mb-2.5">
                        Pelacak Langkah & Jarak
                    </h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Pantau jumlah langkah harian, jarak tempuh (km), durasi latihan, serta kecepatan (<em>pace</em>) lari secara <em>real-time</em> dengan peta interaktif.
                    </p>
                </div>

                <!-- Kartu 2: Kalkulator Kalori -->
                <div class="group bg-white rounded-3xl p-7 border border-skybrand-100 shadow-sm hover:shadow-soft hover:-translate-y-1.5 transition-all duration-300">
                    <div class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-500 group-hover:bg-amber-500 group-hover:text-white flex items-center justify-center mb-6 transition-colors duration-300">
                        <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 16.121A3 3 0 1012.015 11L11 14H9c0 .768.293 1.536.879 2.121z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-extrabold text-slate-900 mb-2.5">
                        Kalkulator Kalori
                    </h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Hitung estimasi energi dan kalori terbakar (kcal) secara otomatis berdasarkan jenis aktivitas fisik, durasi sesi, dan profil berat badanmu.
                    </p>
                </div>

                <!-- Kartu 3: Penjadwalan Latihan -->
                <div class="group bg-white rounded-3xl p-7 border border-skybrand-100 shadow-sm hover:shadow-soft hover:-translate-y-1.5 transition-all duration-300">
                    <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white flex items-center justify-center mb-6 transition-colors duration-300">
                        <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-extrabold text-slate-900 mb-2.5">
                        Penjadwalan Latihan
                    </h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Susun target olahraga harian maupun mingguan seperti jogging ringan dan jalan cepat, lengkap dengan pengingat agar rutinitas tidak terlewat.
                    </p>
                </div>

                <!-- Kartu 4: Artikel Edukasi Kesehatan -->
                <div class="group bg-white rounded-3xl p-7 border border-skybrand-100 shadow-sm hover:shadow-soft hover:-translate-y-1.5 transition-all duration-300">
                    <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white flex items-center justify-center mb-6 transition-colors duration-300">
                        <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-extrabold text-slate-900 mb-2.5">
                        Artikel Edukasi Kesehatan
                    </h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Dapatkan wawasan terpercaya seputar tips pemanasan, nutrisi seimbang, manajemen berat badan, serta pola hidup sehat dari tim GERAK.
                    </p>
                </div>

            </div>
        </div>
    </section>

    <!-- =====================================================================
         4. SHOWCASE TAMPILAN APLIKASI (INTEGRASI 4 GAMBAR LAMPIRAN)
    ====================================================================== -->
    <section id="galeri" class="py-20 lg:py-28 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="flex flex-col lg:flex-row lg:items-end justify-between mb-14 gap-6">
                <div class="max-w-2xl space-y-3">
                    <span class="inline-block px-3.5 py-1 rounded-full bg-skybrand-50 border border-skybrand-200 text-skybrand-700 text-xs font-extrabold uppercase tracking-wider">
                        Antarmuka Modern & Intuitif
                    </span>
                    <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900 tracking-tight">
                        Pengalaman Mobile yang Segar & Terhubung ke Web
                    </h2>
                </div>
                <p class="text-sm sm:text-base text-slate-600 max-w-md">
                    Setiap sesi olahraga yang direkam di aplikasi Android otomatis tersimpan ke dasbor web dan dapat dibagikan sebagai kartu pencapaian.
                </p>
            </div>

            <!-- Galeri 4 Layar Aplikasi dengan Framing & Glassmorphism Caption -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">

                <!-- Item Galeri 1: Autentikasi Mudah -->
                <div class="group rounded-3xl bg-gradient-to-b from-skybrand-50 to-white p-5 border border-skybrand-100 shadow-sm hover:shadow-soft transition-all duration-300 flex flex-col items-center">
                    <div class="phone-bezel w-48 shadow-lg mb-5">
                        <img src="{{ $imgLogin }}" alt="Halaman Masuk GERAK" class="w-full h-auto block">
                    </div>
                    <div class="text-center mt-auto">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-skybrand-600">01 • Akses Cepat</span>
                        <h4 class="text-base font-extrabold text-slate-900 mt-1">Satu Akun Web & Mobile</h4>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            Masuk praktis menggunakan email atau akun Google untuk menyinkronkan seluruh progresmu.
                        </p>
                    </div>
                </div>

                <!-- Item Galeri 2: Dashboard Harian -->
                <div class="group rounded-3xl bg-gradient-to-b from-skybrand-50 to-white p-5 border border-skybrand-100 shadow-sm hover:shadow-soft transition-all duration-300 flex flex-col items-center">
                    <div class="phone-bezel w-48 shadow-lg mb-5">
                        <img src="{{ $imgDashboard }}" alt="Dashboard Harian GERAK" class="w-full h-auto block">
                    </div>
                    <div class="text-center mt-auto">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-skybrand-600">02 • Ringkasan Harian</span>
                        <h4 class="text-base font-extrabold text-slate-900 mt-1">Pantau Target Real-Time</h4>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            Lihat progres langkah, kalori terbakar, serta jadwal latihan hari ini dalam satu layar bersih.
                        </p>
                    </div>
                </div>

                <!-- Item Galeri 3: Tracking GPS -->
                <div class="group rounded-3xl bg-gradient-to-b from-skybrand-50 to-white p-5 border border-skybrand-100 shadow-sm hover:shadow-soft transition-all duration-300 flex flex-col items-center">
                    <div class="phone-bezel w-48 shadow-lg mb-5">
                        <img src="{{ $imgTracking }}" alt="Pelacakan Rute GPS GERAK" class="w-full h-auto block">
                    </div>
                    <div class="text-center mt-auto">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-skybrand-600">03 • Peta & GPS</span>
                        <h4 class="text-base font-extrabold text-slate-900 mt-1">Rekam Rute Berlari</h4>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            Pelacakan jalur lari langsung dengan statistik durasi, jarak tempuh, dan estimasi langkah.
                        </p>
                    </div>
                </div>

                <!-- Item Galeri 4: Kartu Aktivitas -->
                <div class="group rounded-3xl bg-gradient-to-b from-skybrand-50 to-white p-5 border border-skybrand-100 shadow-sm hover:shadow-soft transition-all duration-300 flex flex-col items-center">
                    <div class="phone-bezel w-48 shadow-lg mb-5">
                        <img src="{{ $imgKartu }}" alt="Kartu Aktivitas GERAK" class="w-full h-auto block">
                    </div>
                    <div class="text-center mt-auto">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-skybrand-600">04 • Bagikan Momen</span>
                        <h4 class="text-base font-extrabold text-slate-900 mt-1">Kartu Aktivitas Siap Unduh</h4>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            Simpan dan bagikan ringkasan latihanmu dengan desain kartu biru gradien khas GERAK.
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- =====================================================================
         5. SECTION TENTANG GERAK & BANNER CTA PENUTUP
    ====================================================================== -->
    <section id="tentang" class="py-20 bg-gradient-to-br from-skybrand-600 via-skybrand-700 to-slate-900 text-white relative overflow-hidden">
        <div class="absolute inset-0 opacity-10" style="background-image: radial-gradient(#ffffff 1px, transparent 1px); background-size: 24px 24px;"></div>

        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 text-center space-y-6">
            <span class="inline-block px-4 py-1.5 rounded-full bg-white/15 backdrop-blur-md text-sky-100 text-xs font-bold tracking-wider uppercase">
                Tentang Ekosistem GERAK
            </span>

            <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight leading-tight">
                Satu Langkah Kecil Hari Ini, Perubahan Besar untuk Kesehatanmu
            </h2>

            <p class="text-sm sm:text-base text-sky-100/90 max-w-2xl mx-auto leading-relaxed">
                GERAK hadir menjembatani pencatatan olahraga harian di perangkat Android dengan analisis progres lengkap pada dasbor Web. Baik untuk pemula yang ingin rutin berjalan kaki maupun pelari yang mengejar target kebugaran, GERAK siap mendampingi setiap langkahmu.
            </p>

            <!-- Pengulangan 3 Tombol CTA Utama -->
            <div class="pt-4 flex flex-col sm:flex-row items-center justify-center gap-3.5">
                <a href="{{ $apkDownloadUrl }}" download
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-7 py-4 rounded-2xl text-sm font-extrabold text-skybrand-700 bg-white hover:bg-sky-50 shadow-xl hover:-translate-y-0.5 transition-all duration-300">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    Download Versi Mobile (APK)
                </a>

                <a href="{{ $userLoginUrl }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-4 rounded-2xl text-sm font-bold text-white bg-skybrand-500/40 hover:bg-skybrand-500/60 border border-white/30 backdrop-blur-md hover:-translate-y-0.5 transition-all duration-300">
                    Login Pengguna (Web)
                </a>

                <a href="{{ $adminLoginUrl }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-4 rounded-2xl text-sm font-bold text-sky-100 hover:text-white bg-slate-900/50 hover:bg-slate-900/80 border border-white/20 hover:-translate-y-0.5 transition-all duration-300">
                    Login Admin
                </a>
            </div>
        </div>
    </section>

    <!-- =====================================================================
         6. FOOTER
    ====================================================================== -->
    <footer class="bg-slate-950 text-slate-400 pt-14 pb-10 border-t border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-10 pb-10 border-b border-slate-800/80">

                <!-- Brand & Deskripsi Singkat -->
                <div class="md:col-span-2 space-y-4">
                    <div class="flex items-center gap-3">
                        <img src="{{ $logoUrl }}"
                             alt="Logo GERAK"
                             class="w-10 h-10 object-contain rounded-xl bg-white p-1">
                        <span class="text-xl font-extrabold text-white tracking-tight">GERAK<span class="text-skybrand-400">.</span></span>
                    </div>
                    <p class="text-sm text-slate-400 max-w-md leading-relaxed">
                        Platform kebugaran dan pelacak aktivitas fisik berbasis Web & Android untuk membantu masyarakat membangun gaya hidup aktif dan sehat setiap hari.
                    </p>
                </div>

                <!-- Tautan Cepat -->
                <div>
                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-white mb-4">Tautan Cepat</h4>
                    <ul class="space-y-2.5 text-sm">
                        <li><a href="#beranda" class="hover:text-skybrand-400 transition-colors">Beranda</a></li>
                        <li><a href="#fitur" class="hover:text-skybrand-400 transition-colors">Fitur Utama</a></li>
                        <li><a href="#galeri" class="hover:text-skybrand-400 transition-colors">Tampilan Aplikasi</a></li>
                        <li><a href="{{ $apkDownloadUrl }}" download class="hover:text-skybrand-400 transition-colors">Download APK Android</a></li>
                    </ul>
                </div>

                <!-- Portal & Kontak -->
                <div>
                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-white mb-4">Akses & Kontak</h4>
                    <ul class="space-y-2.5 text-sm">
                        <li><a href="{{ $userLoginUrl }}" class="hover:text-skybrand-400 transition-colors">Portal Login Pengguna</a></li>
                        <li><a href="{{ $adminLoginUrl }}" class="hover:text-skybrand-400 transition-colors">Portal Administrator</a></li>
                        <li class="pt-1 text-slate-500">Email: support@gerak-fit.id</li>
                        <li class="text-slate-500">Jember, Jawa Timur, Indonesia</li>
                    </ul>
                </div>
            </div>

            <div class="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500">
                <p>&copy; {{ date('Y') }} GERAK — Active & Healthy Life. Hak Cipta Dilindungi.</p>
                <p>Dibangun untuk Ekosistem Kebugaran Web & Mobile.</p>
            </div>
        </div>
    </footer>

    <!-- Script Toggle Menu Mobile -->
    <script>
        const menuBtn = document.getElementById('mobile-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');
        const iconOpen = document.getElementById('icon-open');
        const iconClose = document.getElementById('icon-close');

        menuBtn?.addEventListener('click', () => {
            mobileMenu.classList.toggle('hidden');
            iconOpen.classList.toggle('hidden');
            iconClose.classList.toggle('hidden');
        });

        // Tutup menu mobile otomatis saat link diklik
        mobileMenu?.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
                mobileMenu.classList.add('hidden');
                iconOpen.classList.remove('hidden');
                iconClose.classList.add('hidden');
            });
        });
    </script>
</body>
</html>