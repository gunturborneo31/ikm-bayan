<?php

namespace App\Services\LaporanTemplate;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\TemplateProcessor;
use Throwable;

/**
 * Template master laporan IKM (Word .docx) yang bisa diganti pakar tanpa mengubah kode.
 *
 * - Template bawaan: resources/laporan-template/template-laporan-ikm.docx (ikut repo).
 * - Template unggahan: storage/app/laporan-template/versi/*.docx (tidak ikut git, aman saat git pull).
 *   Versi yang dipakai dicatat di storage/app/laporan-template/aktif.json.
 */
class TemplateLaporan
{
    public const BAWAAN = 'resources/laporan-template/template-laporan-ikm.docx';
    private const DIR = 'laporan-template';
    private const AKTIF = 'laporan-template/aktif.json';

    public function __construct(private PenandaLaporan $penanda) {}

    // ── Versi template ──────────────────────────────────────────────────

    /** Path file template yang sedang dipakai. */
    public function pathAktif(): string
    {
        $aktif = $this->aktif();
        if ($aktif && Storage::exists(self::DIR . '/versi/' . $aktif['file'])) {
            return Storage::path(self::DIR . '/versi/' . $aktif['file']);
        }

        return base_path(self::BAWAAN);
    }

    /** Info versi aktif; null = template bawaan. */
    public function aktif(): ?array
    {
        if (! Storage::exists(self::AKTIF)) {
            return null;
        }
        $data = json_decode((string) Storage::get(self::AKTIF), true);

        return is_array($data) && isset($data['file']) ? $data : null;
    }

    /** Semua versi unggahan, terbaru dulu. */
    public function versi(): array
    {
        $aktif = $this->aktif()['file'] ?? null;
        $meta = $this->metaVersi();

        return collect(Storage::files(self::DIR . '/versi'))
            ->filter(fn ($p) => str_ends_with($p, '.docx'))
            ->map(fn ($p) => basename($p))
            ->sortDesc()
            ->values()
            ->map(fn ($f) => ($meta[$f] ?? ['file' => $f, 'nama_asli' => $f, 'oleh' => '-', 'waktu' => null, 'catatan' => null])
                + ['file' => $f, 'aktif' => $f === $aktif, 'ukuran' => Storage::size(self::DIR . '/versi/' . $f)])
            ->all();
    }

    /** Simpan template unggahan sebagai versi baru dan langsung jadikan aktif. */
    public function simpan(string $pathSementara, string $namaAsli, string $oleh, ?string $catatan = null): array
    {
        $file = now()->format('Ymd-His') . '-' . Str::slug(pathinfo($namaAsli, PATHINFO_FILENAME) ?: 'template') . '.docx';
        Storage::makeDirectory(self::DIR . '/versi');
        Storage::put(self::DIR . '/versi/' . $file, file_get_contents($pathSementara));

        $info = ['file' => $file, 'nama_asli' => $namaAsli, 'oleh' => $oleh, 'waktu' => now()->toIso8601String(), 'catatan' => $catatan];
        $meta = $this->metaVersi();
        $meta[$file] = $info;
        Storage::put(self::DIR . '/versi.json', json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->aktifkan($file);

        return $info;
    }

    /** Jadikan versi tertentu aktif; null = kembali ke template bawaan. */
    public function aktifkan(?string $file): void
    {
        if ($file === null) {
            Storage::delete(self::AKTIF);

            return;
        }
        abort_unless(preg_match('/^[\w.-]+\.docx$/', $file) && Storage::exists(self::DIR . '/versi/' . $file), 404);
        Storage::put(self::AKTIF, json_encode(['file' => $file] + ($this->metaVersi()[$file] ?? []), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    public function pathVersi(string $file): string
    {
        abort_unless(preg_match('/^[\w.-]+\.docx$/', $file) && Storage::exists(self::DIR . '/versi/' . $file), 404);

        return Storage::path(self::DIR . '/versi/' . $file);
    }

    private function metaVersi(): array
    {
        $json = Storage::exists(self::DIR . '/versi.json') ? json_decode((string) Storage::get(self::DIR . '/versi.json'), true) : [];

        return is_array($json) ? $json : [];
    }

    // ── Pemeriksaan template ────────────────────────────────────────────

    /**
     * Periksa penanda di sebuah file template.
     *
     * @return array{valid: bool, penanda: string[], tidak_dikenal: string[], peringatan: string[], galat: ?string}
     */
    public function periksa(string $path): array
    {
        try {
            $tp = new TemplateProcessor($path);
            $vars = array_values(array_unique($tp->getVariables()));
        } catch (Throwable $e) {
            return ['valid' => false, 'penanda' => [], 'tidak_dikenal' => [], 'peringatan' => [],
                'galat' => 'File bukan dokumen Word (.docx) yang bisa dibaca.'];
        }

        $kenal = array_flip(PenandaLaporan::semuaNama());
        $nama = array_map(fn ($v) => explode(':', $v)[0], $vars);
        $tidakDikenal = array_values(array_filter($nama, fn ($v) => ! isset($kenal[$v])));

        $peringatan = [];
        foreach (array_unique($nama) as $v) {
            $tabel = PenandaLaporan::tabelDari($v);
            if ($tabel && $tabel !== $v && ! in_array($tabel, $nama, true)) {
                $peringatan[] = "Kolom \${{$v}} dipakai tanpa penanda kunci \${{$tabel}} di baris tabel yang sama; kolom ini akan dikosongkan.";
            }
        }

        return ['valid' => ! $tidakDikenal, 'penanda' => $nama, 'tidak_dikenal' => $tidakDikenal, 'peringatan' => $peringatan, 'galat' => null];
    }

    // ── Pengisian laporan ───────────────────────────────────────────────

    /** Isi template aktif dengan data filter; kembalikan path .docx sementara. */
    public function isi(array $f, ?string $template = null): string
    {
        Settings::setOutputEscapingEnabled(true);
        $tp = new TemplateProcessor($template ?? $this->pathAktif());
        $data = $this->penanda->isi($f);
        $vars = array_unique($tp->getVariables());
        $nama = array_map(fn ($v) => explode(':', $v)[0], $vars);

        // Tabel: baris berisi penanda kunci diulang untuk setiap data
        foreach (PenandaLaporan::TABEL as $kunci => $t) {
            if (! in_array($kunci, $nama, true)) {
                continue;
            }
            $rows = $data['tabel'][$kunci] ?? [];
            if (! $rows) {
                $rows = [array_fill_keys(array_keys($t['kolom']), '') + [$kunci => 'Tidak ada data']];
                $rows[0][$kunci] = 'Tidak ada data';
            }
            // Tabel yang sama boleh dipakai di beberapa tempat: ulangi sampai semua kunci terisi
            for ($i = 0; $i < 20 && ($tp->getVariableCount()[$kunci] ?? 0) > 0; $i++) {
                $tp->cloneRowAndSetValues($kunci, $rows);
            }
        }

        // Grafik
        $sementara = [];
        foreach ($vars as $v) {
            [$g] = explode(':', $v);
            if (! isset(PenandaLaporan::GAMBAR[$g])) {
                continue;
            }
            $spec = $data['gambar'][$g];
            $png = GrafikPng::batang($spec['data'], $spec['max'], fn ($x) => PenandaLaporan::angka($x, $spec['desimal']));
            $sementara[] = $png;
            [$w, $h] = getimagesize($png);
            $lebar = 600; // px (±16 cm); ukuran di template (${grafik:lebar:tinggi}) diutamakan
            $tp->setImageValue($v, ['path' => $png, 'width' => $lebar, 'height' => (int) round($lebar * $h / $w), 'ratio' => true]);
        }

        // Teks
        foreach ($data['teks'] as $k => $isi) {
            $tp->setValue($k, $isi);
        }
        // Penanda yang tidak dikenal / kolom tanpa kunci dikosongkan agar tidak tercetak "${...}"
        foreach (array_unique($tp->getVariables()) as $sisa) {
            $tp->setValue($sisa, '');
        }

        $hasil = tempnam(sys_get_temp_dir(), 'laporan') . '.docx';
        $tp->saveAs($hasil);
        foreach ($sementara as $p) {
            @unlink($p);
        }

        return $hasil;
    }

    public static function waktu(?string $iso): string
    {
        return $iso ? Carbon::parse($iso)->timezone(config('skm.zona_waktu', 'Asia/Makassar'))->locale('id')->translatedFormat('j F Y H:i') : '-';
    }
}
