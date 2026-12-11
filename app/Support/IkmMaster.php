<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Master data kuesioner IKM v2 (perusahaan -> desa -> program -> rincian).
 * Perusahaan & desa dari ppm_perusahaan_desa; program A8 dari Master PPM
 * (ppm_program, ppm_rincian, ppm_rincian_lokasi) agar sama dengan menu belakang.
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

    /** [desa_id => nama] desa/tempat AKTIF binaan satu perusahaan (pilihan A2 survei & validasi simpan). */
    public static function desaPerusahaan(string $kode): array
    {
        $out = [];
        foreach (self::load()['perusahaan_desa'][$kode] ?? [] as $id) {
            $out[$id] = self::load()['desa'][$id];
        }

        return $out;
    }

    /**
     * [desa_id => nama] desa/tempat untuk filter & rekap laporan: semua desa binaan
     * (termasuk yang dinonaktifkan) ditambah tempat yang sudah punya kuesioner,
     * agar data lama tetap bisa disaring. Tanpa $kode: semua perusahaan.
     */
    public static function desaLaporan(?string $kode = null): array
    {
        $data = self::load();
        if ($kode === null) {
            return $data['desa'];
        }
        $out = [];
        foreach ($data['perusahaan_desa_laporan'][$kode] ?? [] as $id) {
            $out[$id] = $data['desa'][$id];
        }

        return $out;
    }

    /** Daftar desa laporan per perusahaan untuk JavaScript filter: [['kode', 'desa' => [['id', 'nama']]]]. */
    public static function forLaporan(): array
    {
        $out = [];
        foreach (self::perusahaan() as $kode => $nama) {
            $out[] = ['kode' => $kode, 'nama' => $nama, 'desa' => collect(self::desaLaporan($kode))->map(fn ($n, $id) => ['id' => $id, 'nama' => $n])->values()->all()];
        }

        return $out;
    }

    /** [desa_id => [kode, ...]] perusahaan yang membina tiap desa (untuk laporan, termasuk desa nonaktif). */
    public static function perusahaanDesaLaporan(): array
    {
        $out = [];
        foreach (self::load()['perusahaan_desa_laporan'] as $kode => $ids) {
            foreach ($ids as $id) {
                $out[$id][] = $kode;
            }
        }

        return $out;
    }

    /** [desa_id => [kode, ...]] perusahaan yang membina tiap desa aktif (survei). */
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

    /** Id program (kategori A8) yang punya rincian aktif berlokasi, urut sesuai Master PPM. */
    public static function kategori(): array
    {
        return self::load()['kategori'];
    }

    /** "P1.4" -> nama program; nilai lama ("Pendidikan") dikembalikan apa adanya. */
    public static function namaKategori(?string $kategori): string
    {
        return self::load()['program'][$kategori] ?? ($kategori ?? '-');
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

        $kategoriNama = [];
        foreach ($data['kategori'] as $id) {
            $kategoriNama[$id] = $data['program'][$id];
        }

        return ['perusahaan' => $perusahaan, 'desa' => $data['desa'], 'program' => $program, 'kategori' => $data['kategori'], 'kategori_nama' => $kategoriNama];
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
        $empty = ['perusahaan' => [], 'desa' => [], 'perusahaan_desa' => [], 'perusahaan_desa_laporan' => [], 'pilihan' => [], 'rincian' => [], 'program' => [], 'kategori' => []];
        if (! Schema::hasTable('ppm_perusahaan_desa')) {
            return self::$cache = $empty;
        }

        $pd = DB::table('ppm_perusahaan_desa')
            ->join('ppm_perusahaan', 'ppm_perusahaan.kode', '=', 'ppm_perusahaan_desa.perusahaan_kode')
            ->join('ppm_desa', 'ppm_desa.id', '=', 'ppm_perusahaan_desa.desa_id')
            ->orderBy('ppm_perusahaan.urutan')->orderBy('ppm_perusahaan_desa.urutan')
            ->get(['ppm_perusahaan.kode', 'ppm_perusahaan.nama as perusahaan', 'ppm_desa.id as desa_id', 'ppm_desa.nama as desa', 'ppm_desa.is_active']);

        // perusahaan_desa = pilihan survei (hanya tempat aktif);
        // perusahaan_desa_laporan = filter & rekap laporan (termasuk nonaktif & tempat yang sudah punya kuesioner)
        $perusahaan = $perusahaanDesa = $laporanDesa = $desa = [];
        $tambahLaporan = function (string $kode, int $id) use (&$laporanDesa) {
            if (! in_array($id, $laporanDesa[$kode] ?? [], true)) {
                $laporanDesa[$kode][] = $id;
            }
        };
        foreach ($pd as $row) {
            $perusahaan[$row->kode] = $row->perusahaan;
            $perusahaanDesa[$row->kode] ??= [];
            if ($row->is_active) {
                $perusahaanDesa[$row->kode][] = (int) $row->desa_id;
            }
            $tambahLaporan($row->kode, (int) $row->desa_id);
            $desa[(int) $row->desa_id] = $row->desa;
        }

        // Kecamatan (tempat selain desa) ikut jadi pilihan A2 perusahaan yang punya program di sana
        if (Schema::hasColumn('ppm_desa', 'jenis')) {
            $kecamatan = DB::table('ppm_rincian_lokasi')
                ->join('ppm_desa', 'ppm_desa.id', '=', 'ppm_rincian_lokasi.desa_id')
                ->join('ppm_rincian', 'ppm_rincian.id', '=', 'ppm_rincian_lokasi.rincian_id')
                ->where('ppm_desa.jenis', PpmTempat::KECAMATAN)
                ->whereIn('ppm_rincian_lokasi.perusahaan_kode', array_keys($perusahaan))
                ->orderBy('ppm_desa.urutan')->orderBy('ppm_desa.nama')
                ->get(['ppm_rincian_lokasi.perusahaan_kode', 'ppm_desa.id', 'ppm_desa.nama', 'ppm_desa.urutan', 'ppm_desa.is_active as desa_aktif', 'ppm_rincian.is_active as rincian_aktif']);
            foreach ($kecamatan as $k) {
                // Survei: hanya kecamatan aktif yang punya rincian aktif. Laporan: semua.
                if ($k->desa_aktif && $k->rincian_aktif && ! in_array((int) $k->id, $perusahaanDesa[$k->perusahaan_kode], true)) {
                    $perusahaanDesa[$k->perusahaan_kode][] = (int) $k->id;
                }
                $tambahLaporan($k->perusahaan_kode, (int) $k->id);
                $desa[(int) $k->id] = $k->nama;
            }
        }

        // Tempat yang sudah punya kuesioner tetap bisa disaring walau sudah dilepas dari master
        if (Schema::hasTable('ppm_kuesioner')) {
            $terpakai = DB::table('ppm_kuesioner as k')->join('ppm_desa as d', 'd.id', '=', 'k.desa_id')
                ->distinct()->get(['k.perusahaan_kode', 'd.id', 'd.nama']);
            foreach ($terpakai as $t) {
                if (isset($perusahaan[$t->perusahaan_kode])) {
                    $tambahLaporan($t->perusahaan_kode, (int) $t->id);
                    $desa[(int) $t->id] = $t->nama;
                }
            }
        }
        asort($desa, SORT_NATURAL | SORT_FLAG_CASE);

        // A8 mengikuti Master PPM (menu belakang): Program -> Rincian -> Lokasi.
        // "kategori" = id program (mis. P1.4), namanya lewat namaKategori().
        $program = $rincian = $rincianAktif = [];
        if (Schema::hasTable('ppm_program')) {
            foreach (DB::table('ppm_program')->orderBy('urutan')->orderBy('id')->get(['id', 'nama']) as $p) {
                $program[$p->id] = $p->nama;
            }
            foreach (DB::table('ppm_rincian')->orderBy('urutan')->orderBy('id')->get(['id', 'program_id', 'nama', 'is_active']) as $r) {
                $rincian[$r->id] = ['nama' => $r->nama, 'kategori' => $r->program_id];
                if ($r->is_active && isset($program[$r->program_id])) {
                    $rincianAktif[$r->id] = true;
                }
            }
        }
        // Rincian versi lama (R001 dst.) tetap dikenali agar jawaban lama masih bernama
        if (Schema::hasTable('ppm_ikm_rincian')) {
            foreach (DB::table('ppm_ikm_rincian')->get(['id', 'nama', 'kategori']) as $r) {
                $rincian[$r->id] ??= ['nama' => $r->nama, 'kategori' => $r->kategori];
            }
        }

        $programUrut = array_flip(array_keys($program));
        $rincianUrut = array_flip(array_keys($rincian));
        // Sama seperti PpmCatalog: hanya lokasi berdesa (Ring 2 / Kec. ... bukan desa),
        // dan hanya desa binaan perusahaan itu (pilihan A2 tetap dari ppm_perusahaan_desa).
        $lokasi = DB::table('ppm_rincian_lokasi')->whereNotNull('desa_id')->get(['rincian_id', 'perusahaan_kode', 'desa_id'])
            ->filter(fn ($l) => isset($rincianAktif[$l->rincian_id]) && in_array((int) $l->desa_id, $perusahaanDesa[$l->perusahaan_kode] ?? [], true))
            ->sortBy(fn ($l) => sprintf('%04d-%06d', $programUrut[$rincian[$l->rincian_id]['kategori']], $rincianUrut[$l->rincian_id]));
        $pilihan = [];
        foreach ($lokasi as $l) {
            $pilihan[$l->perusahaan_kode][(int) $l->desa_id][$rincian[$l->rincian_id]['kategori']][$l->rincian_id] = $rincian[$l->rincian_id]['nama'];
        }

        $kategori = [];
        foreach (array_keys($program) as $id) {
            foreach ($pilihan as $perDesa) {
                foreach ($perDesa as $perProgram) {
                    if (isset($perProgram[$id])) {
                        $kategori[] = $id;
                        continue 3;
                    }
                }
            }
        }

        return self::$cache = [
            'perusahaan' => $perusahaan,
            'desa' => $desa,
            'perusahaan_desa' => $perusahaanDesa,
            'perusahaan_desa_laporan' => $laporanDesa,
            'pilihan' => $pilihan,
            'rincian' => $rincian,
            'program' => $program,
            'kategori' => $kategori,
        ];
    }
}
