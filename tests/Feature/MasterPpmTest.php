<?php

namespace Tests\Feature;

use App\Services\PpmMasterData;
use App\Support\PpmCatalog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Menu Master Data PPM. Semua perubahan database di-rollback setelah tiap test.
 */
class MasterPpmTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->withSession(['user_id' => 1, 'keterangan' => 'admin']);
        PpmCatalog::flush();
    }

    public function test_semua_tab_tampil_dan_sub_jenis_dialihkan(): void
    {
        foreach (['program', 'desa', 'perusahaan', 'json'] as $tab) {
            $this->get("/master-ppm?tab={$tab}")->assertOk()->assertSee('Master Data PPM');
        }
        $this->get('/master-ppm?tab=program')->assertSee(DB::table('ppm_program')->orderBy('urutan')->value('nama'));
        $this->get('/master-ppm?tab=desa')->assertSee('Long Beleh Modang');
        $this->get('/master-ppm/rincian/P5.1.2')->assertOk()->assertSee('Perusahaan pelaksana per tempat');
        $this->get('/sub-jenis')->assertRedirect('/master-ppm');
    }

    public function test_kelola_desa(): void
    {
        $this->post('/master-ppm/desa', ['nama' => 'Desa Uji'])->assertRedirect();
        $id = (int) DB::table('ppm_desa')->where('nama', 'Desa Uji')->value('id');
        $this->assertGreaterThan(0, $id);

        // Nama ganda ditolak
        $this->post('/master-ppm/desa', ['nama' => 'Desa Uji'])->assertSessionHasErrors('nama');

        // Nonaktif -> tidak muncul di survei
        $this->put("/master-ppm/desa/{$id}", ['nama' => 'Desa Uji Baru', 'urutan' => 99, 'is_active' => 0])->assertRedirect();
        PpmCatalog::flush();
        $this->assertArrayNotHasKey($id, PpmCatalog::desa());
        $this->assertSame('Desa Uji Baru', DB::table('ppm_desa')->where('id', $id)->value('nama'));

        // Desa yang dipakai penilaian tidak boleh dihapus
        DB::table('survey_responses')->insert(['tahun' => 2026, 'desa_id' => $id, 'nama' => 'x', 'created_at' => now(), 'updated_at' => now()]);
        $this->delete("/master-ppm/desa/{$id}")->assertSessionHas('error');
        $this->assertTrue(DB::table('ppm_desa')->where('id', $id)->exists());

        DB::table('survey_responses')->where('desa_id', $id)->delete();
        $this->delete("/master-ppm/desa/{$id}")->assertSessionHas('success');
        $this->assertFalse(DB::table('ppm_desa')->where('id', $id)->exists());
    }

    public function test_tambah_rincian_baru_lalu_muncul_di_survei(): void
    {
        // Program langsung (tanpa pilar), ID baru PG1, PG2, ...
        $this->post('/master-ppm/program', ['nama' => 'Program Uji'])->assertSessionHas('success');
        $programId = DB::table('ppm_program')->where('nama', 'Program Uji')->value('id');
        $this->assertSame('PG1', $programId);
        $this->assertSame((int) DB::table('ppm_program')->max('urutan'), (int) DB::table('ppm_program')->where('id', 'PG1')->value('urutan'));

        $this->post('/master-ppm/rincian', ['program_id' => $programId, 'nama' => 'Rincian Uji'])
            ->assertRedirect('/master-ppm/rincian/PG1.1');

        // Aktif tanpa desa pelaksana ditolak
        $this->put('/master-ppm/rincian/PG1.1', ['nama' => 'Rincian Uji', 'is_active' => 1, 'penilai' => ['TA']])
            ->assertSessionHasErrors('is_active');

        $desa = (int) DB::table('ppm_desa')->where('nama', 'Abit')->value('id');
        $this->put('/master-ppm/rincian/PG1.1', [
            'nama' => 'Rincian Uji', 'is_active' => 1, 'penilai' => ['TA', 'TJ'],
            'lokasi' => ['TA' => [$desa], 'TJ' => [$desa]], 'lokasi_lain' => ['TA' => 'Ring 2; Kec. Tabang'],
        ])->assertSessionHas('success');

        PpmCatalog::flush();
        $this->assertSame(['TA', 'TJ'], PpmCatalog::pelaksana('PG1.1', $desa));
        // "Ring 2" tetap teks, "Kec. Tabang" menjadi tempat kecamatan
        $this->assertSame(['Ring 2'], DB::table('ppm_rincian_lokasi')->where('rincian_id', 'PG1.1')->whereNull('desa_id')->pluck('lokasi_lain')->all());
        $kecTabang = DB::table('ppm_desa')->where('nama', 'Kecamatan Tabang')->value('id');
        $this->assertTrue(DB::table('ppm_rincian_lokasi')->where(['rincian_id' => 'PG1.1', 'perusahaan_kode' => 'TA', 'desa_id' => $kecTabang])->exists());
        $this->assertSame('BAYAN', PpmCatalog::attribute('PG1.1', $desa, PpmCatalog::TIDAK_TAHU)['perusahaan_dinilai']);

        // Survei /skm (A8) memakai Master PPM: tampil di desa binaan perusahaan pelaksananya
        $this->put('/master-ppm/rincian/PG1.1', ['nama' => 'Rincian Uji', 'is_active' => 1, 'penilai' => ['FSP'], 'lokasi' => ['FSP' => [$desa]]])
            ->assertSessionHas('success');
        \App\Support\IkmMaster::flush();
        $this->get('/skm')->assertOk()->assertSee('Rincian Uji')->assertSee('Program Uji');

        // Dinilai sebagai grup -> BAYAN ditambahkan ke penilai
        $this->put('/master-ppm/rincian/PG1.1', [
            'nama' => 'Rincian Uji', 'is_active' => 1, 'dinilai_sebagai_grup' => 1, 'penilai' => ['TA'], 'lokasi' => ['TA' => [$desa]],
        ]);
        $this->assertSame('TA,BAYAN', DB::table('ppm_rincian')->where('id', 'PG1.1')->value('penilai'));
    }

    public function test_kecamatan_di_lokasi_lain_menjadi_tempat_survei(): void
    {
        $this->post('/master-ppm/program', ['nama' => 'Program Kecamatan']);
        $programId = DB::table('ppm_program')->where('nama', 'Program Kecamatan')->value('id');
        $this->post('/master-ppm/rincian', ['program_id' => $programId, 'nama' => 'Rincian Kecamatan Uji']);
        $rid = DB::table('ppm_rincian')->where('nama', 'Rincian Kecamatan Uji')->value('id');

        $this->put("/master-ppm/rincian/{$rid}", [
            'nama' => 'Rincian Kecamatan Uji', 'is_active' => 1, 'penilai' => ['TA'],
            'lokasi_lain' => ['TA' => 'Kec Uji Coba; Ring 2'],
        ])->assertSessionHas('success');

        // Kecamatan jadi tempat (jenis kecamatan), Ring 2 tetap teks
        $tempat = DB::table('ppm_desa')->where('nama', 'Kecamatan Uji Coba')->first();
        $this->assertSame('kecamatan', $tempat->jenis);
        $this->assertTrue(DB::table('ppm_rincian_lokasi')->where(['rincian_id' => $rid, 'perusahaan_kode' => 'TA', 'desa_id' => $tempat->id])->exists());
        $this->assertSame('Ring 2', DB::table('ppm_rincian_lokasi')->where('rincian_id', $rid)->whereNull('desa_id')->value('lokasi_lain'));

        // Tempat kecamatan muncul di pilihan A2 perusahaan TA, lengkap dengan programnya
        \App\Support\IkmMaster::flush();
        $this->assertArrayHasKey($tempat->id, \App\Support\IkmMaster::desaPerusahaan('TA'));
        $this->assertArrayNotHasKey($tempat->id, \App\Support\IkmMaster::desaPerusahaan('FSP'));
        $this->assertSame([$rid => 'Rincian Kecamatan Uji'], \App\Support\IkmMaster::pilihanProgram('TA', $tempat->id)[$programId]);
        $this->get('/skm')->assertOk()->assertSee('Kecamatan Uji Coba');
    }

    public function test_rincian_terpakai_tidak_bisa_dihapus(): void
    {
        DB::table('survey_responses')->insert(['tahun' => 2026, 'rincian_id' => 'P5.1.2', 'nama' => 'x', 'created_at' => now(), 'updated_at' => now()]);
        $this->delete('/master-ppm/rincian/P5.1.2')->assertSessionHas('error');
        $this->assertTrue(DB::table('ppm_rincian')->where('id', 'P5.1.2')->exists());
        // Program yang masih berisi rincian juga tidak bisa dihapus
        $this->delete('/master-ppm/program/P5.1')->assertSessionHas('error');
    }

    public function test_ekspor_lalu_impor_tetap_sama(): void
    {
        $before = app(PpmMasterData::class)->export();
        $desaIds = DB::table('ppm_desa')->orderBy('id')->pluck('nama', 'id')->all();
        $lokasiBefore = DB::table('ppm_rincian_lokasi')->whereNotNull('desa_id')->count();

        $res = $this->get('/master-ppm/export');
        $res->assertOk()->assertHeader('Content-Disposition');
        $json = $res->getContent();
        $this->assertArrayNotHasKey('pilar', json_decode($json, true));
        $this->assertSame(json_decode(json_encode($before['program']), true), json_decode($json, true)['program']);

        $file = UploadedFile::fake()->createWithContent('master.json', $json);
        $this->post('/master-ppm/import', ['file' => $file, 'konfirmasi' => 1])->assertSessionHas('success');

        $this->assertSame($desaIds, DB::table('ppm_desa')->orderBy('id')->pluck('nama', 'id')->all());
        $this->assertSame(51, DB::table('ppm_rincian')->count());
        $this->assertSame(50, DB::table('ppm_rincian')->where('is_active', 1)->count());
        $this->assertSame($lokasiBefore, DB::table('ppm_rincian_lokasi')->whereNotNull('desa_id')->count());

        // Tanpa konfirmasi atau JSON rusak: master tidak berubah
        $this->post('/master-ppm/import', ['file' => UploadedFile::fake()->createWithContent('x.json', $json)])->assertSessionHasErrors('konfirmasi');
        $this->post('/master-ppm/import', ['file' => UploadedFile::fake()->createWithContent('x.json', '{"rusak":'), 'konfirmasi' => 1])->assertSessionHas('error');
        $this->assertSame(51, DB::table('ppm_rincian')->count());
    }

    public function test_jumlah_penilaian_menghitung_kuesioner_v2(): void
    {
        $abit = (int) DB::table('ppm_desa')->where('nama', 'Abit')->value('id');
        $awal = fn (string $var, $key) => $this->get('/master-ppm?tab=program')->viewData($var)[$key] ?? 0;
        $rincianAwal = $awal('pemakaianRincian', 'P1.1.1');

        $payload = [
            'perusahaan_kode' => 'FSP', 'desa_id' => $abit, 'nama_responden' => 'Uji Master', 'usia' => 30,
            'jenis_kelamin' => 'Perempuan', 'pekerjaan' => 'Guru', 'penerima_manfaat' => 'Ya',
            'kategori' => ['P1.1'], 'rincian' => ['P1.1.1'], 'c1' => 'Tahu', 'c1_isian' => 'Beasiswa',
        ];
        foreach (range(1, 9) as $i) {
            $payload["b{$i}"] = 4;
        }
        $this->post('/skm', $payload)->assertSessionHasNoErrors();

        $res = $this->get('/master-ppm?tab=program');
        $this->assertSame($rincianAwal + 1, $res->viewData('pemakaianRincian')['P1.1.1']);
        $this->assertGreaterThanOrEqual(1, $res->viewData('pemakaianDesa')[$abit]);
        $this->assertGreaterThanOrEqual(1, $res->viewData('pemakaianPerusahaan')['FSP']);

        // Data yang sudah dipakai kuesioner v2 tidak bisa dihapus
        $this->delete('/master-ppm/rincian/P1.1.1')->assertSessionHas('error');
        $this->delete("/master-ppm/desa/{$abit}")->assertSessionHas('error');
        $this->assertTrue(DB::table('ppm_rincian')->where('id', 'P1.1.1')->exists());
    }
}
