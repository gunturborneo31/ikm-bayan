<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Jawaban B1..B9 satu kuesioner: label, nilai 4..1 dan alasan. */
class KuesionerJawaban extends Model
{
    protected $table = 'ppm_kuesioner_jawaban';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['unsur' => 'integer', 'nilai' => 'integer'];
}
