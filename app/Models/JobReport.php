<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * F16 Laporan lowongan/penipuan dari publik (loker dan/atau usaha).
 * Ditindaklanjuti admin di /admin/laporan.
 */
class JobReport extends Model
{
    public const STATUSES = ['baru', 'ditinjau', 'ditutup', 'diabaikan'];

    public const REASONS = [
        'penipuan'        => 'Penipuan / permintaan biaya',
        'informasi_palsu' => 'Informasi palsu / menyesatkan',
        'gaji_tidak_sesuai' => 'Gaji tidak sesuai iklan',
        'berulang'        => 'Lowongan duplikat',
        'usaha_tidak_jelas' => 'Usaha tidak jelas / tanpa identitas',
        'lainnya'         => 'Lainnya',
    ];

    protected $fillable = [
        'job_listing_id',
        'business_profile_id',
        'user_id',
        'reason',
        'details',
        'status',
        'ip',
        'resolved_by',
        'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(JobListing::class, 'job_listing_id');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(BusinessProfile::class, 'business_profile_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
