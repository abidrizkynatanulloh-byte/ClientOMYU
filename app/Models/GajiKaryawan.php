<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class GajiKaryawan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'gaji_karyawan';

    protected $fillable = [
        'bulan',
        'tahun',
        'jumlah',
        'keterangan',
        'dicatat_oleh',
    ];

    protected $casts = [
        'bulan' => 'integer',
        'tahun' => 'integer',
        'jumlah' => 'integer',
    ];

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dicatat_oleh');
    }
}
