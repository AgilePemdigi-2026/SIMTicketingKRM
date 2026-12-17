<?php

namespace App\Http\Controllers\Wisatawan;

use App\Http\Controllers\Controller;
use App\Models\DaftarTiket;
use App\Models\Wahana;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;

class WahanaController extends Controller
{
    public function show(string $slug): View|RedirectResponse
    {
        // Kompatibilitas link destinasi dari mockup lama.
        if ($slug === 'kebun-raya-mangrove') {
            return redirect()->route('wisatawan.destinasi');
        }

        // Link wahana baru menggunakan ID dari PostgreSQL.
        abort_unless(ctype_digit($slug), 404);

        $item = Wahana::query()
            ->where('status_aktif', 1)
            ->findOrFail((int) $slug);

        // Tarif dasar wahana dan produk tiket adalah dua informasi berbeda.
        // Tampilkan semua tiket aktif yang benar-benar memberi akses ke wahana ini.
        $tickets = DaftarTiket::with(['wahana', 'daftarWahana'])
            ->where('status_aktif', 1)
            ->where(function ($query) use ($item) {
                $query->where('id_wahana', $item->id_wahana)
                    ->orWhereHas('daftarWahana', fn ($wahana) => $wahana->where('wahana.id_wahana', $item->id_wahana));
            })
            ->orderBy('harga_dewasa')
            ->get()
            ->filter(fn (DaftarTiket $ticket) => $ticket->canBeSold())
            ->values();

        $formatHarga = static fn ($harga) => 'Rp '.number_format(
            (float) $harga, (float) $harga === floor((float) $harga) ? 0 : 2, ',', '.'
        );

        $pilihanTiket = $tickets->map(fn (DaftarTiket $ticket) => [
            'nama' => $ticket->nama_tiket,
            'kategori' => $ticket->kategori_tiket,
            'jenis_wisatawan' => $ticket->kategori_wisatawan,
            'dewasa' => $formatHarga($ticket->harga_dewasa),
            'anak' => $formatHarga($ticket->harga_anak),
            'akses_masuk' => $ticket->accessSnapshot()['includes_entry'],
            'wahana' => $ticket->includedWahana()->pluck('nama_wahana')->implode(', '),
            'ketentuan' => $ticket->ketentuan,
            'tersedia' => (int) $ticket->kuota > 0,
        ])->all();

        $foto = $item->foto;

        $gambar = $foto && Storage::disk('public')->exists($foto)
            ? 'storage/' . $foto
            : 'images/wahana/boardwalk-mangrove.jpg';

        $jamOperasional = $item->jam_buka && $item->jam_tutup
            ? substr((string) $item->jam_buka, 0, 5)
                . ' - '
                . substr((string) $item->jam_tutup, 0, 5)
                . ' WIB'
            : 'Jam operasional belum tersedia.';

        $wahana = [
            'nama' => $item->nama_wahana,
            'deskripsi' => $item->deskripsi
                ?: 'Deskripsi wahana belum tersedia.',
            'gambar' => $gambar,

            // Nol adalah nilai default migration lama; jangan tampilkan sebagai
            // penawaran gratis jika admin belum menetapkan tarif dasar.
            'harga' => $item->harga > 0 ? $formatHarga($item->harga) : null,
            'pilihan_tiket' => $pilihanTiket,
            'tiket_tersedia' => $tickets->contains(fn (DaftarTiket $ticket) => (int) $ticket->kuota > 0),

            'jam_operasional' => $jamOperasional,

            // Galeri sementara menggunakan ilustrasi mockup
            // sampai foto-foto wahana tersedia.
            'galeri' => [
                [
                    'gambar' => 'images/wahana/danau-mangrove.jpg',
                    'alt' => 'Ilustrasi pemandangan danau mangrove',
                ],
                [
                    'gambar' => 'images/wahana/sungai-mangrove.jpg',
                    'alt' => 'Ilustrasi perairan mangrove',
                ],
                [
                    'gambar' => 'images/wahana/gunung-mangrove.jpg',
                    'alt' => 'Ilustrasi kawasan hijau mangrove',
                ],
                [
                    'gambar' => 'images/wahana/boardwalk-mangrove.jpg',
                    'alt' => 'Ilustrasi jalur mangrove',
                ],
            ],
        ];

        return view('wisatawan.detail-wahana', compact('wahana'));
    }
}
