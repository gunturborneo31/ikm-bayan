<?php

namespace App\Support;

use RuntimeException;

/**
 * Daftar pertanyaan IKM PPM Bayan Group (v2).
 *
 * Sumber tunggal: data/daftar_pertanyaan_ikm_ppm_bayan_group_v2.json.
 * Label, opsi, nilai 4..1 dan aturan "alasan wajib" dibaca dari file itu,
 * sehingga form, validasi dan laporan selalu sama dengan daftar pertanyaan.
 */
class IkmKuesioner
{
    public const FILE = 'data/daftar_pertanyaan_ikm_ppm_bayan_group_v2.json';

    /** Kelompok usia untuk laporan profil responden. [label => [min, max]] */
    public const KELOMPOK_USIA = [
        'Kurang dari 30' => [0, 29],
        '30 s/d 40' => [30, 40],
        '41 s/d 50' => [41, 50],
        'Lebih dari 50' => [51, 200],
    ];

    /** Nilai C1 yang disimpan. */
    public const C1_TAHU = 'Tahu';
    public const C1_TIDAK_TAHU = 'Tidak Tahu';

    private static ?array $raw = null;

    public static function raw(): array
    {
        if (self::$raw !== null) {
            return self::$raw;
        }
        $path = base_path(self::FILE);
        if (! is_file($path)) {
            throw new RuntimeException('Daftar pertanyaan IKM tidak ditemukan: ' . self::FILE);
        }

        return self::$raw = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    /** Satu bagian (A/B/C). */
    public static function bagian(string $kode): array
    {
        foreach (self::raw()['bagian'] as $bagian) {
            if ($bagian['kode'] === $kode) {
                return $bagian;
            }
        }
        throw new RuntimeException("Bagian {$kode} tidak ada di daftar pertanyaan.");
    }

    /** Pertanyaan bagian A berdasarkan nama_field. */
    public static function a(string $field): array
    {
        foreach (self::bagian('A')['pertanyaan'] as $q) {
            if ($q['nama_field'] === $field) {
                return $q + ['kode' => 'A' . $q['id']];
            }
        }
        throw new RuntimeException("Pertanyaan A \"{$field}\" tidak ada di daftar pertanyaan.");
    }

    public static function jenisKelamin(): array
    {
        return self::a('jenis_kelamin')['opsi'];
    }

    public static function penerimaManfaat(): array
    {
        return self::a('penerima_manfaat')['opsi'];
    }

    /** Kategori A8, urut sesuai daftar pertanyaan. */
    public static function kategori(): array
    {
        return self::a('program_yang_diketahui')['opsi'];
    }

    public static function usiaMin(): int
    {
        return (int) (self::a('usia')['min'] ?? 15);
    }

    public static function usiaMax(): int
    {
        return (int) (self::a('usia')['max'] ?? 100);
    }

    /**
     * Sembilan unsur B1..B9.
     *
     * @return array<int, array{kode: string, field: string, nama: string, teks: string, keterangan: ?string,
     *     opsi: array<int, array{label: string, nilai: int}>, alasan_untuk: array<int, string>}>
     */
    public static function unsur(): array
    {
        static $cache = null;
        if ($cache !== null && self::$raw !== null) {
            return $cache;
        }

        $out = [];
        foreach (self::bagian('B')['pertanyaan'] as $q) {
            $no = (int) $q['id'];
            $out[$no] = [
                'kode' => 'B' . $no,
                'field' => $q['nama_field'],
                'nama' => self::namaUnsur($q['nama_field']),
                'teks' => $q['teks'],
                'keterangan' => $q['keterangan'] ?? null,
                'opsi' => array_map(fn ($o) => ['label' => $o['label'], 'nilai' => (int) $o['nilai']], $q['opsi']),
                'alasan_untuk' => $q['alasan_diperlukan_untuk'] ?? [],
            ];
        }
        ksort($out);

        return $cache = $out;
    }

    /** Label jawaban untuk nilai tertentu pada unsur ke-$no. */
    public static function labelJawaban(int $no, int $nilai): ?string
    {
        foreach (self::unsur()[$no]['opsi'] ?? [] as $o) {
            if ($o['nilai'] === $nilai) {
                return $o['label'];
            }
        }

        return null;
    }

    public static function butuhAlasan(int $no, string $label): bool
    {
        return in_array($label, self::unsur()[$no]['alasan_untuk'] ?? [], true);
    }

    /** Judul konteks bagian B, mis. "Program PPM PT Tiwa Abadi di Desa Gunung Sari". */
    public static function konteks(string $perusahaan, string $desa): string
    {
        $pola = self::bagian('B')['konteks_layar'] ?? 'Program PPM {perusahaan} di Desa {desa}';

        return strtr($pola, ['{perusahaan}' => $perusahaan, '{desa}' => $desa]);
    }

    /**
     * C1 dan pertanyaan lanjutannya.
     *
     * @return array{teks: string, opsi: array<string, array{field: string, label: string}>}
     */
    public static function c1(): array
    {
        $q = self::bagian('C')['pertanyaan'][0];
        $opsi = [];
        foreach ($q['opsi'] as $o) {
            // "Jika Tahu" / "Jika Tidak Tahu" -> nilai yang disimpan "Tahu" / "Tidak Tahu"
            $nilai = trim(preg_replace('/^Jika\s+/i', '', $o['nilai']));
            $opsi[$nilai] = ['field' => $o['nama_field_lanjutan'], 'label' => $o['label_lanjutan']];
        }

        return ['teks' => $q['teks'], 'opsi' => $opsi];
    }

    /** Mutu pelayanan dari nilai IKM (25..100). */
    public static function mutu(?float $ikm): ?array
    {
        if ($ikm === null) {
            return null;
        }
        $ikm = round($ikm, 2);

        return match (true) {
            $ikm >= 88.31 => ['mutu' => 'A', 'kinerja' => 'Sangat Baik'],
            $ikm >= 76.61 => ['mutu' => 'B', 'kinerja' => 'Baik'],
            $ikm >= 65.00 => ['mutu' => 'C', 'kinerja' => 'Kurang Baik'],
            default => ['mutu' => 'D', 'kinerja' => 'Tidak Baik'],
        };
    }

    /** Rentang mutu untuk ditampilkan di laporan. */
    public static function tabelMutu(): array
    {
        return self::raw()['perhitungan_ikm']['mutu'] ?? [];
    }

    public static function kelompokUsia(?int $usia): ?string
    {
        if ($usia === null) {
            return null;
        }
        foreach (self::KELOMPOK_USIA as $label => [$min, $max]) {
            if ($usia >= $min && $usia <= $max) {
                return $label;
            }
        }

        return null;
    }

    /** Data ringkas untuk JavaScript form. */
    public static function forForm(): array
    {
        $usia = self::a('usia');

        return [
            'a' => [
                'perusahaan' => self::a('perusahaan_pemberi_bantuan'),
                'desa' => self::a('nama_desa'),
                'nama' => self::a('nama_responder'),
                'usia' => $usia,
                'jenis_kelamin' => self::a('jenis_kelamin'),
                'pekerjaan' => self::a('pekerjaan'),
                'penerima_manfaat' => self::a('penerima_manfaat'),
                'program' => self::a('program_yang_diketahui'),
            ],
            'kategori' => IkmMaster::kategori(),
            'unsur' => self::unsur(),
            'konteks' => self::bagian('B')['konteks_layar'] ?? 'Program PPM {perusahaan} di Desa {desa}',
            'judul' => ['A' => self::bagian('A')['judul'], 'B' => self::bagian('B')['judul'], 'C' => self::bagian('C')['judul']],
            'c1' => self::c1(),
        ];
    }

    /** "kesesuaian_program_dengan_kebutuhan" -> "Kesesuaian Program dengan Kebutuhan" */
    private static function namaUnsur(string $field): string
    {
        $kata = array_map(
            fn ($w) => in_array($w, ['dengan', 'dan', 'di', 'ke', 'yang'], true) ? $w : ucfirst($w),
            explode('_', $field)
        );

        return implode(' ', $kata);
    }

    public static function flush(): void
    {
        self::$raw = null;
    }
}
