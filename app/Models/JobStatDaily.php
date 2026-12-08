<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * F29/F30 Agregat statistik harian per loker.
 */
class JobStatDaily extends Model
{
    /** Nama tabel tidak mengikuti pluralisasi default Laravel (daily → dailies). */
    protected $table = 'job_stat_daily';

    protected $fillable = [
        'job_listing_id',
        'date',
        'views',
        'clicks',
        'applications',
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(JobListing::class, 'job_listing_id');
    }

    /**
     * Tambah hitungan hari ini (upsert aman untuk SQLite).
     */
    public static function bump(int $jobId, string $field): void
    {
        if (! in_array($field, ['views', 'clicks', 'applications'], true)) {
            return;
        }

        $today = now()->toDateString();

        $row = static::firstOrNew(['job_listing_id' => $jobId, 'date' => $today]);

        if (! $row->exists) {
            $row->{$field} = 0;
        }

        $row->save();

        static::where('job_listing_id', $jobId)
            ->where('date', $today)
            ->increment($field);
    }
}
