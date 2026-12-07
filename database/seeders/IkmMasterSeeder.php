<?php

namespace Database\Seeders;

use App\Services\IkmMasterData;
use Illuminate\Database\Seeder;

/**
 * Mengisi master kuesioner IKM v2 dari data/master_data_ikm_ppm.json.
 * Aman diulang; lihat IkmMasterData untuk aturan penggantian data.
 *
 *   php artisan db:seed --class=IkmMasterSeeder
 *   (atau: php artisan ikm:master)
 */
class IkmMasterSeeder extends Seeder
{
    public function run(): void
    {
        $summary = app(IkmMasterData::class)->importFile();

        $this->command?->info('Master IKM v2: ' . json_encode($summary, JSON_UNESCAPED_UNICODE));
    }
}
