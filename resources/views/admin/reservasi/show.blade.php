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

    $canUpdateStatus = in_array(
        $reservation->administrative_status,
        ['confirmed', 'approved'],
        true
    ) && $reservation->payment?->status === 'paid';

    $customerFields = [
        'Nama Pemesan' => $reservation->customer_name,
        'Nomor Identitas' => $maskedIdentityNumber,
        'No. Telepon' => $reservation->phone,
        'Email' => $reservation->email,
    ];

    $reservationFields = [
        'No. Invoice' => $reservation->invoice_number,
        'Fasilitas' => $reservation->facility_name,
        'Tanggal Pakai' => $reservation->visit_date
            ->locale('id')->translatedFormat('d M Y'),

        'Waktu' => substr((string) $reservation->start_time, 0, 5)
            . ' – '
            . substr((string) $reservation->end_time, 0, 5)
            . ' WIB',

        'Jumlah Peserta' => $reservation->participant_count . ' orang',
        'Keperluan' => $reservation->purpose,

        'Total Biaya' => 'Rp ' . number_format(
            (float) $reservation->total_amount, 0, ',', '.'
        ),

        'Status Pembayaran' => $paymentStatus,
        'Status Reservasi' => $reservationStatus,
        'Nama Sesi' => $reservation->session_name,
        'Durasi' => $reservation->duration_minutes . ' menit',
        'Metode Pembayaran' => strtoupper(
            $reservation->payment?->method ?? '-'
        ),
    ];
@endphp

<div class="mx-auto max-w-[1500px]">

    {{-- HEADER HALAMAN --}}
    <div class="mb-4 flex flex-wrap items-center justify-between
                gap-4 border-b border-[#D4DED7] pb-4">

        <div class="min-w-0">
            <p class="mb-2 text-[10px] font-bold uppercase
                      tracking-[0.15em] text-[#668977]">
                Administrasi Kebun Raya Mangrove
            </p>

            <h1 class="break-words text-2xl font-medium text-[#173D30]">
                Detail Reservasi — {{ $reservation->invoice_number }}
            </h1>

            <p class="mt-2 text-xs text-[#74877B]">
                Data pemesan dan penggunaan fasilitas.
            </p>
        </div>

        {{-- ACTION BUTTONS --}}
        <div class="flex flex-wrap items-center gap-2 print:hidden">

            <a href="{{ route('admin.reservasi.index') }}"
               class="border border-[#315B46] bg-white px-4 py-2.5
                      text-xs font-semibold text-[#315B46]
                      hover:bg-[#EAF2EC]">
                ← Kembali
            </a>

            @if ($canUpdateStatus)

                <details class="relative">
                    <summary class="cursor-pointer list-none
                                    bg-[#064631] px-4 py-2.5
                                    text-xs font-semibold text-white
                                    hover:bg-[#237052]">
                        Update Status
                    </summary>

                    <form method="POST"
                          action="{{ route(
                              'admin.reservasi.update-status',
                              $reservation->id
                          ) }}"
                          class="absolute right-0 z-20 mt-2 w-56
                                 border border-[#DCE5DE] bg-white p-4 shadow-lg"
                          onsubmit="return confirm(
                              'Apakah Anda yakin ingin menyelesaikan reservasi ini?'
                          )">

                        @csrf
                        @method('PATCH')

                        <label for="administrative_status"
                               class="mb-2 block text-xs
                                      font-semibold text-[#415C4D]">
                            Status Reservasi
                        </label>

                        <select name="administrative_status"
                                id="administrative_status"
                                required
                                class="mb-3 w-full border border-[#D4DED7]
                                       bg-white px-3 py-2 text-sm">
                            <option value="completed">
                                Selesai
                            </option>
                        </select>

                        <button type="submit"
                                class="w-full bg-[#064631] px-4 py-2
                                       text-xs font-semibold text-white">
                            Simpan Status
                        </button>

                    </form>
                </details>

            @endif

            @if ($reservation->payment?->status === 'paid')
                <a href="{{ route(
                        'admin.reservasi.download-invoice',
                        $reservation->id
                    ) }}"
                   class="border border-[#315B46] bg-white px-4 py-2.5
                          text-xs font-semibold text-[#315B46]
                          hover:bg-[#EAF2EC]">
                    Cetak Invoice
                </a>
            @endif

        </div>
    </div>

    {{-- PESAN SUKSES --}}
    @if (session('success'))
        <div class="mb-4 border border-green-200 bg-green-50
                    p-4 text-sm text-green-800">
            {{ session('success') }}
        </div>
    @endif

    {{-- PESAN ERROR --}}
    @if ($errors->any())
        <div class="mb-4 border border-red-200 bg-red-50
                    p-4 text-sm text-red-700">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    {{-- GRID DETAIL --}}
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">

        {{-- PANEL INFORMASI PEMESAN --}}
        <section class="min-w-0 border border-[#DCE5DE]
                        bg-white p-5 xl:min-h-[390px]">

            <div class="mb-5 border-b border-[#E2E9E4] pb-3">
                <h2 class="border-l-[3px] border-[#91B0A0]
                           pl-2 text-xs font-semibold uppercase
                           tracking-wide text-[#415C4D]">
                    Informasi Pemesan
                </h2>
            </div>

            <dl class="grid grid-cols-1 gap-x-5 gap-y-5
                       sm:grid-cols-2">

                @foreach ($customerFields as $label => $value)
                    <div class="min-w-0">
                        <dt class="text-xs text-[#819187]">
                            {{ $label }}
                        </dt>

                        <dd class="mt-1 break-words text-sm
                                   font-medium text-[#173D30]">
                            {{ $value ?? '-' }}
                        </dd>
                    </div>
                @endforeach

            </dl>
        </section>

        {{-- PANEL DETAIL RESERVASI --}}
        <section class="min-w-0 border border-[#DCE5DE]
                        bg-white p-5 xl:min-h-[390px]">

            <div class="mb-5 border-b border-[#E2E9E4] pb-3">
                <h2 class="border-l-[3px] border-[#91B0A0]
                           pl-2 text-xs font-semibold uppercase
                           tracking-wide text-[#415C4D]">
                    Detail Reservasi
                </h2>
            </div>

            <dl class="grid grid-cols-1 gap-x-5 gap-y-5
                       sm:grid-cols-2">

                @foreach ($reservationFields as $label => $value)
                    <div class="min-w-0">

                        <dt class="text-xs text-[#819187]">
                            {{ $label }}
                        </dt>

                        <dd class="mt-1 break-words text-sm
                                   font-medium text-[#173D30]">

                            @if ($label === 'Status Pembayaran')

                                <span class="inline-block px-2 py-1
                                             text-xs {{ $paymentBadge }}">
                                    {{ $value }}
                                </span>

                            @elseif ($label === 'Status Reservasi')

                                <span class="inline-block px-2 py-1
                                             text-xs {{ $reservationBadge }}">
                                    {{ $value }}
                                </span>

                                @if ($reservation->administrative_status === 'completed')
                                    <p class="mt-1 text-xs text-[#819187]">
                                        Reservasi Telah Selesai
                                    </p>
                                @endif

                            @else

                                {{ $value ?? '-' }}

                            @endif

                        </dd>
                    </div>
                @endforeach

                @if ($reservation->additional_information)
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-[#819187]">
                            Informasi Tambahan
                        </dt>

                        <dd class="mt-1 whitespace-pre-line
                                   break-words text-sm text-[#173D30]">
                            {{ $reservation->additional_information }}
                        </dd>
                    </div>
                @endif

            </dl>
        </section>

    </div>

    {{-- PENGAJUAN RESCHEDULE --}}
    @if ($reservation->pendingRescheduleRequest)

        @php
            $reschedule = $reservation->pendingRescheduleRequest;
        @endphp

        <section class="mt-4 border border-[#DCE5DE] bg-white p-5">

            <div class="mb-5 border-b border-[#E2E9E4] pb-3">
                <h2 class="border-l-[3px] border-[#91B0A0]
                           pl-2 text-xs font-semibold uppercase
                           tracking-wide text-[#415C4D]">
                    Pengajuan Reschedule
                </h2>
            </div>

            <span class="mb-4 inline-block bg-amber-100 px-3 py-1
                         text-xs font-medium text-amber-800">
                Menunggu Persetujuan
            </span>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                <div>
                    <p class="text-xs text-[#819187]">
                        Jadwal Awal
                    </p>
                    <p class="mt-1 text-sm font-medium text-[#173D30]">
                        {{ $reschedule->original_visit_date
                            ->locale('id')->translatedFormat('d F Y') }}
                    </p>
                    <p class="text-xs text-[#74877B]">
                        {{ $reschedule->originalSession?->nama_sesi ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-[#819187]">
                        Jadwal yang Diminta
                    </p>
                    <p class="mt-1 text-sm font-medium text-[#173D30]">
                        {{ $reschedule->requested_visit_date
                            ->locale('id')->translatedFormat('d F Y') }}
                    </p>
                    <p class="text-xs text-[#74877B]">
                        {{ $reschedule->requestedSession?->nama_sesi ?? '-' }}
                    </p>
                </div>

                <div class="sm:col-span-2">
                    <p class="text-xs text-[#819187]">
                        Alasan Pengajuan
                    </p>
                    <p class="mt-1 break-words text-sm text-[#173D30]">
                        {{ $reschedule->reason }}
                    </p>
                </div>

            </div>
        </section>

    @endif

    {{-- CETAK DETAIL --}}
    <div class="mt-4 flex justify-end print:hidden">
        <button type="button"
                onclick="window.print()"
                class="border border-[#315B46] bg-white px-4 py-2.5
                       text-xs font-semibold text-[#315B46]
                       hover:bg-[#EAF2EC]">
            Cetak Detail
        </button>
    </div>

</div>

@endsection