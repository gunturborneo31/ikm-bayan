<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu kuesioner IKM PPM v2 = 1 responden x 1 desa x 1 perusahaan.
 */
class Kuesioner extends Model
{
    protected $table = 'ppm_kuesioner';

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal' => 'date:Y-m-d',
        'penerima_manfaat' => 'boolean',
        'usia' => 'integer',
        'desa_id' => 'integer',
        'tahun' => 'integer',
    ];

    public function jawaban(): HasMany
    {
        return $this->hasMany(KuesionerJawaban::class, 'kuesioner_id')->orderBy('unsur');
    }

    public function program(): HasMany
    {
        return $this->hasMany(KuesionerProgram::class, 'kuesioner_id');
    }
}
