<?php

namespace App\Console\Commands;

use App\Services\IkmMasterData;
use Illuminate\Console\Command;

/**
 *   php artisan ikm:master                      impor data/master_data_ikm_ppm.json
 *   php artisan ikm:master path/ke/file.json    impor file lain dengan format yang sama
 */
class IkmMaster extends Command
{
    protected $signature = 'ikm:master {file? : Path file JSON master (default data/master_data_ikm_ppm.json)}';

    protected $description = 'Impor master data kuesioner IKM v2 (perusahaan, desa, rincian program)';

    public function handle(IkmMasterData $importer): int
    {
        $file = $this->argument('file');
        $summary = $importer->importFile($file ? (realpath($file) ?: $file) : null);

        $this->info("Perusahaan: {$summary['perusahaan']} · Desa: {$summary['desa']} ({$summary['desa_baru']} baru) · "
            . "Desa binaan: {$summary['perusahaan_desa']} · Rincian: {$summary['rincian']} · Pilihan A8: {$summary['pilihan']}");
        foreach ($summary['nama_perusahaan_berubah'] as $kode => $nama) {
            $this->warn("Nama {$kode} diganti: \"{$nama['lama']}\" -> \"{$nama['baru']}\" (nama lama dicatat di storage/app/backup/)");
        }

        return self::SUCCESS;
    }
}
