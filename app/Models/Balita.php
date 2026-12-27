<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $wilayah_desa_id
 * @property string $nik_balita
 * @property string $nama_balita
 * @property string $nama_orang_tua
 * @property string $jenis_kelamin
 * @property Carbon $tanggal_lahir
 * @property float $berat_lahir_kg
 * @property bool $asi_eksklusif
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read WilayahDesa $wilayahDesa
 */
#[Fillable([
    'wilayah_desa_id',
    'nik_balita',
    'nama_balita',
    'nama_orang_tua',
    'jenis_kelamin',
    'tanggal_lahir',
    'berat_lahir_kg',
    'asi_eksklusif',
])]
class Balita extends Model
{
    use HasFactory;

    protected $table = 'balitas';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date:Y-m-d',
            'berat_lahir_kg' => 'float',
            'asi_eksklusif' => 'boolean',
        ];
    }

    /**
     * Relasi ke WilayahDesa domisili balita.
     */
    public function wilayahDesa(): BelongsTo
    {
        return $this->belongsTo(WilayahDesa::class, 'wilayah_desa_id');
    }
}
