<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VerifyArtistApplicationRequest;
use App\Models\User;
use App\Services\ArtistApplicationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    public function __construct(
        private readonly ArtistApplicationService $artistApplicationService
    ) {
    }

    public function index(Request $request): View
    {
        $rawFilter = (string) $request->query('status', 'all');
        $filter = in_array($rawFilter, ArtistApplicationService::ALLOWED_STATUS_FILTERS, true)
            ? $rawFilter
            : 'all';

        $search = trim((string) $request->query('search', ''));
        $searchParam = $search !== '' ? $search : null;

        $applications = $this->artistApplicationService->getApplicationsForAdmin($filter, $searchParam);
        $stats = $this->artistApplicationService->getApplicationStats();
        $tabCounts = $this->artistApplicationService->getStatusCountsForSearch($searchParam);
        $service = $this->artistApplicationService;

        return view('admin.applications.index', compact(
            'applications',
            'stats',
            'tabCounts',
            'filter',
            'search',
            'service'
        ));
    }

    public function verify(VerifyArtistApplicationRequest $request, User $user): RedirectResponse
    {
        $action = $request->validated('action');
        $adminNotes = $request->validated('admin_notes');

        try {
            if ($action === 'approve') {
                $this->artistApplicationService->approveApplication($user, $adminNotes);
                return back()->with('success', "Pengajuan artist {$user->name} berhasil disetujui! Akun telah ditingkatkan menjadi Artist.");
            }

            $this->artistApplicationService->rejectApplication($user, (string) $adminNotes);
            return back()->with('success', "Pengajuan artist {$user->name} telah ditolak.");
        } catch (DomainException $e) {
            return back()->withErrors(['verification' => $e->getMessage()]);
        }
    }
}
