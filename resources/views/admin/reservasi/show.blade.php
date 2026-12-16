@extends('layouts.admin')

@section('title', 'Detail Reservasi - Kebun Raya Mangrove')

@section('content')
@php
    $reservationBadge = match ($reservation->administrative_status) {
        'confirmed', 'approved' => 'bg-green-100 text-green-800',
        'completed' => 'bg-blue-100 text-blue-800',
        'rejected', 'cancelled', 'expired' => 'bg-red-100 text-red-800',
        default => 'bg-amber-100 text-amber-800',
    };

    $paymentBadge = match ($reservation->payment?->status) {
        'paid' => 'bg-green-100 text-green-800',
        'failed', 'expired' => 'bg-red-100 text-red-800',
        default => 'bg-amber-100 text-amber-800',
    };
@endphp

<div class="mx-auto max-w-[1200px]">

    @if (session('success'))
        <div class="mb-5 rounded-lg border border-green-200 bg-green-50 p-4 text-sm font-medium text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->has('administrative_status'))
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            {{ $errors->first('administrative_status') }}
        </div>
    @endif

    {{-- HEADER --}}
    <div class="mb-6 border-b border-[#C9D6CD] pb-4">
        <p class="mb-2 text-[10px] font-bold uppercase tracking-[0.15em] text-[#668977]">
            Administrasi Kebun Raya Mangrove
        </p>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold text-[#173D30]">
                    Detail Reservasi
                </h1>
                <p class="mt-1 text-sm text-gray-500">
                    Invoice: {{ $reservation->invoice_number }}
                </p>
            </div>

            <span class="rounded-full px-4 py-2 text-sm font-semibold {{ $reservationBadge }}">
                {{ $reservationStatus }}
            </span>
        </div>
    </div>

    {{-- INFORMASI PEMESAN --}}
    <div class="mb-6 rounded-xl border border-[#DCE5DE] bg-white p-6 shadow-sm">
        <h2 class="mb-5 border-b border-[#E5EBE6] pb-3 text-lg font-semibold text-[#173D30]">
            Informasi Pemesan
        </h2>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

            <div>
                <p class="text-xs text-gray-500">Nama Pemesan</p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ $reservation->customer_name }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-500">Nomor Identitas</p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ $maskedIdentityNumber }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-500">Nomor Telepon</p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ $reservation->phone }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-500">Email</p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ $reservation->email }}
                </p>
            </div>

        </div>
    </div>

    {{-- DETAIL RESERVASI --}}
    <div class="mb-6 rounded-xl border border-[#DCE5DE] bg-white p-6 shadow-sm">
        <h2 class="mb-5 border-b border-[#E5EBE6] pb-3 text-lg font-semibold text-[#173D30]">
            Detail Reservasi
        </h2>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

            <div>
                <p class="text-xs text-gray-500">Fasilitas</p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ $reservation->facility_name }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-500">Nama Sesi</p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ $reservation->session_name }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-500">Tanggal Penggunaan</p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ $reservation->visit_date->locale('id')->translatedFormat('d F Y') }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-500">Jam Penggunaan</p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ substr((string) $reservation->start_time, 0, 5) }}
                    -
                    {{ substr((string) $reservation->end_time, 0, 5) }} WIB
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-500">Durasi</p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ $reservation->duration_minutes }} Menit
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-500">Jumlah Peserta</p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ number_format($reservation->participant_count, 0, ',', '.') }} Orang
                </p>
            </div>

            <div class="sm:col-span-2">
                <p class="text-xs text-gray-500">Keperluan</p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ $reservation->purpose }}
                </p>
            </div>

            @if ($reservation->additional_information)
                <div class="sm:col-span-2">
                    <p class="text-xs text-gray-500">Informasi Tambahan</p>
                    <p class="mt-1 text-sm text-gray-800">
                        {{ $reservation->additional_information }}
                    </p>
                </div>
            @endif

        </div>

        {{-- INFORMASI PEMBAYARAN --}}
        <div class="mt-6 grid grid-cols-1 gap-4 border-t border-[#E5EBE6] pt-5 sm:grid-cols-3">

            <div>
                <p class="text-xs text-gray-500">Total Pembayaran</p>
                <p class="mt-1 text-xl font-bold text-[#173D30]">
                    Rp {{ number_format((float) $reservation->total_amount, 0, ',', '.') }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-500">Status Pembayaran</p>
                <span class="mt-2 inline-block rounded-full px-3 py-1 text-xs font-semibold {{ $paymentBadge }}">
                    {{ $paymentStatus }}
                </span>
            </div>

            <div>
                <p class="text-xs text-gray-500">Status Reservasi</p>
                <span class="mt-2 inline-block rounded-full px-3 py-1 text-xs font-semibold {{ $reservationBadge }}">
                    {{ $reservationStatus }}
                </span>
            </div>

            <div>
                <p class="text-xs text-gray-500">Metode Pembayaran</p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ strtoupper($reservation->payment?->method ?? '-') }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-500">Nomor Invoice</p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ $reservation->invoice_number }}
                </p>
            </div>

        </div>
    </div>

    {{-- PENGAJUAN RESCHEDULE --}}
    @if ($reservation->pendingRescheduleRequest)
        @php
            $reschedule = $reservation->pendingRescheduleRequest;
        @endphp

        <div class="mb-6 rounded-xl border border-amber-200 bg-white p-6 shadow-sm">
            <h2 class="mb-4 border-b border-[#E5EBE6] pb-3 text-lg font-semibold text-[#173D30]">
                Pengajuan Reschedule
            </h2>

            <div class="mb-4">
                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                    Menunggu Persetujuan
                </span>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                <div>
                    <p class="text-xs text-gray-500">Jadwal Awal</p>
                    <p class="mt-1 font-semibold text-gray-800">
                        {{ $reschedule->original_visit_date->locale('id')->translatedFormat('d F Y') }}
                    </p>
                    <p class="text-sm text-gray-500">
                        {{ $reschedule->originalSession?->nama_sesi ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-gray-500">Jadwal yang Diminta</p>
                    <p class="mt-1 font-semibold text-gray-800">
                        {{ $reschedule->requested_visit_date->locale('id')->translatedFormat('d F Y') }}
                    </p>
                    <p class="text-sm text-gray-500">
                        {{ $reschedule->requestedSession?->nama_sesi ?? '-' }}
                    </p>
                </div>

                <div class="sm:col-span-2">
                    <p class="text-xs text-gray-500">Alasan Pengajuan</p>
                    <p class="mt-1 text-sm text-gray-800">
                        {{ $reschedule->reason }}
                    </p>
                </div>

            </div>
        </div>
    @endif

    {{-- ACTION BUTTONS --}}
    <div class="flex flex-wrap items-center justify-between gap-3">

        <a href="{{ route('admin.reservasi.index') }}"
        class="rounded-lg border border-[#C9D6CD] px-5 py-2.5 text-sm font-semibold text-[#315B46] transition hover:bg-[#F0F5F1]">
            Kembali
        </a>

        <div class="flex flex-wrap items-center gap-3">

            @if (in_array($reservation->administrative_status, ['confirmed', 'approved'], true)
                && $reservation->payment?->status === 'paid')

                <form
                    method="POST"
                    action="{{ route('admin.reservasi.update-status', $reservation->id) }}"
                    class="flex flex-wrap items-center gap-2"
                >
                    @csrf
                    @method('PATCH')

                    <label for="administrative_status"
                        class="text-sm font-medium text-[#315B46]">
                        Update Status:
                    </label>

                    <select
                        name="administrative_status"
                        id="administrative_status"
                        required
                        class="rounded-lg border border-[#C9D6CD] bg-white px-3 py-2.5 text-sm text-[#315B46]"
                    >
                        <option value="completed">Selesai</option>
                    </select>

                    <button
                        type="submit"
                        onclick="return confirm('Apakah Anda yakin ingin menyelesaikan reservasi ini?')"
                        class="rounded-lg bg-[#315B46] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#244735]"
                    >
                        Simpan Status
                    </button>
                </form>

            @elseif ($reservation->administrative_status === 'completed')

                <span class="rounded-lg bg-blue-100 px-4 py-2.5 text-sm font-semibold text-blue-800">
                    Reservasi Telah Selesai
                </span>

            @endif

            @if ($reservation->payment?->status === 'paid')
                <a
                    href="{{ route('admin.reservasi.download-invoice', $reservation->id) }}"
                    class="rounded-lg bg-[#315B46] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#244735]"
                >
                    Cetak Invoice
                </a>
            @endif
            <button
                type="button"
                onclick="window.print()"
                class="rounded-lg border border-[#315B46] px-5 py-2.5 text-sm font-semibold text-[#315B46] transition hover:bg-[#F0F5F1]"
            >
                Cetak Detail
            </button>

        </div>
    </div>

</div>
@endsection
