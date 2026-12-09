<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * "Tempat" pelaksanaan program: desa atau kecamatan.
 *
 * Kecamatan (mis. "Kec. Tabang") dulu hanya teks lokasi lain sehingga tidak
 * bisa dipilih di survei. Sekarang disimpan di ppm_desa dengan jenis
 * "kecamatan" dan diperlakukan seperti desa. Ring 2 / Ring 3 tetap teks.
 */
class PpmTempat
{
    public const DESA = 'desa';

    public const KECAMATAN = 'kecamatan';

    /** "Kec. Tabang" / "Kec Loa Janan" / "kecamatan tabang" -> "Kecamatan Tabang"; selain kecamatan -> null. */
    public static function namaKecamatan(string $teks): ?string
    {
        if (! preg_match('/^\s*kec(?:amatan)?\b\.?\s*(.+)$/iu', $teks, $m)) {
            return null;
        }
        $nama = trim(preg_replace('/\s+/', ' ', $m[1]), " .\t");

        return $nama === '' ? null : 'Kecamatan ' . mb_convert_case($nama, MB_CASE_TITLE);
    }

    public static function jenisDariNama(string $nama): string
    {
        return self::namaKecamatan($nama) !== null ? self::KECAMATAN : self::DESA;
    }

    /** Id tempat untuk teks lokasi lain bila teks itu kecamatan (dibuat/diaktifkan bila perlu), selain itu null. */
    public static function idKecamatan(string $teks): ?int
    {
        $nama = self::namaKecamatan($teks);
        if ($nama === null) {
            return null;
        }
        $id = DB::table('ppm_desa')->whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])->value('id');
        if ($id) {
            DB::table('ppm_desa')->where('id', $id)->update(['jenis' => self::KECAMATAN, 'is_active' => true, 'updated_at' => now()]);

            return (int) $id;
        }

        return (int) DB::table('ppm_desa')->insertGetId([
            'nama' => $nama,
            'jenis' => self::KECAMATAN,
            'urutan' => (int) DB::table('ppm_desa')->max('urutan') + 1,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
