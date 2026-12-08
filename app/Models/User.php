<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'super_admin';
    public const ROLE_OWNER = 'pemilik_usaha';
    public const ROLE_SEEKER = 'pelamar';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'totp_secret',
        'backup_codes',
    ];

    protected $casts = [
        'phone_verified_at' => 'datetime',
        'email_verified_at' => 'datetime',
        'totp_confirmed_at' => 'datetime',
        'totp_secret'       => 'encrypted',
        'backup_codes'      => 'encrypted:array',
    ];

    // ─── Role Helpers ───────────────────────────────────────────────
    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isPemilikUsaha(): bool
    {
        return $this->role === self::ROLE_OWNER;
    }

    public function isPelamar(): bool
    {
        return $this->role === self::ROLE_SEEKER;
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'Super Admin',
            self::ROLE_OWNER => 'Pemilik Usaha',
            self::ROLE_SEEKER => 'Pelamar',
            default => ucfirst((string) $this->role),
        };
    }

    // ─── Relasi ─────────────────────────────────────────────────────
    public function businessProfile()
    {
        return $this->hasOne(BusinessProfile::class);
    }

    public function jobListings()
    {
        return $this->hasMany(JobListing::class);
    }

    public function seekerProfile()
    {
        return $this->hasOne(SeekerProfile::class);
    }

    public function savedJobs()
    {
        return $this->belongsToMany(JobListing::class, 'saved_jobs')
            ->withTimestamps();
    }

    public function applications()
    {
        return $this->hasMany(\App\Models\Application::class);
    }

    /** F4: apakah 2FA TOTP sudah aktif untuk akun ini. */
    public function hasTotp(): bool
    {
        return filled($this->totp_secret) && filled($this->totp_confirmed_at);
    }

    /** F24: usaha tempat user menjadi staff (bukan pemilik). */
    public function staffBusinesses()
    {
        return $this->belongsToMany(BusinessProfile::class, 'business_members')
            ->withPivot(['role', 'accepted_at'])
            ->withTimestamps()
            ->wherePivot('role', 'staff');
    }

    public function memberships()
    {
        return $this->hasMany(BusinessMember::class);
    }

    public function webhooks()
    {
        return $this->hasMany(BusinessWebhook::class);
    }

    public function reviewsWritten()
    {
        return $this->hasMany(EmployerReview::class);
    }

    public function reportsFiled()
    {
        return $this->hasMany(JobReport::class, 'user_id');
    }

    public function auditLogsAsAdmin()
    {
        return $this->hasMany(AdminAuditLog::class, 'admin_id');
    }
}
