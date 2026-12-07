<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Master data kuesioner IKM v2 (perusahaan -> desa -> kategori -> rincian),
 * dibaca dari tabel yang diisi IkmMasterSeeder.
 */
class IkmMaster
{
    private static ?array $cache = null;

    public static function isReady(): bool
    {
        return Schema::hasTable('ppm_perusahaan_desa') && DB::table('ppm_perusahaan_desa')->exists();
    }

    /** [kode => nama] perusahaan pemberi bantuan (A1), urut sesuai master. */
    public static function perusahaan(): array
    {
        return self::load()['perusahaan'];
    }

    /** [desa_id => nama] semua desa yang dibina minimal satu perusahaan. */
    public static function desa(): array
    {
        return self::load()['desa'];
    }

    /** [desa_id => nama] desa binaan satu perusahaan (A2). */
    public static function desaPerusahaan(string $kode): array
    {
        $out = [];
        foreach (self::load()['perusahaan_desa'][$kode] ?? [] as $id) {
            $out[$id] = self::load()['desa'][$id];
        }

        return $out;
    }

    /** [desa_id => [kode, ...]] perusahaan yang membina tiap desa. */
    public static function perusahaanDesa(): array
    {
        $out = [];
        foreach (self::load()['perusahaan_desa'] as $kode => $ids) {
            foreach ($ids as $id) {
                $out[$id][] = $kode;
            }
        }

        return $out;
    }

    /** [kategori => [rincian_id => nama]] pilihan A8 untuk perusahaan & desa, kategori kosong tidak ikut. */
    public static function pilihanProgram(string $kode, int $desaId): array
    {
        return self::load()['pilihan'][$kode][$desaId] ?? [];
    }

    /** [rincian_id => ['nama', 'kategori']] semua rincian (termasuk yang sudah tidak ada di master). */
    public static function rincian(): array
    {
        return self::load()['rincian'];
    }

    public static function namaPerusahaan(?string $kode): string
    {
        return self::perusahaan()[$kode] ?? (DB::table('ppm_perusahaan')->where('kode', $kode)->value('nama') ?: ($kode ?: '-'));
    }

    public static function namaDesa(?int $id): string
    {
        return self::desa()[$id] ?? ($id ? (DB::table('ppm_desa')->where('id', $id)->value('nama') ?: '-') : '-');
    }

    /** Data untuk JavaScript form (bisa dipakai offline). */
    public static function forForm(): array
    {
        $data = self::load();
        $perusahaan = [];
        foreach ($data['perusahaan'] as $kode => $nama) {
            $perusahaan[] = [
                'kode' => $kode,
                'nama' => $nama,
                'desa' => array_map(fn ($id) => ['id' => $id, 'nama' => $data['desa'][$id]], $data['perusahaan_desa'][$kode] ?? []),
            ];
        }
        $program = [];
        foreach ($data['pilihan'] as $kode => $perDesa) {
            foreach ($perDesa as $desaId => $perKategori) {
                foreach ($perKategori as $kategori => $items) {
                    foreach ($items as $rid => $nama) {
                        $program[$kode][$desaId][$kategori][] = ['id' => $rid, 'nama' => $nama];
                    }
                }
            }
        }

        return ['perusahaan' => $perusahaan, 'desa' => $data['desa'], 'program' => $program];
    }

    public static function flush(): void
    {
        self::$cache = null;
    }

    private static function load(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $empty = ['perusahaan' => [], 'desa' => [], 'perusahaan_desa' => [], 'pilihan' => [], 'rincian' => []];
        if (! Schema::hasTable('ppm_perusahaan_desa')) {
            return self::$cache = $empty;
        }

        $pd = DB::table('ppm_perusahaan_desa')
            ->join('ppm_perusahaan', 'ppm_perusahaan.kode', '=', 'ppm_perusahaan_desa.perusahaan_kode')
            ->join('ppm_desa', 'ppm_desa.id', '=', 'ppm_perusahaan_desa.desa_id')
            ->orderBy('ppm_perusahaan.urutan')->orderBy('ppm_perusahaan_desa.urutan')
            ->get(['ppm_perusahaan.kode', 'ppm_perusahaan.nama as perusahaan', 'ppm_desa.id as desa_id', 'ppm_desa.nama as desa']);

        $perusahaan = $perusahaanDesa = $desa = [];
        foreach ($pd as $row) {
            $perusahaan[$row->kode] = $row->perusahaan;
            $perusahaanDesa[$row->kode][] = (int) $row->desa_id;
            $desa[(int) $row->desa_id] = $row->desa;
        }
        asort($desa, SORT_NATURAL | SORT_FLAG_CASE);

        $rincian = [];
        foreach (DB::table('ppm_ikm_rincian')->orderBy('urutan')->get(['id', 'nama', 'kategori']) as $r) {
            $rincian[$r->id] = ['nama' => $r->nama, 'kategori' => $r->kategori];
        }

        // Kategori diurutkan sesuai daftar pertanyaan A8, rincian sesuai urutan master
        $kategoriUrut = array_flip(IkmKuesioner::kategori());
        $rincianUrut = array_flip(array_keys($rincian));
        $lokasi = DB::table('ppm_ikm_rincian_lokasi')->get(['rincian_id', 'perusahaan_kode', 'desa_id'])
            ->sortBy(fn ($l) => sprintf('%03d-%05d', $kategoriUrut[$rincian[$l->rincian_id]['kategori'] ?? ''] ?? 99, $rincianUrut[$l->rincian_id] ?? 99999));
        $pilihan = [];
        foreach ($lokasi as $l) {
            if (! isset($rincian[$l->rincian_id])) {
                continue;
            }
            $pilihan[$l->perusahaan_kode][(int) $l->desa_id][$rincian[$l->rincian_id]['kategori']][$l->rincian_id] = $rincian[$l->rincian_id]['nama'];
        }

        return self::$cache = [
            'perusahaan' => $perusahaan,
            'desa' => $desa,
            'perusahaan_desa' => $perusahaanDesa,
            'pilihan' => $pilihan,
            'rincian' => $rincian,
        ];
    }
}
