<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BusinessProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'nama_pemilik',
        'nama_usaha',
        'no_hp',
        'alamat_usaha',
        'kategori_usaha',
        'deskripsi_usaha',
        'medsos_instagram',
        'medsos_tiktok',
        'medsos_facebook',
        'website',
        'foto_ktp',
        'foto_selfie_ktp',
        'foto_sim',
        'foto_usaha',
        'profil_lengkap',
        // Batch 2026-12-09 (F12 GPS / F13 profil publik / F37 KYC)
        'latitude',
        'longitude',
        'public_slug',
        'foto_publik',
        'foto_owner',         // F41 (9 Des): foto owner — privat terenkripsi (vault).
        'tampil_foto_owner',  // F41: consent sajian publik.
        'kyc_status',
        'kyc_notes',
        'izin_usaha_path',
    ];

    protected $casts = [
        'profil_lengkap' => 'boolean',
        'tampil_foto_owner' => 'boolean', // F41 (9 Des).
        'latitude'       => 'decimal:7',
        'longitude'      => 'decimal:7',
    ];

    // ─── Relasi ─────────────────────────────────────────────────────
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** F24: anggota usaha (owner + staff). */
    public function members()
    {
        return $this->belongsToMany(User::class, 'business_members')
            ->withPivot(['role', 'accepted_at'])
            ->withTimestamps();
    }

    public function membershipRows()
    {
        return $this->hasMany(BusinessMember::class);
    }

    public function reviews()
    {
        return $this->hasMany(EmployerReview::class);
    }

    public function approvedReviews()
    {
        return $this->hasMany(EmployerReview::class)->where('status', 'approved');
    }

    public function jobs()
    {
        return $this->hasMany(JobListing::class, 'business_profile_id');
    }

    // ─── Helpers ────────────────────────────────────────────────────
    public function getFotoKtpUrlAttribute(): ?string
    {
        return $this->foto_ktp ? asset('storage/' . $this->foto_ktp) : null;
    }

    /**
     * Revisi: verifikasi identitas memakai selfie + KTP.
     */
    public function getFotoSelfieKtpUrlAttribute(): ?string
    {
        return $this->foto_selfie_ktp ? route('documents.show', ['path' => $this->foto_selfie_ktp]) : null;
    }

    public function getFotoUsahaUrlAttribute(): ?string
    {
        return $this->foto_usaha ? route('documents.show', ['path' => $this->foto_usaha]) : null;
    }

    /** F41 (9 Des 2026): foto owner layak sajikan publik? (consent + file + slug). */
    public function hasPublicFotoOwner(): bool
    {
        return (bool) $this->tampil_foto_owner && filled($this->foto_owner) && filled($this->public_slug);
    }

    public function isKycVerified(): bool
    {
        return $this->kyc_status === 'terverifikasi';
    }

    public function averageRating(): ?float
    {
        $avg = $this->approvedReviews()->avg('rating');

        return $avg !== null ? round((float) $avg, 1) : null;
    }

    public function ratingCount(): int
    {
        return $this->approvedReviews()->count();
    }

    public function hasPublicFoto(): bool
    {
        return filled($this->foto_publik);
    }

    public function publicUrl(): ?string
    {
        return $this->public_slug ? route('business.public', $this->public_slug) : null;
    }

    public function hasGeo(): bool
    {
        return $this->latitude !== null && $this->longitude !== null
            && (float) $this->latitude !== 0.0 && (float) $this->longitude !== 0.0;
    }

    /**
     * F13: pastikan public_slug terisi & unik (dipanggil saat profil disimpan).
     */
    public function ensurePublicSlug(): string
    {
        if (filled($this->public_slug)) {
            return $this->public_slug;
        }

        $base = Str::slug($this->nama_usaha ?: 'usaha') ?: 'usaha';

        do {
            $candidate = $base . '-' . Str::lower(Str::random(6));
            $exists = static::where('public_slug', $candidate)
                ->whereKeyNot($this->getKey() ?? 0)
                ->exists();
        } while ($exists);

        $this->forceFill(['public_slug' => $candidate])->save();

        return $candidate;
    }
}
