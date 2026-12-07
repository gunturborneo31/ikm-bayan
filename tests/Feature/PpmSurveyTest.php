<?php

namespace Tests\Feature;

use App\Http\Controllers\PpmSurveyController;
use App\Support\IkmMaster;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Survei publik kuesioner IKM v2 (/skm). Butuh master IKM v2 (php artisan ikm:master).
 * Semua perubahan database di-rollback setelah tiap test.
 */
class PpmSurveyTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        IkmMaster::flush();

        if (! IkmMaster::isReady()) {
            $this->markTestSkipped('Master IKM v2 belum diimpor (php artisan ikm:master).');
        }
    }

    private function desaId(string $nama): int
    {
        return (int) DB::table('ppm_desa')->where('nama', $nama)->value('id');
    }

    /** Kuesioner lengkap FSP - Abit. */
    private function payload(array $extra = []): array
    {
        $data = [
            'perusahaan_kode' => 'FSP',
            'desa_id' => $this->desaId('Abit'),
            'nama_responden' => 'Uji Responden',
            'usia' => 34,
            'jenis_kelamin' => 'Perempuan',
            'pekerjaan' => 'Guru',
            'penerima_manfaat' => 'Ya',
            'kategori' => ['Pendidikan', 'Kesehatan'],
            'rincian' => ['R003', 'R025'],
            'c1' => 'Tahu',
            'c1_isian' => 'Program pengobatan',
        ];
        foreach (range(1, 9) as $i) {
            $data["b{$i}"] = 4;
        }

        return array_merge($data, $extra);
    }

    public function test_halaman_survei_memuat_urutan_v2(): void
    {
        $this->get('/skm')->assertOk()
            ->assertSee('PT Fajar Sakti Prima')
            ->assertSee('Program apa saja yang anda ketahui yang berjalan di desa ini')
            ->assertSee('Program PPM {perusahaan} di Desa {desa}', false);
    }

    public function test_kuesioner_lengkap_tersimpan(): void
    {
        $this->post('/skm', $this->payload(['b4' => 2, 'b4_alasan' => 'Sosialisasi kurang']))
            ->assertRedirect('/terimakasih');

        $k = DB::table('ppm_kuesioner')->where('nama_responden', 'Uji Responden')->first();
        $this->assertSame('FSP', $k->perusahaan_kode);
        $this->assertSame($this->desaId('Abit'), (int) $k->desa_id);
        $this->assertSame(34, (int) $k->usia);
        $this->assertSame(1, (int) $k->penerima_manfaat);
        $this->assertSame('Tahu', $k->c1_jawaban);
        $this->assertSame('survei', $k->sumber_input);

        $program = DB::table('ppm_kuesioner_program')->where('kuesioner_id', $k->id)->orderBy('rincian_id')->pluck('rincian_id')->all();
        $this->assertSame(['R003', 'R025'], $program);

        $jawaban = DB::table('ppm_kuesioner_jawaban')->where('kuesioner_id', $k->id)->orderBy('unsur')->get();
        $this->assertCount(9, $jawaban);
        $this->assertSame('Sangat Sesuai', $jawaban[0]->jawaban);
        $this->assertSame(4, (int) $jawaban[0]->nilai);
        $this->assertSame('Tidak Jelas', $jawaban[3]->jawaban);
        $this->assertSame(2, (int) $jawaban[3]->nilai);
        $this->assertSame('Sosialisasi kurang', $jawaban[3]->alasan);
        $this->assertNull($jawaban[0]->alasan);
    }

    public function test_desa_harus_desa_binaan_perusahaan(): void
    {
        // Abit hanya dibina FSP
        $this->post('/skm', $this->payload(['perusahaan_kode' => 'TA', 'kategori' => [], 'rincian' => []]))
            ->assertSessionHasErrors('desa_id');
    }

    public function test_rincian_harus_milik_perusahaan_dan_desa(): void
    {
        // R085 Perbaikan Jalan hanya ada di TA - Gunung Sari, bukan FSP - Abit
        $this->post('/skm', $this->payload(['rincian' => ['R085']]))->assertSessionHasErrors('rincian');
    }

    public function test_kategori_tanpa_rincian_di_desa_ditolak(): void
    {
        // FSP - Abit tidak punya program Lingkungan
        $this->post('/skm', $this->payload(['kategori' => ['Lingkungan'], 'rincian' => []]))->assertSessionHasErrors('kategori');
    }

    public function test_kategori_boleh_tanpa_rincian(): void
    {
        $this->post('/skm', $this->payload(['kategori' => ['Pemberdayaan'], 'rincian' => []]))->assertRedirect('/terimakasih');
        $k = DB::table('ppm_kuesioner')->where('nama_responden', 'Uji Responden')->value('id');
        $row = DB::table('ppm_kuesioner_program')->where('kuesioner_id', $k)->first();
        $this->assertSame('Pemberdayaan', $row->kategori);
        $this->assertNull($row->rincian_id);
    }

    public function test_alasan_wajib_untuk_jawaban_negatif(): void
    {
        $this->post('/skm', $this->payload(['b7' => 1]))->assertSessionHasErrors('b7_alasan');
        // Jawaban positif: alasan tidak disimpan meski terisi
        $this->post('/skm', $this->payload(['b7' => 3, 'b7_alasan' => 'abaikan']))->assertRedirect('/terimakasih');
        $k = DB::table('ppm_kuesioner')->where('nama_responden', 'Uji Responden')->value('id');
        $this->assertNull(DB::table('ppm_kuesioner_jawaban')->where(['kuesioner_id' => $k, 'unsur' => 7])->value('alasan'));
    }

    public function test_validasi_identitas_dan_c1(): void
    {
        $this->post('/skm', $this->payload(['usia' => 12]))->assertSessionHasErrors('usia');
        $this->post('/skm', $this->payload(['jenis_kelamin' => 'Lainnya']))->assertSessionHasErrors('jenis_kelamin');
        $this->post('/skm', $this->payload(['penerima_manfaat' => '']))->assertSessionHasErrors('penerima_manfaat');
        $this->post('/skm', $this->payload(['b9' => 5]))->assertSessionHasErrors('b9');
        $this->post('/skm', $this->payload(['c1' => 'Mungkin']))->assertSessionHasErrors('c1');
        $this->post('/skm', $this->payload(['c1' => 'Tidak Tahu', 'c1_isian' => '']))->assertSessionHasErrors('c1_isian');
    }

    public function test_responden_sama_bisa_isi_perusahaan_lain_di_desanya(): void
    {
        $gunungSari = $this->desaId('Gunung Sari');
        $this->post('/skm', $this->payload(['perusahaan_kode' => 'TA', 'desa_id' => $gunungSari, 'kategori' => [], 'rincian' => ['R085']]))
            ->assertRedirect('/terimakasih');

        $responden = session(PpmSurveyController::SESSION_KEY);
        $this->assertSame(['TA'], $responden['sudah']);
        $this->assertSame(['BT', 'TJ'], array_keys(PpmSurveyController::perusahaanBelumDiisi($responden)));

        $this->get('/skm?lanjut=1')->assertOk()->assertSee('Melanjutkan responden');
        $this->get('/terimakasih')->assertOk()->assertSee('Isi untuk Perusahaan Lain');
    }
}
