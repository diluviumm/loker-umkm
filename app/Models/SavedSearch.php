<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * F15 Saved search / job alert pelamar.
 */
class SavedSearch extends Model
{
    protected $fillable = [
        'user_id',
        'label',
        'filters',
        'notify_email',
        'notify_wa',
        'last_notified_at',
        'active',
    ];

    protected $casts = [
        'filters'        => 'array',
        'notify_email'   => 'boolean',
        'notify_wa'      => 'boolean',
        'last_notified_at' => 'datetime',
        'active'         => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
