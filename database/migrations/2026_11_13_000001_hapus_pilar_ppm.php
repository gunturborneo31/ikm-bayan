<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pilar dihapus dari master PPM: alurnya sekarang Program -> Rincian.
 *
 * - Data pilar disalin dulu ke storage/app/backup/ (bisa dipulihkan manual bila perlu).
 * - Urutan program dijadikan satu urutan global (mengikuti urutan pilar lama).
 * - Tabel ppm_pilar, kolom ppm_program.pilar_id dan survey_responses.pilar_id dihapus.
 * - survey_responses.jenisPelayanan (kolom lama) dibiarkan, tidak dipakai lagi.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ppm_pilar') && ! Schema::hasColumn('ppm_program', 'pilar_id')) {
            return;
        }

        $this->backup();

        // Urutan global program = urutan pilar lama, lalu urutan program di dalamnya
        if (Schema::hasColumn('ppm_program', 'pilar_id')) {
            $pilarUrutan = Schema::hasTable('ppm_pilar') ? DB::table('ppm_pilar')->pluck('urutan', 'id')->all() : [];
            $program = DB::table('ppm_program')->get(['id', 'pilar_id', 'urutan'])
                ->sortBy(fn ($p) => sprintf('%05d-%05d-%s', $pilarUrutan[$p->pilar_id] ?? 999, $p->urutan, $p->id))
                ->values();
            foreach ($program as $i => $p) {
                DB::table('ppm_program')->where('id', $p->id)->update(['urutan' => $i]);
            }

            Schema::table('ppm_program', function (Blueprint $table) {
                $table->dropIndex(['pilar_id']);
                $table->dropColumn('pilar_id');
            });
        }

        if (Schema::hasColumn('survey_responses', 'pilar_id')) {
            Schema::table('survey_responses', function (Blueprint $table) {
                $table->dropColumn('pilar_id');
            });
        }

        Schema::dropIfExists('ppm_pilar');
    }

    /**
     * Struktur dikembalikan, tetapi isinya tidak: pulihkan dari file cadangan
     * atau impor ulang JSON klasifikasi yang masih berisi pilar.
     */
    public function down(): void
    {
        if (! Schema::hasTable('ppm_pilar')) {
            Schema::create('ppm_pilar', function (Blueprint $table) {
                $table->string('id', 10)->primary();
                $table->string('nama', 255);
                $table->string('kode', 40)->unique();
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->timestamps();
            });
        }
        if (! Schema::hasColumn('ppm_program', 'pilar_id')) {
            Schema::table('ppm_program', function (Blueprint $table) {
                $table->string('pilar_id', 10)->nullable()->index()->after('id');
            });
        }
        if (! Schema::hasColumn('survey_responses', 'pilar_id')) {
            Schema::table('survey_responses', function (Blueprint $table) {
                $table->string('pilar_id', 10)->nullable()->after('desa_id');
            });
        }
    }

    private function backup(): void
    {
        $data = [
            'dibuat' => now()->toDateTimeString(),
            'ppm_pilar' => Schema::hasTable('ppm_pilar') ? DB::table('ppm_pilar')->get()->all() : [],
            'ppm_program_pilar' => Schema::hasColumn('ppm_program', 'pilar_id')
                ? DB::table('ppm_program')->pluck('pilar_id', 'id')->all() : [],
            'survey_responses_pilar' => Schema::hasColumn('survey_responses', 'pilar_id')
                ? DB::table('survey_responses')->whereNotNull('pilar_id')->pluck('pilar_id', 'id')->all() : [],
        ];

        $dir = storage_path('app/backup');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents($dir . '/pilar-sebelum-dihapus-' . now()->format('Ymd-His') . '.json', json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
};
