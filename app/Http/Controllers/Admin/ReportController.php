<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HandleArtistReportRequest;
use App\Models\ArtistReport;
use App\Services\ArtistReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ArtistReportService $artistReportService
    ) {
    }

    public function index(Request $request): View
    {
        $data = $this->artistReportService->getAdminReportsData(
            $request->only(['status', 'search'])
        );

        return view('admin.reports.index', $data);
    }

    public function handle(HandleArtistReportRequest $request, ArtistReport $report): RedirectResponse
    {
        $result = $this->artistReportService->handleReportByAdmin(
            $request->user(),
            $report,
            $request->validated('status'),
            $request->validated('admin_notes'),
            $request->boolean('block_artist'),
            $request->validated('block_reason')
        );

        $handled = $result['report'];
        $reportCode = 'RPT-' . str_pad((string) $handled->id, 4, '0', STR_PAD_LEFT);
        $statusLabel = ArtistReportService::STATUS_META[$handled->status]['label'] ?? $handled->status;
        $blockSuffix = $result['artist_blocked_now'] ? ' dan akun Artist terkait telah diblokir.' : '.';

        return redirect()
            ->route('admin.reports.index')
            ->with('success', "Laporan {$reportCode} berhasil diperbarui ke status \"{$statusLabel}\"{$blockSuffix}");
    }

    public function showEvidence(Request $request, ArtistReport $report): BinaryFileResponse
    {
        return $this->artistReportService->serveEvidence($request->user(), $report);
    }
}
