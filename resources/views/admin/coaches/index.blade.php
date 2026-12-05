@extends('layouts.admin')

@section('title', 'Kelola & Verifikasi Coach')
@section('subtitle', 'Verifikasi pendaftaran pelatih baru serta kelola status akun Coach')

@section('content')
<style>
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

    @keyframes modalPop {
        0% { opacity: 0; transform: scale(0.95) translateY(8px); }
        100% { opacity: 1; transform: scale(1) translateY(0); }
    }
    .animate-modal-pop {
        animation: modalPop 0.22s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
</style>

@if (session('success'))
    <div class="mb-5 p-3.5 sm:p-4 rounded-2xl bg-green-50 border border-green-200 text-green-700 text-xs sm:text-sm font-semibold flex items-center gap-2.5 shadow-sm">
        <svg class="w-5 h-5 text-green-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
        </svg>
        <span>{{ session('success') }}</span>
    </div>
@endif

@if ($errors->any())
    <div class="mb-5 p-3.5 sm:p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs sm:text-sm font-semibold flex items-center gap-2.5 shadow-sm">
        <svg class="w-5 h-5 text-red-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
        </svg>
        <span>{{ $errors->first() }}</span>
    </div>
@endif

<!-- Banner Notifikasi Pendaftaran Baru -->
@if ($counts['pending'] > 0)
    <div class="mb-5 p-4 rounded-2xl bg-amber-50 border border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 shadow-sm">
        <div class="flex items-start sm:items-center gap-3">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center font-extrabold shrink-0">
                !
            </div>
            <div>
                <p class="text-xs sm:text-sm font-extrabold text-amber-900">
                    Terdapat {{ $counts['pending'] }} pendaftaran Coach menunggu verifikasi
                </p>
                <p class="text-[11px] sm:text-xs text-amber-700 mt-0.5">
                    Tinjau biodata dan dokumen kualifikasi pendaftar sebelum menyetujui atau menolak akses dashboard Coach.
                </p>
            </div>
        </div>
        <a href="{{ route('admin.coaches.index', ['status' => 'pending']) }}"
           class="w-full sm:w-auto text-center px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-sm transition active:scale-95 shrink-0">
            Lihat Antrean Pending
        </a>
    </div>
@endif

<!-- Kontainer Utama Terpadu -->
<div class="bg-white border border-brand-border rounded-2xl sm:rounded-3xl shadow-sm overflow-hidden">

    <!-- Header Filter Status & Pencarian -->
    <div class="p-4 sm:p-6 border-b border-brand-border flex flex-col lg:flex-row lg:items-center justify-between gap-3.5">
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1 lg:pb-0">
            @php
                $tabs = [
                    'semua'    => 'Semua (' . $counts['semua'] . ')',
                    'pending'  => 'Pending (' . $counts['pending'] . ')',
                    'approved' => 'Disetujui (' . $counts['approved'] . ')',
                    'rejected' => 'Ditolak (' . $counts['rejected'] . ')',
                ];
            @endphp
            @foreach ($tabs as $key => $label)
                <a href="{{ route('admin.coaches.index', ['status' => $key, 'q' => $search]) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition {{ $status === $key ? 'bg-brand text-white shadow-sm shadow-brand/20' : 'bg-brand-bg text-gray-600 hover:bg-brand/10 hover:text-brand' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.coaches.index') }}" class="flex items-center gap-2 w-full lg:w-auto">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="relative flex-1 lg:w-72">
                <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama, email, spesialisasi, atau No. HP..."
                       class="w-full pl-10 pr-3.5 py-2.5 rounded-xl bg-brand-bg border border-brand-border text-xs font-semibold text-gray-800 placeholder-gray-400 focus:outline-none focus:border-brand focus:bg-white transition">
            </div>
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-brand hover:bg-brand-dark text-white text-xs font-bold shadow-sm shadow-brand/20 transition active:scale-95 shrink-0">
                Cari
            </button>
            @if ($search)
                <a href="{{ route('admin.coaches.index', ['status' => $status]) }}"
                   title="Reset pencarian"
                   class="px-3 py-2.5 rounded-xl bg-brand-bg hover:bg-gray-200 text-gray-600 text-xs font-bold transition shrink-0">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- 1. TAMPILAN KARTU KHUSUS LAYAR HP (< 768px) -->
    <div class="md:hidden p-4 space-y-3.5 bg-brand-bg/30">
        @forelse ($coaches as $coach)
            @php
                $isAktif = ($coach->akun->status_akun ?? 'aktif') === 'aktif';
                $words = explode(' ', trim($coach->nama));
                $initials = strtoupper(substr($words[0] ?? 'C', 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
                $avgRating = $coach->reviews_count > 0 ? number_format((float) $coach->reviews_avg_rating, 1) : '0.0';
            @endphp

            <div class="bg-white border border-brand-border rounded-2xl p-4 shadow-sm space-y-3.5">
                <div class="flex items-start justify-between gap-2.5">
                    <div class="flex items-start gap-3 min-w-0">
                        @if ($coach->foto_profil_url)
                            <img src="{{ $coach->foto_profil_url }}" alt="{{ $coach->nama }}"
                                 class="w-10 h-10 rounded-xl object-cover border border-brand-border shrink-0">
                        @else
                            <div class="w-10 h-10 rounded-xl bg-brand/10 text-brand font-extrabold text-xs flex items-center justify-center shrink-0">
                                {{ $initials }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <p class="font-extrabold text-sm text-gray-800 truncate">{{ $coach->nama }}</p>
                            <p class="text-[11px] text-gray-500 truncate">{{ $coach->akun->email ?? '-' }}</p>
                            <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                                <span class="text-[10px] font-extrabold text-amber-600">★ {{ $avgRating }} ({{ $coach->reviews_count }})</span>
                                @if (!empty($coach->file_sertifikat))
                                    <span class="text-[10px] px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 font-bold">✓ Tersertifikasi</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col items-end gap-1 shrink-0">
                        @if ($coach->status_verifikasi === 'approved')
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-green-100 text-green-700">Approved</span>
                        @elseif ($coach->status_verifikasi === 'rejected')
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-red-100 text-red-600">Rejected</span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-700">Pending</span>
                        @endif

                        @if ($isAktif)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-brand">
                                <span class="w-1.5 h-1.5 rounded-full bg-brand"></span> Aktif
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-600">
                                <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span> Nonaktif
                            </span>
                        @endif
                    </div>
                </div>

                <div class="text-xs text-gray-600 bg-brand-bg rounded-xl p-3 space-y-1.5 border border-brand-border/60">
                    <div class="flex justify-between gap-2">
                        <span class="text-gray-400">Pendidikan:</span>
                        <span class="font-semibold text-gray-700 text-right">{{ $coach->pendidikan_terakhir ?: '-' }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-gray-400">No. HP:</span>
                        <span class="font-semibold text-gray-700">{{ $coach->no_hp }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-gray-400">Dampingan:</span>
                        <span class="font-bold text-gray-800">{{ $coach->active_clients_count }} Klien <span class="font-normal text-gray-500">({{ $coach->rekomendasi_olahraga_count }} Olahraga • {{ $coach->rekomendasi_makanan_count }} Diet)</span></span>
                    </div>
                    @if ($coach->status_verifikasi === 'rejected' && $coach->alasan_penolakan)
                        <p class="text-[11px] text-red-600 pt-1.5 border-t border-red-200/60">
                            <span class="font-bold">Alasan tolak:</span> {{ $coach->alasan_penolakan }}
                        </p>
                    @endif
                </div>

                <div class="grid {{ $coach->status_verifikasi === 'pending' ? 'grid-cols-3' : 'grid-cols-2' }} gap-2 pt-0.5">
                    <a href="{{ route('admin.coaches.show', $coach->id) }}"
                       class="inline-flex items-center justify-center gap-1.5 text-xs font-bold px-3 py-2.5 rounded-xl bg-brand/10 hover:bg-brand text-brand hover:text-white transition active:scale-95">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <span>Detail</span>
                    </a>

                    @if ($coach->status_verifikasi === 'pending')
                        <form action="{{ route('admin.coaches.approve', $coach->id) }}" method="POST" class="w-full">
                            @csrf
                            <button type="submit"
                                    class="w-full inline-flex items-center justify-center gap-1 text-xs font-bold px-2.5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white transition active:scale-95">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>Setujui</span>
                            </button>
                        </form>
                        <button type="button"
                                onclick="openRejectModal({{ $coach->id }}, '{{ addslashes($coach->nama) }}')"
                                class="w-full inline-flex items-center justify-center gap-1 text-xs font-bold px-2.5 py-2.5 rounded-xl bg-red-500 hover:bg-red-600 text-white transition active:scale-95">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            <span>Tolak</span>
                        </button>
                    @else
                        <form id="toggleFormMobile-{{ $coach->id }}" action="{{ route('admin.coaches.toggle', $coach->id) }}" method="POST" class="w-full">
                            @csrf
                            <button type="button"
                                    onclick="openToggleModal('toggleFormMobile-{{ $coach->id }}', '{{ addslashes($coach->nama) }}', {{ $isAktif ? 'true' : 'false' }})"
                                    class="w-full inline-flex items-center justify-center gap-1.5 text-xs font-bold px-3 py-2.5 rounded-xl border transition active:scale-95 {{ $isAktif ? 'bg-rose-50 hover:bg-rose-500 text-rose-600 hover:text-white border-rose-200 hover:border-rose-500' : 'bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border-emerald-200 hover:border-emerald-600' }}">
                                @if ($isAktif)
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                    </svg>
                                    <span>Nonaktifkan</span>
                                @else
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <span>Aktifkan</span>
                                @endif
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white border border-dashed border-brand-border rounded-2xl p-8 text-center">
                <p class="text-xs font-bold text-gray-500">Belum ada data Coach</p>
                <p class="text-[11px] text-gray-400 mt-0.5">Tidak ditemukan data pendaftaran Coach pada filter ini.</p>
            </div>
        @endforelse
    </div>

    <!-- 2. TABEL DAFTAR COACH UNTUK TABLET & LAPTOP (>= 768px) -->
    <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-sm border-collapse">
            <thead>
                <tr class="border-b border-brand-border text-left text-[11px] font-extrabold uppercase tracking-wider text-gray-400 bg-brand-bg/60">
                    <th class="py-3.5 px-5">Coach</th>
                    <th class="py-3.5 px-4">Kualifikasi &amp; No. HP</th>
                    <th class="py-3.5 px-4">Verifikasi</th>
                    <th class="py-3.5 px-4">Status Akun</th>
                    <th class="py-3.5 px-4">Rating &amp; Klien</th>
                    <th class="py-3.5 px-5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-brand-border/70">
                @forelse ($coaches as $coach)
                    @php
                        $isAktif = ($coach->akun->status_akun ?? 'aktif') === 'aktif';
                        $words = explode(' ', trim($coach->nama));
                        $initials = strtoupper(substr($words[0] ?? 'C', 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
                        $avgRating = $coach->reviews_count > 0 ? number_format((float) $coach->reviews_avg_rating, 1) : '0.0';
                    @endphp
                    <tr class="hover:bg-brand-bg/40 transition-colors">
                        <!-- Kolom Coach -->
                        <td class="py-4 px-5">
                            <div class="flex items-center gap-3.5">
                                @if ($coach->foto_profil_url)
                                    <img src="{{ $coach->foto_profil_url }}" alt="{{ $coach->nama }}"
                                         class="w-10 h-10 rounded-xl object-cover border border-brand-border shrink-0">
                                @else
                                    <div class="w-10 h-10 rounded-xl bg-brand/10 text-brand font-extrabold text-xs flex items-center justify-center shrink-0">
                                        {{ $initials }}
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <p class="font-extrabold text-gray-800 text-sm leading-snug">{{ $coach->nama }}</p>
                                        @if (!empty($coach->file_sertifikat))
                                            <span class="text-[10px] px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 font-bold">✓ Sertifikat</span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-gray-500 mt-0.5">{{ $coach->akun->email ?? '-' }}</p>
                                    @if ($coach->spesialisasi)
                                        <span class="inline-block mt-1.5 text-[11px] px-2.5 py-0.5 rounded-md bg-blue-50 text-brand font-bold">
                                            {{ $coach->spesialisasi }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </td>

                        <!-- Kolom Kualifikasi & No HP -->
                        <td class="py-4 px-4 text-xs">
                            <p class="font-bold text-gray-700">{{ $coach->pendidikan_terakhir ?: '-' }}</p>
                            <p class="mt-0.5 text-gray-500">Pengalaman: {{ $coach->lama_pengalaman ?: '-' }}</p>
                            <p class="mt-0.5 text-gray-500">HP: <span class="font-medium text-gray-600">{{ $coach->no_hp }}</span></p>
                        </td>

                        <!-- Kolom Status Verifikasi -->
                        <td class="py-4 px-4">
                            @if ($coach->status_verifikasi === 'approved')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700">
                                    <span class="w-1.5 h-1.5 rounded-full bg-green-600"></span> Approved
                                </span>
                            @elseif ($coach->status_verifikasi === 'rejected')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-red-100 text-red-600">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-600"></span> Rejected
                                </span>
                                @if ($coach->alasan_penolakan)
                                    <p class="text-[11px] text-red-500 mt-1 max-w-[180px] truncate" title="{{ $coach->alasan_penolakan }}">
                                        Alasan: {{ $coach->alasan_penolakan }}
                                    </p>
                                @endif
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span> Pending
                                </span>
                            @endif
                        </td>

                        <!-- Kolom Status Akun -->
                        <td class="py-4 px-4">
                            @if ($isAktif)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-brand">
                                    <span class="w-1.5 h-1.5 rounded-full bg-brand"></span> Aktif
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-gray-100 text-gray-600">
                                    <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span> Nonaktif
                                </span>
                            @endif
                        </td>

                        <!-- Kolom Rating & Dampingan -->
                        <td class="py-4 px-4 text-xs">
                            <p class="font-extrabold text-amber-600">★ {{ $avgRating }} <span class="font-normal text-gray-400">({{ $coach->reviews_count }})</span></p>
                            <p class="font-bold text-gray-800 mt-0.5">{{ $coach->active_clients_count }} <span class="font-semibold text-gray-600">Klien</span></p>
                            <p class="text-[11px] text-gray-400 mt-0.5">{{ $coach->rekomendasi_olahraga_count }} Olahraga • {{ $coach->rekomendasi_makanan_count }} Diet</p>
                        </td>

                        <!-- Kolom Tombol Aksi -->
                        <td class="py-4 px-5">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('admin.coaches.show', $coach->id) }}"
                                   class="inline-flex items-center justify-center gap-1.5 text-xs font-bold px-3.5 py-2 rounded-xl bg-brand/10 hover:bg-brand text-brand hover:text-white transition whitespace-nowrap">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <span>Detail</span>
                                </a>

                                @if ($coach->status_verifikasi === 'pending')
                                    <form action="{{ route('admin.coaches.approve', $coach->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit"
                                                class="inline-flex items-center justify-center gap-1.5 text-xs font-bold px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm shadow-emerald-600/20 transition whitespace-nowrap">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span>Setujui</span>
                                        </button>
                                    </form>
                                    <button type="button"
                                            onclick="openRejectModal({{ $coach->id }}, '{{ addslashes($coach->nama) }}')"
                                            class="inline-flex items-center justify-center gap-1.5 text-xs font-bold px-3.5 py-2 rounded-xl bg-red-500 hover:bg-red-600 text-white shadow-sm shadow-red-500/20 transition whitespace-nowrap">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                        <span>Tolak</span>
                                    </button>
                                @else
                                    <form id="toggleFormDesktop-{{ $coach->id }}" action="{{ route('admin.coaches.toggle', $coach->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="button"
                                                onclick="openToggleModal('toggleFormDesktop-{{ $coach->id }}', '{{ addslashes($coach->nama) }}', {{ $isAktif ? 'true' : 'false' }})"
                                                class="min-w-[116px] inline-flex items-center justify-center gap-1.5 text-xs font-bold px-3.5 py-2 rounded-xl border transition whitespace-nowrap {{ $isAktif ? 'bg-rose-50 hover:bg-rose-500 text-rose-600 hover:text-white border-rose-200 hover:border-rose-500' : 'bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border-emerald-200 hover:border-emerald-600' }}">
                                            @if ($isAktif)
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                                </svg>
                                                <span>Nonaktifkan</span>
                                            @else
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                                <span>Aktifkan</span>
                                            @endif
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="p-12 text-center">
                            <p class="text-sm font-bold text-gray-500">Belum ada data Coach</p>
                            <p class="text-xs text-gray-400 mt-1">Tidak ditemukan data pendaftaran Coach pada filter atau kata kunci ini.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL KONFIRMASI AKTIFKAN / NONAKTIFKAN AKUN COACH -->
<div id="toggleStatusModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-brand-border text-center animate-modal-pop">
        <div id="toggleModalIconWrap" class="w-14 h-14 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center mx-auto mb-4">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
            </svg>
        </div>
        <h3 id="toggleModalTitle" class="text-base font-extrabold text-gray-800 mb-2">Nonaktifkan Akun Coach?</h3>
        <p id="toggleModalDesc" class="text-xs sm:text-sm text-gray-500 mb-6"></p>
        <div class="flex gap-3">
            <button type="button" onclick="closeToggleModal()"
                    class="flex-1 py-2.5 rounded-xl border border-brand-border text-gray-600 font-bold text-xs sm:text-sm hover:bg-gray-50 transition">
                Batal
            </button>
            <button type="button" id="toggleModalConfirmBtn" onclick="submitToggleForm()"
                    class="flex-1 py-2.5 rounded-xl bg-rose-500 hover:bg-rose-600 text-white font-bold text-xs sm:text-sm transition">
                Ya, Nonaktifkan
            </button>
        </div>
    </div>
</div>

<!-- MODAL ALASAN PENOLAKAN COACH -->
<div id="rejectModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-brand-border animate-modal-pop">
        <div class="flex items-center justify-between pb-3 border-b border-brand-border">
            <div>
                <h3 class="text-base font-extrabold text-gray-800">Tolak Pendaftaran Coach</h3>
                <p class="text-xs text-gray-500 mt-0.5">Untuk calon pelatih: <span id="rejectCoachName" class="font-bold text-gray-800"></span></p>
            </div>
            <button type="button" onclick="closeRejectModal()" class="w-8 h-8 rounded-xl bg-brand-bg hover:bg-gray-200 text-gray-500 flex items-center justify-center transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="rejectForm" method="POST" novalidate class="mt-4 space-y-4">
            @csrf
            <div>
                <label for="alasanPenolakanInput" class="block text-xs font-bold text-gray-700 mb-1.5">
                    Alasan Penolakan <span class="text-red-500">*</span>
                </label>
                <textarea id="alasanPenolakanInput" name="alasan_penolakan" rows="3"
                          placeholder="Contoh: Dokumen KTP atau Ijazah kurang terbaca, silakan ajukan ulang dengan foto yang lebih jelas..."
                          class="w-full rounded-2xl bg-brand-bg border border-brand-border p-3 text-xs font-semibold text-gray-800 focus:outline-none focus:border-red-400 focus:bg-white transition"></textarea>
                <p id="err-alasanPenolakan" class="hidden text-[11px] font-semibold text-red-600 mt-1.5"></p>
            </div>
            <div class="flex items-center justify-end gap-2.5 pt-1">
                <button type="button" onclick="closeRejectModal()"
                        class="px-4 py-2.5 rounded-xl border border-brand-border text-xs font-bold text-gray-600 hover:bg-gray-100 transition">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold shadow-sm shadow-red-600/20 transition active:scale-95">
                    Kirim Penolakan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    let activeToggleFormId = null;

    function openToggleModal(formId, nama, isCurrentlyActive) {
        activeToggleFormId = formId;
        const modal = document.getElementById('toggleStatusModal');
        const iconWrap = document.getElementById('toggleModalIconWrap');
        const title = document.getElementById('toggleModalTitle');
        const desc = document.getElementById('toggleModalDesc');
        const confirmBtn = document.getElementById('toggleModalConfirmBtn');

        if (isCurrentlyActive) {
            iconWrap.className = 'w-14 h-14 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center mx-auto mb-4';
            title.textContent = 'Nonaktifkan Akun Coach?';
            desc.innerHTML = `Akun pelatih <span class="font-bold text-gray-800">"${nama}"</span> akan dinonaktifkan sementara dan tidak dapat masuk ke dashboard Coach.`;
            confirmBtn.className = 'flex-1 py-2.5 rounded-xl bg-rose-500 hover:bg-rose-600 text-white font-bold text-xs sm:text-sm transition';
            confirmBtn.textContent = 'Ya, Nonaktifkan';
        } else {
            iconWrap.className = 'w-14 h-14 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto mb-4';
            title.textContent = 'Aktifkan Kembali Akun Coach?';
            desc.innerHTML = `Akun pelatih <span class="font-bold text-gray-800">"${nama}"</span> akan diaktifkan kembali sehingga dapat mengakses dashboard Coach.`;
            confirmBtn.className = 'flex-1 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs sm:text-sm transition';
            confirmBtn.textContent = 'Ya, Aktifkan';
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeToggleModal() {
        activeToggleFormId = null;
        const modal = document.getElementById('toggleStatusModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function submitToggleForm() {
        if (activeToggleFormId) {
            document.getElementById(activeToggleFormId).submit();
        }
    }

    document.getElementById('toggleStatusModal').addEventListener('click', function (e) {
        if (e.target === this) closeToggleModal();
    });

    const rejectInput = document.getElementById('alasanPenolakanInput');
    const rejectErr = document.getElementById('err-alasanPenolakan');

    function openRejectModal(id, nama) {
        document.getElementById('rejectCoachName').textContent = nama;
        document.getElementById('rejectForm').action = `/admin/coaches/${id}/reject`;
        rejectInput.value = '';
        rejectInput.classList.remove('border-red-400', 'bg-red-50/40');
        rejectErr.classList.add('hidden');

        const modal = document.getElementById('rejectModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeRejectModal() {
        const modal = document.getElementById('rejectModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    rejectInput.addEventListener('input', function () {
        rejectInput.classList.remove('border-red-400', 'bg-red-50/40');
        rejectErr.classList.add('hidden');
    });

    document.getElementById('rejectForm').addEventListener('submit', function (e) {
        const val = rejectInput.value.trim();
        if (!val) {
            e.preventDefault();
            rejectInput.classList.add('border-red-400', 'bg-red-50/40');
            rejectErr.textContent = '⚠ Alasan penolakan wajib diisi agar calon pelatih mengetahui kekurangannya.';
            rejectErr.classList.remove('hidden');
            rejectInput.focus();
        } else if (val.length < 5) {
            e.preventDefault();
            rejectInput.classList.add('border-red-400', 'bg-red-50/40');
            rejectErr.textContent = '⚠ Alasan penolakan terlalu singkat (minimal 5 karakter).';
            rejectErr.classList.remove('hidden');
            rejectInput.focus();
        }
    });

    document.getElementById('rejectModal').addEventListener('click', function (e) {
        if (e.target === this) closeRejectModal();
    });
</script>
@endsection