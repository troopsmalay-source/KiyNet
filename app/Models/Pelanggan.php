<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pelanggan extends Model
{
    use SoftDeletes;

    protected $table = 'pelanggan';

    protected $fillable = ['mitra_id','cabang_id','kode_pelanggan','nama_pelanggan','no_hp','whatsapp','username','password_encrypted','email','alamat_pasang','latitude','longitude','nik','mac_address','tanggal_pemasangan','tanggal_billing','teknisi_id','status','catatan'];

    /** Status kanonis (sumber tunggal untuk validasi & tampilan). */
    public const STATUS = ['lead','pending_pemasangan','survey','instalasi','active','suspend','isolated','terminated','expired','relokasi'];

    /** Alias status lama -> status kanonis (kompatibilitas data & fixture lama). */
    public const STATUS_ALIASES = [
        'calon' => 'lead',
        'aktif' => 'active',
        'isolir' => 'isolated',
        'nonaktif' => 'terminated',
    ];

    /**
     * Status kanonis -> semua nilai yang setara di database, termasuk alias
     * lama yang masih mungkin tersimpan. Semua query status WAJIB lewat sini
     * (atau lewat scope di bawah) agar tidak ada whereIn manual yang terlewat.
     *
     * @var array<string, list<string>>
     */
    public const STATUS_EQUIVALENTS = [
        'lead' => ['lead', 'calon'],
        'pending_pemasangan' => ['pending_pemasangan'],
        'survey' => ['survey'],
        'instalasi' => ['instalasi'],
        'active' => ['active', 'aktif'],
        'suspend' => ['suspend'],
        'isolated' => ['isolated', 'isolir'],
        'terminated' => ['terminated', 'nonaktif'],
        'expired' => ['expired'],
        'relokasi' => ['relokasi'],
    ];

    /** Kelompok status yang sering dipakai bersama. */
    public const GROUP_ACTIVE = ['active'];

    public const GROUP_ISOLATED = ['isolated'];

    public const GROUP_AWAITING = ['lead', 'pending_pemasangan', 'survey', 'instalasi'];

    public const GROUP_TERMINATED = ['terminated', 'expired'];

    /** Normalisasi satu nilai status ke bentuk kanonis. */
    public static function normalizeStatus(?string $status): ?string
    {
        return $status === null ? null : (self::STATUS_ALIASES[$status] ?? $status);
    }

    /**
     * Perluas daftar status (kanonis maupun alias) menjadi semua nilai yang
     * setara untuk dipakai di whereIn.
     *
     * @return list<string>
     */
    public static function statusVariants(string ...$statuses): array
    {
        $variants = [];

        foreach ($statuses as $status) {
            $canonical = self::normalizeStatus($status);
            $variants = array_merge($variants, self::STATUS_EQUIVALENTS[$canonical] ?? [$status]);
        }

        return array_values(array_unique($variants));
    }

    /**
     * Filter berdasarkan status; menerima kanonis maupun alias lama.
     */
    public function scopeWhereStatus(Builder $query, string ...$statuses): Builder
    {
        // Kolom dikualifikasi agar aman saat query memakai join (mitra/cabang
        // juga punya kolom `status`).
        return $query->whereIn($query->getModel()->qualifyColumn('status'), self::statusVariants(...$statuses));
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereStatus(...self::GROUP_ACTIVE);
    }

    public function scopeIsolated(Builder $query): Builder
    {
        return $query->whereStatus(...self::GROUP_ISOLATED);
    }

    /** Pelanggan yang belum aktif (lead, pending pemasangan, survey, instalasi). */
    public function scopeAwaitingInstallation(Builder $query): Builder
    {
        return $query->whereStatus(...self::GROUP_AWAITING);
    }

    /** Pelanggan yang berhenti (terminated, expired). */
    public function scopeTerminated(Builder $query): Builder
    {
        return $query->whereStatus(...self::GROUP_TERMINATED);
    }

    protected function status(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => self::normalizeStatus($value),
        );
    }

    public function mitra(): BelongsTo { return $this->belongsTo(Mitra::class); }

    public function cabang(): BelongsTo { return $this->belongsTo(Cabang::class); }

    public function teknisi(): BelongsTo { return $this->belongsTo(User::class, 'teknisi_id'); }

    public function langganan(): HasMany { return $this->hasMany(Langganan::class); }

    public function tagihan(): HasMany { return $this->hasMany(Tagihan::class); }
}
