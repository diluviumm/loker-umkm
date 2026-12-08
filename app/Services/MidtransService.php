<?php

namespace App\Services;

use App\Models\PremiumInvoice;
use App\Models\User;
use Illuminate\Support\Facades\Http;

/**
 * F31: adapter Midtrans Snap (gated env).
 *
 * Tanpa MIDTRANS_SERVER_KEY → isConfigured() false dan alur pembayaran
 * MANUAL (transfer + unggah bukti + verifikasi admin) tetap menjadi satu-
 * satunya. Dengan key → tombol "Bayar Otomatis" membuat transaksi Snap dan
 * me-redirect user ke halaman pembayaran Midtrans; webhook menandai invoice
 * lunas setelah signature terverifikasi.
 *
 * PENTING: pembayaran lunas ≠ premium otomatis aktif — persetujuan admin di
 * /admin/premium tetap gerbang akhir (anti penyalahgunaan).
 */
class MidtransService
{
    public function isConfigured(): bool
    {
        return filled(config('loker.midtrans.server_key'));
    }

    public function clientKey(): ?string
    {
        return config('loker.midtrans.client_key');
    }

    public function baseUrl(): string
    {
        return config('loker.midtrans.production')
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';
    }

    /**
     * Buat transaksi Snap untuk invoice. Mengembalikan redirect_url (null bila gagal).
     */
    public function createSnapTransaction(PremiumInvoice $invoice, ?User $customer = null): ?string
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $payload = [
            'transaction_details' => [
                'order_id'     => $invoice->invoice_number,
                'gross_amount' => (int) $invoice->amount,
            ],
            'item_details' => [[
                'id'       => 'premium-' . $invoice->job_listing_id,
                'price'    => (int) $invoice->amount,
                'quantity' => 1,
                'name'     => 'Premium Loker UMKM — ' . ($invoice->job?->posisi ?? 'loker'),
            ]],
            'customer_details' => [
                'first_name' => $customer?->name ?? 'Owner',
                'email'      => $customer?->email,
                'phone'      => $customer?->phone,
            ],
        ];

        try {
            $response = Http::withBasicAuth((string) config('loker.midtrans.server_key'), '')
                ->timeout(15)
                ->post($this->baseUrl() . '/snap/v1/transactions', $payload);

            if (! $response->successful()) {
                \Illuminate\Support\Facades\Log::warning('Midtrans create transaction gagal', [
                    'status' => $response->status(),
                    'body'   => mb_substr($response->body(), 0, 300),
                ]);

                return null;
            }

            return $response->json('redirect_url');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Midtrans exception', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Verifikasi signature_key webhook Midtrans (SHA1 over
     * order_id + status_code + '.' + gross_amount + '.' + server key).
     */
    public function verifyNotificationSignature(array $notification): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $orderId   = (string) ($notification['order_id'] ?? '');
        $statusCode = (string) ($notification['status_code'] ?? '');
        $gross     = (string) ($notification['gross_amount'] ?? '');
        $signature = (string) ($notification['signature_key'] ?? '');

        if ($orderId === '' || $signature === '') {
            return false;
        }

        $expected = sha1($orderId . $statusCode . '.' . $gross . '.' . config('loker.midtrans.server_key'));

        return hash_equals($expected, $signature);
    }
}
