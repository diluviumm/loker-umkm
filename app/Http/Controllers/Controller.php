<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * ID profil usaha yang bisa diakses user saat ini: milik sendiri
     * (owner) + tempat ia menjadi staff (F24).
     */
    protected function accessibleBusinessProfileIds(): array
    {
        $user = auth()->user();

        if (! $user) {
            return [];
        }

        $ids = [];

        if ($user->businessProfile) {
            $ids[] = $user->businessProfile->id;
        }

        foreach ($user->staffBusinesses()->pluck('business_profiles.id') as $id) {
            $ids[] = (int) $id;
        }

        return array_values(array_unique(array_filter($ids)));
    }

    /**
     * Apakah user saat ini boleh mengelola loker ini (owner ATAU staff
     * dari profil usaha loker itu)?
     */
    protected function canManageJob(\App\Models\JobListing $job): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        if ((int) $job->user_id === (int) $user->id) {
            return true;
        }

        return $job->business_profile_id
            && in_array((int) $job->business_profile_id, $this->accessibleBusinessProfileIds(), true);
    }

    /**
     * User hanya bisa mengakses loker lewat keanggotaan staff (bukan owner).
     * Aksi destruktif/keuangan dibatasi untuk staff.
     */
    protected function isStaffOnlyJob(\App\Models\JobListing $job): bool
    {
        return (int) $job->user_id !== (int) auth()->id() && $this->canManageJob($job);
    }
}
