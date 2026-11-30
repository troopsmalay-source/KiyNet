<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class User extends Authenticatable {
    use HasFactory, Notifiable;
    protected $fillable = ['name','email','password','role_id','mitra_id','is_admin_mitra','is_active','profile_photo_path'];
    protected $hidden = ['password','remember_token'];
    protected function casts(): array { return ['email_verified_at'=>'datetime','password'=>'hashed','is_active'=>'boolean']; }
    public function role(): BelongsTo { return $this->belongsTo(Role::class); }
    public function mitra(): BelongsTo { return $this->belongsTo(Mitra::class); }
    public function hasRole(string|array $roles): bool {
        $names = is_array($roles) ? $roles : [$roles];
        return in_array($this->role?->name, $names, true);
    }
    public function can($abilities, $arguments = []): bool {
        if (is_string($abilities) && \App\Support\Rbac::allows($this->role?->name, $abilities)) return true;
        return parent::can($abilities, $arguments);
    }
    public function isReadOnly(): bool { return \App\Support\Rbac::isReadOnly($this->role?->name); }
    public function isCentral(): bool { return \App\Support\Rbac::isCentral($this->role?->name); }

    // URL foto profil siap pakai (cache-busted tiap update); null bila belum ada foto.
    // Pakai path relatif agar tetap valid di host/port aktif (Storage::url() terpaku APP_URL).
    public function getPhotoUrlAttribute(): ?string {
        if (! $this->profile_photo_path) return null;
        return asset('storage/'.$this->profile_photo_path).'?v='.optional($this->updated_at)->timestamp;
    }
}
