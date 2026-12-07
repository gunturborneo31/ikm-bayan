<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A8: kategori yang dicentang dan rincian program yang dipilih (rincian_id null = tanpa rincian). */
class KuesionerProgram extends Model
{
    protected $table = 'ppm_kuesioner_program';

    public $timestamps = false;

    protected $guarded = ['id'];
}
