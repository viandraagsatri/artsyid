<?php

namespace App\Http\Controllers\Artist;

use App\Http\Controllers\Controller;
use App\Http\Requests\Artist\StoreDynamicInvoiceRequest;
use App\Http\Requests\Artist\UploadTrackDraftRequest;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderTrack;
use App\Services\OrderTrackerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrackerController extends Controller
{
    public function __construct(
        private readonly OrderTrackerService $orderTrackerService
    ) {
    }

    public function index(Request $request): View
    {
        $data = $this->orderTrackerService->getArtistTrackerData(
            $request->user(),
            $request->only(['filter', 'search', 'order'])
        );

        return view('artist.tracker.index', $data);
    }

    public function uploadDraft(UploadTrackDraftRequest $request, Order $order, OrderTrack $track): RedirectResponse
    {
        $updatedTrack = $this->orderTrackerService->uploadTrackDraft(
            $request->user(),
            $order,
            $track,
            $request->file('draft_image'),
            $request->validated('notes')
        );

        $message = (int) $updatedTrack->step_order === 4
            ? "Draf tahap {$updatedTrack->stage_name} berhasil diunggah, berkas final diamankan, dan watermark pratinjau telah diproses untuk client."
            : "Draf tahap {$updatedTrack->stage_name} berhasil diunggah dengan pratinjau ber-watermark untuk ditinjau client.";

        return redirect()
            ->route('artist.tracker.index', ['order' => $order->id])
            ->with('success', $message);
    }

    public function storeDynamicInvoice(StoreDynamicInvoiceRequest $request, Order $order): RedirectResponse
    {
        $invoice = $this->orderTrackerService->createDynamicInvoiceByArtist(
            $request->user(),
            $order,
            $request->validated()
        );

        return redirect()
            ->route('artist.tracker.index', ['order' => $order->id])
            ->with('success', "Pengajuan biaya tambahan {$invoice->invoice_number} berhasil dikirim ke client untuk disetujui.");
    }

    public function cancelDynamicInvoice(Request $request, Order $order, Invoice $invoice): RedirectResponse
    {
        $cancelled = $this->orderTrackerService->cancelDynamicInvoiceByArtist(
            $request->user(),
            $order,
            $invoice
        );

        return redirect()
            ->route('artist.tracker.index', ['order' => $order->id])
            ->with('success', "Pengajuan biaya tambahan {$cancelled->invoice_number} berhasil dibatalkan.");
    }
}
