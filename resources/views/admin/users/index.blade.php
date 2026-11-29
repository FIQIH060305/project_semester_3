@extends('layouts.admin')

@section('title', 'Kelola Akun Pengguna')
@section('subtitle', 'Aktifkan atau blokir akun pengguna mobile & web')

@section('content')
@if (session('success'))
    <div class="mb-5 p-3.5 sm:p-4 rounded-2xl bg-green-50 border border-green-200 text-green-700 text-xs sm:text-sm font-medium">
        {{ session('success') }}
    </div>
@endif

<!-- Tampilan Kartu Khusus Layar HP (< 768px) -->
<div class="md:hidden space-y-3">
    @forelse ($akunList as $akun)
        <div class="bg-white border border-brand-border rounded-2xl p-4 shadow-sm">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="font-bold text-sm text-brand-deep truncate">{{ $akun->nama_lengkap }}</p>
                    <p class="text-xs text-gray-500 truncate mt-0.5">{{ $akun->email }}</p>
                </div>
                @if ($akun->status_akun === 'aktif')
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-green-100 text-green-700 shrink-0">Aktif</span>
                @else
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-red-100 text-red-600 shrink-0">Blokir</span>
                @endif
            </div>

            <div class="mt-3 pt-3 border-t border-brand-border flex items-center justify-between gap-2">
                <span class="text-xs text-gray-500">Usia: <strong class="text-gray-700">{{ $akun->usia }} thn</strong></span>
                <form action="{{ route('admin.users.toggle', $akun->id_akun) }}" method="POST">
                    @csrf
                    <button type="submit" class="text-xs font-bold px-3.5 py-1.5 rounded-xl border border-brand-border text-brand-deep hover:border-brand hover:text-brand transition">
                        {{ $akun->status_akun === 'aktif' ? 'Blokir Akun' : 'Aktifkan Akun' }}
                    </button>
                </form>
            </div>
        </div>
    @empty
        <div class="bg-white border border-brand-border rounded-2xl p-8 text-center text-xs text-gray-400">
            Belum ada akun pengguna.
        </div>
    @endforelse
</div>

<!-- Tampilan Tabel Lengkap untuk Tablet & Laptop (>= 768px) -->
<div class="hidden md:block bg-brand-card border border-brand-soft rounded-3xl overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-brand-soft text-left text-brand-dark/60 text-xs uppercase bg-brand-bg/50">
                    <th class="p-4">Nama</th>
                    <th class="p-4">Email</th>
                    <th class="p-4">Usia</th>
                    <th class="p-4">Status</th>
                    <th class="p-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($akunList as $akun)
                    <tr class="border-b border-brand-soft/60 last:border-0 hover:bg-brand-bg/30 transition">
                        <td class="p-4 font-medium text-brand-deep">{{ $akun->nama_lengkap }}</td>
                        <td class="p-4 text-brand-dark/60">{{ $akun->email }}</td>
                        <td class="p-4 text-brand-dark/60">{{ $akun->usia }} thn</td>
                        <td class="p-4">
                            @if ($akun->status_akun === 'aktif')
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">Aktif</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-600">Blokir</span>
                            @endif
                        </td>
                        <td class="p-4 text-right">
                            <form action="{{ route('admin.users.toggle', $akun->id_akun) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="text-xs font-semibold px-3 py-1.5 rounded-lg border border-brand-soft text-brand-deep hover:border-brand hover:text-brand transition">
                                    {{ $akun->status_akun === 'aktif' ? 'Blokir' : 'Aktifkan' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-8 text-center text-brand-dark/40">Belum ada akun pengguna.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection