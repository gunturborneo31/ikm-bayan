<?php

namespace App\Exports;

use App\Support\IkmKuesioner;
use App\Support\IkmMaster;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Ekspor Excel laporan IKM v2.
 *
 * Sheet "Laporan IKM": isi dan urutan sama dengan halaman laporan
 *   (filter, profil A3-A7, program A8, nilai IKM B1-B9 + alasan, C1, rekap).
 * Sheet "Data Kuesioner": satu baris per kuesioner, kolom urut A1..A8, B1..B9, C1.
 */
class LaporanIkmExcel
{
    private const ORANGE = 'EA580C';
    private const SOFT = 'FFF7ED';

    private Worksheet $s;
    private int $row = 1;

    /** @return string path file sementara */
    public function build(array $r, Builder $kuesioner): string
    {
        $book = new Spreadsheet();
        $book->getProperties()->setTitle('Laporan IKM PPM Bayan Group')->setCreator('E-SKM PPM Bayan');

        $this->s = $book->getActiveSheet()->setTitle('Laporan IKM');
        $this->s->getColumnDimension('A')->setWidth(34);
        foreach (range('B', 'N') as $c) {
            $this->s->getColumnDimension($c)->setWidth(13);
        }
        $this->laporan($r);

        $this->dataKuesioner($book->createSheet()->setTitle('Data Kuesioner'), $kuesioner);
        $book->setActiveSheetIndex(0);

        $path = storage_path('app/laporan-ikm-' . uniqid() . '.xlsx');
        (new Xlsx($book))->save($path);

        return $path;
    }

    private function laporan(array $r): void
    {
        $f = $r['filter'];
        $this->title('LAPORAN INDEKS KEPUASAN MASYARAKAT (IKM) PPM BAYAN GROUP', 16);
        $this->row++;

        // 1. Filter
        $this->heading('1. Filter');
        $this->pairs([
            'Perusahaan' => $f['perusahaan_nama'],
            'Desa / tempat' => $f['desa_nama'],
            'Periode' => $f['periode'],
            'Jumlah kuesioner' => $r['jumlah'],
            'Dibuat' => $r['dibuat'],
        ]);

        // 2. Profil responden
        $p = $r['profil'];
        $this->heading('2. Profil Responden (A3–A7)');
        $this->pairs(['Jumlah responden' => $p['jumlah'],
            'Usia rata-rata' => $p['usia']['rata'] !== null ? $p['usia']['rata'] . ' tahun (min ' . $p['usia']['min'] . ', maks ' . $p['usia']['max'] . ')' : '-']);
        $this->countTable('A5 Jenis kelamin', $p['jenis_kelamin'], $p['jumlah']);
        $this->countTable('A4 Kelompok usia', $p['kelompok_usia'], $p['jumlah']);
        $this->countTable('A6 Pekerjaan', $p['pekerjaan'], $p['jumlah']);
        $this->countTable('A7 Penerima manfaat', $p['penerima_manfaat'], $p['jumlah']);

        // 3. Program yang diketahui
        $g = $r['program'];
        $this->heading('3. Program yang Diketahui (A8)');
        $this->pairs(['Responden yang mencentang program' => $g['responden_memilih'], 'Tidak mencentang program apa pun' => $g['responden_tidak_memilih']]);
        $this->countTable('Per kategori', $g['kategori_dipilih'], $r['jumlah']);
        $this->row--;
        $this->line([$g['kategori_catatan']]);
        $this->row++;
        $this->header(['Per rincian program', 'Kategori', 'Jumlah', '%'], [1 => 'A', 2 => 'D', 3 => 'E', 4 => 'F']);
        foreach ($g['rincian'] as $x) {
            $this->line([$x['id'] . ' ' . $x['nama'], $x['kategori'], $x['n'], $this->persen($x['n'], $r['jumlah'])], [1 => 'A', 2 => 'D', 3 => 'E', 4 => 'F']);
            $this->s->mergeCells("A{$this->prev()}:C{$this->prev()}");
        }
        if (! $g['rincian']) {
            $this->line(['Belum ada rincian yang dipilih.']);
        }
        $this->row++;

        // 4. Nilai IKM
        $i = $r['ikm'];
        $this->heading('4. Nilai IKM (B1–B9)');
        $this->pairs([
            'Nilai IKM' => $i['nilai'] !== null ? $this->num($i['nilai'], 2) : '-',
            'Mutu / kinerja' => $i['mutu'] ? $i['mutu']['mutu'] . ' (' . $i['mutu']['kinerja'] . ')' : '-',
            'Rata-rata NRR' => $i['rata_nrr'] ?? '-',
            'Rumus' => 'IKM = rata-rata NRR 9 unsur × 25; NRR = rata-rata nilai unsur (4..1)',
        ]);
        $this->header(['Unsur', 'Nilai 4', 'Nilai 3', 'Nilai 2', 'Nilai 1', 'Jumlah', 'NRR', 'NRR × 25', 'Mutu']);
        foreach ($i['unsur'] as $u) {
            $d = array_column($u['distribusi'], 'n', 'nilai');
            $this->line([$u['kode'] . ' ' . $u['nama'], $d[4] ?? 0, $d[3] ?? 0, $d[2] ?? 0, $d[1] ?? 0, $u['n'],
                $u['nrr'] ?? '-', $u['nilai'] ?? '-', $u['mutu']['mutu'] ?? '-']);
        }
        $this->line(['IKM', '', '', '', '', $r['jumlah'], $i['rata_nrr'] ?? '-', $i['nilai'] ?? '-', $i['mutu']['mutu'] ?? '-'], null, true);
        $this->row++;
        $this->header(['Mutu', 'Kinerja', 'Rentang IKM']);
        foreach ($r['mutu_tabel'] as $m) {
            $this->line([$m['mutu'], $m['kinerja'], $m['rentang']]);
        }
        $this->row++;

        $this->sub('Alasan jawaban negatif per unsur');
        foreach ($i['unsur'] as $u) {
            $this->line([$u['kode'] . ' ' . $u['nama'] . ' (' . count($u['alasan']) . ' alasan)'], null, true);
            foreach ($u['alasan'] as $a) {
                $this->line(['   ' . $a['jawaban'], $a['alasan'], '', '', '', '', $a['nama'] . ' · ' . $a['desa'] . ' · ' . $a['perusahaan']]);
                $this->s->mergeCells("B{$this->prev()}:F{$this->prev()}");
                $this->s->getStyle("B{$this->prev()}")->getAlignment()->setWrapText(true);
            }
        }
        $this->row++;

        // 5. C1
        $c = $r['c1'];
        $this->heading('5. Pertanyaan Tambahan (C1)');
        $this->line([$c['teks']]);
        $this->header(['Jawaban', 'Jumlah', '%']);
        foreach ($c['opsi'] as $nilai => $o) {
            $this->line([$nilai, $o['n'], $o['persen'] !== null ? $o['persen'] . '%' : '-']);
        }
        $this->row++;
        foreach ($c['opsi'] as $nilai => $o) {
            $this->sub("{$nilai} — {$o['pertanyaan']} (" . count($o['jawaban']) . ' jawaban)');
            foreach ($o['jawaban'] as $j) {
                $this->line([$j['nama'] . ' · ' . $j['desa'] . ' · ' . $j['perusahaan'], $j['isian']]);
                $this->s->mergeCells("B{$this->prev()}:H{$this->prev()}");
                $this->s->getStyle("B{$this->prev()}")->getAlignment()->setWrapText(true);
            }
            $this->row++;
        }

        // Rekap
        $this->heading('Rekap IKM');
        $nrrHead = array_map(fn ($n) => "B{$n}", range(1, 9));
        $this->sub('Per desa/tempat per perusahaan');
        $this->header(['Perusahaan · Desa/tempat', 'Jumlah', ...$nrrHead, 'IKM', 'Mutu']);
        foreach ($r['rekap']['per_desa_perusahaan'] as $x) {
            $this->rekapLine($x['perusahaan_kode'] . ' · ' . $x['desa'], $x);
        }
        $this->row++;
        $this->sub('Per perusahaan');
        $this->header(['Perusahaan', 'Jumlah', ...$nrrHead, 'IKM', 'Mutu']);
        foreach ($r['rekap']['per_perusahaan'] as $x) {
            $this->rekapLine($x['perusahaan'], $x);
        }
        $this->row++;
        $this->sub('Per desa/tempat');
        $this->header(['Desa/tempat (perusahaan)', 'Jumlah', ...$nrrHead, 'IKM', 'Mutu']);
        foreach ($r['rekap']['per_desa'] as $x) {
            $this->rekapLine($x['desa'] . ' (' . $x['perusahaan'] . ')', $x);
        }
        $this->row++;
        $this->sub('Bayan Group');
        $this->header(['', 'Jumlah', ...$nrrHead, 'IKM', 'Mutu']);
        $this->rekapLine('Bayan Group', $r['rekap']['grup'], true);
    }

    private function dataKuesioner(Worksheet $s, Builder $query): void
    {
        $unsur = IkmKuesioner::unsur();
        $c1 = IkmKuesioner::c1();
        $head = ['ID', 'Tanggal', 'A1 Perusahaan', 'A2 Desa / tempat', 'A3 Nama responden', 'A4 Usia', 'A5 Jenis kelamin', 'A6 Pekerjaan',
            'A7 Penerima manfaat', 'A8 Kategori', 'A8 Rincian program'];
        foreach ($unsur as $no => $u) {
            array_push($head, "B{$no} Jawaban", "B{$no} Nilai", "B{$no} Alasan");
        }
        array_push($head, 'IKM', 'C1', 'C1 Isian lanjutan', 'Sumber input');
        foreach ($head as $i => $h) {
            $s->setCellValue([$i + 1, 1], $h);
        }
        $last = Coordinate::stringFromColumnIndex(count($head));
        $s->getStyle("A1:{$last}1")->applyFromArray($this->headStyle());
        $s->freezePane('F2');

        $rincian = IkmMaster::rincian();
        $row = 2;
        (clone $query)->select('k.*')->orderBy('k.tanggal')->orderBy('k.id')->chunk(500, function ($chunk) use ($s, &$row, $unsur, $rincian) {
            $ids = $chunk->pluck('id');
            $jawaban = DB::table('ppm_kuesioner_jawaban')->whereIn('kuesioner_id', $ids)->get()->groupBy('kuesioner_id');
            $program = DB::table('ppm_kuesioner_program')->whereIn('kuesioner_id', $ids)->get()->groupBy('kuesioner_id');
            foreach ($chunk as $k) {
                $j = ($jawaban[$k->id] ?? collect())->keyBy('unsur');
                $p = $program[$k->id] ?? collect();
                $values = [
                    $k->id, $k->tanggal, $k->perusahaan_kode . ' · ' . IkmMaster::namaPerusahaan($k->perusahaan_kode), IkmMaster::namaDesa((int) $k->desa_id),
                    $k->nama_responden, (int) $k->usia, $k->jenis_kelamin, $k->pekerjaan, $k->penerima_manfaat ? 'Ya' : 'Tidak',
                    $p->pluck('kategori')->unique()->map(fn ($x) => IkmMaster::namaKategori($x))->implode(', '),
                    $p->whereNotNull('rincian_id')->map(fn ($x) => $x->rincian_id . ' ' . ($rincian[$x->rincian_id]['nama'] ?? ''))->implode('; '),
                ];
                $total = 0;
                foreach ($unsur as $no => $u) {
                    $x = $j[$no] ?? null;
                    array_push($values, $x->jawaban ?? '', $x ? (int) $x->nilai : '', $x->alasan ?? '');
                    $total += $x ? (int) $x->nilai : 0;
                }
                array_push($values, $j->count() ? round($total / $j->count() * 25, 2) : '', $k->c1_jawaban, $k->c1_isian,
                    \App\Support\Akses::penginputLabel($k->input_oleh, $k->sumber_input));
                foreach ($values as $i => $v) {
                    $s->setCellValue([$i + 1, $row], $v);
                }
                $row++;
            }
        });
        foreach (range(1, count($head)) as $i) {
            $s->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setWidth(in_array($i, [5, 11], true) ? 32 : 16);
        }
    }

    // ── Helper tulis sel ────────────────────────────────────────────────

    private function prev(): int
    {
        return $this->row - 1;
    }

    private function title(string $text, int $size): void
    {
        $this->s->setCellValue("A{$this->row}", $text);
        $this->s->getStyle("A{$this->row}")->getFont()->setBold(true)->setSize($size)->getColor()->setRGB(self::ORANGE);
        $this->row++;
    }

    private function heading(string $text): void
    {
        $this->s->setCellValue("A{$this->row}", $text);
        $this->s->mergeCells("A{$this->row}:L{$this->row}");
        $this->s->getStyle("A{$this->row}:L{$this->row}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::ORANGE]],
        ]);
        $this->row++;
    }

    private function sub(string $text): void
    {
        $this->s->setCellValue("A{$this->row}", $text);
        $this->s->getStyle("A{$this->row}")->getFont()->setBold(true)->getColor()->setRGB('9A3412');
        $this->row++;
    }

    private function pairs(array $pairs): void
    {
        foreach ($pairs as $k => $v) {
            $this->s->setCellValue("A{$this->row}", $k);
            $this->s->setCellValue("B{$this->row}", $v);
            $this->s->getStyle("A{$this->row}")->getFont()->setBold(true);
            $this->row++;
        }
        $this->row++;
    }

    private function header(array $cells, ?array $cols = null): void
    {
        $this->line($cells, $cols);
        $last = $cols ? end($cols) : Coordinate::stringFromColumnIndex(count($cells));
        $this->s->getStyle("A{$this->prev()}:{$last}{$this->prev()}")->applyFromArray($this->headStyle());
    }

    private function line(array $cells, ?array $cols = null, bool $bold = false): void
    {
        foreach (array_values($cells) as $i => $v) {
            $col = $cols[$i + 1] ?? Coordinate::stringFromColumnIndex($i + 1);
            $this->s->setCellValue("{$col}{$this->row}", $v);
        }
        if ($bold) {
            $this->s->getStyle("A{$this->row}:N{$this->row}")->getFont()->setBold(true);
        }
        $this->row++;
    }

    private function countTable(string $judul, array $counts, int $total): void
    {
        $this->header([$judul, 'Jumlah', '%']);
        foreach ($counts as $label => $n) {
            $this->line([$label, $n, $this->persen($n, $total)]);
        }
        if (! $counts) {
            $this->line(['-']);
        }
        $this->row++;
    }

    private function rekapLine(string $label, array $x, bool $bold = false): void
    {
        $nrr = array_map(fn ($n) => $x['nrr'][$n] ?? '-', range(1, 9));
        $this->line([$label, $x['n'], ...$nrr, $x['ikm'] ?? '-', $x['mutu']['mutu'] ?? '-'], null, $bold);
    }

    private function persen(int $n, int $total): string
    {
        return $total ? $this->num($n / $total * 100, 1) . '%' : '-';
    }

    private function num(float $v, int $dec): string
    {
        return number_format($v, $dec, ',', '.');
    }

    private function headStyle(): array
    {
        return [
            'font' => ['bold' => true, 'color' => ['rgb' => '9A3412']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::SOFT]],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'FDBA74']]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ];
    }
}
