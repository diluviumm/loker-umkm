<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * F23 Invoice premium: dibuat saat owner mengajukan premium (pending),
 * lunas otomatis saat admin menyetujui. Nominal + info rekening di-snapshot.
 */
class PremiumInvoice extends Model
{
    public const STATUSES = ['pending', 'lunas', 'ditolak', 'batal'];

    protected $fillable = [
        'invoice_number',
        'job_listing_id',
        'user_id',
        'amount',
        'status',
        'proof_path',
        'bank_info_snapshot',
        'notes',
        'issued_at',
        'paid_at',
    ];

    protected $casts = [
        'issued_at' => 'datetime',
        'paid_at'   => 'datetime',
        'amount'    => 'integer',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(JobListing::class, 'job_listing_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Nomor invoice unik: INV-YYYYMM-XXXX (urut per bulan).
     */
    public static function generateNumber(): string
    {
        $prefix = 'INV-' . now()->format('Ym');
        $last = static::where('invoice_number', 'like', $prefix . '-%')
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function markPaid(): void
    {
        $this->update(['status' => 'lunas', 'paid_at' => now()]);
    }
}
