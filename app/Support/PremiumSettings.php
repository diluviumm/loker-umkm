<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Pengaturan premium yang bisa diedit admin (F23/§3.3):
 * harga, rekening, kontak WA, instruksi bayar — dari tabel settings
 * dengan fallback ke config/env. UI selalu pakai helper ini.
 */
class PremiumSettings
{
    public static function price(): int
    {
        return (int) Setting::get('premium_price', config('loker.premium.price'));
    }

    public static function bankName(): ?string
    {
        return Setting::get('premium_bank_name');
    }

    public static function bankAccount(): ?string
    {
        return Setting::get('premium_bank_account');
    }

    public static function bankHolder(): ?string
    {
        return Setting::get('premium_bank_holder');
    }

    public static function contactWa(): ?string
    {
        return Setting::get('premium_contact_wa');
    }

    public static function instructions(): ?string
    {
        return Setting::get('premium_instructions');
    }

    /**
     * String rekening lengkap untuk ditampilkan (null bila belum diisi —
     * UI akan menampilkan "hubungi admin" + kontak WA bila ada).
     */
    public static function bankInfo(): ?string
    {
        $parts = array_filter([
            self::bankName(),
            self::bankAccount(),
            self::bankHolder() ? 'a.n. ' . self::bankHolder() : null,
        ]);

        if ($parts) {
            return implode(' — ', $parts);
        }

        return config('loker.premium.bank_info') ?: null;
    }
}
