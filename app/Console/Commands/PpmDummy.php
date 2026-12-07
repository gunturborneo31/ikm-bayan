<?php

namespace App\Console\Commands;

use App\Services\KuesionerService;
use App\Support\IkmKuesioner;
use App\Support\IkmMaster;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Data dummy kuesioner IKM v2 untuk uji tampilan & laporan.
 *
 * Mengikuti alur form: perusahaan -> desa binaannya -> identitas -> A8 dari
 * pilihan program desa itu -> B1-B9 (alasan untuk jawaban negatif) -> C1.
 * Setiap kuesioner disimpan lewat KuesionerService (validasi sama dengan form)
 * dan ditandai sumber_input = "dummy" sehingga mudah dihapus.
 *
 *   php artisan ppm:dummy                 buat ulang dummy (tahun berjalan)
 *   php artisan ppm:dummy --tahun=2026    tahun tertentu (boleh diulang)
 *   php artisan ppm:dummy --hapus         hapus semua data dummy
 */
class PpmDummy extends Command
{
    protected $signature = 'ppm:dummy {--tahun=* : Tahun data dummy} {--hapus : Hapus semua data dummy saja}';

    protected $description = 'Buat (atau hapus) data dummy kuesioner IKM PPM v2';

    /** Penanda dummy format lama (survey_responses.responden_uuid). */
    public const PREFIX = 'dummy-';

    private const NAMA_DEPAN = ['Agus', 'Budi', 'Dewi', 'Eka', 'Fitri', 'Hendra', 'Indah', 'Joko', 'Kartini', 'Lestari', 'Made', 'Nur', 'Oktavia', 'Putri', 'Rahmat', 'Siti', 'Taufik', 'Udin', 'Wati', 'Yohanes', 'Yuliana', 'Rudi', 'Maria', 'Simon', 'Lusia', 'Antonius', 'Rina', 'Dedi', 'Sri', 'Hasan'];
    private const NAMA_BELAKANG = ['Saputra', 'Lestari', 'Pratama', 'Wulandari', 'Hidayat', 'Ningsih', 'Kurniawan', 'Sari', 'Setiawan', 'Rahayu', 'Ladung', 'Jalung', 'Ngau', 'Lawing', 'Bilung', 'Anyeq', 'Hasanah', 'Gunawan'];
    private const PEKERJAAN = ['Petani' => 30, 'Nelayan' => 8, 'Ibu Rumah Tangga' => 18, 'Wiraswasta' => 12, 'Guru' => 6, 'Pelajar' => 6, 'Aparat Desa' => 6, 'Karyawan Swasta' => 10, 'Buruh' => 4];

    private const ALASAN = [
        'Program belum menjangkau semua warga.',
        'Informasinya terlambat sampai ke kami.',
        'Pelaksanaannya tidak sesuai jadwal yang disampaikan.',
        'Manfaatnya baru terasa sebentar, setelah itu berhenti.',
        'Pendamping jarang datang ke desa.',
        'Persyaratan ikut program sulit dipenuhi.',
        'Belum ada perubahan pada penghasilan keluarga.',
    ];
    private const DISUKAI = ['Beasiswa untuk anak sekolah', 'Pengobatan gratis', 'Perbaikan jalan desa', 'Program air bersih', 'Pelatihan keterampilan', 'Bantuan untuk acara adat', 'Program makanan tambahan balita'];
    private const TIDAK_TAHU = ['Tidak pernah ada sosialisasi di dusun kami.', 'Jarang ikut pertemuan desa.', 'Baru pindah ke desa ini.', 'Tidak ada pengumuman di balai desa.'];

    /** Rata-rata nilai (1-4) per perusahaan, agar IKM antarperusahaan berbeda. */
    private const RATA_PERUSAHAAN = ['BT' => 3.30, 'FSP' => 3.15, 'TA' => 3.50, 'TJ' => 2.95];

    /** Selisih per unsur B1..B9. */
    private const SELISIH_UNSUR = [1 => 0.05, 2 => 0.0, 3 => -0.25, 4 => -0.35, 5 => 0.05, 6 => -0.10, 7 => 0.25, 8 => -0.05, 9 => 0.15];

    public function handle(KuesionerService $service): int
    {
        $hapus = DB::table('ppm_kuesioner')->where('sumber_input', 'dummy')->delete();
        $this->info("Kuesioner dummy dihapus: {$hapus}.");
        if ($this->option('hapus')) {
            $lama = DB::table('survey_responses')->where('responden_uuid', 'like', self::PREFIX . '%')->delete();
            $this->info("Penilaian dummy format lama dihapus: {$lama} baris.");

            return self::SUCCESS;
        }

        if (! IkmMaster::isReady()) {
            $this->error('Master IKM v2 belum ada. Jalankan: php artisan ikm:master');

            return self::FAILURE;
        }

        $tahunIni = (int) date('Y');
        $daftarTahun = array_map('intval', $this->option('tahun')) ?: [$tahunIni];
        mt_srand(20261207); // hasil sama setiap dijalankan

        $total = 0;
        foreach ($daftarTahun as $tahun) {
            $n = $this->buatTahun($service, $tahun, $tahun === $tahunIni);
            $this->line("  {$tahun}: {$n} kuesioner");
            $total += $n;
        }
        $this->info("Selesai: {$total} kuesioner dummy dibuat. Hapus kapan saja dengan: php artisan ppm:dummy --hapus");

        return self::SUCCESS;
    }

    private function buatTahun(KuesionerService $service, int $tahun, bool $tahunBerjalan): int
    {
        $akhir = $tahunBerjalan ? Carbon::today() : Carbon::create($tahun, 12, 31);
        $awal = Carbon::create($tahun, 1, 2);
        $unsur = IkmKuesioner::unsur();
        $jumlah = 0;

        // Responden per desa; sebagian mengisi untuk lebih dari satu perusahaan di desanya
        $respondenDesa = [];
        foreach (IkmMaster::perusahaan() as $kode => $nama) {
            foreach (IkmMaster::desaPerusahaan($kode) as $desaId => $desa) {
                $offsetDesa = mt_rand(-20, 20) / 100;
                $kali = $tahunBerjalan ? mt_rand(3, 7) : mt_rand(2, 4);
                for ($i = 0; $i < $kali; $i++) {
                    $pakaiUlang = ! empty($respondenDesa[$desaId]) && mt_rand(1, 100) <= 30;
                    $identitas = $pakaiUlang ? $respondenDesa[$desaId][array_rand($respondenDesa[$desaId])] : $this->identitas();
                    $respondenDesa[$desaId][] = $identitas;

                    // A8: sebagian kategori & rincian yang ada di desa itu
                    $kategori = $rincian = [];
                    foreach (IkmMaster::pilihanProgram($kode, $desaId) as $kat => $items) {
                        if (mt_rand(1, 100) <= 55) {
                            $kategori[] = $kat;
                            foreach (array_keys($items) as $rid) {
                                if (mt_rand(1, 100) <= 60) {
                                    $rincian[] = $rid;
                                }
                            }
                        }
                    }

                    $input = $identitas + [
                        'perusahaan_kode' => $kode,
                        'desa_id' => $desaId,
                        'kategori' => $kategori,
                        'rincian' => $rincian,
                        'tanggal' => Carbon::createFromTimestamp(mt_rand($awal->timestamp, $akhir->timestamp))->format('Y-m-d'),
                    ];
                    $rata = self::RATA_PERUSAHAAN[$kode] + $offsetDesa;
                    foreach ($unsur as $no => $u) {
                        $nilai = $this->skor($rata + self::SELISIH_UNSUR[$no]);
                        $input["b{$no}"] = $nilai;
                        $label = IkmKuesioner::labelJawaban($no, $nilai);
                        $input["b{$no}_alasan"] = IkmKuesioner::butuhAlasan($no, $label) ? self::ALASAN[array_rand(self::ALASAN)] : null;
                    }
                    $tahu = $kategori || mt_rand(1, 100) <= 70;
                    $input['c1'] = $tahu ? IkmKuesioner::C1_TAHU : IkmKuesioner::C1_TIDAK_TAHU;
                    $input['c1_isian'] = $tahu ? self::DISUKAI[array_rand(self::DISUKAI)] : self::TIDAK_TAHU[array_rand(self::TIDAK_TAHU)];

                    $service->save($service->validate($input, true), null, ['sumber_input' => 'dummy']);
                    $jumlah++;
                }
            }
        }

        return $jumlah;
    }

    private function identitas(): array
    {
        return [
            'nama_responden' => self::NAMA_DEPAN[array_rand(self::NAMA_DEPAN)] . ' ' . self::NAMA_BELAKANG[array_rand(self::NAMA_BELAKANG)],
            'usia' => mt_rand(17, 72),
            'jenis_kelamin' => $this->pilih(array_combine(IkmKuesioner::jenisKelamin(), [55, 45])),
            'pekerjaan' => $this->pilih(self::PEKERJAAN),
            'penerima_manfaat' => $this->pilih(['Ya' => 45, 'Tidak' => 55]),
        ];
    }

    /** Nilai 1-4 di sekitar rata-rata (sebaran normal sederhana). */
    private function skor(float $rata): int
    {
        $acak = (mt_rand() / mt_getrandmax() + mt_rand() / mt_getrandmax() + mt_rand() / mt_getrandmax() - 1.5) * 0.9;

        return (int) max(1, min(4, round($rata + $acak)));
    }

    /** Pilih kunci secara acak berbobot. */
    private function pilih(array $bobot)
    {
        $r = mt_rand(1, array_sum($bobot));
        foreach ($bobot as $kunci => $b) {
            if (($r -= $b) <= 0) {
                return $kunci;
            }
        }

        return array_key_first($bobot);
    }
}
