<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Mitra extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'mitra';

    protected $fillable = ['kode_mitra', 'nama_mitra', 'nama_pic', 'no_hp', 'email', 'alamat', 'status', 'cabang_id', 'area', 'komisi_persen', 'sistem_komisi', 'saldo_komisi', 'rekening_bank', 'rekening_nomor', 'rekening_nama'];

    protected $casts = [
        'komisi_persen' => 'decimal:2',
        'saldo_komisi' => 'decimal:2',
    ];

    public function pelanggan(): HasMany
    {
        return $this->hasMany(Pelanggan::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class);
    }
}
