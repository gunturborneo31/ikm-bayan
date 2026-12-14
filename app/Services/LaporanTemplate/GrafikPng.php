<?php

namespace App\Services\LaporanTemplate;

/**
 * Grafik batang horizontal sederhana (PNG, GD) untuk disisipkan ke laporan Word.
 * Tidak memakai layanan luar: data responden tidak dikirim ke mana pun.
 */
class GrafikPng
{
    private const FONT = 'vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf';
    private const FONT_TEBAL = 'vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf';

    /**
     * @param  array<string, float|int|null>  $data  label => nilai (null = belum ada data)
     * @param  float|null  $max  batas sumbu; null = nilai terbesar
     * @param  callable|null  $format  fn(float) => string untuk angka di ujung batang
     * @return string path file PNG sementara
     */
    public static function batang(array $data, ?float $max = null, ?callable $format = null, string $warna = '#EA580C'): string
    {
        $format ??= fn ($v) => (string) $v;
        $font = base_path(self::FONT);
        $tebal = base_path(self::FONT_TEBAL);
        $ukuran = 22;          // gambar dibuat 2x lalu diperkecil di Word agar tajam
        $barisTinggi = 58;
        $lebar = 1800;

        if (! $data) {
            $data = ['Belum ada data' => null];
        }
        $labelLebar = 0;
        foreach (array_keys($data) as $label) {
            $box = imagettfbbox($ukuran, 0, $font, self::potong($label));
            $labelLebar = max($labelLebar, $box[2] - $box[0]);
        }
        $labelLebar = min($labelLebar + 30, (int) ($lebar * 0.45));
        $tinggi = count($data) * $barisTinggi + 30;

        $img = imagecreatetruecolor($lebar, $tinggi);
        $putih = imagecolorallocate($img, 255, 255, 255);
        $teks = imagecolorallocate($img, 31, 41, 55);
        $abu = imagecolorallocate($img, 229, 231, 235);
        [$r, $g, $b] = sscanf(ltrim($warna, '#'), '%02x%02x%02x');
        $isi = imagecolorallocate($img, $r, $g, $b);
        imagefill($img, 0, 0, $putih);

        $nilaiMaks = $max ?? max(array_map(fn ($v) => (float) $v, array_filter($data, fn ($v) => $v !== null)) ?: [1]);
        $nilaiMaks = $nilaiMaks > 0 ? $nilaiMaks : 1;
        $areaKiri = $labelLebar;
        $areaLebar = $lebar - $areaKiri - 170;

        $y = 15;
        foreach ($data as $label => $nilai) {
            $tengah = $y + (int) ($barisTinggi / 2);
            imagettftext($img, $ukuran, 0, 10, $tengah + 9, $teks, $font, self::potong($label));
            imagefilledrectangle($img, $areaKiri, $y + 10, $areaKiri + $areaLebar, $y + $barisTinggi - 10, $abu);
            if ($nilai !== null) {
                $panjang = (int) round(max(0, min(1, $nilai / $nilaiMaks)) * $areaLebar);
                if ($panjang > 0) {
                    imagefilledrectangle($img, $areaKiri, $y + 10, $areaKiri + $panjang, $y + $barisTinggi - 10, $isi);
                }
                imagettftext($img, $ukuran, 0, $areaKiri + $areaLebar + 15, $tengah + 9, $teks, $tebal, $format((float) $nilai));
            } else {
                imagettftext($img, $ukuran, 0, $areaKiri + $areaLebar + 15, $tengah + 9, $teks, $font, '-');
            }
            $y += $barisTinggi;
        }

        $path = tempnam(sys_get_temp_dir(), 'grafik') . '.png';
        imagepng($img, $path);
        imagedestroy($img);

        return $path;
    }

    private static function potong(string $label, int $maks = 48): string
    {
        return mb_strlen($label) > $maks ? mb_substr($label, 0, $maks - 1) . '…' : $label;
    }
}
