<?php

use App\Support\PpmTempat;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kecamatan menjadi "tempat" seperti desa (ppm_desa.jenis = kecamatan).
 * Lokasi lain berupa kecamatan ("Kec. Tabang", "Kec. Kembang Janggut", ...)
 * dipindah menjadi lokasi bertempat agar bisa dipilih di survei.
 * Ring 2 / Ring 3 tetap sebagai teks lokasi lain.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('ppm_desa', 'jenis')) {
            Schema::table('ppm_desa', function (Blueprint $table) {
                $table->string('jenis', 20)->default('desa')->after('nama');
            });
        }

        DB::transaction(function () {
            foreach (DB::table('ppm_desa')->get(['id', 'nama']) as $d) {
                if (PpmTempat::jenisDariNama($d->nama) === PpmTempat::KECAMATAN) {
                    DB::table('ppm_desa')->where('id', $d->id)->update(['jenis' => PpmTempat::KECAMATAN]);
                }
            }

            $rows = DB::table('ppm_rincian_lokasi')->whereNull('desa_id')->whereNotNull('lokasi_lain')->get();
            foreach ($rows as $row) {
                $tempat = PpmTempat::idKecamatan($row->lokasi_lain);
                if ($tempat === null) {
                    continue;
                }
                $ada = DB::table('ppm_rincian_lokasi')->where([
                    'rincian_id' => $row->rincian_id, 'perusahaan_kode' => $row->perusahaan_kode, 'desa_id' => $tempat,
                ])->exists();
                $ada
                    ? DB::table('ppm_rincian_lokasi')->where('id', $row->id)->delete()
                    : DB::table('ppm_rincian_lokasi')->where('id', $row->id)->update(['desa_id' => $tempat, 'lokasi_lain' => null]);
            }
        });
    }

    public function down(): void
    {
        $kecamatan = DB::table('ppm_desa')->where('jenis', PpmTempat::KECAMATAN)->pluck('nama', 'id');
        foreach ($kecamatan as $id => $nama) {
            DB::table('ppm_rincian_lokasi')->where('desa_id', $id)->update(['desa_id' => null, 'lokasi_lain' => $nama]);
        }
        Schema::table('ppm_desa', fn (Blueprint $table) => $table->dropColumn('jenis'));
    }
};
