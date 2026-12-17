<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

class DaftarTiket extends Model
{
    public const KATEGORI_MASUK = 'Tiket Masuk';
    public const KATEGORI_WAHANA = 'Tiket Wahana';
    public const KATEGORI_TERUSAN = 'Tiket Terusan';

    public const KATEGORI = [
        self::KATEGORI_MASUK,
        self::KATEGORI_WAHANA,
        self::KATEGORI_TERUSAN,
    ];

    protected $table = 'daftar_tiket';

    protected $primaryKey = 'id_tiket';

    public $timestamps = false;

    protected $fillable = [
        'id_wahana',
        'nama_tiket',
        'kategori_tiket',
        'kuota',
        'kategori_wisatawan',
        'harga_dewasa',
        'harga_anak',
        'status_aktif',
        'ketentuan',
    ];

    public function wahana(): BelongsTo
    {
        return $this->belongsTo(Wahana::class, 'id_wahana', 'id_wahana');
    }

    public function daftarWahana(): BelongsToMany
    {
        return $this->belongsToMany(
            Wahana::class,
            'tiket_wahana',
            'id_tiket',
            'id_wahana',
            'id_tiket',
            'id_wahana'
        );
    }

    public function purchaseGroup(): string
    {
        return match (mb_strtolower(trim($this->kategori_tiket))) {
            'tiket masuk', 'reguler' => 'masuk',
            'tiket wahana', 'wahana' => 'wahana',
            'tiket terusan', 'terusan' => 'terusan',
            default => 'lainnya',
        };
    }

    /** Merge relasi lama id_wahana dengan pivot tanpa menggandakan wahana. */
    public function includedWahana(): Collection
    {
        $this->loadMissing(['wahana', 'daftarWahana']);

        return $this->daftarWahana->concat(collect([$this->wahana])->filter())
            ->unique('id_wahana')->values();
    }

    public function canBeSold(): bool
    {
        if ((int) $this->status_aktif !== 1) {
            return false;
        }

        $wahana = $this->includedWahana();

        // Tiket wahana dan terusan harus memiliki hak akses wahana.
        if (in_array($this->purchaseGroup(), ['wahana', 'terusan'], true) && $wahana->isEmpty()) {
            return false;
        }

        // Jangan menjual paket baru jika salah satu wahana di dalamnya nonaktif.
        return $wahana->every(fn (Wahana $item) => (int) $item->status_aktif === 1);
    }

    /** Hak akses pada saat pembelian, bukan tarif atau status pemakaian. */
    public function accessSnapshot(): array
    {
        return [
            'includes_entry' => match ($this->purchaseGroup()) {
                'masuk', 'terusan' => true,
                'wahana' => false,
                default => null,
            },
            'wahana' => $this->includedWahana()->map(fn (Wahana $item) => [
                'id' => (int) $item->id_wahana,
                'name' => $item->nama_wahana,
            ])->all(),
        ];
    }
}
