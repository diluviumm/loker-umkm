<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\PremiumInvoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/**
 * F23: riwayat pembayaran & invoice premium untuk owner.
 * Invoice PDF (dompdf) + detail status (pending/lunas/ditolak/batal).
 */
class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $status = (string) $request->input('status', '');

        $invoices = PremiumInvoice::with('job:id,posisi,slug')
            ->where('user_id', auth()->id())
            ->when(in_array($status, PremiumInvoice::STATUSES, true) && $status !== '', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'pending' => PremiumInvoice::where('user_id', auth()->id())->where('status', 'pending')->count(),
            'lunas'   => PremiumInvoice::where('user_id', auth()->id())->where('status', 'lunas')->count(),
            'total'   => PremiumInvoice::where('user_id', auth()->id())->count(),
        ];

        return view('business.invoices', compact('invoices', 'stats', 'status'));
    }

    public function show(PremiumInvoice $invoice)
    {
        $this->authorizeOwner($invoice);

        return view('business.invoice-show', compact('invoice'));
    }

    public function pdf(PremiumInvoice $invoice)
    {
        $this->authorizeOwner($invoice);

        $pdf = Pdf::loadView('business.invoice-pdf', compact('invoice'));

        return $pdf->stream($invoice->invoice_number . '.pdf');
    }

    private function authorizeOwner(PremiumInvoice $invoice): void
    {
        if ((int) $invoice->user_id !== (int) auth()->id()) {
            abort(403, 'Invoice ini bukan milik Anda.');
        }
    }
}
