<?php

namespace App\Services\LaporanTemplate;

use App\Services\IkmLaporan;
use App\Support\Akses;
use App\Support\IkmKuesioner;
use App\Support\IkmMaster;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Kamus penanda template laporan Word dan pengisi nilainya dari data kuesioner IKM v2.
 *
 * Penanda ditulis di template sebagai ${nama}. Semua nilai berasal dari data aplikasi
 * (tidak ada kalimat yang dikarang); teks pembahasan ditulis penyusun di template.
 *
 * - TEKS:   ${nama} diganti satu nilai.
 * - TABEL:  buat satu baris tabel berisi penanda kolomnya; baris diulang untuk tiap data.
 *           Kunci baris = kolom pertama (penanda itu wajib ada di baris tersebut).
 * - GAMBAR: ${nama} diganti grafik (PNG).
 */
class PenandaLaporan
{
    public const TEKS = [
        'Umum' => [
            'perusahaan' => 'Perusahaan sesuai filter (mis. "PT Bara Tabang" atau "Semua perusahaan (Bayan Group)")',
            'perusahaan_kode' => 'Kode perusahaan sesuai filter (kosong bila semua perusahaan)',
            'desa' => 'Desa/tempat sesuai filter (mis. "Semua desa / tempat")',
            'periode' => 'Periode sesuai filter (mis. "Tahun 2026" atau "1 Januari 2026 s/d 30 Juni 2026")',
            'tahun' => 'Tahun filter (kosong bila memakai rentang tanggal / semua periode)',
            'tanggal_cetak' => 'Tanggal laporan diunduh',
        ],
        'Metodologi' => [
            'jumlah_responden' => 'Jumlah kuesioner (1 kuesioner = 1 responden × 1 desa × 1 perusahaan)',
            'jumlah_tempat' => 'Jumlah desa/tempat yang punya kuesioner',
            'jumlah_perusahaan' => 'Jumlah perusahaan yang punya kuesioner',
            'tanggal_survei_awal' => 'Tanggal kuesioner pertama dalam filter',
            'tanggal_survei_akhir' => 'Tanggal kuesioner terakhir dalam filter',
            'responden_survei_online' => 'Jumlah kuesioner dari survei online (responden mengisi sendiri)',
            'responden_input_petugas' => 'Jumlah kuesioner yang diinput petugas/admin',
            'jumlah_unsur' => 'Jumlah unsur IKM (B1–B9)',
            'skala_penilaian' => 'Skala nilai tiap unsur (dari daftar pertanyaan)',
            'rumus_ikm' => 'Rumus nilai IKM (dari daftar pertanyaan)',
        ],
        'Hasil IKM' => [
            'nilai_ikm' => 'Nilai IKM keseluruhan (25–100), mis. "86,11"',
            'rata_nrr' => 'Rata-rata NRR 9 unsur (1–4)',
            'mutu' => 'Mutu pelayanan (A/B/C/D)',
            'kinerja' => 'Kinerja (Sangat Baik/Baik/Kurang Baik/Tidak Baik)',
            'unsur_tertinggi' => 'Unsur dengan NRR tertinggi (kode dan nama)',
            'unsur_tertinggi_nrr' => 'NRR unsur tertinggi',
            'unsur_tertinggi_nilai' => 'Nilai (NRR × 25) unsur tertinggi',
            'unsur_terendah' => 'Unsur dengan NRR terendah (kode dan nama)',
            'unsur_terendah_nrr' => 'NRR unsur terendah',
            'unsur_terendah_nilai' => 'Nilai (NRR × 25) unsur terendah',
            'jumlah_jawaban_negatif' => 'Jumlah jawaban bernilai 1–2 (yang disertai alasan)',
        ],
        'Profil responden' => [
            'laki_laki' => 'Jumlah responden laki-laki',
            'laki_laki_persen' => 'Persentase responden laki-laki',
            'perempuan' => 'Jumlah responden perempuan',
            'perempuan_persen' => 'Persentase responden perempuan',
            'usia_rata' => 'Rata-rata usia responden',
            'usia_min' => 'Usia termuda',
            'usia_max' => 'Usia tertua',
            'penerima_manfaat_ya' => 'Jumlah responden penerima manfaat (A7 = Ya)',
            'penerima_manfaat_ya_persen' => 'Persentase penerima manfaat',
            'penerima_manfaat_tidak' => 'Jumlah responden bukan penerima manfaat',
            'penerima_manfaat_tidak_persen' => 'Persentase bukan penerima manfaat',
        ],
        'Program & C1' => [
            'responden_tahu_program' => 'Jumlah responden yang mencentang minimal satu program di A8',
            'c1_tahu' => 'Jumlah responden yang tahu ada program PPM di desanya (C1)',
            'c1_tahu_persen' => 'Persentase C1 "Tahu"',
            'c1_tidak_tahu' => 'Jumlah responden C1 "Tidak Tahu"',
            'c1_tidak_tahu_persen' => 'Persentase C1 "Tidak Tahu"',
        ],
    ];

    public const TABEL = [
        'unsur_kode' => ['judul' => 'Nilai per unsur (B1–B9)', 'kolom' => [
            'unsur_kode' => 'Kode unsur (B1…B9)', 'unsur_nama' => 'Nama unsur', 'unsur_pertanyaan' => 'Teks pertanyaan',
            'unsur_n' => 'Jumlah jawaban', 'unsur_nrr' => 'NRR (1–4)', 'unsur_nilai' => 'Nilai (NRR × 25)',
            'unsur_mutu' => 'Mutu', 'unsur_kinerja' => 'Kinerja',
        ]],
        'urut_no' => ['judul' => 'Unsur diurutkan dari NRR tertinggi', 'kolom' => [
            'urut_no' => 'Peringkat', 'urut_kode' => 'Kode unsur', 'urut_nama' => 'Nama unsur',
            'urut_nrr' => 'NRR', 'urut_nilai' => 'Nilai', 'urut_mutu' => 'Mutu',
        ]],
        'rendah_no' => ['judul' => 'Tiga unsur dengan NRR terendah', 'kolom' => [
            'rendah_no' => 'Urutan', 'rendah_kode' => 'Kode unsur', 'rendah_nama' => 'Nama unsur',
            'rendah_nrr' => 'NRR', 'rendah_nilai' => 'Nilai', 'rendah_mutu' => 'Mutu',
        ]],
        'dist_kode' => ['judul' => 'Sebaran jawaban per unsur', 'kolom' => [
            'dist_kode' => 'Kode unsur', 'dist_nama' => 'Nama unsur',
            'dist_n4' => 'Jumlah jawaban nilai 4', 'dist_n3' => 'Jumlah jawaban nilai 3',
            'dist_n2' => 'Jumlah jawaban nilai 2', 'dist_n1' => 'Jumlah jawaban nilai 1',
            'dist_puas_persen' => 'Persentase jawaban nilai 3–4',
        ]],
        'mutu_huruf' => ['judul' => 'Tabel mutu pelayanan', 'kolom' => [
            'mutu_huruf' => 'Mutu (A–D)', 'mutu_rentang' => 'Rentang nilai IKM', 'mutu_kinerja' => 'Kinerja',
        ]],
        'jk_label' => ['judul' => 'Jenis kelamin (A5)', 'kolom' => [
            'jk_label' => 'Jenis kelamin', 'jk_n' => 'Jumlah', 'jk_persen' => 'Persentase',
        ]],
        'usia_kelompok' => ['judul' => 'Kelompok usia (A4)', 'kolom' => [
            'usia_kelompok' => 'Kelompok usia', 'usia_n' => 'Jumlah', 'usia_persen' => 'Persentase',
        ]],
        'pekerjaan_nama' => ['judul' => 'Pekerjaan (A6)', 'kolom' => [
            'pekerjaan_nama' => 'Pekerjaan', 'pekerjaan_n' => 'Jumlah', 'pekerjaan_persen' => 'Persentase',
        ]],
        'tempat_nama' => ['judul' => 'Desa/tempat (A2) yang punya kuesioner', 'kolom' => [
            'tempat_nama' => 'Desa/tempat', 'tempat_perusahaan' => 'Perusahaan pembina', 'tempat_n' => 'Jumlah responden',
            'tempat_persen' => 'Persentase', 'tempat_ikm' => 'Nilai IKM', 'tempat_mutu' => 'Mutu',
        ]],
        'rekap_perusahaan' => ['judul' => 'Rekap per perusahaan', 'kolom' => [
            'rekap_perusahaan' => 'Perusahaan', 'rekap_perusahaan_kode' => 'Kode', 'rekap_perusahaan_n' => 'Jumlah responden',
            'rekap_perusahaan_ikm' => 'Nilai IKM', 'rekap_perusahaan_mutu' => 'Mutu', 'rekap_perusahaan_kinerja' => 'Kinerja',
        ]],
        'rdp_perusahaan' => ['judul' => 'Rekap per desa per perusahaan (yang punya kuesioner)', 'kolom' => [
            'rdp_perusahaan' => 'Perusahaan (kode)', 'rdp_desa' => 'Desa/tempat', 'rdp_n' => 'Jumlah responden',
            'rdp_ikm' => 'Nilai IKM', 'rdp_mutu' => 'Mutu',
        ]],
        'program_nama' => ['judul' => 'Program yang diketahui (A8, per kategori)', 'kolom' => [
            'program_nama' => 'Program (kategori)', 'program_n' => 'Jumlah responden', 'program_persen' => 'Persentase dari responden',
        ]],
        'rincian_nama' => ['judul' => 'Rincian program yang diketahui (A8)', 'kolom' => [
            'rincian_nama' => 'Rincian program', 'rincian_program' => 'Program (kategori)', 'rincian_n' => 'Jumlah responden',
        ]],
        'keluhan_kode' => ['judul' => 'Alasan jawaban bernilai 1–2 (masukan/keluhan)', 'kolom' => [
            'keluhan_kode' => 'Kode unsur', 'keluhan_unsur' => 'Nama unsur', 'keluhan_jawaban' => 'Jawaban',
            'keluhan_alasan' => 'Alasan responden', 'keluhan_desa' => 'Desa/tempat', 'keluhan_perusahaan' => 'Perusahaan',
            'keluhan_tanggal' => 'Tanggal', 'keluhan_nama' => 'Nama responden',
        ]],
        'c1_jawaban' => ['judul' => 'Isian C1 (program paling disukai / alasan tidak tahu)', 'kolom' => [
            'c1_jawaban' => 'Jawaban C1', 'c1_isian' => 'Isian responden', 'c1_desa' => 'Desa/tempat',
            'c1_perusahaan' => 'Perusahaan', 'c1_nama' => 'Nama responden',
        ]],
        'kues_kode' => ['judul' => 'Lampiran: daftar pertanyaan kuesioner', 'kolom' => [
            'kues_kode' => 'Kode pertanyaan', 'kues_pertanyaan' => 'Pertanyaan', 'kues_pilihan' => 'Pilihan jawaban',
        ]],
        'resp_no' => ['judul' => 'Lampiran: data responden', 'kolom' => [
            'resp_no' => 'Nomor', 'resp_tanggal' => 'Tanggal', 'resp_perusahaan' => 'Perusahaan', 'resp_desa' => 'Desa/tempat',
            'resp_jk' => 'Jenis kelamin', 'resp_usia' => 'Usia', 'resp_pekerjaan' => 'Pekerjaan',
            'resp_penerima' => 'Penerima manfaat', 'resp_ikm' => 'Nilai IKM responden', 'resp_nama' => 'Nama responden',
            'resp_inisial' => 'Inisial nama',
        ]],
    ];

    public const GAMBAR = [
        'grafik_nrr' => 'Grafik NRR B1–B9 (skala 1–4)',
        'grafik_jenis_kelamin' => 'Grafik jenis kelamin',
        'grafik_usia' => 'Grafik kelompok usia',
        'grafik_program' => 'Grafik program yang diketahui (A8)',
        'grafik_perusahaan' => 'Grafik nilai IKM per perusahaan',
    ];

    public function __construct(private IkmLaporan $laporan) {}

    /** Penanda teks per grup, ditambah penanda per unsur (nama_b1, nrr_b1, nilai_b1, …). */
    public static function teks(): array
    {
        $perUnsur = [];
        foreach (IkmKuesioner::unsur() as $no => $u) {
            $kode = strtolower($u['kode']);
            $perUnsur["nama_{$kode}"] = "Nama unsur {$u['kode']} ({$u['nama']})";
            $perUnsur["nrr_{$kode}"] = "NRR unsur {$u['kode']}";
            $perUnsur["nilai_{$kode}"] = "Nilai (NRR × 25) unsur {$u['kode']}";
            $perUnsur["mutu_{$kode}"] = "Mutu unsur {$u['kode']}";
        }

        return self::TEKS + ['Per unsur' => $perUnsur];
    }

    /** Semua nama penanda yang dikenali. */
    public static function semuaNama(): array
    {
        $nama = [];
        foreach (self::teks() as $grup) {
            $nama = array_merge($nama, array_keys($grup));
        }
        foreach (self::TABEL as $t) {
            $nama = array_merge($nama, array_keys($t['kolom']));
        }

        return array_merge($nama, array_keys(self::GAMBAR));
    }

    /** Kunci tabel tempat sebuah penanda kolom berada (null bila bukan kolom tabel). */
    public static function tabelDari(string $penanda): ?string
    {
        foreach (self::TABEL as $kunci => $t) {
            if (array_key_exists($penanda, $t['kolom'])) {
                return $kunci;
            }
        }

        return null;
    }

    /**
     * @return array{teks: array<string,string>, tabel: array<string, array<int, array<string,string>>>, gambar: array<string, array<string,float|null>>}
     */
    public function isi(array $f): array
    {
        $r = $this->laporan->build($f);
        $n = $r['jumlah'];
        $ikm = $r['ikm'];
        $unsur = array_values($ikm['unsur']);
        $persen = fn (int $x) => $n ? self::angka($x / $n * 100, 1) . '%' : '-';

        $q = fn () => $this->laporan->query($f);
        $tanggal = $q()->selectRaw('MIN(k.tanggal) as awal, MAX(k.tanggal) as akhir')->first();
        $sumber = $q()->selectRaw('k.sumber_input as s, COUNT(*) as n')->groupBy('k.sumber_input')->pluck('n', 's')->all();

        $adaNrr = array_values(array_filter($unsur, fn ($u) => $u['nrr'] !== null));
        $urut = $adaNrr;
        usort($urut, fn ($a, $b) => [$b['nrr'], $a['no']] <=> [$a['nrr'], $b['no']]);
        $tinggi = $urut[0] ?? null;
        $rendah = $urut ? $urut[count($urut) - 1] : null;
        $rendahList = array_slice(array_reverse($urut), 0, 3);

        $mutu = $ikm['mutu'];
        $jk = $r['profil']['jenis_kelamin'];
        $pm = $r['profil']['penerima_manfaat'];
        $c1 = $r['c1']['opsi'];
        $perhitungan = IkmKuesioner::raw()['perhitungan_ikm'] ?? [];
        $jumlahNegatif = array_sum(array_map(fn ($u) => count($u['alasan']), $unsur));

        $teks = [
            'perusahaan' => $r['filter']['perusahaan_nama'],
            'perusahaan_kode' => (string) ($f['perusahaan'] ?? ''),
            'desa' => $r['filter']['desa_nama'],
            'periode' => $r['filter']['periode'],
            'tahun' => is_int($f['tahun']) ? (string) $f['tahun'] : '',
            'tanggal_cetak' => $r['dibuat'],
            'jumlah_responden' => self::angka($n),
            'jumlah_tempat' => self::angka((int) $q()->distinct()->count('k.desa_id')),
            'jumlah_perusahaan' => self::angka((int) $q()->distinct()->count('k.perusahaan_kode')),
            'tanggal_survei_awal' => self::tanggal($tanggal?->awal),
            'tanggal_survei_akhir' => self::tanggal($tanggal?->akhir),
            'responden_survei_online' => self::angka((int) ($sumber['survei'] ?? 0)),
            'responden_input_petugas' => self::angka((int) ($sumber['input_admin'] ?? 0)),
            'jumlah_unsur' => (string) count($unsur),
            'skala_penilaian' => (string) ($perhitungan['skala'] ?? ''),
            'rumus_ikm' => (string) ($perhitungan['nilai_ikm'] ?? ''),
            'nilai_ikm' => self::angka($ikm['nilai'], 2),
            'rata_nrr' => self::angka($ikm['rata_nrr'], 3),
            'mutu' => $mutu['mutu'] ?? '-',
            'kinerja' => $mutu['kinerja'] ?? '-',
            'unsur_tertinggi' => $tinggi ? "{$tinggi['kode']} {$tinggi['nama']}" : '-',
            'unsur_tertinggi_nrr' => self::angka($tinggi['nrr'] ?? null, 3),
            'unsur_tertinggi_nilai' => self::angka($tinggi['nilai'] ?? null, 2),
            'unsur_terendah' => $rendah ? "{$rendah['kode']} {$rendah['nama']}" : '-',
            'unsur_terendah_nrr' => self::angka($rendah['nrr'] ?? null, 3),
            'unsur_terendah_nilai' => self::angka($rendah['nilai'] ?? null, 2),
            'jumlah_jawaban_negatif' => self::angka($jumlahNegatif),
            'laki_laki' => self::angka($jk['Laki Laki'] ?? 0),
            'laki_laki_persen' => $persen($jk['Laki Laki'] ?? 0),
            'perempuan' => self::angka($jk['Perempuan'] ?? 0),
            'perempuan_persen' => $persen($jk['Perempuan'] ?? 0),
            'usia_rata' => self::angka($r['profil']['usia']['rata'], 1),
            'usia_min' => self::angka($r['profil']['usia']['min']),
            'usia_max' => self::angka($r['profil']['usia']['max']),
            'penerima_manfaat_ya' => self::angka($pm['Ya']),
            'penerima_manfaat_ya_persen' => $persen($pm['Ya']),
            'penerima_manfaat_tidak' => self::angka($pm['Tidak']),
            'penerima_manfaat_tidak_persen' => $persen($pm['Tidak']),
            'responden_tahu_program' => self::angka($r['program']['responden_memilih']),
            'c1_tahu' => self::angka($c1[IkmKuesioner::C1_TAHU]['n'] ?? 0),
            'c1_tahu_persen' => $persen($c1[IkmKuesioner::C1_TAHU]['n'] ?? 0),
            'c1_tidak_tahu' => self::angka($c1[IkmKuesioner::C1_TIDAK_TAHU]['n'] ?? 0),
            'c1_tidak_tahu_persen' => $persen($c1[IkmKuesioner::C1_TIDAK_TAHU]['n'] ?? 0),
        ];

        foreach ($unsur as $u) {
            $kode = strtolower($u['kode']);
            $teks["nama_{$kode}"] = $u['nama'];
            $teks["nrr_{$kode}"] = self::angka($u['nrr'], 3);
            $teks["nilai_{$kode}"] = self::angka($u['nilai'], 2);
            $teks["mutu_{$kode}"] = $u['mutu']['mutu'] ?? '-';
        }

        $tabel = [];
        $tabel['unsur_kode'] = array_map(fn ($u) => [
            'unsur_kode' => $u['kode'], 'unsur_nama' => $u['nama'], 'unsur_pertanyaan' => $u['teks'],
            'unsur_n' => self::angka($u['n']), 'unsur_nrr' => self::angka($u['nrr'], 3), 'unsur_nilai' => self::angka($u['nilai'], 2),
            'unsur_mutu' => $u['mutu']['mutu'] ?? '-', 'unsur_kinerja' => $u['mutu']['kinerja'] ?? '-',
        ], $unsur);
        $tabel['urut_no'] = array_map(fn ($u, $i) => [
            'urut_no' => (string) ($i + 1), 'urut_kode' => $u['kode'], 'urut_nama' => $u['nama'],
            'urut_nrr' => self::angka($u['nrr'], 3), 'urut_nilai' => self::angka($u['nilai'], 2), 'urut_mutu' => $u['mutu']['mutu'] ?? '-',
        ], $urut, array_keys($urut));
        $tabel['rendah_no'] = array_map(fn ($u, $i) => [
            'rendah_no' => (string) ($i + 1), 'rendah_kode' => $u['kode'], 'rendah_nama' => $u['nama'],
            'rendah_nrr' => self::angka($u['nrr'], 3), 'rendah_nilai' => self::angka($u['nilai'], 2), 'rendah_mutu' => $u['mutu']['mutu'] ?? '-',
        ], $rendahList, array_keys($rendahList));
        $tabel['dist_kode'] = array_map(function ($u) {
            $d = array_column($u['distribusi'], 'n', 'nilai');
            $puas = ($d[4] ?? 0) + ($d[3] ?? 0);

            return [
                'dist_kode' => $u['kode'], 'dist_nama' => $u['nama'],
                'dist_n4' => self::angka($d[4] ?? 0), 'dist_n3' => self::angka($d[3] ?? 0),
                'dist_n2' => self::angka($d[2] ?? 0), 'dist_n1' => self::angka($d[1] ?? 0),
                'dist_puas_persen' => $u['n'] ? self::angka($puas / $u['n'] * 100, 1) . '%' : '-',
            ];
        }, $unsur);
        $tabel['mutu_huruf'] = array_map(fn ($m) => [
            'mutu_huruf' => $m['mutu'], 'mutu_rentang' => $m['rentang'], 'mutu_kinerja' => $m['kinerja'],
        ], $r['mutu_tabel']);
        $tabel['jk_label'] = self::sebaran($jk, $n, 'jk_label', 'jk_n', 'jk_persen');
        $tabel['usia_kelompok'] = self::sebaran($r['profil']['kelompok_usia'], $n, 'usia_kelompok', 'usia_n', 'usia_persen');
        $tabel['pekerjaan_nama'] = self::sebaran($r['profil']['pekerjaan'], $n, 'pekerjaan_nama', 'pekerjaan_n', 'pekerjaan_persen');
        $tabel['tempat_nama'] = array_values(array_map(fn ($d) => [
            'tempat_nama' => $d['desa'], 'tempat_perusahaan' => $d['perusahaan'], 'tempat_n' => self::angka($d['n']),
            'tempat_persen' => $n ? self::angka($d['n'] / $n * 100, 1) . '%' : '-',
            'tempat_ikm' => self::angka($d['ikm'], 2), 'tempat_mutu' => $d['mutu']['mutu'] ?? '-',
        ], array_filter($r['rekap']['per_desa'], fn ($d) => $d['n'] > 0)));
        $tabel['rekap_perusahaan'] = array_map(fn ($p) => [
            'rekap_perusahaan' => $p['perusahaan'], 'rekap_perusahaan_kode' => $p['perusahaan_kode'], 'rekap_perusahaan_n' => self::angka($p['n']),
            'rekap_perusahaan_ikm' => self::angka($p['ikm'], 2), 'rekap_perusahaan_mutu' => $p['mutu']['mutu'] ?? '-',
            'rekap_perusahaan_kinerja' => $p['mutu']['kinerja'] ?? '-',
        ], $r['rekap']['per_perusahaan']);
        $tabel['rdp_perusahaan'] = array_values(array_map(fn ($d) => [
            'rdp_perusahaan' => $d['perusahaan_kode'], 'rdp_desa' => $d['desa'], 'rdp_n' => self::angka($d['n']),
            'rdp_ikm' => self::angka($d['ikm'], 2), 'rdp_mutu' => $d['mutu']['mutu'] ?? '-',
        ], array_filter($r['rekap']['per_desa_perusahaan'], fn ($d) => $d['n'] > 0)));
        $tabel['program_nama'] = self::sebaran($r['program']['kategori_dipilih'], $n, 'program_nama', 'program_n', 'program_persen');
        $tabel['rincian_nama'] = array_map(fn ($x) => [
            'rincian_nama' => $x['nama'], 'rincian_program' => $x['kategori'], 'rincian_n' => self::angka($x['n']),
        ], $r['program']['rincian']);
        $tabel['keluhan_kode'] = [];
        foreach ($unsur as $u) {
            foreach ($u['alasan'] as $a) {
                $tabel['keluhan_kode'][] = [
                    'keluhan_kode' => $u['kode'], 'keluhan_unsur' => $u['nama'], 'keluhan_jawaban' => (string) $a['jawaban'],
                    'keluhan_alasan' => (string) $a['alasan'], 'keluhan_desa' => $a['desa'], 'keluhan_perusahaan' => (string) $a['perusahaan'],
                    'keluhan_tanggal' => self::tanggal($a['tanggal']), 'keluhan_nama' => (string) $a['nama'],
                ];
            }
        }
        $tabel['c1_jawaban'] = [];
        foreach ($c1 as $jawaban => $o) {
            foreach ($o['jawaban'] as $x) {
                $tabel['c1_jawaban'][] = [
                    'c1_jawaban' => (string) $jawaban, 'c1_isian' => (string) $x['isian'], 'c1_desa' => $x['desa'],
                    'c1_perusahaan' => (string) $x['perusahaan'], 'c1_nama' => (string) $x['nama'],
                ];
            }
        }
        $tabel['kues_kode'] = self::kuesioner();
        $tabel['resp_no'] = $this->responden($f);

        $gambar = [
            'grafik_nrr' => [
                'data' => array_combine(array_map(fn ($u) => "{$u['kode']} {$u['nama']}", $unsur), array_column($unsur, 'nrr')),
                'max' => 4.0, 'desimal' => 2, 'satuan' => '',
            ],
            'grafik_jenis_kelamin' => ['data' => $jk, 'max' => null, 'desimal' => 0, 'satuan' => ''],
            'grafik_usia' => ['data' => $r['profil']['kelompok_usia'], 'max' => null, 'desimal' => 0, 'satuan' => ''],
            'grafik_program' => ['data' => $r['program']['kategori_dipilih'], 'max' => null, 'desimal' => 0, 'satuan' => ''],
            'grafik_perusahaan' => [
                'data' => array_combine(array_column($r['rekap']['per_perusahaan'], 'perusahaan_kode'), array_column($r['rekap']['per_perusahaan'], 'ikm')),
                'max' => 100.0, 'desimal' => 2, 'satuan' => '',
            ],
        ];

        return ['teks' => $teks, 'tabel' => $tabel, 'gambar' => $gambar];
    }

    /** Lampiran kuesioner: A1–A8, B1–B9, C1 dari daftar pertanyaan. */
    private static function kuesioner(): array
    {
        $baris = [];
        foreach (IkmKuesioner::raw()['bagian'] ?? [] as $bagian) {
            foreach ($bagian['pertanyaan'] as $q) {
                $opsi = collect($q['opsi'] ?? [])->map(function ($o) {
                    if (is_array($o)) {
                        if (isset($o['label'], $o['nilai']) && is_int($o['nilai'])) {
                            return "{$o['label']} ({$o['nilai']})";
                        }
                        $teks = $o['label'] ?? $o['nilai'] ?? '';

                        return isset($o['label_lanjutan']) ? "{$teks} → {$o['label_lanjutan']}" : $teks;
                    }

                    return $o;
                })->filter()->implode('; ');
                $baris[] = [
                    'kues_kode' => $bagian['kode'] . ($q['id'] ?? ''),
                    'kues_pertanyaan' => (string) (($q['teks'] ?? '') ?: ($q['label'] ?? str_replace('_', ' ', $q['nama_field'] ?? ''))),
                    'kues_pilihan' => $opsi !== '' ? $opsi : self::tipe($q['tipe'] ?? ''),
                ];
            }
        }

        return $baris;
    }

    private static function tipe(string $tipe): string
    {
        return match ($tipe) {
            'teks' => 'Isian teks',
            'angka' => 'Isian angka',
            'pilihan_tunggal' => 'Pilih satu (daftar dari master data)',
            default => str_replace('_', ' ', $tipe),
        };
    }

    private function responden(array $f): array
    {
        $rows = $this->laporan->query($f)->orderBy('k.tanggal')->orderBy('k.id')
            ->get(['k.id', 'k.tanggal', 'k.perusahaan_kode', 'k.desa_id', 'k.jenis_kelamin', 'k.usia', 'k.pekerjaan', 'k.penerima_manfaat', 'k.nama_responden']);
        $nilai = DB::table('ppm_kuesioner_jawaban')->whereIn('kuesioner_id', $this->laporan->query($f)->select('k.id'))
            ->selectRaw('kuesioner_id, AVG(nilai) as rata, COUNT(*) as n')->groupBy('kuesioner_id')->get()->keyBy('kuesioner_id');

        return $rows->values()->map(fn ($k, $i) => [
            'resp_no' => (string) ($i + 1),
            'resp_tanggal' => self::tanggal($k->tanggal),
            'resp_perusahaan' => $k->perusahaan_kode,
            'resp_desa' => IkmMaster::namaDesa((int) $k->desa_id),
            'resp_jk' => $k->jenis_kelamin,
            'resp_usia' => (string) $k->usia,
            'resp_pekerjaan' => $k->pekerjaan,
            'resp_penerima' => $k->penerima_manfaat ? 'Ya' : 'Tidak',
            'resp_ikm' => isset($nilai[$k->id]) && (int) $nilai[$k->id]->n === 9 ? self::angka((float) $nilai[$k->id]->rata * 25, 2) : '-',
            'resp_nama' => $k->nama_responden,
            'resp_inisial' => self::inisial($k->nama_responden),
        ])->all();
    }

    private static function sebaran(array $data, int $n, string $kLabel, string $kN, string $kPersen): array
    {
        $out = [];
        foreach ($data as $label => $x) {
            $out[] = [$kLabel => (string) $label, $kN => self::angka((int) $x), $kPersen => $n ? self::angka($x / $n * 100, 1) . '%' : '-'];
        }

        return $out;
    }

    public static function angka(int|float|null $v, int $desimal = 0): string
    {
        return $v === null ? '-' : number_format((float) $v, $desimal, ',', '.');
    }

    private static function tanggal(?string $v): string
    {
        return $v ? Carbon::parse($v)->locale('id')->translatedFormat('j F Y') : '-';
    }

    private static function inisial(?string $nama): string
    {
        $kata = preg_split('/\s+/', trim((string) $nama), -1, PREG_SPLIT_NO_EMPTY);

        return implode('', array_map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)) . '.', $kata)) ?: '-';
    }
}
