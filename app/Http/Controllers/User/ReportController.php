<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreArtistReportRequest;
use App\Services\ArtistReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private readonly ArtistReportService $artistReportService
    ) {
    }

    public function index(Request $request): View
    {
        $data = $this->artistReportService->getClientReportsData(
            $request->user(),
            $request->only(['status', 'search', 'artist_id', 'order_id'])
        );

        return view('user.reports.index', $data);
    }

    public function store(StoreArtistReportRequest $request): RedirectResponse
    {
        $report = $this->artistReportService->submitClientReport(
            $request->user(),
            $request->validated(),
            $request->file('evidence')
        );

        $reportCode = 'RPT-' . str_pad((string) $report->id, 4, '0', STR_PAD_LEFT);
        $message = "Laporan {$reportCode} berhasil dikirim dan akan segera ditinjau oleh Administrator.";

        if ($request->boolean('_from_order') && $report->order_id) {
            return redirect()
                ->route('user.orders.show', ['order' => $report->order_id])
                ->with('success', $message);
        }

        return redirect()
            ->route('user.reports.index')
            ->with('success', $message);
    }
}
