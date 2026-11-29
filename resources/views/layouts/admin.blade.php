<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Dashboard') - GERAK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      tailwind.config = {
        theme: {
          extend: {
            colors: {
              brand: {
                DEFAULT: '#2F6FED',
                dark: '#1E56C8',
                bg: '#F5F8FC',
                card: '#FFFFFF',
                border: '#E5EAF3',
                soft: '#E5EAF3',
                deep: '#1a2540',
                purple: '#8B5CF6',
                warm: '#F59E0B',
                rose: '#EF4444'
              }
            }
          }
        }
      }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .sidebar-transition { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
    </style>
</head>
<body class="bg-brand-bg text-gray-800 antialiased min-h-screen flex overflow-x-hidden">
    @php
        $pendingCoachCount = \App\Models\Coach::where('status_verifikasi', 'pending')->count();$unrepliedReviewCount = \Illuminate\Support\Facades\Schema::hasTable('coach_reviews')
            ? \App\Models\CoachReview::whereNull('balasan_admin')->count()
            : 0;
    @endphp

    <!-- Overlay Gelap Khusus Mobile Saat Drawer Sidebar Terbuka -->
    <div id="mobileSidebarBackdrop"
         onclick="closeMobileSidebar()"
         class="fixed inset-0 bg-black/50 z-40 hidden lg:hidden"></div>

    <!-- SIDEBAR NAVIGASI KIRI (Drawer di HP, Collapsible di Desktop) -->
    <aside id="sidebar"
           class="sidebar-transition fixed inset-y-0 left-0 z-50 -translate-x-full lg:translate-x-0 lg:static w-64 bg-white border-r border-brand-border flex flex-col justify-between shrink-0 min-h-screen">
        <div>
            <!-- Header Sidebar, Logo & Toggle Button -->
            <div class="p-4 sm:p-5 flex items-center justify-between border-b border-brand-border h-16 sm:h-20">
                <div class="flex items-center gap-3 sidebar-text overflow-hidden whitespace-nowrap">
                    <img src="{{ asset('assets/images/logo.png') }}" alt="GERAK" class="h-9 sm:h-10 w-auto object-contain">
                    <div>
                        <p class="font-extrabold text-sm text-gray-800 leading-none">GERAK</p>
                        <p class="text-[10px] text-gray-400 font-semibold mt-0.5">Portal Admin</p>
                    </div>
                </div>

                <!-- Tombol Toggle Buka / Tutup (Desktop) -->
                <button type="button" onclick="toggleSidebar()" class="hidden lg:inline-flex p-2 rounded-xl bg-brand-bg hover:bg-brand-border text-gray-600 transition shrink-0" title="Buka/Tutup Sidebar">
                    <svg id="toggleIcon" class="w-4 h-4 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                    </svg>
                </button>

                <!-- Tombol Tutup Drawer (Mobile) -->
                <button type="button" onclick="closeMobileSidebar()" class="lg:hidden p-2 rounded-xl bg-brand-bg hover:bg-brand-border text-gray-600 transition shrink-0" title="Tutup Menu">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Menu Navigasi Utama -->
            <nav class="p-3 sm:p-4 space-y-1.5">
                <!-- Dashboard -->
                <a href="{{ route('admin.dashboard') }}" 
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition whitespace-nowrap {{ request()->routeIs('admin.dashboard') ? 'bg-brand text-white shadow-md shadow-brand/20' : 'text-gray-600 hover:bg-brand-bg hover:text-brand' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z" />
                    </svg>
                    <span class="sidebar-text">Dashboard</span>
                </a>

                <!-- Kelola Akun Peserta -->
                <a href="{{ route('admin.users.index') }}" 
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition whitespace-nowrap {{ request()->routeIs('admin.users.*') ? 'bg-brand text-white shadow-md shadow-brand/20' : 'text-gray-600 hover:bg-brand-bg hover:text-brand' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m5-8.13a4 4 0 110 8 4 4 0 010-8zm6 4a3 3 0 100-6 3 3 0 000 6z" />
                    </svg>
                    <span class="sidebar-text">Kelola Akun Peserta</span>
                </a>

                <!-- Kelola & Verifikasi Pelatih -->
                <a href="{{ route('admin.coaches.index') }}" 
                   class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl text-xs font-bold transition whitespace-nowrap {{ request()->routeIs('admin.coaches.*') ? 'bg-brand text-white shadow-md shadow-brand/20' : 'text-gray-600 hover:bg-brand-bg hover:text-brand' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                        <span class="sidebar-text">Kelola &amp; Verifikasi Pelatih</span>
                    </span>
                    @if ($pendingCoachCount > 0)
                        <span class="sidebar-text px-2 py-0.5 text-[10px] font-extrabold rounded-full {{ request()->routeIs('admin.coaches.*') ? 'bg-white text-brand' : 'bg-amber-100 text-amber-700' }}">
                            {{ $pendingCoachCount }}
                        </span>
                    @endif
                </a>

                <!-- Kelola Konten Edukasi -->
                <a href="{{ route('admin.konten.index') }}" 
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition whitespace-nowrap {{ request()->routeIs('admin.konten.*') ? 'bg-brand text-white shadow-md shadow-brand/20' : 'text-gray-600 hover:bg-brand-bg hover:text-brand' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7" />
                    </svg>
                    <span class="sidebar-text">Kelola Konten Edukasi</span>
                </a>

                <!-- Rating & Ulasan Pelatih -->
                <a href="{{ route('admin.ulasan.index') }}" 
                   class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl text-xs font-bold transition whitespace-nowrap {{ request()->routeIs('admin.ulasan.*') ? 'bg-brand text-white shadow-md shadow-brand/20' : 'text-gray-600 hover:bg-brand-bg hover:text-brand' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                        </svg>
                        <span class="sidebar-text">Rating &amp; Ulasan Pelatih</span>
                    </span>
                    @if ($unrepliedReviewCount > 0)
                        <span class="sidebar-text px-2 py-0.5 text-[10px] font-extrabold rounded-full {{ request()->routeIs('admin.ulasan.*') ? 'bg-white text-brand' : 'bg-blue-100 text-brand' }}">
                            {{ $unrepliedReviewCount }}
                        </span>
                    @endif
                </a>
            </nav>
        </div>

        <!-- Tombol Logout dengan Modal Konfirmasi -->
        <div class="p-3 sm:p-4 border-t border-brand-border">
            <button type="button" onclick="openAdminLogoutModal()"
                    class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold text-red-500 hover:bg-red-50 transition whitespace-nowrap">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                <span class="sidebar-text">Log out</span>
            </button>
        </div>
    </aside>

    <!-- AREA KONTEN UTAMA -->
    <main class="flex-1 flex flex-col min-w-0">
        <!-- Topbar Header (Responsif di HP & Desktop) -->
        <header class="bg-white border-b border-brand-border px-4 sm:px-6 lg:px-8 py-3 sm:py-4 min-h-[64px] sm:h-20 flex items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <!-- Tombol Hamburger Buka Sidebar Khusus HP/Tablet (< 1024px) -->
                <button type="button" onclick="openMobileSidebar()"
                        class="lg:hidden p-2 rounded-xl bg-brand-bg border border-brand-border text-gray-700 hover:text-brand transition shrink-0"
                        aria-label="Buka Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg font-extrabold text-gray-800 leading-tight truncate">@yield('title', 'Dashboard')</h1>
                    <p class="hidden sm:block text-xs text-gray-400 mt-0.5 truncate">@yield('subtitle', 'Ringkasan aktivitas sistem')</p>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                @if ($pendingCoachCount > 0)
                    <a href="{{ route('admin.coaches.index', ['status' => 'pending']) }}"
                       class="flex items-center gap-1.5 sm:gap-2 px-2.5 sm:px-3.5 py-1.5 sm:py-2 rounded-xl sm:rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-[11px] sm:text-xs font-bold hover:bg-amber-100 transition">
                        <span class="w-2 h-2 rounded-full bg-amber-500 animate-ping shrink-0"></span>
                        <span class="hidden sm:inline">{{ $pendingCoachCount }} Pendaftaran Pelatih Baru</span>
                        <span class="sm:hidden">{{ $pendingCoachCount }} Pending</span>
                    </a>
                @endif

                <!-- Profile Badge Admin -->
                <div class="flex items-center gap-2 sm:gap-3 bg-brand-bg border border-brand-border rounded-xl sm:rounded-2xl px-2.5 sm:px-3.5 py-1.5">
                    <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg sm:rounded-xl bg-brand text-white flex items-center justify-center text-xs font-extrabold shadow-sm shrink-0">
                        {{ strtoupper(substr(auth('admin')->user()->nama ?? 'A', 0, 2)) }}
                    </div>
                    <div class="hidden sm:block text-left">
                        <p class="text-xs font-bold text-gray-800 leading-tight">{{ auth('admin')->user()->nama ?? 'Admin GERAK' }}</p>
                        <p class="text-[10px] text-brand font-semibold">Administrator</p>
                    </div>
                </div>
            </div>
        </header>

        <!-- Area Isi Halaman (Dinamis dari View) -->
        <div class="p-4 sm:p-6 lg:p-8 flex-1 overflow-y-auto">
            @yield('content')
        </div>
    </main>

    <!-- Modal Konfirmasi Keluar Admin -->
    <div id="adminLogoutModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 px-4">
        <div class="bg-white rounded-2xl border border-brand-border shadow-xl max-w-sm w-full p-6 text-center">
            <div class="mx-auto mb-3 w-12 h-12 rounded-full bg-red-50 text-red-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
            </div>
            <h3 class="text-lg font-extrabold text-gray-900">Konfirmasi Keluar</h3>
            <p class="mt-1.5 text-sm text-gray-600">Apakah Anda yakin ingin keluar dari Portal Admin?</p>

            <div class="mt-6 flex items-center justify-center gap-3">
                <button type="button" onclick="closeAdminLogoutModal()"
                        class="flex-1 px-4 py-2.5 rounded-xl text-sm font-bold text-gray-700 bg-gray-100 hover:bg-gray-200 transition">
                    Batal
                </button>
                <form method="POST" action="{{ route('admin.logout') }}" class="flex-1">
                    @csrf
                    <button type="submit"
                            class="w-full px-4 py-2.5 rounded-xl text-sm font-bold text-white bg-red-600 hover:bg-red-700 transition">
                        Ya, Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Script Buka / Tutup Sidebar (Desktop & Mobile) & Modal Logout -->
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const texts = document.querySelectorAll('.sidebar-text');
            const icon = document.getElementById('toggleIcon');

            if (sidebar.classList.contains('w-64')) {
                sidebar.classList.remove('w-64');
                sidebar.classList.add('w-20');
                texts.forEach(t => t.classList.add('hidden'));
                icon.style.transform = 'rotate(180deg)';
            } else {
                sidebar.classList.remove('w-20');
                sidebar.classList.add('w-64');
                texts.forEach(t => t.classList.remove('hidden'));
                icon.style.transform = 'rotate(0deg)';
            }
        }

        function openMobileSidebar() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('mobileSidebarBackdrop');
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
        }

        function closeMobileSidebar() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('mobileSidebarBackdrop');
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
        }

        function openAdminLogoutModal() {
            closeMobileSidebar();
            const modal = document.getElementById('adminLogoutModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeAdminLogoutModal() {
            const modal = document.getElementById('adminLogoutModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.getElementById('adminLogoutModal').addEventListener('click', function (e) {
            if (e.target === this) closeAdminLogoutModal();
        });
    </script>
</body>
</html>