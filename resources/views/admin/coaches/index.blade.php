@extends('layouts.admin')

@section('title', 'Kelola & Verifikasi Coach')
@section('subtitle', 'Verifikasi pendaftaran pelatih baru serta kelola status akun Coach')

@section('content')
@if (session('success'))
    <div class="mb-5 p-3.5 sm:p-4 rounded-2xl bg-green-50 border border-green-200 text-green-700 text-xs sm:text-sm font-medium">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any())
    <div class="mb-5 p-3.5 sm:p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs sm:text-sm font-medium">
        {{ $errors->first() }}
    </div>
@endif

<!-- Banner Notifikasi Pendaftaran Baru -->
@if ($counts['pending'] > 0)
    <div class="mb-5 p-4 rounded-2xl bg-amber-50 border border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div class="flex items-start sm:items-center gap-3">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center font-extrabold shrink-0">
                !
            </div>
            <div>
                <p class="text-xs sm:text-sm font-extrabold text-amber-900">Terdapat {{ $counts['pending'] }} pendaftaran Coach menunggu verifikasi</p>
                <p class="text-[11px] sm:text-xs text-amber-700 mt-0.5">Tinjau biodata pendaftar sebelum menyetujui atau menolak akses dashboard Coach.</p>
            </div>
        </div>
        <a href="{{ route('admin.coaches.index', ['status' => 'pending']) }}"
           class="w-full sm:w-auto text-center px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition shrink-0">
            Lihat Antrean Pending
        </a>
    </div>
@endif

<!-- Filter Status & Pencarian -->
<div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 sm:gap-4 mb-5 sm:mb-6">
    <div class="flex flex-wrap items-center gap-2">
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
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $status === $key ? 'bg-brand text-white shadow-sm' : 'bg-white border border-brand-border text-gray-600 hover:text-brand' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.coaches.index') }}" class="flex items-center gap-2 w-full lg:w-auto">
        <input type="hidden" name="status" value="{{ $status }}">
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama, email, atau No. HP..."
               class="flex-1 lg:w-64 px-4 py-2 rounded-xl bg-white border border-brand-border text-xs focus:outline-none focus:border-brand">
        <button type="submit" class="px-4 py-2 rounded-xl bg-brand text-white text-xs font-bold hover:bg-brand-dark transition shrink-0">
            Cari
        </button>
    </form>
</div>

<!-- Tampilan Kartu Coach Khusus Layar HP (< 768px) -->
<div class="md:hidden space-y-3">
    @forelse ($coaches as $coach)
        <div class="bg-white border border-brand-border rounded-2xl p-4 shadow-sm space-y-3">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="font-bold text-sm text-brand-deep truncate">{{ $coach->nama }}</p>
                    <p class="text-xs text-gray-500 truncate">{{ $coach->akun->email ?? '-' }}</p>
                    @if ($coach->spesialisasi)
                        <span class="inline-block mt-1.5 text-[11px] px-2 py-0.5 rounded-md bg-blue-50 text-brand font-semibold">
                            {{ $coach->spesialisasi }}
                        </span>
                    @endif
                </div>
                <div class="flex flex-col items-end gap-1 shrink-0">
                    @if ($coach->status_verifikasi === 'approved')
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-green-100 text-green-700">Approved</span>
                    @elseif ($coach->status_verifikasi === 'rejected')
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-red-100 text-red-600">Rejected</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-700">Pending</span>
                    @endif

                    @if (($coach->akun->status_akun ?? 'aktif') === 'aktif')
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-brand">Akun Aktif</span>
                    @else
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-gray-200 text-gray-600">Nonaktif</span>
                    @endif
                </div>
            </div>

            <div class="text-xs text-gray-600 bg-brand-bg rounded-xl p-3 space-y-1">
                <p><span class="text-gray-400">TTL:</span> {{ $coach->tempat_lahir }}, {{ $coach->tanggal_lahir?->translatedFormat('d M Y') }}</p>
                <p><span class="text-gray-400">HP:</span> {{ $coach->no_hp }}</p>
                <p><span class="text-gray-400">Dampingan:</span> <strong>{{ $coach->active_clients_count }} Klien</strong> ({{ $coach->rekomendasi_olahraga_count }} Olahraga • {{ $coach->rekomendasi_makanan_count }} Diet)</p>
                @if ($coach->status_verifikasi === 'rejected' && $coach->alasan_penolakan)
                    <p class="text-red-500 pt-1">Alasan tolak: {{ $coach->alasan_penolakan }}</p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2 pt-1">
                <a href="{{ route('admin.coaches.show', $coach->id) }}"
                   class="flex-1 text-center text-xs font-bold px-3 py-2 rounded-xl border border-brand-border text-gray-700 hover:border-brand hover:text-brand transition">
                    Detail
                </a>

                @if ($coach->status_verifikasi === 'pending')
                    <form action="{{ route('admin.coaches.approve', $coach->id) }}" method="POST" class="flex-1">
                        @csrf
                        <button type="submit" class="w-full text-xs font-bold px-3 py-2 rounded-xl bg-green-600 text-white hover:bg-green-700 transition">
                            Approve
                        </button>
                    </form>
                    <button type="button"
                            onclick="openRejectModal({{ $coach->id }}, '{{ addslashes($coach->nama) }}')"
                            class="flex-1 text-xs font-bold px-3 py-2 rounded-xl bg-red-500 text-white hover:bg-red-600 transition">
                        Reject
                    </button>
                @else
                    <form action="{{ route('admin.coaches.toggle', $coach->id) }}" method="POST" class="flex-1">
                        @csrf
                        <button type="submit" class="w-full text-xs font-semibold px-3 py-2 rounded-xl border border-brand-border text-gray-600 hover:border-brand hover:text-brand transition">
                            {{ ($coach->akun->status_akun ?? 'aktif') === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <div class="bg-white border border-brand-border rounded-2xl p-8 text-center text-gray-400 text-xs">
            Belum ada data pendaftaran Coach pada filter ini.
        </div>
    @endforelse
</div>

<!-- Tabel Daftar Coach untuk Tablet & Laptop (>= 768px) -->
<div class="hidden md:block bg-brand-card border border-brand-soft rounded-3xl overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-brand-soft text-left text-brand-dark/60 text-xs uppercase bg-brand-bg/50">
                    <th class="p-4">Coach</th>
                    <th class="p-4">TTL &amp; No. HP</th>
                    <th class="p-4">Verifikasi</th>
                    <th class="p-4">Status Akun</th>
                    <th class="p-4">Dampingan</th>
                    <th class="p-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($coaches as $coach)
                    <tr class="border-b border-brand-soft/60 last:border-0 hover:bg-brand-bg/30 transition">
                        <td class="p-4">
                            <p class="font-bold text-brand-deep">{{ $coach->nama }}</p>
                            <p class="text-xs text-gray-500">{{ $coach->akun->email ?? '-' }}</p>
                            @if ($coach->spesialisasi)
                                <span class="inline-block mt-1 text-[11px] px-2 py-0.5 rounded-md bg-blue-50 text-brand font-semibold">
                                    {{ $coach->spesialisasi }}
                                </span>
                            @endif
                        </td>
                        <td class="p-4 text-xs text-gray-600">
                            <p class="font-semibold text-gray-800">{{ $coach->tempat_lahir }}, {{ $coach->tanggal_lahir?->translatedFormat('d M Y') }}</p>
                            <p class="mt-0.5 text-gray-500">HP: {{ $coach->no_hp }}</p>
                        </td>
                        <td class="p-4">
                            @if ($coach->status_verifikasi === 'approved')
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700">Approved</span>
                            @elseif ($coach->status_verifikasi === 'rejected')
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-600">Rejected</span>
                                @if ($coach->alasan_penolakan)
                                    <p class="text-[11px] text-red-500 mt-1 max-w-[200px] truncate" title="{{ $coach->alasan_penolakan }}">
                                        Alasan: {{ $coach->alasan_penolakan }}
                                    </p>
                                @endif
                            @else
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700">Pending</span>
                            @endif
                        </td>
                        <td class="p-4">
                            @if (($coach->akun->status_akun ?? 'aktif') === 'aktif')
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-brand">Aktif</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-200 text-gray-600">Nonaktif</span>
                            @endif
                        </td>
                        <td class="p-4 text-xs text-gray-600">
                            <p><span class="font-bold text-gray-800">{{ $coach->active_clients_count }}</span> Klien</p>
                            <p class="text-[11px] text-gray-400">{{ $coach->rekomendasi_olahraga_count }} Olahraga • {{ $coach->rekomendasi_makanan_count }} Diet</p>
                        </td>
                        <td class="p-4">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('admin.coaches.show', $coach->id) }}"
                                   class="text-xs font-bold px-3 py-1.5 rounded-xl border border-brand-border text-gray-700 hover:border-brand hover:text-brand transition">
                                    Detail
                                </a>

                                @if ($coach->status_verifikasi === 'pending')
                                    <form action="{{ route('admin.coaches.approve', $coach->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="text-xs font-bold px-3 py-1.5 rounded-xl bg-green-600 text-white hover:bg-green-700 transition">
                                            Approve
                                        </button>
                                    </form>
                                    <button type="button"
                                            onclick="openRejectModal({{ $coach->id }}, '{{ addslashes($coach->nama) }}')"
                                            class="text-xs font-bold px-3 py-1.5 rounded-xl bg-red-500 text-white hover:bg-red-600 transition">
                                        Reject
                                    </button>
                                @else
                                    <form action="{{ route('admin.coaches.toggle', $coach->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="text-xs font-semibold px-3 py-1.5 rounded-xl border border-brand-border text-gray-600 hover:border-brand hover:text-brand transition">
                                            {{ ($coach->akun->status_akun ?? 'aktif') === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="p-10 text-center text-gray-400 text-sm">
                            Belum ada data pendaftaran Coach pada filter ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Alasan Penolakan Coach -->
<div id="rejectModal" class="fixed inset-0 bg-black/40 backdrop-blur-xs hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-5 sm:p-6 shadow-xl border border-brand-border">
        <h3 class="text-base font-extrabold text-gray-800">Tolak Pendaftaran Coach</h3>
        <p class="text-xs text-gray-500 mt-1">Berikan alasan penolakan untuk <span id="rejectCoachName" class="font-bold text-gray-800"></span>.</p>

        <form id="rejectForm" method="POST" class="mt-4 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1.5">Alasan Penolakan</label>
                <textarea name="alasan_penolakan" rows="3" required
                          placeholder="Contoh: Nomor HP tidak dapat dihubungi atau data identitas belum sesuai..."
                          class="w-full rounded-2xl border border-brand-border p-3 text-xs focus:outline-none focus:border-red-400"></textarea>
            </div>
            <div class="flex items-center justify-end gap-2">
                <button type="button" onclick="closeRejectModal()"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-gray-600 hover:bg-gray-100 transition">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold transition">
                    Kirim Penolakan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openRejectModal(id, nama) {
        document.getElementById('rejectCoachName').textContent = nama;
        document.getElementById('rejectForm').action = `/admin/coaches/${id}/reject`;
        const modal = document.getElementById('rejectModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeRejectModal() {
        const modal = document.getElementById('rejectModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>
@endsection