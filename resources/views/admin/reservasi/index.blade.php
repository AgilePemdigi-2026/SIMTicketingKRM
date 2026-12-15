@extends('layouts.admin')

@section('title', 'Manajemen Reservasi - Kebun Raya Mangrove')

@section('content')

@if (session('success'))
    <div class="mb-4 border border-green-200 bg-green-50 p-3 text-sm text-green-800">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any())
    <div class="mb-4 border border-red-200 bg-red-50 p-3 text-sm text-red-700">
        {{ $errors->first() }}
    </div>
@endif

<div class="mx-auto max-w-[1500px]">

    {{-- HEADER --}}
    <div class="mb-[18px] flex flex-wrap items-center justify-between gap-4 border-b border-[#C9D6CD] pb-1">
        <div>
            <p class="mb-2 text-[10px] font-bold uppercase tracking-[0.15em] text-[#668977]">
                Administrasi Kebun Raya Mangrove
            </p>
            <h1 class="text-2xl font-medium text-[#173D30]">
                Manajemen Reservasi
            </h1>
            <p class="mt-3 text-xs text-[#74877B]">
                Reservasi tidak dapat dibatalkan; wisatawan dapat mengajukan perubahan jadwal
            </p>
        </div>

        <button
            type="button"
            id="toggleReschedule"
            class="border border-[#527A65] px-4 py-3 text-xs font-semibold text-[#174E38] transition hover:bg-[#E9F0EB]"
        >
            Permintaan Reschedule ({{ count($permintaan) }})
        </button>
    </div>

    {{-- PANEL PERMINTAAN RESCHEDULE --}}
    <section id="panelReschedule" class="mb-4 hidden border border-[#D5B45F] border-l-[4px] bg-white p-4">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E9E4] pb-3">
            <h2 class="text-xs font-bold uppercase tracking-wide text-[#294B3C]">
                Permintaan Reschedule dari Wisatawan
            </h2>

            <div class="flex items-center gap-4">
                <span class="text-base text-[#405A4D]">
                    {{ count($permintaan) }} permintaan
                </span>
                <button
                    type="button"
                    id="closeReschedule"
                    class="border border-[#527A65] px-4 py-2 text-xs font-semibold text-[#174E38] hover:bg-[#E9F0EB]"
                >
                    Tutup Permintaan
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1050px] border-collapse text-left text-[11px]">
                <thead class="bg-[#E9F0EB] text-[#4A695A]">
                    <tr class="uppercase tracking-wide">
                        <th class="px-3 py-3">No. Invoice</th>
                        <th class="px-3 py-3">Pemesan</th>
                        <th class="px-3 py-3">Fasilitas</th>
                        <th class="px-3 py-3">Tanggal Lama</th>
                        <th class="px-3 py-3">Tanggal Baru</th>
                        <th class="px-3 py-3">Alasan</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E3EAE5] text-[#405A4D]">
                    @forelse ($permintaan as $item)
                        <tr class="hover:bg-[#F8FAF8]">
                            <td class="whitespace-nowrap px-3 py-3">{{ $item['invoice'] }}</td>
                            <td class="px-3 py-3">{{ $item['pemesan'] }}</td>
                            <td class="px-3 py-3">{{ $item['fasilitas'] }}</td>
                            <td class="whitespace-nowrap px-3 py-3">{{ $item['lama'] }}</td>
                            <td class="whitespace-nowrap px-3 py-3">{{ $item['baru'] }}</td>
                            <td class="px-3 py-3">{{ $item['alasan'] }}</td>
                            <td class="px-3 py-3">
                                @if ($item['status'] === 'Menunggu Persetujuan')
                                    <span class="inline-block whitespace-nowrap border border-[#F0D99B] bg-[#FFF4D7] px-2 py-1 text-[10px] font-semibold text-[#946B13]">
                                        {{ $item['status'] }}
                                    </span>
                                @else
                                    <span class="inline-block border border-[#CDE2D2] bg-[#E0F1E5] px-2 py-1 text-[10px] font-semibold text-[#217548]">
                                        {{ $item['status'] }}
                                    </span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-3 py-3">
                                @if ($item['status'] === 'Menunggu Persetujuan')
                                    <div class="flex gap-1">

                                        {{-- Tombol Setujui --}}
                                        <form
                                            method="POST"
                                            action="{{ route('admin.reservasi.reschedule.approve', $item['id']) }}"
                                            onsubmit="return confirm('Yakin ingin menyetujui pengajuan Reschedule ini?')"
                                        >
                                            @csrf
                                            @method('PATCH')

                                            <button
                                                type="submit"
                                                class="border border-[#176B45] bg-[#064631] px-2 py-1 text-[10px] font-semibold text-white hover:bg-[#237052]"
                                            >
                                                Setujui
                                            </button>
                                        </form>

                                        {{-- Tombol Tolak --}}
                                        <form
                                            method="POST"
                                            action="{{ route('admin.reservasi.reschedule.reject', $item['id']) }}"
                                            onsubmit="return confirm('Yakin ingin menolak pengajuan Reschedule ini?')"
                                        >
                                            @csrf
                                            @method('PATCH')

                                            <button
                                                type="submit"
                                                class="border border-[#E7B8B2] px-2 py-1 text-[10px] font-semibold text-[#B54D43] hover:bg-red-50"
                                            >
                                                Tolak
                                            </button>
                                        </form>

                                    </div>
                                @else
                                    <span class="text-[#819187]">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-6 text-center text-xs text-[#74877B]">
                                Belum ada permintaan reschedule yang menunggu persetujuan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- FILTER RESERVASI --}}
    <section class="mb-3 border border-[#DCE5DE] bg-white px-4 py-4">
        <form method="GET" action="{{ route('admin.reservasi.index') }}">
            <div class="mb-4 flex items-center justify-between border-b border-[#E2E9E4] pb-3">
                <h2 class="text-xs font-bold uppercase tracking-wide text-[#294B3C]">
                    Filter Reservasi
                </h2>
                <div class="flex items-center gap-3">
                    <a href="{{ route('admin.reservasi.index') }}" class="text-[11px] text-[#35664C] hover:underline">
                        Reset Filter
                    </a>
                    <button type="submit" class="border border-[#176B45] bg-[#064631] px-3 py-1.5 text-[11px] font-semibold text-white transition hover:bg-[#237052]">
                        Terapkan
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-5">
                <label class="block text-[10px] font-semibold text-[#405A4D]">
                    Cari Invoice / Pemesan
                    <input
                        name="q"
                        type="text"
                        value="{{ request('q') }}"
                        placeholder="No. Invoice, nama, fasilitas..."
                        class="mt-2 block h-9 w-full border border-[#D5E0D8] bg-white px-3 text-xs font-normal text-[#405A4D] focus:border-[#527A65] focus:outline-none"
                    >
                </label>

                <label class="block text-[10px] font-semibold text-[#405A4D]">
                    Tanggal
                    <input
                        id="filterTanggal"
                        name="tanggal"
                        type="date"
                        value="{{ request('tanggal') }}"
                        class="mt-2 h-9 w-full align-top border border-[#D5E0D8] bg-white px-3 text-xs font-normal text-[#405A4D] focus:border-[#527A65] focus:outline-none"
                    >
                </label>

                <label class="block text-[10px] font-semibold text-[#405A4D]">
                    Jenis Fasilitas
                    <select id="filterFasilitas" name="fasilitas" class="mt-2 h-9 w-full border border-[#D5E0D8] bg-white px-3 text-xs font-normal text-[#405A4D] focus:border-[#527A65] focus:outline-none">
                        <option value="">Semua</option>
                        @foreach ($fasilitasOptions as $fasilitasName)
                            <option value="{{ $fasilitasName }}" @selected(request('fasilitas') === $fasilitasName)>
                                {{ $fasilitasName }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <label class="block text-[10px] font-semibold text-[#405A4D]">
                    Status Pembayaran
                    <select id="filterPembayaran" name="pembayaran" class="mt-2 h-9 w-full border border-[#D5E0D8] bg-white px-3 text-xs font-normal text-[#405A4D] focus:border-[#527A65] focus:outline-none">
                        <option value="">Semua</option>
                        <option value="paid" @selected(request('pembayaran') === 'paid')>Lunas</option>
                        <option value="unpaid" @selected(request('pembayaran') === 'unpaid')>Belum Lunas</option>
                    </select>
                </label>

                <label class="block text-[10px] font-semibold text-[#405A4D]">
                    Status Reservasi
                    <select id="filterStatus" name="status" class="mt-2 h-9 w-full border border-[#D5E0D8] bg-white px-3 text-xs font-normal text-[#405A4D] focus:border-[#527A65] focus:outline-none">
                        <option value="">Semua</option>
                        <option value="terjadwal" @selected(request('status') === 'terjadwal')>Terjadwal</option>
                        <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
                        <option value="menunggu" @selected(request('status') === 'menunggu')>Menunggu Pembayaran</option>
                        <option value="ditolak" @selected(request('status') === 'ditolak')>Ditolak</option>
                        <option value="kedaluwarsa" @selected(request('status') === 'kedaluwarsa')>Kedaluwarsa</option>
                    </select>
                </label>
            </div>
        </form>
    </section>

    {{-- TABEL RESERVASI --}}
    <div class="overflow-hidden border border-[#DCE5DE] bg-white">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] border-collapse text-left text-[11px]">
                <thead class="bg-[#E9F0EB] text-[#4A695A]">
                    <tr class="uppercase tracking-wide">
                        <th class="px-3 py-3">No. Invoice</th>
                        <th class="px-3 py-3">Fasilitas</th>
                        <th class="px-3 py-3">Nama Pemesan</th>
                        <th class="px-3 py-3">Tanggal Pakai</th>
                        <th class="px-3 py-3">Jam Pakai</th>
                        <th class="px-3 py-3">Total</th>
                        <th class="px-3 py-3">Status Pembayaran</th>
                        <th class="px-3 py-3">Status Reservasi</th>
                        <th class="px-3 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody id="reservasiTable" class="divide-y divide-[#E3EAE5] text-[#405A4D]">
                    @forelse ($reservasi as $item)
                        @php
                            $paymentClass = match ($item['pembayaran']) {
                                'Lunas' => 'border-[#CDE2D2] bg-[#E0F1E5] text-[#217548]',
                                'Kedaluwarsa', 'Gagal' => 'border-red-200 bg-red-50 text-red-700',
                                default => 'border-amber-200 bg-amber-50 text-amber-700',
                            };

                            $statusClass = match ($item['status']) {
                                'Kedaluwarsa', 'Ditolak', 'Dibatalkan'
                                    => 'border-red-200 bg-red-50 text-red-700',
                                'Selesai'
                                    => 'border-blue-200 bg-blue-50 text-blue-700',
                                'Terjadwal'
                                    => 'border-[#CDE2D2] bg-[#E0F1E5] text-[#217548]',
                                default
                                    => 'border-amber-200 bg-amber-50 text-amber-700',
                            };
                        @endphp
                        <tr class="reservation-row transition hover:bg-[#F8FAF8]">
                            <td class="whitespace-nowrap px-3 py-3">
                                <a href="{{ route('admin.reservasi.show', $item['id']) }}" class="font-bold text-[#176B45] underline decoration-[#A5C4AD] underline-offset-2">
                                    {{ $item['invoice'] }}
                                </a>
                            </td>
                            <td class="px-3 py-3">{{ $item['fasilitas'] }}</td>
                            <td class="px-3 py-3">{{ $item['pemesan'] }}</td>
                            <td class="whitespace-nowrap px-3 py-3">{{ $item['tanggal'] }}</td>
                            <td class="whitespace-nowrap px-3 py-3">{{ $item['jam'] }}</td>
                            <td class="whitespace-nowrap px-3 py-3 font-bold text-[#294B3C]">
                                Rp {{ number_format($item['total'], 0, ',', '.') }}
                            </td>
                            <td class="px-3 py-3">
                                <span class="inline-block whitespace-nowrap border px-2 py-1 text-[10px] font-semibold {{ $paymentClass }}">
                                    {{ $item['pembayaran'] }}
                                </span>
                            </td>
                            <td class="px-3 py-3">
                                <span class="inline-block whitespace-nowrap border px-2 py-1 text-[10px] font-semibold {{ $statusClass }}">
                                    {{ $item['status'] }}
                                </span>
                            </td>
                            <td class="px-3 py-3">
                                <a href="{{ route('admin.reservasi.show', $item['id']) }}" class="inline-flex border border-[#CBD9CF] px-3 py-1.5 text-[10px] text-[#355D47] transition hover:bg-[#EAF2EC]">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-8 text-center text-xs text-[#74877B]">
                                Tidak ada data reservasi yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- PAGINATION --}}
    <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
        <p class="text-[11px] text-[#819187]">
            @if ($reservasi->total() > 0)
                Menampilkan {{ $reservasi->firstItem() }} - {{ $reservasi->lastItem() }} dari {{ $reservasi->total() }} reservasi
            @else
                Menampilkan 0 dari 0 reservasi
            @endif
        </p>

        @if ($reservasi->hasPages())
            <div>
                {{ $reservasi->links() }}
            </div>
        @endif
    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const panel = document.getElementById('panelReschedule');
    const toggle = document.getElementById('toggleReschedule');
    const close = document.getElementById('closeReschedule');

    if (panel && toggle && close) {
        toggle.addEventListener('click', function () {
            panel.classList.toggle('hidden');
        });

        close.addEventListener('click', function () {
            panel.classList.add('hidden');
        });
    }
});
</script>
@endpush



