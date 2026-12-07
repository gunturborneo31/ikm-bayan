<?php

namespace App\Http\Controllers;

use App\Models\Kuesioner;
use App\Services\KuesionerService;
use App\Support\Akses;
use App\Support\IkmKuesioner;
use App\Support\IkmMaster;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Input kuesioner IKM v2 oleh petugas (admin/surveyor).
 *
 * Halaman bisa dipakai offline: isian disimpan di perangkat lalu dikirim ke
 * endpoint JSON di bawah saat koneksi kembali. client_uuid mencegah data dobel
 * bila pengiriman diulang.
 *
 * Isian dan aturannya sama dengan survei publik (KuesionerService):
 * A1-A8, B1-B9 (alasan wajib untuk jawaban negatif), C1, ditambah tanggal survei.
 */
class AdminRespondenController extends Controller
{
    /** Pilihan jumlah baris per halaman; yang pertama dipakai sebagai default. */
    private const PER_PAGE = [10, 25, 50];

    public function __construct(private KuesionerService $service)
    {
    }

    public function page()
    {
        return view('admin.input-responden', [
            'pertanyaan' => IkmKuesioner::forForm(),
            'master' => IkmMaster::forForm(),
        ]);
    }

    /** Fresh CSRF token, used by the page before syncing (the cached page may hold an old one). */
    public function token(): JsonResponse
    {
        return response()->json(['token' => csrf_token()]);
    }

    /** Satu halaman daftar (default 10 baris), dimuat hanya saat halaman itu dibuka. */
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->query('per_page', self::PER_PAGE[0]);
        $perPage = in_array($perPage, self::PER_PAGE, true) ? $perPage : self::PER_PAGE[0];

        $query = $this->scopedQuery()->with(['jawaban', 'program'])
            ->orderByDesc('tanggal')->orderByDesc('id');

        if ($search = trim((string) $request->query('q'))) {
            $query->where('nama_responden', 'like', "%{$search}%");
        }

        $page = $query->paginate($perPage);

        return response()->json([
            'data' => collect($page->items())->map(fn ($k) => $this->service->present($k)),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'from' => $page->firstItem(),
                'to' => $page->lastItem(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $clientUuid = substr(trim((string) $request->input('client_uuid')), 0, 36) ?: null;

        // Kiriman ulang setelah koneksi putus: kembalikan data yang sudah ada.
        if ($clientUuid && ($existing = Kuesioner::query()->where('client_uuid', $clientUuid)->first())) {
            return response()->json(['data' => $this->service->present($existing), 'duplicate' => true]);
        }

        $data = $this->service->validate($request->all(), true);
        $kuesioner = $this->service->save($data, null, [
            'client_uuid' => $clientUuid,
            'input_oleh' => Akses::userId(),
            'sumber_input' => 'input_admin',
        ]);

        return response()->json(['data' => $this->service->present($kuesioner)], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $kuesioner = $this->scopedQuery()->find($id);
        if (! $kuesioner) {
            return response()->json(['message' => 'Data tidak ditemukan di sistem (mungkin sudah dihapus).'], 404);
        }

        // Penginput asli tidak diganti saat data diubah
        $kuesioner = $this->service->save($this->service->validate($request->all(), true), $kuesioner);

        return response()->json(['data' => $this->service->present($kuesioner)]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->scopedQuery()->find($id)?->delete();

        // Sudah tidak ada juga dianggap berhasil: tujuannya (data terhapus) tercapai.
        return response()->json(['deleted' => true]);
    }

    /**
     * Data yang terlihat (dan boleh diubah/dihapus) di halaman ini:
     * data yang diinput akun ini sendiri, dan data tanpa penginput (survei online).
     */
    private function scopedQuery()
    {
        $userId = Akses::userId();

        return Kuesioner::query()->where(function ($q) use ($userId) {
            $q->whereNull('input_oleh');
            if ($userId) {
                $q->orWhere('input_oleh', $userId);
            }
        });
    }
}
