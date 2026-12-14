<?php

namespace App\Console\Commands;

use App\Services\LaporanTemplate\TemplateLaporan;
use Illuminate\Console\Command;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\SimpleType\Jc;

/**
 * Membuat template bawaan laporan IKM (Word) mengikuti kerangka laporan:
 * bagian yang datanya ada di aplikasi berisi penanda ${...}; bagian lain hanya
 * judul + tanda kuning "[Diisi penyusun]" (aplikasi tidak mengarang isinya).
 */
class LaporanTemplateAwal extends Command
{
    protected $signature = 'laporan:template-awal {--keluar= : Simpan ke path lain (default: template bawaan di resources)}';

    protected $description = 'Buat template bawaan laporan IKM (Word) berisi penanda data';

    private const HURUF = 'Arial';

    public function handle(): int
    {
        $tujuan = $this->option('keluar') ?: base_path(TemplateLaporan::BAWAAN);
        @mkdir(dirname($tujuan), 0775, true);

        Settings::setOutputEscapingEnabled(true); // judul seperti "Waktu & Lokasi" harus di-escape agar XML valid
        $w = new PhpWord();
        $w->setDefaultFontName(self::HURUF);
        $w->setDefaultFontSize(11);
        $w->setDefaultParagraphStyle(['spaceAfter' => 100, 'lineHeight' => 1.15]);
        $w->addTitleStyle(1, ['bold' => true, 'size' => 14, 'color' => '9A3412'], ['spaceBefore' => 240, 'spaceAfter' => 120, 'keepNext' => true]);
        $w->addTitleStyle(2, ['bold' => true, 'size' => 12], ['spaceBefore' => 180, 'spaceAfter' => 80, 'keepNext' => true]);
        $w->addTableStyle('Data', ['borderSize' => 6, 'borderColor' => '9CA3AF', 'cellMargin' => 60], ['bgColor' => 'FED7AA']);

        $halaman = ['marginTop' => 1418, 'marginBottom' => 1418, 'marginLeft' => 1418, 'marginRight' => 1418, 'paperSize' => 'A4'];

        // ── Cover ──
        $s = $w->addSection($halaman + ['vAlign' => 'center']);
        $this->penyusun($s, 'Catatan untuk penyusun (hapus paragraf ini): teks berlatar kuning diisi penyusun. Penanda data (tulisan berawalan tanda dolar '
            . 'dan kurung kurawal) diisi otomatis dengan data aplikasi saat laporan diunduh, sesuai filter Laporan IKM. Daftar penanda: menu Template Laporan.');
        $tengah = ['alignment' => Jc::CENTER, 'spaceAfter' => 160];
        $s->addText('LAPORAN', ['bold' => true, 'size' => 16], $tengah);
        $s->addText('INDEKS KEPUASAN MASYARAKAT (IKM)', ['bold' => true, 'size' => 20, 'color' => '9A3412'], $tengah);
        $s->addText('Program Pengembangan dan Pemberdayaan Masyarakat (PPM)', ['size' => 13], $tengah);
        $this->penyusun($s, '[Diisi penyusun: nama kegiatan/program]', true);
        $s->addTextBreak(2);
        $s->addText('${perusahaan}', ['bold' => true, 'size' => 14], $tengah);
        $s->addText('Desa/Tempat: ${desa}', ['size' => 12], $tengah);
        $s->addText('Periode: ${periode}', ['size' => 12], $tengah);
        $s->addTextBreak(3);
        $this->penyusun($s, '[Diisi penyusun: logo, nomor dokumen, penyusun]', true);
        $s->addText('Data diunduh: ${tanggal_cetak}', ['size' => 9, 'color' => '6B7280'], $tengah);

        // ── Isi ──
        $s = $w->addSection($halaman);
        $s->addFooter()->addPreserveText('Halaman {PAGE} dari {NUMPAGES}', ['size' => 9, 'color' => '6B7280'], ['alignment' => Jc::RIGHT]);

        $s->addTitle('1. PENDAHULUAN', 1);
        $s->addTitle('1.1 Latar Belakang Program', 2);
        $this->penyusun($s, '[Diisi penyusun: latar belakang program]');
        $s->addTitle('1.2 Tujuan Pelaksanaan', 2);
        $this->penyusun($s, '[Diisi penyusun: tujuan pelaksanaan program]');
        $s->addTitle('1.3 Sasaran/Penerima Manfaat', 2);
        $this->penyusun($s, '[Diisi penyusun: sasaran program]');
        $s->addText('Responden yang menyatakan sebagai penerima manfaat (A7): ${penerima_manfaat_ya} dari ${jumlah_responden} responden (${penerima_manfaat_ya_persen}).');

        $s->addTitle('2. GAMBARAN PROGRAM', 1);
        $s->addTitle('2.1 Jumlah Peserta dan UMKM', 2);
        $this->penyusun($s, '[Diisi penyusun: jumlah peserta dan UMKM]');
        $s->addTitle('2.2 Waktu & Lokasi', 2);
        $this->penyusun($s, '[Diisi penyusun: waktu pelaksanaan program]');
        $s->addText('Desa/tempat responden survei (A2):');
        $this->tabel($s, ['Desa/Tempat', 'Perusahaan pembina', 'Responden', '%'], ['tempat_nama', 'tempat_perusahaan', 'tempat_n', 'tempat_persen'], [3600, 2600, 1400, 1400]);
        $s->addTitle('2.3 Program yang Diketahui Responden (A8)', 2);
        $s->addText('Responden yang mengetahui minimal satu program: ${responden_tahu_program} dari ${jumlah_responden}.');
        $this->tabel($s, ['Program', 'Responden', '% dari responden'], ['program_nama', 'program_n', 'program_persen'], [5600, 1700, 1700]);
        $this->grafik($s, 'grafik_program');

        $s->addTitle('3. TUJUAN PENGUKURAN IKM', 1);
        foreach (['Mengukur kepuasan masyarakat/peserta', 'Menilai kualitas pelaksanaan program', 'Mengidentifikasi aspek yang perlu diperbaiki'] as $t) {
            $s->addListItem($t, 0);
        }
        $this->penyusun($s, '[Diisi penyusun: uraian tujuan pengukuran]');

        $s->addTitle('4. METODOLOGI', 1);
        $s->addTitle('4.1 Metode Survei/Kuesioner', 2);
        $s->addText('Survei memakai kuesioner IKM PPM Bayan Group yang terdiri atas pertanyaan dasar (A1–A8), ${jumlah_unsur} unsur IKM (B1–B9) dan pertanyaan tambahan (C1). Daftar pertanyaan: Lampiran 1.');
        $s->addTitle('4.2 Responden dan Jumlah Sampel', 2);
        $s->addText('Jumlah responden: ${jumlah_responden} kuesioner dari ${jumlah_tempat} desa/tempat dan ${jumlah_perusahaan} perusahaan (1 kuesioner = 1 responden × 1 desa × 1 perusahaan).');
        $this->penyusun($s, '[Diisi penyusun: populasi dan penentuan jumlah sampel]');
        $s->addTitle('4.3 Teknik Pengumpulan Data', 2);
        $s->addListItem('Survei online (diisi responden): ${responden_survei_online} kuesioner', 0);
        $s->addListItem('Diinput petugas: ${responden_input_petugas} kuesioner', 0);
        $this->penyusun($s, '[Diisi penyusun: uraian teknik pengumpulan data]');
        $s->addTitle('4.4 Skala Penilaian', 2);
        $s->addText('Skala: ${skala_penilaian}. NRR (Nilai Rata-rata Unsur) = rata-rata nilai unsur dari semua responden. Nilai IKM = ${rumus_ikm}.');
        $this->tabel($s, ['Mutu', 'Rentang nilai IKM', 'Kinerja'], ['mutu_huruf', 'mutu_rentang', 'mutu_kinerja'], [1500, 3500, 4000]);
        $s->addTitle('4.5 Periode Survei', 2);
        $s->addText('${periode} (kuesioner pertama ${tanggal_survei_awal}, terakhir ${tanggal_survei_akhir}).');

        $s->addTitle('5. INDIKATOR PENILAIAN', 1);
        $this->penyusun($s, 'Catatan penyusun: indikator mengikuti 9 unsur kuesioner (B1–B9).');
        $this->tabel($s, ['Kode', 'Unsur', 'Pertanyaan'], ['unsur_kode', 'unsur_nama', 'unsur_pertanyaan'], [900, 2600, 5500], 9);

        $s->addTitle('6. PROFIL RESPONDEN', 1);
        $s->addTitle('6.1 Jenis Kelamin', 2);
        $this->tabel($s, ['Jenis kelamin', 'Jumlah', '%'], ['jk_label', 'jk_n', 'jk_persen'], [5000, 2000, 2000]);
        $this->grafik($s, 'grafik_jenis_kelamin');
        $s->addTitle('6.2 Usia', 2);
        $s->addText('Rata-rata usia ${usia_rata} tahun (termuda ${usia_min}, tertua ${usia_max}).');
        $this->tabel($s, ['Kelompok usia', 'Jumlah', '%'], ['usia_kelompok', 'usia_n', 'usia_persen'], [5000, 2000, 2000]);
        $this->grafik($s, 'grafik_usia');
        $s->addTitle('6.3 Status Responden', 2);
        $s->addText('Penerima manfaat (A7): Ya ${penerima_manfaat_ya} (${penerima_manfaat_ya_persen}), Tidak ${penerima_manfaat_tidak} (${penerima_manfaat_tidak_persen}).');
        $s->addText('Pekerjaan (A6):');
        $this->tabel($s, ['Pekerjaan', 'Jumlah', '%'], ['pekerjaan_nama', 'pekerjaan_n', 'pekerjaan_persen'], [5000, 2000, 2000]);
        $this->penyusun($s, '[Diisi penyusun: status peserta/pengunjung/UMKM, bila ada datanya]');
        $s->addTitle('6.4 Domisili', 2);
        $s->addText('Desa/tempat (A2) adalah tempat program yang dinilai responden; lihat tabel pada bagian 2.2.');

        $s->addTitle('7. HASIL SURVEI IKM', 1);
        $s->addTitle('7.1 Nilai Setiap Indikator', 2);
        $this->tabel($s, ['Kode', 'Unsur', 'Jawaban', 'NRR', 'Nilai', 'Mutu', 'Kinerja'],
            ['unsur_kode', 'unsur_nama', 'unsur_n', 'unsur_nrr', 'unsur_nilai', 'unsur_mutu', 'unsur_kinerja'], [800, 2900, 1000, 1000, 1000, 800, 1500], 10);
        $s->addTitle('7.2 Nilai IKM Keseluruhan', 2);
        $run = $s->addTextRun();
        $run->addText('Nilai IKM: ');
        $run->addText('${nilai_ikm}', ['bold' => true, 'size' => 14]);
        $run->addText(' (rata-rata NRR ${rata_nrr}; ${jumlah_responden} responden).');
        $s->addTitle('7.3 Kategori Mutu/Kinerja', 2);
        $run = $s->addTextRun();
        $run->addText('Mutu pelayanan: ');
        $run->addText('${mutu}', ['bold' => true]);
        $run->addText(' — kinerja ');
        $run->addText('${kinerja}', ['bold' => true]);
        $run->addText('.');
        $s->addTitle('7.4 Grafik Hasil Survei', 2);
        $s->addText('NRR per unsur (skala 1–4):');
        $this->grafik($s, 'grafik_nrr');
        $s->addText('Nilai IKM per perusahaan:');
        $this->tabel($s, ['Perusahaan', 'Responden', 'Nilai IKM', 'Mutu', 'Kinerja'],
            ['rekap_perusahaan', 'rekap_perusahaan_n', 'rekap_perusahaan_ikm', 'rekap_perusahaan_mutu', 'rekap_perusahaan_kinerja'], [3400, 1400, 1400, 1000, 1800]);
        $this->grafik($s, 'grafik_perusahaan');

        $s->addTitle('8. ANALISIS & PEMBAHASAN', 1);
        $s->addTitle('8.1 Indikator Tertinggi', 2);
        $s->addText('${unsur_tertinggi}: NRR ${unsur_tertinggi_nrr} (nilai ${unsur_tertinggi_nilai}).');
        $this->tabel($s, ['Peringkat', 'Kode', 'Unsur', 'NRR', 'Nilai', 'Mutu'], ['urut_no', 'urut_kode', 'urut_nama', 'urut_nrr', 'urut_nilai', 'urut_mutu'], [1100, 800, 3600, 1100, 1300, 1100]);
        $this->penyusun($s, '[Diisi penyusun: pembahasan]');
        $s->addTitle('8.2 Indikator Terendah', 2);
        $s->addText('${unsur_terendah}: NRR ${unsur_terendah_nrr} (nilai ${unsur_terendah_nilai}).');
        $this->tabel($s, ['Urutan', 'Kode', 'Unsur', 'NRR', 'Nilai', 'Mutu'], ['rendah_no', 'rendah_kode', 'rendah_nama', 'rendah_nrr', 'rendah_nilai', 'rendah_mutu'], [1100, 800, 3600, 1100, 1300, 1100]);
        $this->penyusun($s, '[Diisi penyusun: pembahasan]');
        $s->addTitle('8.3 Tingkat Kepuasan', 2);
        $s->addText('Sebaran jawaban per unsur (nilai 4 = jawaban terbaik, 1 = terburuk):');
        $this->tabel($s, ['Kode', 'Unsur', 'Nilai 4', 'Nilai 3', 'Nilai 2', 'Nilai 1', '% nilai 3–4'],
            ['dist_kode', 'dist_nama', 'dist_n4', 'dist_n3', 'dist_n2', 'dist_n1', 'dist_puas_persen'], [800, 3000, 900, 900, 900, 900, 1600], 10);
        $this->penyusun($s, '[Diisi penyusun: pembahasan tingkat kepuasan]');
        $s->addTitle('8.4 Masukan dan Keluhan Masyarakat', 2);
        $s->addText('Alasan responden pada jawaban bernilai 1–2 (${jumlah_jawaban_negatif} jawaban):');
        $this->tabel($s, ['Unsur', 'Jawaban', 'Alasan', 'Desa/Tempat', 'Perusahaan'],
            ['keluhan_kode', 'keluhan_jawaban', 'keluhan_alasan', 'keluhan_desa', 'keluhan_perusahaan'], [800, 1600, 3800, 1700, 1100], 9);
        $s->addText('Isian pertanyaan C1 (program paling disukai / alasan tidak tahu ada program PPM):');
        $this->tabel($s, ['C1', 'Isian responden', 'Desa/Tempat', 'Perusahaan'], ['c1_jawaban', 'c1_isian', 'c1_desa', 'c1_perusahaan'], [1300, 4700, 1900, 1100], 9);
        $this->penyusun($s, '[Diisi penyusun: pembahasan masukan dan keluhan]');

        $s->addTitle('9. DAMPAK/MANFAAT PROGRAM', 1);
        $s->addText('Nilai unsur kuesioner yang berkaitan dengan manfaat program:');
        $s->addListItem('B3 ${nama_b3}: NRR ${nrr_b3} (nilai ${nilai_b3}, mutu ${mutu_b3})', 0);
        $s->addListItem('B8 ${nama_b8}: NRR ${nrr_b8} (nilai ${nilai_b8}, mutu ${mutu_b8})', 0);
        $s->addListItem('B9 ${nama_b9}: NRR ${nrr_b9} (nilai ${nilai_b9}, mutu ${mutu_b9})', 0);
        foreach (['Manfaat olahraga dan kesehatan', 'Manfaat sosial', 'Peningkatan promosi/pendapatan UMKM', 'Hubungan perusahaan dengan masyarakat'] as $i => $t) {
            $s->addTitle('9.' . ($i + 1) . ' ' . $t, 2);
            $this->penyusun($s, '[Diisi penyusun]');
        }

        $s->addTitle('10. KESIMPULAN', 1);
        $s->addText('Nilai IKM ${nilai_ikm} dengan mutu ${mutu} (${kinerja}) dari ${jumlah_responden} responden, periode ${periode}. '
            . 'Unsur tertinggi: ${unsur_tertinggi}; unsur terendah: ${unsur_terendah}.');
        $this->penyusun($s, '[Diisi penyusun: kesimpulan]');

        $s->addTitle('11. REKOMENDASI PERBAIKAN', 1);
        $s->addText('Unsur dengan nilai terendah (bagian 8.2) dapat menjadi dasar rekomendasi.');
        foreach (['Perbaikan penyelenggaraan badminton', 'Pengembangan bazaar UMKM', 'Peningkatan fasilitas dan pelayanan', 'Rekomendasi program berikutnya'] as $i => $t) {
            $s->addTitle('11.' . ($i + 1) . ' ' . $t, 2);
            $this->penyusun($s, '[Diisi penyusun]');
        }

        // ── Lampiran ──
        $s->addPageBreak();
        $s->addTitle('LAMPIRAN', 1);
        $s->addTitle('Lampiran 1. Kuesioner IKM', 2);
        $this->tabel($s, ['Kode', 'Pertanyaan', 'Pilihan jawaban'], ['kues_kode', 'kues_pertanyaan', 'kues_pilihan'], [800, 4600, 3600], 8);
        $s->addTitle('Lampiran 2. Data Responden', 2);
        $this->penyusun($s, 'Catatan penyusun: nama responden tidak ditampilkan. Tambahkan kolom dengan penanda resp_nama atau resp_inisial bila diperlukan.');
        $this->tabel($s, ['No', 'Tanggal', 'Perus.', 'Desa/Tempat', 'JK', 'Usia', 'Pekerjaan', 'Penerima manfaat', 'IKM'],
            ['resp_no', 'resp_tanggal', 'resp_perusahaan', 'resp_desa', 'resp_jk', 'resp_usia', 'resp_pekerjaan', 'resp_penerima', 'resp_ikm'],
            [500, 1300, 700, 1500, 1100, 600, 1400, 1000, 900], 8);
        $s->addTitle('Lampiran 3. Rekapitulasi Hasil', 2);
        $s->addText('Rekap per desa per perusahaan (yang punya kuesioner):');
        $this->tabel($s, ['Perusahaan', 'Desa/Tempat', 'Responden', 'Nilai IKM', 'Mutu'], ['rdp_perusahaan', 'rdp_desa', 'rdp_n', 'rdp_ikm', 'rdp_mutu'], [1500, 3500, 1400, 1500, 1100]);
        $s->addText('Rekap per desa/tempat:');
        $this->tabel($s, ['Desa/Tempat', 'Perusahaan', 'Responden', 'Nilai IKM', 'Mutu'], ['tempat_nama', 'tempat_perusahaan', 'tempat_n', 'tempat_ikm', 'tempat_mutu'], [3200, 1800, 1400, 1500, 1100]);
        $s->addTitle('Lampiran 4. Dokumentasi Kegiatan', 2);
        $this->penyusun($s, '[Diisi penyusun: foto dokumentasi kegiatan]');

        $w->save($tujuan, 'Word2007');
        $this->info("Template dibuat: {$tujuan}");

        return self::SUCCESS;
    }

    private function penyusun(Section $s, string $teks, bool $tengah = false): void
    {
        $s->addText($teks, ['italic' => true, 'bgColor' => 'FEF08A', 'color' => '713F12'], $tengah ? ['alignment' => Jc::CENTER] : []);
    }

    /** Tabel: baris judul + satu baris penanda (diulang otomatis saat laporan diunduh). */
    private function tabel(Section $s, array $judul, array $penanda, array $lebar, int $ukuran = 10): void
    {
        $t = $s->addTable('Data');
        $t->addRow(null, ['tblHeader' => true]);
        foreach ($judul as $i => $j) {
            $t->addCell($lebar[$i])->addText($j, ['bold' => true, 'size' => $ukuran], ['spaceAfter' => 0]);
        }
        $t->addRow();
        foreach ($penanda as $i => $p) {
            $t->addCell($lebar[$i])->addText('${' . $p . '}', ['size' => $ukuran], ['spaceAfter' => 0]);
        }
        $s->addTextBreak();
    }

    private function grafik(Section $s, string $nama): void
    {
        $s->addText('${' . $nama . '}', [], ['alignment' => Jc::CENTER]);
    }
}
