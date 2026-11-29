<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('title', 'GERAK')</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = { theme: { extend: { colors: {
    brand: { DEFAULT: '#2F6FED', dark: '#1E56C8', bg: '#F5F8FC', card: '#FFFFFF', border: '#E5EAF3' },
    stat: { green: '#22C55E', greenBg: '#D9F7E4', rose: '#EF4444', roseBg: '#FFE1E1', amber: '#D97706', amberBg: '#FFF1CC', orange: '#FF7A29' },
  }}}}
</script>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="bg-brand-bg">

@php
    $unreadNotifikasiCount = 0;
    if (auth('web')->check()) {
        $unreadNotifikasiCount = \App\Models\Notifikasi::whereHas('jadwal', function ($q) {
            $q->where('id_akun', auth('web')->id());
        })->where('status_dibaca', false)->count();
    }
@endphp

<nav class="bg-white border-b-2 border-brand px-4 sm:px-6 py-2.5 sm:py-3">
    <div class="max-w-6xl mx-auto flex items-center justify-between gap-4">
        <a href="{{ route('user.dashboard') }}" class="flex items-center shrink-0">
            <img src="{{ asset('assets/images/logo.png') }}" alt="GERAK" class="h-12 sm:h-16 md:h-20 w-auto object-contain">
        </a>
        
        <div class="flex items-center gap-2 sm:gap-3">
            <div class="hidden md:flex items-center gap-2">
                <a href="{{ route('user.dashboard') }}"
                   class="px-5 py-2.5 rounded-xl text-sm font-bold transition {{ request()->routeIs('user.dashboard') ? 'bg-brand text-white' : 'text-gray-700 hover:bg-brand-bg' }}">
                    Beranda
                </a>
                <a href="{{ route('user.edukasi.index') }}"
                   class="px-5 py-2.5 rounded-xl text-sm font-bold transition {{ request()->routeIs('user.edukasi.*') ? 'bg-brand text-white' : 'text-gray-700 hover:bg-brand-bg' }}">
                    Konten edukasi
                </a>
                <a href="{{ route('user.rekap.index') }}"
                   class="px-5 py-2.5 rounded-xl text-sm font-bold transition {{ request()->routeIs('user.rekap.*') ? 'bg-brand text-white' : 'text-gray-700 hover:bg-brand-bg' }}">
                    Rekapan aktifitas
                </a>
            </div>

            <!-- Tombol / Icon Notifikasi dengan Badge -->
            <a href="{{ route('user.notifikasi.index') }}"
               class="relative p-2.5 rounded-xl text-gray-700 hover:bg-brand-bg hover:text-brand transition flex items-center justify-center {{ request()->routeIs('user.notifikasi.*') ? 'bg-brand/10 text-brand' : '' }}"
               title="Notifikasi" aria-label="Notifikasi">
                <span class="text-xl leading-none">🔔</span>
                @if ($unreadNotifikasiCount > 0)
                    <span class="absolute -top-1 -right-1 inline-flex items-center justify-center px-1.5 py-0.5 text-[10px] font-extrabold leading-none text-white bg-red-500 rounded-full min-w-[18px]">
                        {{ $unreadNotifikasiCount }}
                    </span>
                @endif
            </a>

            <!-- Tombol Keluar -->
            <button type="button" onclick="openLogoutModal()"
                    class="inline-flex items-center px-3.5 sm:px-4 py-2 sm:py-2.5 rounded-xl text-xs sm:text-sm font-bold text-red-600 bg-red-50 hover:bg-red-100 transition">
                Keluar
            </button>
        </div>
    </div>
</nav>

<main class="max-w-6xl mx-auto px-4 sm:px-6 pt-4 sm:pt-6 pb-24 md:pb-8">
    @yield('content')
</main>

<!-- Bottom Navigation Bar Khusus Layar HP (< 768px) -->
<nav class="md:hidden fixed bottom-0 inset-x-0 z-30 bg-white border-t border-brand-border shadow-sm">
    <div class="grid grid-cols-3 gap-1 px-2 py-1.5">
        <a href="{{ route('user.dashboard') }}"
           class="flex flex-col items-center justify-center py-1.5 px-1 rounded-xl {{ request()->routeIs('user.dashboard') ? 'bg-brand text-white' : 'text-gray-500' }}">
            <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            <span class="text-[11px] font-bold">Beranda</span>
        </a>

        <a href="{{ route('user.edukasi.index') }}"
           class="flex flex-col items-center justify-center py-1.5 px-1 rounded-xl {{ request()->routeIs('user.edukasi.*') ? 'bg-brand text-white' : 'text-gray-500' }}">
            <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
            </svg>
            <span class="text-[11px] font-bold">Edukasi</span>
        </a>

        <a href="{{ route('user.rekap.index') }}"
           class="flex flex-col items-center justify-center py-1.5 px-1 rounded-xl {{ request()->routeIs('user.rekap.*') ? 'bg-brand text-white' : 'text-gray-500' }}">
            <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <span class="text-[11px] font-bold">Rekapan</span>
        </a>
    </div>
</nav>

<!-- Modal Konfirmasi Keluar -->
<div id="logoutModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 px-4">
    <div class="bg-white rounded-2xl border border-brand-border shadow-xl max-w-sm w-full p-6 text-center">
        <div class="mx-auto mb-3 w-12 h-12 rounded-full bg-red-50 text-red-600 flex items-center justify-center">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
            </svg>
        </div>
        <h3 class="text-lg font-extrabold text-gray-900">Konfirmasi Keluar</h3>
        <p class="mt-1.5 text-sm text-gray-600">Apakah Anda yakin ingin keluar dari akun?</p>

        <div class="mt-6 flex items-center justify-center gap-3">
            <button type="button" onclick="closeLogoutModal()"
                    class="flex-1 px-4 py-2.5 rounded-xl text-sm font-bold text-gray-700 bg-gray-100 hover:bg-gray-200 transition">
                Batal
            </button>
            <form action="{{ route('logout') }}" method="POST" class="flex-1">
                @csrf
                <button type="submit"
                        class="w-full px-4 py-2.5 rounded-xl text-sm font-bold text-white bg-red-600 hover:bg-red-700 transition">
                    Ya, Keluar
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    function openLogoutModal() {
        const modal = document.getElementById('logoutModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeLogoutModal() {
        const modal = document.getElementById('logoutModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.getElementById('logoutModal').addEventListener('click', function (e) {
        if (e.target === this) {
            closeLogoutModal();
        }
    });
</script>

</body>
</html>