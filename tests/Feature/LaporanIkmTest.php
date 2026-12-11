<?php

namespace Tests\Feature;

use App\Services\IkmLaporan;
use App\Services\KuesionerService;
use App\Support\IkmKuesioner;
use App\Support\IkmMaster;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Laporan IKM v2: rumus NRR/IKM, mutu, profil, A8, C1, rekap dan ekspor.
 * Data uji dibuat di tahun 2001 agar tidak tercampur data lain; di-rollback setelah tiap test.
 */
class LaporanIkmTest extends TestCase
{
    use DatabaseTransactions;

    private const TAHUN = 2001;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withSession(['user_id' => 1, 'keterangan' => 'admin']);
        IkmMaster::flush();
        if (! IkmMaster::isReady()) {
            $this->markTestSkipped('Master IKM v2 belum diimpor (php artisan ikm:master).');
        }
    }

    private function buat(string $kode, string $desa, array $nilai, array $extra = []): void
    {
        $service = app(KuesionerService::class);
        $input = [
            'tanggal' => self::TAHUN . '-06-01',
            'perusahaan_kode' => $kode,
            'desa_id' => (int) DB::table('ppm_desa')->where('nama', $desa)->value('id'),
            'nama_responden' => 'Lap ' . uniqid(),
            'usia' => 45,
            'jenis_kelamin' => 'Laki Laki',
            'pekerjaan' => 'Petani',
            'penerima_manfaat' => 'Ya',
            'c1' => 'Tahu',
            'c1_isian' => 'Beasiswa',
        ];
        foreach (range(1, 9) as $i) {
            $input["b{$i}"] = $nilai[$i - 1];
            $input["b{$i}_alasan"] = $nilai[$i - 1] <= 2 ? "Alasan {$i}" : null;
        }
        $service->save($service->validate(array_merge($input, $extra), true), null, ['sumber_input' => 'dummy']);
    }

    private function laporan(array $query): array
    {
        $l = app(IkmLaporan::class);

        return $l->build($l->filter(Request::create('/laporan-ikm', 'GET', $query + ['tahun' => self::TAHUN])));
    }

    public function test_tahun_bawaan_saat_tahun_baru_belum_ada_data(): void
    {
        // 5 Januari tahun berikutnya: belum ada kuesioner tahun itu -> tampilkan tahun terakhir yang ada datanya
        \Illuminate\Support\Carbon::setTestNow((self::TAHUN + 1) . '-01-05 08:00:00');
        try {
            $this->buat('BT', 'Buluq Sen', [4, 4, 4, 4, 4, 4, 4, 4, 4]);
            $l = app(IkmLaporan::class);

            $this->assertSame(self::TAHUN, $l->filter(Request::create('/laporan-ikm'))['tahun']);
            $this->assertSame(self::TAHUN, $l->publikFilter(Request::create('/'))['tahun']);
            $this->assertContains(self::TAHUN + 1, $l->tahunList(), 'tahun berjalan tetap bisa dipilih');

            // Begitu ada kuesioner tahun berjalan, tahun berjalan menjadi bawaan
            $this->buat('BT', 'Buluq Sen', [4, 4, 4, 4, 4, 4, 4, 4, 4], ['tanggal' => (self::TAHUN + 1) . '-01-04']);
            $this->assertSame(self::TAHUN + 1, $l->filter(Request::create('/laporan-ikm'))['tahun']);
            $this->assertSame(self::TAHUN + 1, $l->publikFilter(Request::create('/'))['tahun']);
        } finally {
            \Illuminate\Support\Carbon::setTestNow();
        }
    }

    public function test_desa_nonaktif_hilang_dari_survei_tetapi_tetap_di_laporan(): void
    {
        $this->buat('BT', 'Buluq Sen', [4, 4, 4, 4, 4, 4, 4, 4, 4]);
        $this->buat('BT', 'Kecamatan Tabang', [3, 3, 3, 3, 3, 3, 3, 3, 3]);
        $buluq = (int) DB::table('ppm_desa')->where('nama', 'Buluq Sen')->value('id');
        $kec = (int) DB::table('ppm_desa')->where('nama', 'Kecamatan Tabang')->value('id');
        DB::table('ppm_desa')->whereIn('id', [$buluq, $kec])->update(['is_active' => false]);
        IkmMaster::flush();

        // Survei: tidak bisa dipilih dan ditolak saat disimpan
        $a2 = collect(collect(IkmMaster::forForm()['perusahaan'])->firstWhere('kode', 'BT')['desa'])->pluck('id')->all();
        $this->assertNotContains($buluq, $a2);
        $this->assertNotContains($kec, $a2);
        $this->expectExceptionOnSave(fn () => $this->buat('BT', 'Buluq Sen', [4, 4, 4, 4, 4, 4, 4, 4, 4]));

        // Laporan: tetap bisa disaring (dengan & tanpa perusahaan) dan muncul di rekap per desa
        $this->assertSame(1, $this->laporan(['desa' => $kec])['jumlah']);
        $this->assertSame(1, $this->laporan(['perusahaan' => 'BT', 'desa' => $buluq])['jumlah']);
        $rekap = collect($this->laporan(['perusahaan' => 'BT'])['rekap']['per_desa'])->pluck('desa')->all();
        $this->assertContains('Kecamatan Tabang', $rekap, 'rekap per desa tetap memuat kecamatan nonaktif');
        $this->assertContains('Buluq Sen', $rekap, 'rekap per desa tetap memuat desa nonaktif');
        $res = $this->get('/laporan-ikm?perusahaan=BT&tahun=' . self::TAHUN)->assertOk();
        $this->assertArrayHasKey($kec, $res->viewData('desaOpsi'));
        $this->assertArrayHasKey($buluq, $res->viewData('desaOpsi'));
        $this->assertSame(1, $this->get("/kuesioner?tahun=" . self::TAHUN . "&desa={$kec}")->viewData('page')->total());
        $res->assertSee('Kecamatan Tabang');
    }

    private function expectExceptionOnSave(callable $fn): void
    {
        try {
            $fn();
            $this->fail('Desa nonaktif seharusnya ditolak.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('desa_id', $e->errors());
        }
    }

    public function test_mutu_sesuai_rentang(): void
    {
        $this->assertSame('A', IkmKuesioner::mutu(88.31)['mutu']);
        $this->assertSame('B', IkmKuesioner::mutu(88.30)['mutu']);
        $this->assertSame('B', IkmKuesioner::mutu(76.61)['mutu']);
        $this->assertSame('C', IkmKuesioner::mutu(76.60)['mutu']);
        $this->assertSame('C', IkmKuesioner::mutu(65.00)['mutu']);
        $this->assertSame('D', IkmKuesioner::mutu(64.99)['mutu']);
        $this->assertNull(IkmKuesioner::mutu(null));
    }

    public function test_nrr_ikm_dan_rekap(): void
    {
        // FSP - Abit: semua 4 dan semua 2  -> NRR tiap unsur 3 -> IKM 75 (C)
        $this->buat('FSP', 'Abit', array_fill(0, 9, 4), ['jenis_kelamin' => 'Perempuan', 'usia' => 25, 'rincian' => ['P1.1.1']]);
        $this->buat('FSP', 'Abit', array_fill(0, 9, 2), ['penerima_manfaat' => 'Tidak', 'c1' => 'Tidak Tahu', 'c1_isian' => 'Belum pernah dengar']);
        // TA - Gunung Sari: semua 4 -> IKM 100 (A)
        $this->buat('TA', 'Gunung Sari', array_fill(0, 9, 4), ['kategori' => ['P6.1']]);

        $fsp = $this->laporan(['perusahaan' => 'FSP', 'desa' => DB::table('ppm_desa')->where('nama', 'Abit')->value('id')]);
        $this->assertSame(2, $fsp['jumlah']);
        $this->assertEquals(3.0, $fsp['ikm']['unsur'][1]['nrr']);
        $this->assertEquals(75.0, $fsp['ikm']['nilai']);
        $this->assertSame('C', $fsp['ikm']['mutu']['mutu']);
        $this->assertSame(['Laki Laki' => 1, 'Perempuan' => 1], $fsp['profil']['jenis_kelamin']);
        $this->assertSame(1, $fsp['profil']['kelompok_usia']['Kurang dari 30']);
        $this->assertSame(['Ya' => 1, 'Tidak' => 1], $fsp['profil']['penerima_manfaat']);
        $this->assertSame(1, $fsp['program']['kategori']['Beasiswa']);
        $this->assertSame('P1.1.1', $fsp['program']['rincian'][0]['id']);
        $this->assertSame('Beasiswa', $fsp['program']['rincian'][0]['kategori']);
        $this->assertCount(1, $fsp['ikm']['unsur'][4]['alasan']);
        $this->assertSame(50.0, $fsp['c1']['opsi']['Tahu']['persen']);
        $this->assertSame('Belum pernah dengar', $fsp['c1']['opsi']['Tidak Tahu']['jawaban'][0]['isian']);

        $grup = $this->laporan([]);
        $this->assertSame(3, $grup['jumlah']);
        // NRR tiap unsur (4+2+4)/3 = 3,333 -> IKM 83,33 (B)
        $this->assertEquals(83.33, $grup['ikm']['nilai']);
        $this->assertSame('B', $grup['ikm']['mutu']['mutu']);
        $perPerusahaan = collect($grup['rekap']['per_perusahaan'])->keyBy('perusahaan_kode');
        $this->assertEquals(75.0, $perPerusahaan['FSP']['ikm']);
        $this->assertEquals(100.0, $perPerusahaan['TA']['ikm']);
        $this->assertNull($perPerusahaan['TJ']['ikm']);
        $this->assertEquals(83.33, $grup['rekap']['grup']['ikm']);
        $pasangan = collect($grup['rekap']['per_desa_perusahaan'])->first(fn ($r) => $r['perusahaan_kode'] === 'TA' && $r['desa'] === 'Gunung Sari');
        $this->assertSame(1, $pasangan['n']);
        $gunungSari = collect($grup['rekap']['per_desa'])->firstWhere('desa', 'Gunung Sari');
        $this->assertEquals(100.0, $gunungSari['ikm']);
    }

    public function test_halaman_dan_ekspor(): void
    {
        $this->buat('FSP', 'Abit', array_fill(0, 9, 3));

        $this->get('/laporan-ikm?tahun=' . self::TAHUN)->assertOk()
            ->assertSeeInOrder(['1a. Perusahaan', '2. Profil Responden', '3. Program yang Diketahui', '4. Nilai IKM', '5. Pertanyaan Tambahan', 'Rekap IKM']);

        $excel = $this->get('/laporan-ikm/excel?tahun=' . self::TAHUN)->assertOk();
        $this->assertStringContainsString('.xlsx', $excel->headers->get('content-disposition'));

        $pdf = $this->get('/laporan-ikm/pdf?tahun=' . self::TAHUN)->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $this->get('/kuesioner?tahun=' . self::TAHUN)->assertOk()->assertSee('Data Kuesioner IKM');
    }
}
