<?php

namespace Tests\Feature;

use App\Services\KuesionerService;
use App\Support\IkmMaster;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Input kuesioner IKM v2 oleh petugas (endpoint JSON yang dipakai halaman offline).
 * Semua perubahan database di-rollback setelah tiap test.
 */
class AdminRespondenTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->withSession(['user_id' => 1, 'keterangan' => 'admin']);
        IkmMaster::flush();

        if (! IkmMaster::isReady()) {
            $this->markTestSkipped('Master IKM v2 belum diimpor (php artisan ikm:master).');
        }
    }

    private function desa(string $nama): int
    {
        return (int) DB::table('ppm_desa')->where('nama', $nama)->value('id');
    }

    /** Kuesioner TA - Gunung Sari. */
    private function payload(array $extra = []): array
    {
        $data = [
            'client_uuid' => 'test-' . uniqid(),
            'tanggal' => '2026-03-15',
            'perusahaan_kode' => 'TA',
            'desa_id' => $this->desa('Gunung Sari'),
            'nama_responden' => 'Uji Admin',
            'usia' => 52,
            'jenis_kelamin' => 'Laki Laki',
            'pekerjaan' => 'Petani',
            'penerima_manfaat' => 'Tidak',
            'kategori' => ['Infrastruktur', 'Lingkungan'],
            'rincian' => ['R085', 'R087'],
            'c1' => 'Tidak Tahu',
            'c1_isian' => 'Tidak ada sosialisasi',
        ];
        foreach (range(1, 9) as $i) {
            $data["b{$i}"] = 3;
        }

        return array_merge($data, $extra);
    }

    public function test_halaman_memuat_daftar_pertanyaan_dan_master(): void
    {
        $this->get('/admin/input-responden')->assertOk()
            ->assertSee('Input Kuesioner IKM PPM')
            ->assertSee('Gunung Sari')
            ->assertSee('PT Tiwa Abadi')
            ->assertSee('Apakah Anda Tahu Kalau Ada Program PPM di Desa ini ?');
    }

    public function test_simpan_kuesioner_dan_kiriman_ulang_tidak_dobel(): void
    {
        $payload = $this->payload(['b3' => 1, 'b3_alasan' => 'Manfaat tidak bertahan']);

        $res = $this->postJson('/admin/responden', $payload)->assertCreated();
        $this->assertSame('TA', $res->json('data.perusahaan_kode'));
        $this->assertSame('Sangat Tidak Terasa', $res->json('data.b3_jawaban'));
        $this->assertSame(['Lingkungan', 'Infrastruktur'], $res->json('data.kategori'));
        $this->assertSame('2026-03-15', $res->json('data.tanggal'));

        $row = DB::table('ppm_kuesioner')->where('client_uuid', $payload['client_uuid'])->first();
        $this->assertSame(2026, (int) $row->tahun);
        $this->assertSame(1, (int) $row->input_oleh);
        $this->assertSame('input_admin', $row->sumber_input);

        // Kiriman ulang (koneksi putus) mengembalikan data yang sama
        $this->postJson('/admin/responden', $payload)->assertOk()->assertJson(['duplicate' => true]);
        $this->assertSame(1, DB::table('ppm_kuesioner')->where('client_uuid', $payload['client_uuid'])->count());
    }

    public function test_ubah_dan_hapus(): void
    {
        $id = $this->postJson('/admin/responden', $this->payload())->assertCreated()->json('data.id');

        $this->putJson("/admin/responden/{$id}", $this->payload(['perusahaan_kode' => 'BT', 'kategori' => [], 'rincian' => ['R005'], 'pekerjaan' => 'Pedagang']))
            ->assertOk()->assertJsonPath('data.perusahaan_kode', 'BT')->assertJsonPath('data.rincian', ['R005']);
        $this->assertSame('Pedagang', DB::table('ppm_kuesioner')->where('id', $id)->value('pekerjaan'));
        $this->assertSame(1, DB::table('ppm_kuesioner_program')->where('kuesioner_id', $id)->count());

        $this->deleteJson("/admin/responden/{$id}")->assertOk();
        $this->assertFalse(DB::table('ppm_kuesioner')->where('id', $id)->exists());
        $this->assertSame(0, DB::table('ppm_kuesioner_jawaban')->where('kuesioner_id', $id)->count());
    }

    public function test_validasi(): void
    {
        $this->postJson('/admin/responden', $this->payload(['tanggal' => '2999-01-01']))->assertStatus(422)->assertJsonValidationErrors('tanggal');
        $this->postJson('/admin/responden', $this->payload(['desa_id' => $this->desa('Abit')]))->assertStatus(422)->assertJsonValidationErrors('desa_id');
        $this->postJson('/admin/responden', $this->payload(['b8' => 2]))->assertStatus(422)->assertJsonValidationErrors('b8_alasan');
    }

    public function test_tanggal_hari_ini_mengikuti_zona_waktu_lokasi(): void
    {
        // Petugas di lapangan (WITA) boleh memakai tanggal lokal hari ini walau server masih tanggal sebelumnya (UTC)
        $this->postJson('/admin/responden', $this->payload(['tanggal' => KuesionerService::hariIni()]))->assertCreated();
    }

    public function test_daftar_hanya_data_sendiri_dan_survei_online(): void
    {
        $this->postJson('/admin/responden', $this->payload(['nama_responden' => 'Punya Saya']))->assertCreated();
        DB::table('ppm_kuesioner')->insert([
            'tahun' => 2026, 'tanggal' => '2026-03-01', 'perusahaan_kode' => 'TA', 'desa_id' => $this->desa('Gunung Sari'),
            'nama_responden' => 'Punya Akun Lain', 'usia' => 30, 'jenis_kelamin' => 'Perempuan', 'pekerjaan' => 'Guru',
            'penerima_manfaat' => true, 'c1_jawaban' => 'Tahu', 'c1_isian' => '-', 'input_oleh' => 999, 'sumber_input' => 'input_admin',
        ]);

        $names = collect($this->getJson('/admin/responden?per_page=50&q=Punya')->assertOk()->json('data'))->pluck('nama_responden');
        $this->assertContains('Punya Saya', $names);
        $this->assertNotContains('Punya Akun Lain', $names);
    }
}
