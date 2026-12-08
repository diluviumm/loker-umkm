<?php

namespace App\Http\Controllers;

use App\Models\PremiumInvoice;
use App\Services\MidtransService;
use Illuminate\Http\Request;

/**
 * F31: pembayaran otomatis Midtrans (gated) + webhook signature-verified.
 * Route webhook dikecualikan dari CSRF (patch call server Midtrans).
 */
class PaymentController extends Controller
{
    public function __construct(private MidtransService $midtrans)
    {
    }

    /** Owner klik "Bayar Otomatis" pada invoice pending. */
    public function pay(Request $request, PremiumInvoice $invoice)
    {
        if ((int) $invoice->user_id !== (int) auth()->id()) {
            abort(403, 'Invoice ini bukan milik Anda.');
        }

        if (! $this->midtrans->isConfigured()) {
            return back()->with('error', 'Pembayaran otomatis belum diaktifkan. Gunakan transfer manual + unggah bukti pembayaran.');
        }

        if ($invoice->status !== 'pending') {
            return back()->with('error', 'Invoice ini sudah ' . $invoice->status . '.');
        }

        $redirectUrl = $this->midtrans->createSnapTransaction($invoice, $request->user());

        if (! $redirectUrl) {
            return back()->with('error', 'Gagal membuat transaksi pembayaran. Coba lagi atau hubungi admin.');
        }

        return redirect()->away($redirectUrl);
    }

    /** Webhook Midtrans: tandai invoice lunas bila signature valid + settled. */
    public function webhook(Request $request)
    {
        $notification = $request->all();

        if (! $this->midtrans->verifyNotificationSignature(is_array($notification) ? $notification : [])) {
            \Illuminate\Support\Facades\Log::warning('Webhook midtrans: signature tidak valid', [
                'order_id' => $notification['order_id'] ?? '?',
            ]);

            return response()->json(['status' => 'invalid signature'], 403);
        }

        $invoice = PremiumInvoice::where('invoice_number', (string) ($notification['order_id'] ?? ''))->first();

        if (! $invoice) {
            return response()->json(['status' => 'invoice not found'], 404);
        }

        $transactionStatus = (string) ($notification['transaction_status'] ?? '');
        $fraudStatus      = (string) ($notification['fraud_status'] ?? '');

        if (in_array($transactionStatus, ['capture', 'settlement'], true) && ($fraudStatus === '' || $fraudStatus === 'accept')) {
            if ($invoice->status !== 'lunas') {
                $invoice->markPaid();
            }

            return response()->json(['status' => 'invoice marked paid']);
        }

        if (in_array($transactionStatus, ['expire', 'cancel', 'deny'], true)) {
            // Status tetap pending sampai owner membayar ulang / admin menindak.
            return response()->json(['status' => 'not settled']);
        }

        return response()->json(['status' => 'ignored']);
    }
}
