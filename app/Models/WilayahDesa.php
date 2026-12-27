<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $kode_desa
 * @property string $nama_desa
 * @property string $kecamatan
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'kode_desa',
    'nama_desa',
    'kecamatan',
])]
class WilayahDesa extends Model
{
    use HasFactory;

    protected $table = 'wilayah_desas';
}