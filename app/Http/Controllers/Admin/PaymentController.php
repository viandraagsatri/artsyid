<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApprovePaymentRequest;
use App\Http\Requests\Admin\RejectPaymentRequest;
use App\Models\Payment;
use App\Services\AdminPaymentService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function __construct(
        private readonly AdminPaymentService $adminPaymentService
    ) {
    }

    public function index(Request $request): View
    {
        [$status, $invoiceType, $search, $dateFrom, $dateTo] = $this->resolveFilters($request);

        $payments = $this->adminPaymentService->getPaymentsForAdmin($status, $invoiceType, $search !== '' ? $search : null, $dateFrom, $dateTo);
        $stats = $this->adminPaymentService->getStats();
        $statusCounts = $this->adminPaymentService->getStatusCountsForFilter(
            $invoiceType,
            $dateFrom,
            $dateTo,
            $search !== '' ? $search : null
        );
        $invoiceTypeCounts = $this->adminPaymentService->getInvoiceTypeCountsForFilter(
            $status,
            $dateFrom,
            $dateTo,
            $search !== '' ? $search : null
        );
        $service = $this->adminPaymentService;

        return view('admin.payments.index', compact(
            'payments',
            'stats',
            'statusCounts',
            'invoiceTypeCounts',
            'status',
            'invoiceType',
            'search',
            'dateFrom',
            'dateTo',
            'service'
        ));
    }

    public function export(Request $request): StreamedResponse|RedirectResponse
    {
        [$status, $invoiceType, $search, $dateFrom, $dateTo] = $this->resolveFilters($request);
        $records = $this->adminPaymentService->getPaymentsForExport($status, $invoiceType, $search !== '' ? $search : null, $dateFrom, $dateTo);

        if ($records->isEmpty()) {
            $params = array_filter([
                'status'       => $status !== 'all' ? $status : null,
                'invoice_type' => $invoiceType !== 'all' ? $invoiceType : null,
                'search'       => $search !== '' ? $search : null,
                'date_from'    => $dateFrom !== '' ? $dateFrom : null,
                'date_to'      => $dateTo !== '' ? $dateTo : null,
            ], fn ($v) => $v !== null);

            return redirect()
                ->route('admin.payments.index', $params)
                ->withErrors([
                    'export' => 'Data transaksi kosong. Tidak ada data yang ditampilkan untuk diekspor ke CSV.',
                ]);
        }

        $filename = 'audit-transaksi-artsyid-' . now()->timezone('Asia/Jakarta')->format('Ymd-His') . '.csv';
        $service = $this->adminPaymentService;

        return response()->streamDownload(function () use ($records, $service) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Referensi Transaksi',
                'Nomor Invoice',
                'Jenis Invoice',
                'Status Invoice',
                'Nomor Order',
                'Client',
                'Artist',
                'Nominal Pembayaran (Rp)',
                'Nominal Tagihan (Rp)',
                'Metode Pembayaran',
                'Status Transaksi',
                'Waktu Dibuat (WIB)',
                'Waktu Dibayar (WIB)',
                'Diverifikasi Oleh',
            ], ',', '"', '');

            foreach ($records as $payment) {
                $invoice = $payment->invoice;
                $order = $invoice?->order;
                $reference = $payment->transaction_id ?: sprintf('PAY-%05d', $payment->id);

                fputcsv($handle, array_map([$service, 'sanitizeCsvCell'], [
                    $reference,
                    $invoice?->invoice_number ?? '-',
                    AdminPaymentService::INVOICE_TYPE_LABELS[$invoice?->invoice_type ?? ''] ?? ($invoice?->invoice_type ?? '-'),
                    AdminPaymentService::INVOICE_STATUS_LABELS[$invoice?->status ?? ''] ?? ($invoice?->status ?? '-'),
                    $order?->order_number ?? '-',
                    $order?->client?->name ?? 'Pengguna Terhapus',
                    $order?->artist?->name ?? 'Artist Terhapus',
                    number_format((float) $payment->amount, 2, '.', ''),
                    number_format((float) ($invoice?->amount ?? 0), 2, '.', ''),
                    $service->formatPaymentMethod($payment->payment_method),
                    AdminPaymentService::PAYMENT_STATUS_LABELS[$payment->payment_status ?? ''] ?? $payment->payment_status,
                    $payment->created_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') ?? '-',
                    $payment->paid_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') ?? 'Belum dibayar',
                    $payment->verifiedByAdmin?->name ?? '-',
                ]), ',', '"', '');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function approve(ApprovePaymentRequest $request, Payment $payment): RedirectResponse
    {
        try {
            $updated = $this->adminPaymentService->approvePayment($payment, $request->user(), $request->validated('audit_notes'));
            $ref = $updated->transaction_id ?: sprintf('PAY-%05d', $updated->id);

            return back()->with('success', "Transaksi {$ref} berhasil disetujui dan status invoice terkait diperbarui menjadi lunas.");
        } catch (DomainException $e) {
            return back()->withErrors(['payment_action' => $e->getMessage()]);
        }
    }

    public function reject(RejectPaymentRequest $request, Payment $payment): RedirectResponse
    {
        try {
            $updated = $this->adminPaymentService->rejectPayment($payment, $request->user(), $request->validated('rejection_reason'));
            $ref = $updated->transaction_id ?: sprintf('PAY-%05d', $updated->id);

            return back()->with('success', "Transaksi {$ref} telah ditolak. Tagihan invoice tetap terbuka agar Client dapat mengulang pembayaran melalui Midtrans Snap.");
        } catch (DomainException $e) {
            return back()->withErrors(['payment_action' => $e->getMessage()]);
        }
    }

    private function resolveFilters(Request $request): array
    {
        $status = (string) $request->query('status', 'all');
        if (!in_array($status, AdminPaymentService::ALLOWED_STATUS_FILTERS, true)) {
            $status = 'all';
        }

        $invoiceType = (string) $request->query('invoice_type', 'all');
        if (!in_array($invoiceType, AdminPaymentService::ALLOWED_INVOICE_TYPES, true)) {
            $invoiceType = 'all';
        }

        $search = trim((string) $request->query('search', ''));
        $dates = $this->adminPaymentService->normalizeDateRange(
            $request->query('date_from'),
            $request->query('date_to')
        );

        return [$status, $invoiceType, $search, $dates['date_from'], $dates['date_to']];
    }
}
