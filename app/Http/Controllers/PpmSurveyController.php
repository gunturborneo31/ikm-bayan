<?php

namespace App\Http\Controllers;

use App\Services\KuesionerService;
use App\Support\IkmKuesioner;
use App\Support\IkmMaster;
use Illuminate\Http\Request;

/**
 * Survei publik IKM PPM Bayan (kuesioner v2).
 *
 * Satu kiriman = satu kuesioner = 1 responden x 1 desa x 1 perusahaan.
 * Urutan isian mengikuti daftar pertanyaan v2: A1-A8, B1-B9, C1.
 *
 * Setelah mengirim, identitas (A3-A7) dan desa disimpan di session sehingga
 * responden yang sama bisa langsung mengisi kuesioner untuk perusahaan lain
 * di desanya tanpa mengetik ulang identitas.
 */
class PpmSurveyController extends Controller
{
    public const SESSION_KEY = 'ikm_responden';

    private const IDENTITAS = ['nama_responden', 'usia', 'jenis_kelamin', 'pekerjaan', 'penerima_manfaat'];

    public function show(Request $request)
    {
        $responden = $request->session()->get(self::SESSION_KEY);

        // Prefill hanya untuk "isi lagi untuk perusahaan lain" (?lanjut=1)
        $prefill = null;
        if ($responden && $request->boolean('lanjut')) {
            $prefill = array_intersect_key($responden, array_flip([...self::IDENTITAS, 'desa_id']));
        }

        return view('skm', [
            'pertanyaan' => IkmKuesioner::forForm(),
            'master' => IkmMaster::forForm(),
            'prefill' => $prefill,
            'sudah' => $prefill ? ($responden['sudah'] ?? []) : [],
        ]);
    }

    public function store(Request $request, KuesionerService $service)
    {
        $data = $service->validate($request->all());
        $service->save($data, null, ['sumber_input' => 'survei']);

        $sebelumnya = $request->session()->get(self::SESSION_KEY);
        $sama = $sebelumnya
            && ($sebelumnya['nama_responden'] ?? null) === $data['nama_responden']
            && (int) ($sebelumnya['desa_id'] ?? 0) === $data['desa_id'];

        $request->session()->put(self::SESSION_KEY, [
            'nama_responden' => $data['nama_responden'],
            'usia' => $data['usia'],
            'jenis_kelamin' => $data['jenis_kelamin'],
            'pekerjaan' => $data['pekerjaan'],
            'penerima_manfaat' => $data['penerima_manfaat'] ? 'Ya' : 'Tidak',
            'desa_id' => $data['desa_id'],
            'sudah' => array_values(array_unique([...($sama ? ($sebelumnya['sudah'] ?? []) : []), $data['perusahaan_kode']])),
        ]);

        return redirect('/terimakasih');
    }

    /** Responden selesai: hapus identitas dari session. */
    public function selesai(Request $request)
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect('/');
    }

    /** Ganti responden (perangkat dipakai bergantian). */
    public function baru(Request $request)
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect('/skm');
    }

    /**
     * Perusahaan lain di desa responden yang belum diisi kuesionernya.
     *
     * @return array<string, string> [kode => nama]
     */
    public static function perusahaanBelumDiisi(?array $responden): array
    {
        if (! $responden) {
            return [];
        }
        $kodes = IkmMaster::perusahaanDesa()[(int) $responden['desa_id']] ?? [];
        $out = [];
        foreach ($kodes as $kode) {
            if (! in_array($kode, $responden['sudah'] ?? [], true)) {
                $out[$kode] = IkmMaster::perusahaan()[$kode];
            }
        }

        return $out;
    }
}
