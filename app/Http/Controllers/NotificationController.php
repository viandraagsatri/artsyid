<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService
    ) {
    }

    public function index(Request $request): View
    {
        $filter = (string) $request->query('filter', 'all');
        if (!in_array($filter, NotificationService::ALLOWED_FILTERS, true)) {
            $filter = 'all';
        }

        $user = $request->user();
        $notifications = $this->notificationService->getPaginatedForUser($user, $filter);
        $unreadCount = $this->notificationService->getUnreadCountForUser($user);
        $totalCount = $this->notificationService->scopedQueryForUser($user)->count();
        $service = $this->notificationService;

        return view('notifications.index', compact(
            'notifications',
            'filter',
            'unreadCount',
            'totalCount',
            'service'
        ));
    }

    public function open(Request $request, Notification $notification): RedirectResponse
    {
        $this->notificationService->markAsRead($notification, $request->user());

        $targetUrl = $this->notificationService->resolveSafeRedirectUrl($notification->link_url, $request->getHost());

        if ($targetUrl === null) {
            return redirect()->back(fallback: route('dashboard'));
        }

        return redirect()->to($targetUrl);
    }

    public function markAsRead(Request $request, Notification $notification): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $this->notificationService->markAsRead($notification, $user);

        if ($request->expectsJson()) {
            return response()->json([
                'ok'           => true,
                'unread_count' => $this->notificationService->getUnreadCountForUser($user),
            ]);
        }

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllAsRead(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $updated = $this->notificationService->markAllAsRead($user);

        if ($request->expectsJson()) {
            return response()->json([
                'ok'           => true,
                'updated'      => $updated,
                'unread_count' => 0,
            ]);
        }

        $message = $updated > 0
            ? "{$updated} notifikasi ditandai sudah dibaca."
            : 'Semua notifikasi sudah dibaca.';

        return back()->with('success', $message);
    }
}
