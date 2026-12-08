<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * F5 Audit log admin: setiap aksi sensitif dicatat (siapa, apa, kapan,
 * target, meta, IP). Append-only — tidak ada update/delete di level aplikasi.
 */
class AdminAuditLog extends Model
{
    protected $fillable = [
        'admin_id',
        'action',
        'subject_type',
        'subject_id',
        'meta',
        'ip',
    ];

    protected $casts = [
        'meta' => 'array',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public static function record(?int $adminId, string $action, ?Model $subject = null, array $meta = []): void
    {
        static::create([
            'admin_id'     => $adminId ?? (auth()->id()),
            'action'       => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id'   => $subject?->getKey(),
            'meta'         => $meta ?: null,
            'ip'           => request()?->ip(),
        ]);
    }
}
