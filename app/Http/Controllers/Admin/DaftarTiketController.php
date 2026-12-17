<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DaftarTiket;
use App\Models\Wahana;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DaftarTiketController extends Controller
{
    public function index()
    {
        $daftarTiket = DaftarTiket::with(['wahana', 'daftarWahana'])
            ->orderBy('id_tiket', 'desc')
            ->get();

        return view('admin.daftar-tiket.index', compact('daftarTiket'));
    }

    public function create()
    {
        $wahana = Wahana::orderBy('nama_wahana')->get();

        return view('admin.daftar-tiket.create', compact('wahana'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateTiket($request);

        $wahanaIds = $validated['wahana_ids'] ?? [];
        unset($validated['wahana_ids']);

        $validated['id_wahana'] = $wahanaIds[0] ?? null;

        DB::transaction(function () use ($validated, $wahanaIds) {
            $tiket = DaftarTiket::create($validated);
            $tiket->daftarWahana()->sync($wahanaIds);
        });

        return redirect()
            ->route('admin.daftar-tiket.index')
            ->with('success', 'Data tiket berhasil ditambahkan.');
    }

    public function edit(DaftarTiket $daftarTiket)
    {
        $daftarTiket->load(['wahana', 'daftarWahana']);
        $wahana = Wahana::orderBy('nama_wahana')->get();

        return view(
            'admin.daftar-tiket.edit',
            compact('daftarTiket', 'wahana')
        );
    }

    public function update(Request $request, DaftarTiket $daftarTiket)
    {
        $validated = $this->validateTiket($request);

        $wahanaIds = $validated['wahana_ids'] ?? [];
        unset($validated['wahana_ids']);

        $validated['id_wahana'] = $wahanaIds[0] ?? null;

        DB::transaction(function () use ($daftarTiket, $validated, $wahanaIds) {
            $daftarTiket->update($validated);
            $daftarTiket->daftarWahana()->sync($wahanaIds);
        });

        return redirect()
            ->route('admin.daftar-tiket.index')
            ->with('success', 'Data tiket berhasil diperbarui.');
    }

    private function validateTiket(Request $request): array
    {
        return $request->validate([
            'wahana_ids' => [
                'nullable', 'array', 'list',
                'prohibited_if:kategori_tiket,'.DaftarTiket::KATEGORI_MASUK,
                'required_if:kategori_tiket,'.DaftarTiket::KATEGORI_WAHANA.','.DaftarTiket::KATEGORI_TERUSAN,
            ],
            'wahana_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('wahana', 'id_wahana'),
            ],
            'nama_tiket' => 'required|string|max:100',
            'kategori_tiket' => [
                'required',
                Rule::in(DaftarTiket::KATEGORI),
            ],
            'kuota' => 'required|integer|min:0',
            'kategori_wisatawan' => [
                'required',
                Rule::in(['Domestik (WNI)', 'Mancanegara (WNA)']),
            ],
            'harga_dewasa' => 'required|numeric|min:0',
            'harga_anak' => 'required|numeric|min:0',
            'status_aktif' => 'required|integer|in:0,1',
            'ketentuan' => 'nullable|string',
        ], [
            'wahana_ids.prohibited_if' => 'Tiket Masuk hanya untuk akses kawasan. Batalkan pilihan wahana atau pilih Tiket Terusan.',
            'wahana_ids.required_if' => 'Pilih minimal satu wahana untuk Tiket Wahana atau Tiket Terusan.',
        ]);
    }

    public function toggleStatus(Request $request, DaftarTiket $daftarTiket)
    {
        $validated = $request->validate([
            'status_aktif' => ['required', 'integer', 'in:0,1'],
        ]);

        DB::transaction(function () use ($daftarTiket, $validated) {
            $lockedTiket = DaftarTiket::query()
                ->whereKey($daftarTiket->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedTiket->update([
                'status_aktif' => (int) $validated['status_aktif'],
            ]);
        });

        $status = (int) $validated['status_aktif'] === 1
            ? 'diaktifkan'
            : 'dinonaktifkan';

        return redirect()
            ->route('admin.daftar-tiket.index')
            ->with('success', "Tiket berhasil {$status}.");
    }

}
