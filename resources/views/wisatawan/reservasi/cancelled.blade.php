 @extends('layouts.app')

@section('title', 'Reservasi Dibatalkan')

@section('content')
<div class="container py-5">
    <div class="text-center mx-auto" style="max-width: 600px;">
        <div class="mb-4">
            <h1 class="text-danger">Reservasi Dibatalkan</h1>
        </div>

        <p>
            Pembayaran QRIS telah melewati batas waktu.
            Reservasi kamu telah dibatalkan oleh sistem.
        </p>

        <p>
            Kode Reservasi: <strong>{{ $reservasi->code }}</strong>
        </p>

        <a href="{{ route('wisatawan.reservasi.index') }}"
           class="btn btn-success mt-3">
            Reservasi Ulang
        </a>
    </div>
</div>
@endsection