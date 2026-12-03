<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\ClientInvoiceService;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly ClientInvoiceService $clientInvoiceService,
        private readonly MidtransService $midtransService
    ) {
    }

    public function index(Request $request): View
    {
        $data = $this->clientInvoiceService->getClientInvoicesData(
            $request->user(),
            $request->only(['filter', 'search', 'order_id'])
        );

        return view('user.invoices.index', $data);
    }

    public function pay(Request $request, Invoice $invoice): JsonResponse
    {
        $result = $this->midtransService->createSnapTokenForInvoice($request->user(), $invoice);

        return response()->json($result);
    }

    public function syncStatus(Request $request, Invoice $invoice): JsonResponse
    {
        $result = $this->midtransService->syncPaymentStatus($request->user(), $invoice);

        return response()->json($result);
    }

    public function receipt(Request $request, Invoice $invoice): View
    {
        $data = $this->clientInvoiceService->getClientInvoiceReceiptData($request->user(), $invoice);

        return view('user.invoices.receipt', $data);
    }

    public function reissueFinal(Request $request, Invoice $invoice): RedirectResponse
    {
        $newInvoice = $this->clientInvoiceService->reissueExpiredFinalInvoice($request->user(), $invoice);

        return redirect()
            ->route('user.invoices.index', ['search' => $newInvoice->invoice_number])
            ->with(
                'success',
                "Tagihan pelunasan baru ({$newInvoice->invoice_number}) berhasil diterbitkan dengan batas waktu 2 hari. Silakan lanjutkan pembayaran via Midtrans."
            );
    }
}
