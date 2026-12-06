<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KerugianProduk extends Model
{
    const UPDATED_AT = null;

    protected $table = 'kerugian_produk';

    protected $fillable = [
        'produk_id',
        'nama_produk',
        'pengguna_id',
        'jumlah',
        'nilai',
        'alasan',
    ];

    protected $casts = [
        'jumlah' => 'integer',
        'nilai' => 'integer',
    ];

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function getKeteranganAttribute(): string
    {
        return 'Gagal racik / waste '.$this->nama_produk.' — '.$this->jumlah.' cup'
            .($this->alasan ? ' · '.$this->alasan : '');
    }
}
