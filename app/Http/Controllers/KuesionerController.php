<?php

namespace App\Http\Controllers;

use App\Models\Kuesioner;
use App\Services\IkmLaporan;
use App\Services\KuesionerService;
use App\Support\IkmKuesioner;
use App\Support\IkmMaster;
use Illuminate\Http\Request;

/**
 * Daftar & detail kuesioner IKM v2 untuk admin/surveyor (filter sama dengan Laporan IKM).
 */
class KuesionerController extends Controller
{
    public function index(Request $request, IkmLaporan $laporan, KuesionerService $service)
    {
        $filter = $laporan->filter($request);
        $ids = $laporan->query($filter)->select('k.id');

        $query = Kuesioner::query()->whereIn('id', $ids)->with(['jawaban', 'program'])
            ->orderByDesc('tanggal')->orderByDesc('id');
        // Dari menu Akun Pengguna: hanya kuesioner yang diinput akun tertentu
        $penginput = ctype_digit((string) $request->query('penginput')) ? (int) $request->query('penginput') : null;
        if ($penginput) {
            $query->where('input_oleh', $penginput);
        }
        if ($cari = trim((string) $request->query('q'))) {
            $query->where(fn ($q) => $q->where('nama_responden', 'like', "%{$cari}%")->orWhere('pekerjaan', 'like', "%{$cari}%"));
        }
        $page = $query->paginate(15)->withQueryString();

        return view('kuesioner.index', [
            'page' => $page,
            'rows' => collect($page->items())->map(fn ($k) => $service->present($k)),
            'filter' => $filter,
            'periode' => $laporan->periodeLabel($filter),
            'perusahaanOpsi' => IkmMaster::perusahaan(),
            'desaOpsi' => $filter['perusahaan'] ? IkmMaster::desaPerusahaan($filter['perusahaan']) : IkmMaster::desa(),
            'tahunOpsi' => $laporan->tahunList(),
            'cari' => $cari,
            'penginput' => $penginput ? \App\Support\Akses::penginputLabel($penginput, null) : null,
        ]);
    }

    public function show(int $id, KuesionerService $service)
    {
        $k = Kuesioner::query()->with(['jawaban', 'program'])->findOrFail($id);

        return view('kuesioner.show', [
            'k' => $service->present($k),
            'unsur' => IkmKuesioner::unsur(),
            'pertanyaan' => IkmKuesioner::forForm(),
            'konteks' => IkmKuesioner::konteks(IkmMaster::namaPerusahaan($k->perusahaan_kode), IkmMaster::namaDesa($k->desa_id)),
        ]);
    }

    public function destroy(int $id)
    {
        Kuesioner::query()->whereKey($id)->first()?->delete();

        return redirect()->route('kuesioner.index')->with('status', 'Kuesioner dihapus.');
    }
}
