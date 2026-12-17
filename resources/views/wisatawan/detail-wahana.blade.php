@extends('layouts.app')

@section('title', $wahana['nama'] . ' - Detail Wahana')

@section('content')
<div class="mx-auto w-full max-w-[1180px] px-4 pb-20 pt-10 sm:px-6 sm:pb-24 sm:pt-14 lg:px-8 lg:pt-16">
    {{-- Breadcrumb menggunakan komponen bersama --}}
    <x-breadcrumb :items="[
        [
            'label' => 'Destinasi',
            'url' => route('wisatawan.destinasi')
        ],
        [
            'label' => $wahana['nama']
        ]
    ]" />

    {{-- Mengikuti mockup: foto di kiri dan panel harga di kanan. --}}
    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_290px] lg:gap-7">
        <div class="min-w-0">
            <img src="{{ asset($wahana['gambar']) }}"
                 alt="Ilustrasi pemandangan kawasan mangrove untuk wahana {{ $wahana['nama'] }}"
                 class="h-[245px] w-full bg-[#E4ECE6] object-cover object-center sm:h-[345px] lg:h-[390px]"
                 fetchpriority="high">

            <article class="mt-8" aria-labelledby="wahana-title">
                <h1 id="wahana-title" class="krm-page-title uppercase">
                    {{ $wahana['nama'] }}
                </h1>

                <p class="mt-7 text-[13px] leading-7 text-[#586C60] sm:text-[15px] sm:leading-8">
                    {{ $wahana['deskripsi'] }}
                </p>

                <div class="mt-5 space-y-3">
                    <section class="border border-[#D6E1DA] bg-white px-5 py-5 sm:px-6" aria-labelledby="wahana-harga-title">
                        <h2 id="wahana-harga-title" class="text-xs font-bold uppercase tracking-[0.08em] text-[#17392E] sm:text-[13px]">
                            Pilihan Tiket Terkait
                        </h2>
                        @forelse ($wahana['pilihan_tiket'] as $tiket)
                            <div class="border-b border-[#E5EBE7] py-4 last:border-b-0">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <strong class="text-sm text-[#17392E]">{{ $tiket['nama'] }}</strong>
                                    <span class="bg-[#E9F0EB] px-2 py-1 text-xs font-semibold text-[#355746]">
                                        {{ $tiket['kategori'] }}
                                    </span>
                                </div>
                                <p class="mt-1 text-xs text-[#64786D]">
                                    {{ $tiket['jenis_wisatawan'] }}
                                    @if ($tiket['akses_masuk'] === true) · Termasuk akses masuk kawasan
                                    @elseif ($tiket['akses_masuk'] === false) · Tidak termasuk tiket masuk
                                    @endif
                                </p>
                                @if ($tiket['wahana'])
                                    <p class="mt-1 text-xs text-[#64786D]">Wahana: {{ $tiket['wahana'] }}</p>
                                @endif
                                <div class="mt-2 flex flex-wrap gap-4 text-sm font-semibold text-[#17523B]">
                                    <span>Dewasa {{ $tiket['dewasa'] }}</span>
                                    <span>Anak {{ $tiket['anak'] }}</span>
                                </div>
                                @if ($tiket['ketentuan'])
                                    <p class="mt-2 text-xs leading-5 text-[#64786D]">Ketentuan: {{ $tiket['ketentuan'] }}</p>
                                @endif
                                @unless ($tiket['tersedia'])
                                    <p class="mt-1 text-xs text-[#A15A42]">Kuota tiket habis</p>
                                @endunless
                            </div>
                        @empty
                            <p class="mt-2 text-sm text-[#64786D]">Belum ada tiket aktif untuk wahana ini.</p>
                        @endforelse
                    </section>

                    <section class="border border-[#D6E1DA] bg-white px-5 py-5 sm:px-6" aria-labelledby="wahana-jam-title">
                        <h2 id="wahana-jam-title" class="text-xs font-bold uppercase tracking-[0.08em] text-[#17392E] sm:text-[13px]">
                            Jam Operasional
                        </h2>
                        <p class="mt-2 text-[13px] leading-6 text-[#64786D] sm:text-[14px]">
                            {{ $wahana['jam_operasional'] }}
                        </p>
                    </section>
                </div>
            </article>

            <section class="mt-8" aria-labelledby="galeri-wahana-title">
                <h2 id="galeri-wahana-title" class="mb-3 text-sm font-extrabold uppercase tracking-[0.09em] text-[#193B31]">
                    Galeri
                </h2>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4 sm:gap-2.5">
                    @foreach ($wahana['galeri'] as $foto)
                        <div class="overflow-hidden bg-[#E4ECE6]">
                            <img src="{{ asset($foto['gambar']) }}"
                                 alt="{{ $foto['alt'] }}"
                                 class="h-28 w-full object-cover transition-transform duration-300 hover:scale-[1.04] sm:h-32 lg:h-[142px]"
                                 loading="lazy">
                        </div>
                    @endforeach
                </div>
                <p class="mt-3 text-[11px] leading-5 text-[#718079]">
                    Foto merupakan ilustrasi dari mockup. Akan diganti dengan dokumentasi asli wahana ketika tersedia.
                </p>
            </section>
        </div>

        {{-- Tarif dasar hanya informasi; pembelian tetap menggunakan produk tiket. --}}
        <aside class="border-t-[5px] border-[#A1C977] bg-white p-5 sm:p-6 lg:sticky lg:top-6"
               aria-labelledby="detail-harga-title">
            <h2 id="detail-harga-title" class="mb-5 text-[12px] font-bold uppercase tracking-[0.12em] text-[#17392E]">
                Tarif Dasar Wahana
            </h2>

            @if ($wahana['harga'])
                <p class="text-[27px] font-bold leading-tight text-[#064631] sm:text-[31px]">
                    {{ $wahana['harga'] }}
                </p>
                <p class="mt-1 text-[13px] text-[#718079]">
                    Tarif acuan; harga jual mengikuti pilihan produk tiket.
                </p>
            @else
                <p class="text-[17px] font-semibold leading-6 text-[#064631]">Tarif dasar belum diatur</p>
                <p class="mt-2 text-[13px] leading-5 text-[#718079]">Menunggu data harga dari Admin.</p>
            @endif

        @if ($wahana['tiket_tersedia'] && auth()->user()?->role === 'wisatawan')
            <a
                href="{{ route('ticket-purchase.index') }}"
                class="mt-5 flex min-h-11 w-full items-center
                    justify-center bg-[#064631] px-3 py-3
                    text-center text-[13px] font-bold text-white
                    transition hover:bg-[#075C43]"
            >
                Beli Tiket
            </a>

            <p class="mt-2 text-[11px] leading-5 text-[#718079]">
                Pilih tiket yang sesuai dengan wahana ini
                untuk melanjutkan proses pembelian.
            </p>
        @else
            <button
                type="button"
                disabled
                aria-disabled="true"
                class="mt-5 flex min-h-11 w-full cursor-not-allowed
                    items-center justify-center bg-[#064631]
                    px-3 py-3 text-[13px] font-bold text-white
                    opacity-65"
            >
                {{ $wahana['tiket_tersedia'] ? 'Pembelian melalui akun wisatawan' : 'Tiket Belum Tersedia' }}
            </button>
        @endif

            <a href="{{ route('wisatawan.beranda') }}"
               class="mt-4 flex min-h-11 w-full items-center justify-center border border-[#064631] px-3 py-3 text-center text-[13px] font-bold text-[#064631] transition hover:bg-[#EEF4EE] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2F795B]">
                ← Kembali
            </a>
        </aside>
    </div>
</div>
@endsection
