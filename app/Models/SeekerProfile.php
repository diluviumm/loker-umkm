<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeekerProfile extends Model
{
    protected $fillable = [
        'user_id',
        'headline',
        'city',
        'skills',
        'cv_path',
        // Batch 2026-12-09 (F18 profil kaya / F26 talent pool)
        'pendidikan',
        'pengalaman_tahun',
        'expected_salary',
        'availability',
        'portfolio_url',
        'portfolio_path', // A6 (9 Des): file portofolio privat (DocumentVault).
        'bio',
        'photo_path',
        'job_search_visible',
    ];

    protected $casts = [
        'pengalaman_tahun'   => 'integer',
        'expected_salary'    => 'integer',
        'job_search_visible' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isComplete(): bool
    {
        return filled($this->headline) && filled($this->city) && filled($this->skills);
    }

    /** F26: hanya profil opt-in yang muncul di talent pool employer. */
    public function scopeVisibleInTalentPool($query)
    {
        return $query->where('job_search_visible', true);
    }
}
