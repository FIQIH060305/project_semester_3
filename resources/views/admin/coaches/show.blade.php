@extends('layouts.admin')

@section('title', 'Detail Informasi Coach')
@section('subtitle', 'Verifikasi identitas, status akun, dan riwayat pendampingan Coach')

@section('content')
<div class="mb-5">
    <a href="{{ route('admin.coaches.index') }}" class="inline-flex items-center gap-2 text-xs font-bold text-brand hover:underline">
        ← Kembali ke Daftar Coach
    </a>
</div>

@if (session('success'))
    <div class="mb-6 p-4 rounded-2xl bg-green-50 border border-green-200 text-green-700 text-sm font-medium">
        {{ session('success') }}
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Kolom Kiri: Biodata Coach -->
    <div class="lg:col-span-2 bg-white border border-brand-border rounded-3xl p-6 space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-brand-border pb-5">
            <div>
                <h2 class="text-xl font-extrabold text-gray-800">{{ $coach->nama }}</h2>
                <p class="text-xs text-gray-500 mt-0.5">{{ $coach->akun->email ?? '-' }}</p>
                <p class="text-xs font-semibold text-brand mt-1">{{ $coach->spesialisasi ?? 'Pelatih Kebugaran & Diet' }}</p>
            </div>
            <div class="flex items-center gap-2">
                @if ($coach->status_verifikasi === 'approved')
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700">Approved</span>
                @elseif ($coach->status_verifikasi === 'rejected')
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-red-100 text-red-600">Rejected</span>
                @else
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700">Pending Verifikasi</span>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            <div class="p-3.5 rounded-2xl bg-brand-bg">
                <p class="text-gray-400 font-semibold">Tempat, Tanggal Lahir</p>
                <p class="text-gray-800 font-bold mt-1">{{ $coach->tempat_lahir }}, {{ $coach->tanggal_lahir?->translatedFormat('d F Y') }} ({{ $coach->usia }} thn)</p>
            </div>
            <div class="p-3.5 rounded-2xl bg-brand-bg">
                <p class="text-gray-400 font-semibold">Nomor Handphone</p>
                <p class="text-gray-800 font-bold mt-1">{{ $coach->no_hp }}</p>
            </div>
            <div class="p-3.5 rounded-2xl bg-brand-bg">
                <p class="text-gray-400 font-semibold">Tanggal Pendaftaran</p>
                <p class="text-gray-800 font-bold mt-1">{{ $coach->created_at?->translatedFormat('d M Y, H:i') }}</p>
            </div>
            <div class="p-3.5 rounded-2xl bg-brand-bg">
                <p class="text-gray-400 font-semibold">Waktu Verifikasi</p>
                <p class="text-gray-800 font-bold mt-1">{{ $coach->verified_at ? $coach->verified_at->translatedFormat('d M Y, H:i') : 'Belum diverifikasi' }}</p>
            </div>
        </div>

        @if ($coach->bio)
            <div class="p-4 rounded-2xl bg-brand-bg text-xs">
                <p class="text-gray-400 font-semibold mb-1">Tentang / Pengalaman Coach</p>
                <p class="text-gray-700 leading-relaxed">{{ $coach->bio }}</p>
            </div>
        @endif

        @if ($coach->status_verifikasi === 'rejected' && $coach->alasan_penolakan)
            <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-xs text-red-700">
                <p class="font-extrabold">Alasan Penolakan Sebelumnya:</p>
                <p class="mt-1">{{ $coach->alasan_penolakan }}</p>
            </div>
        @endif
    </div>

    <!-- Kolom Kanan: Panel Keputusan Admin -->
    <div class="bg-white border border-brand-border rounded-3xl p-6 space-y-5 h-fit">
        <h3 class="text-sm font-extrabold text-gray-800">Keputusan & Kontrol Akun</h3>

        <form action="{{ route('admin.coaches.approve', $coach->id) }}" method="POST">
            @csrf
            <button type="submit" class="w-full py-2.5 rounded-xl bg-green-600 hover:bg-green-700 text-white text-xs font-extrabold transition">
                ✓ Approve Pendaftaran Coach
            </button>
        </form>

        <form action="{{ route('admin.coaches.reject', $coach->id) }}" method="POST" class="space-y-2.5 pt-2 border-t border-brand-border">
            @csrf
            <label class="block text-xs font-bold text-gray-700">Tolak Pendaftaran (Wajib Alasan)</label>
            <textarea name="alasan_penolakan" rows="3" required
                      placeholder="Tuliskan alasan penolakan pendaftaran..."
                      class="w-full rounded-2xl border border-brand-border p-3 text-xs focus:outline-none focus:border-red-400">{{ old('alasan_penolakan') }}</textarea>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-red-500 hover:bg-red-600 text-white text-xs font-extrabold transition">
                ✕ Reject Pendaftaran Coach
            </button>
        </form>

        <div class="pt-3 border-t border-brand-border">
            <form action="{{ route('admin.coaches.toggle', $coach->id) }}" method="POST">
                @csrf
                <button type="submit" class="w-full py-2.5 rounded-xl border border-brand-border text-xs font-bold text-gray-700 hover:border-brand hover:text-brand transition">
                    {{ ($coach->akun->status_akun ?? 'aktif') === 'aktif' ? 'Nonaktifkan Akun Coach' : 'Aktifkan Kembali Akun Coach' }}
                </button>
            </form>
        </div>
    </div>
</div>
@endsection