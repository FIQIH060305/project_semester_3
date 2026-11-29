@extends('layouts.admin')

@section('title', 'Rating & Ulasan Pelatih')
@section('subtitle', 'Pantau penilaian peserta terhadap pelatih dan berikan balasan resmi admin')

@section('content')

@if (session('success'))
    <div class="mb-5 p-3.5 sm:p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any())
    <div class="mb-5 p-3.5 sm:p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs font-bold">
        {{ $errors->first() }}
    </div>
@endif

<!-- Statistik Ringkas (2x2 di HP) -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5 mb-5 sm:mb-6">
    <div class="bg-white border border-brand-border p-4 sm:p-5 rounded-2xl shadow-sm">
        <span class="text-[10px] sm:text-xs font-bold text-gray-400 uppercase tracking-wider">Rata-rata Rating</span>
        <div class="flex items-baseline gap-1.5 mt-1.5 sm:mt-2">
            <h2 class="text-2xl sm:text-3xl font-extrabold text-amber-500">{{ number_format($statistik['rata_rata'], 1) }}</h2>
            <span class="text-[11px] sm:text-xs font-bold text-gray-400">/ 5.0</span>
        </div>
    </div>
    <div class="bg-white border border-brand-border p-4 sm:p-5 rounded-2xl shadow-sm">
        <span class="text-[10px] sm:text-xs font-bold text-gray-400 uppercase tracking-wider">Total Ulasan</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold text-brand mt-1.5 sm:mt-2">{{ number_format($statistik['total']) }}</h2>
    </div>
    <div class="bg-white border border-brand-border p-4 sm:p-5 rounded-2xl shadow-sm">
        <span class="text-[10px] sm:text-xs font-bold text-gray-400 uppercase tracking-wider">Belum Dibalas</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold text-brand-rose mt-1.5 sm:mt-2">{{ number_format($statistik['belum_dibalas']) }}</h2>
    </div>
    <div class="bg-white border border-brand-border p-4 sm:p-5 rounded-2xl shadow-sm">
        <span class="text-[10px] sm:text-xs font-bold text-gray-400 uppercase tracking-wider">Rating 5★</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold text-emerald-600 mt-1.5 sm:mt-2">{{ number_format($statistik['bintang_5']) }}</h2>
    </div>
</div>

<!-- Rekap Rating per Pelatih -->
<div class="bg-white border border-brand-border rounded-2xl p-4 sm:p-6 mb-5 sm:mb-6 shadow-sm">
    <h3 class="text-sm font-extrabold text-gray-800 mb-1">Peringkat Kepuasan Peserta per Pelatih</h3>
    <p class="text-xs text-gray-400 mb-4">Klik kartu pelatih untuk memfilter ulasan khusus pelatih tersebut</p>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
        @forelse ($ringkasanPelatih as $p)
            @php
                $avg = $p->reviews_avg_rating ? round((float) $p->reviews_avg_rating, 1) : 0;
                $isSelected = (string) $coachId === (string) $p->id;
            @endphp
            <a href="{{ route('admin.ulasan.index', ['coach_id' => $isSelected ? null : $p->id]) }}"
               class="p-3.5 sm:p-4 rounded-2xl border transition flex items-center justify-between gap-2 {{ $isSelected ? 'border-brand bg-brand/5' : 'border-brand-border hover:border-brand/50' }}">
                <div class="min-w-0">
                    <p class="text-xs font-extrabold text-gray-800 truncate">{{ $p->nama }}</p>
                    <p class="text-[11px] text-gray-400 mt-0.5 truncate">{{ $p->spesialisasi ?? 'Pelatih Kebugaran' }}</p>
                    <p class="text-[11px] font-semibold text-gray-500 mt-1">{{ $p->reviews_count }} ulasan peserta</p>
                </div>
                <div class="text-right shrink-0">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-amber-50 text-amber-600 text-xs font-extrabold">
                        ★ {{ number_format($avg, 1) }}
                    </span>
                </div>
            </a>
        @empty
            <p class="text-xs text-gray-400 col-span-3">Belum ada pelatih aktif yang terverifikasi.</p>
        @endforelse
    </div>
</div>

<!-- Filter Bar (Responsif di HP) -->
<form method="GET" action="{{ route('admin.ulasan.index') }}" class="bg-white border border-brand-border rounded-2xl p-3.5 sm:p-4 mb-5 sm:mb-6 grid grid-cols-1 sm:flex sm:flex-wrap items-center gap-2.5 sm:gap-3">
    <select name="coach_id" class="w-full sm:w-auto px-3.5 py-2.5 sm:py-2 rounded-xl border border-brand-border text-xs font-semibold text-gray-700 bg-white">
        <option value="">Semua Pelatih</option>
        @foreach ($ringkasanPelatih as $p)
            <option value="{{ $p->id }}" {{ (string) $coachId === (string) $p->id ? 'selected' : '' }}>{{ $p->nama }}</option>
        @endforeach
    </select>

    <select name="rating" class="w-full sm:w-auto px-3.5 py-2.5 sm:py-2 rounded-xl border border-brand-border text-xs font-semibold text-gray-700 bg-white">
        <option value="">Semua Bintang</option>
        @for ($b = 5; $b >= 1; $b--)
            <option value="{{ $b }}" {{ (string) $rating === (string) $b ? 'selected' : '' }}>{{ $b }} Bintang</option>
        @endfor
    </select>

    <select name="status" class="w-full sm:w-auto px-3.5 py-2.5 sm:py-2 rounded-xl border border-brand-border text-xs font-semibold text-gray-700 bg-white">
        <option value="">Semua Status Balasan</option>
        <option value="belum_dibalas" {{ $status === 'belum_dibalas' ? 'selected' : '' }}>Belum Dibalas Admin</option>
        <option value="sudah_dibalas" {{ $status === 'sudah_dibalas' ? 'selected' : '' }}>Sudah Dibalas Admin</option>
    </select>

    <div class="flex items-center gap-2">
        <button type="submit" class="flex-1 sm:flex-initial px-4 py-2.5 sm:py-2 rounded-xl bg-brand text-white text-xs font-bold hover:bg-brand-dark transition">
            Terapkan Filter
        </button>

        @if ($coachId || $rating || $status)
            <a href="{{ route('admin.ulasan.index') }}" class="px-3 py-2 text-xs font-bold text-gray-500 hover:text-gray-800">Reset</a>
        @endif
    </div>
</form>

<!-- Daftar Ulasan & Form Balasan Admin -->
<div class="space-y-4">
    @forelse ($reviews as $review)
        <div class="bg-white border border-brand-border rounded-2xl p-4 sm:p-6 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 sm:gap-4">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2.5 py-1 rounded-lg bg-brand/10 text-brand text-[11px] font-extrabold">
                            Pelatih: {{ $review->coach->nama ?? 'Pelatih' }}
                        </span>
                        <span class="text-xs font-extrabold text-gray-800">
                            Peserta: {{ $review->user->nama_lengkap ?? 'Peserta' }}
                        </span>
                        <span class="text-[11px] sm:text-xs text-gray-400">• {{ $review->created_at->translatedFormat('d M Y, H:i') }}</span>
                    </div>

                    <div class="flex items-center gap-1.5 mt-2">
                        <span class="text-base text-amber-500 tracking-wide">
                            {{ str_repeat('★', $review->rating) }}<span class="text-gray-300">{{ str_repeat('★', 5 - $review->rating) }}</span>
                        </span>
                        <span class="text-xs font-extrabold text-gray-700">({{ $review->rating }}/5)</span>
                    </div>

                    <p class="text-xs sm:text-sm text-gray-700 mt-2 leading-relaxed">
                        {{ $review->ulasan ?: 'Peserta memberikan penilaian bintang tanpa ulasan tertulis.' }}
                    </p>
                </div>

                <form method="POST" action="{{ route('admin.ulasan.destroy', $review->id) }}"
                      onsubmit="return confirm('Hapus ulasan ini secara permanen?');" class="self-end sm:self-start">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-red-50 text-red-600 text-[11px] font-bold hover:bg-red-100 transition">
                        Hapus
                    </button>
                </form>
            </div>

            <!-- Area Balasan Admin -->
            <div class="mt-4 pt-4 border-t border-brand-border">
                @if ($review->balasan_admin)
                    <div class="bg-brand-bg border border-brand-border rounded-xl p-3.5 sm:p-4 mb-3">
                        <div class="flex flex-wrap items-center justify-between gap-1 mb-1">
                            <span class="text-[11px] font-extrabold text-brand">Balasan Resmi Admin GERAK</span>
                            @if ($review->dibalas_pada)
                                <span class="text-[10px] text-gray-400">{{ $review->dibalas_pada->translatedFormat('d M Y, H:i') }}</span>
                            @endif
                        </div>
                        <p class="text-xs text-gray-700 leading-relaxed">{{ $review->balasan_admin }}</p>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.ulasan.reply', $review->id) }}" class="flex flex-col sm:flex-row gap-2.5">
                    @csrf
                    <input type="text" name="balasan_admin" required
                           value="{{ old('balasan_admin', $review->balasan_admin) }}"
                           placeholder="{{ $review->balasan_admin ? 'Perbarui balasan admin untuk peserta...' : 'Tulis balasan resmi admin untuk ulasan peserta ini...' }}"
                           class="flex-1 px-4 py-2.5 rounded-xl border border-brand-border text-xs focus:outline-none focus:border-brand">
                    <button type="submit" class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-brand text-white text-xs font-bold hover:bg-brand-dark transition shrink-0">
                        {{ $review->balasan_admin ? 'Perbarui Balasan' : 'Kirim Balasan' }}
                    </button>
                </form>
            </div>
        </div>
    @empty
        <div class="bg-white border border-brand-border rounded-2xl p-8 sm:p-12 text-center">
            <p class="text-sm font-bold text-gray-600">Belum ada ulasan pelatih yang ditemukan</p>
            <p class="text-xs text-gray-400 mt-1">Ulasan yang dikirimkan peserta melalui portal web akan muncul di halaman ini.</p>
        </div>
    @endforelse
</div>

@endsection