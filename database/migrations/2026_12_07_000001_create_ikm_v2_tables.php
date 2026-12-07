<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kuesioner IKM PPM v2 (daftar_pertanyaan_ikm_ppm_bayan_group_v2.json).
 *
 * Unit penilaian: 1 kuesioner = 1 responden x 1 desa x 1 perusahaan.
 *
 * Master (dari data/master_data_ikm_ppm.json, diisi lewat IkmMasterSeeder):
 * - ppm_perusahaan_desa      desa binaan tiap perusahaan (pilihan A2)
 * - ppm_ikm_rincian          rincian program R001.. beserta kategori A8
 * - ppm_ikm_rincian_lokasi   rincian x perusahaan x desa (pilihan A8)
 *
 * Jawaban:
 * - ppm_kuesioner            A1-A7, C1, tanggal & penginput
 * - ppm_kuesioner_program    A8: kategori yang dicentang + id_rincian yang dipilih
 * - ppm_kuesioner_jawaban    B1-B9: jawaban, nilai (4..1) dan alasan
 *
 * Tabel lama (survey_responses, ppm_program, ppm_rincian, ...) TIDAK diubah atau
 * dihapus: data penilaian format lama tetap ada dan tetap bisa dibuka di menu lama.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ppm_perusahaan_desa')) {
            Schema::create('ppm_perusahaan_desa', function (Blueprint $table) {
                $table->string('perusahaan_kode', 10);
                $table->unsignedSmallInteger('desa_id');
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->primary(['perusahaan_kode', 'desa_id']);
                $table->index('desa_id');
            });
        }

        if (! Schema::hasTable('ppm_ikm_rincian')) {
            Schema::create('ppm_ikm_rincian', function (Blueprint $table) {
                $table->string('id', 12)->primary();          // R001
                $table->string('nama', 255);
                $table->string('kategori', 30)->index();      // kategori A8
                $table->string('pilar', 255)->nullable();
                $table->string('program', 255)->nullable();
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ppm_ikm_rincian_lokasi')) {
            Schema::create('ppm_ikm_rincian_lokasi', function (Blueprint $table) {
                $table->id();
                $table->string('rincian_id', 12);
                $table->string('perusahaan_kode', 10);
                $table->unsignedSmallInteger('desa_id');
                $table->unique(['perusahaan_kode', 'desa_id', 'rincian_id'], 'ikm_lokasi_unik');
                $table->index('rincian_id');
            });
        }

        if (! Schema::hasTable('ppm_kuesioner')) {
            Schema::create('ppm_kuesioner', function (Blueprint $table) {
                $table->id();
                // Dibuat di perangkat petugas (input offline) agar kiriman ulang tidak dobel
                $table->string('client_uuid', 36)->nullable()->unique();
                $table->unsignedSmallInteger('tahun');
                $table->date('tanggal');

                // A1-A2
                $table->string('perusahaan_kode', 10);
                $table->unsignedSmallInteger('desa_id');
                // A3-A7
                $table->string('nama_responden', 150);
                $table->unsignedTinyInteger('usia');
                $table->string('jenis_kelamin', 20);
                $table->string('pekerjaan', 100);
                $table->boolean('penerima_manfaat');

                // C1
                $table->string('c1_jawaban', 20);       // Tahu | Tidak Tahu
                $table->text('c1_isian')->nullable();   // program paling disukai / alasan tidak tahu

                $table->unsignedBigInteger('input_oleh')->nullable();
                $table->string('sumber_input', 20)->nullable(); // survei | input_admin | dummy
                $table->timestamps();

                $table->index(['perusahaan_kode', 'desa_id']);
                $table->index('desa_id');
                $table->index('tanggal');
                $table->index('tahun');
                $table->index('input_oleh');
            });
        }

        if (! Schema::hasTable('ppm_kuesioner_program')) {
            Schema::create('ppm_kuesioner_program', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kuesioner_id')->constrained('ppm_kuesioner')->cascadeOnDelete();
                $table->string('kategori', 30);
                // null = kategori dicentang tanpa memilih rincian
                $table->string('rincian_id', 12)->nullable();
                $table->index(['kategori']);
                $table->index(['rincian_id']);
            });
        }

        if (! Schema::hasTable('ppm_kuesioner_jawaban')) {
            Schema::create('ppm_kuesioner_jawaban', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kuesioner_id')->constrained('ppm_kuesioner')->cascadeOnDelete();
                $table->unsignedTinyInteger('unsur');   // 1..9 (B1..B9)
                $table->string('jawaban', 60);          // label opsi, mis. "Sangat Sesuai"
                $table->unsignedTinyInteger('nilai');   // 4..1
                $table->text('alasan')->nullable();     // wajib untuk jawaban negatif
                $table->unique(['kuesioner_id', 'unsur']);
                $table->index(['unsur', 'nilai']);
            });
        }
    }

    /** Rollback: isi tabel kuesioner disalin dulu ke storage/app/backup/ sebelum tabel dihapus. */
    public function down(): void
    {
        $tables = ['ppm_kuesioner', 'ppm_kuesioner_program', 'ppm_kuesioner_jawaban'];
        $backup = ['dibuat' => now()->toDateTimeString()];
        $ada = false;
        foreach ($tables as $t) {
            $rows = Schema::hasTable($t) ? \Illuminate\Support\Facades\DB::table($t)->get()->all() : [];
            $backup[$t] = $rows;
            $ada = $ada || $rows !== [];
        }
        if ($ada) {
            $dir = storage_path('app/backup');
            if (! is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            file_put_contents($dir . '/kuesioner-ikm-v2-' . now()->format('Ymd-His') . '.json',
                json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }

        Schema::dropIfExists('ppm_kuesioner_jawaban');
        Schema::dropIfExists('ppm_kuesioner_program');
        Schema::dropIfExists('ppm_kuesioner');
        Schema::dropIfExists('ppm_ikm_rincian_lokasi');
        Schema::dropIfExists('ppm_ikm_rincian');
        Schema::dropIfExists('ppm_perusahaan_desa');
    }
};
