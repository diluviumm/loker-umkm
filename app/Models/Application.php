<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lamaran seorang pelamar ke satu loker.
 */
class Application extends Model
{
    public const STATUSES = ['menunggu', 'diproses', 'diterima', 'ditolak'];

    protected $fillable = [
        'job_listing_id',
        'user_id',
        'cv_path',
        'pesan',
        'status',
        'catatan_employer',
        'reviewed_at',
        'starred', // B5 (9 Des): shortlist pelamar oleh owner/staff.
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(JobListing::class, 'job_listing_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cvUrl(): ?string
    {
        return $this->cv_path ? route('documents.show', ['path' => $this->cv_path]) : null;
    }
}
