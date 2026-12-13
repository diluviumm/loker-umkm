<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class JobListing extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category_id',
        'nama_usaha',
        'posisi',
        'slug',
        'deskripsi',
        'syarat',
        'lokasi',
        'tipe_pekerjaan',
        'slots',
        'gaji',
        'nomor_wa',
        'is_premium',
        'premium_requested',
        'bukti_pembayaran',
        'status',
        'approved_at',
        'expires_at',
        'views_count',
        'clicks_count',
        // Batch 2026-12-09 (F12 GPS / F14 filter / F24 member / F25 draft)
        'latitude',
        'longitude',
        'tipe_kerja',
        'pendidikan',
        'pengalaman',
        'salary_min',
        'salary_max',
        'business_profile_id',
        'is_draft',
    ];

    protected $casts = [
        'is_premium'        => 'boolean',
        'premium_requested' => 'boolean',
        'approved_at'       => 'datetime',
        'expires_at'        => 'datetime',
        'latitude'          => 'decimal:7',
        'longitude'         => 'decimal:7',
        'salary_min'        => 'integer',
        'salary_max'        => 'integer',
        'is_draft'          => 'boolean',
    ];

    // ─── Relasi ─────────────────────────────────────────────────────
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // ─── Scopes ─────────────────────────────────────────────────────

    /**
     * Loker yang benar-benar tayang: status aktif dan belum kedaluwarsa.
     * Premium selalu di atas, lalu tanggal approve terbaru.
     */
    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif')
            ->where('is_draft', false)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            })
            ->orderBy('is_premium', 'desc')
            ->orderBy('approved_at', 'desc')
            ->orderBy('created_at', 'desc');
    }

    /** Query admin/moderasi: kecualikan draft kecuali filter eksplisit. */
    public function scopeModeratable($query)
    {
        return $query->where('is_draft', false);
    }

    // ─── Helpers ────────────────────────────────────────────────────

    /**
     * Revisi PR Premium: premium hanya boleh disetujui bila pengajuan premium
     * disertai bukti pembayaran yang tersimpan.
     */
    public function hasPaidPremium(): bool
    {
        return (bool) $this->premium_requested && filled($this->bukti_pembayaran);
    }

    /**
     * Format nomor WA → format internasional 62xxx.
     * Menangani 08xx, 628xx, +62 8xx, dan 8xx (tanpa awalan).
     */
    public function getFormattedWaNumberAttribute(): string
    {
        $phone = preg_replace('/[^0-9]/', '', (string) $this->nomor_wa);

        if (Str::startsWith($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        } elseif (Str::startsWith($phone, '8')) {
            $phone = '62' . $phone;
        }

        return $phone;
    }

    /**
     * Link WA dengan pesan otomatis.
     */
    public function getWaLinkAttribute(): string
    {
        $phone = $this->formatted_wa_number;
        $pesan = "Halo {$this->nama_usaha}, saya bermaksud melamar untuk posisi *{$this->posisi}* yang saya lihat di Info Loker UMKM. Apakah posisi ini masih tersedia?";

        return "https://wa.me/{$phone}?text=" . urlencode($pesan);
    }

    public function applications()
    {
        return $this->hasMany(\App\Models\Application::class);
    }

    /** Jumlah pelamar yang sudah diterima (mengisi slot). */
    public function slotsTerisi(): int
    {
        return $this->applications()->where('status', 'diterima')->count();
    }

    /** Sisa slot = kuota - diterima (tidak pernah negatif). */
    public function slotsTersisa(): int
    {
        return max(0, (int) ($this->slots ?? 1) - $this->slotsTerisi());
    }

    public function businessProfile()
    {
        return $this->belongsTo(BusinessProfile::class);
    }

    public function reports()
    {
        return $this->hasMany(JobReport::class, 'job_listing_id');
    }

    public function invoices()
    {
        return $this->hasMany(PremiumInvoice::class, 'job_listing_id');
    }

    public function statDaily()
    {
        return $this->hasMany(JobStatDaily::class, 'job_listing_id');
    }

    public function hasGeo(): bool
    {
        return $this->latitude !== null && $this->longitude !== null
            && (float) $this->latitude !== 0.0 && (float) $this->longitude !== 0.0;
    }

    public function isPublished(): bool
    {
        return $this->status === 'aktif'
            && ! $this->is_draft
            && (! $this->expires_at || $this->expires_at->isFuture());
    }
}
