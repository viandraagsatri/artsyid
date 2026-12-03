<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderTrack;
use App\Models\Review;
use App\Models\User;
use App\Services\Concerns\InteractsWithCatalogData;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CompletedArtworkService
{
    use InteractsWithCatalogData;

    public const ALLOWED_FILTERS = ['all', 'unreviewed', 'reviewed'];

    public function __construct(
        private readonly WatermarkService $watermarkService,
        private readonly NotificationService $notificationService
    ) {
    }

    public function getClientCompletedArtworksData(User $client, array $rawFilters = []): array
    {
        $rawFilter = $this->scalarParam($rawFilters, 'filter', 'all');
        $activeFilter = in_array($rawFilter, self::ALLOWED_FILTERS, true) ? $rawFilter : 'all';
        $search = trim($this->scalarParam($rawFilters, 'search'));

        $baseClientQuery = Order::query()
            ->where('client_id', $client->id)
            ->where('status', 'completed');

        $completedCount = (clone $baseClientQuery)->count();
        $reviewedCount = (clone $baseClientQuery)->whereHas('review')->count();
        $stats = [
            'completed_count' => $completedCount,
            'reviewed_count' => $reviewedCount,
            'unreviewed_count' => max(0, $completedCount - $reviewedCount),
            'total_tips' => (int) round((float) Review::query()->where('client_id', $client->id)->sum('tip_amount')),
        ];

        $searchFilteredQuery = (clone $baseClientQuery);
        $this->applySearchFilter($searchFilteredQuery, $search);

        $allCount = (clone $searchFilteredQuery)->count();
        $unreviewedTabCount = (clone $searchFilteredQuery)->whereDoesntHave('review')->count();
        $reviewedTabCount = (clone $searchFilteredQuery)->whereHas('review')->count();

        $listQuery = (clone $searchFilteredQuery);
        if ($activeFilter === 'unreviewed') {
            $listQuery->whereDoesntHave('review');
        } elseif ($activeFilter === 'reviewed') {
            $listQuery->whereHas('review');
        }

        $paginator = $listQuery
            ->with([
                'artist:id,name,avatar_url',
                'commissionMenu:id,title,category_id',
                'commissionMenu.category:id,name',
                'tracks' => fn ($q) => $q->where('step_order', 4)->orderBy('id'),
                'invoices' => fn ($q) => $q->where('invoice_type', 'final')->where('status', 'paid')->orderByDesc('id'),
                'review',
            ])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(8)
            ->withQueryString();

        $artworks = collect($paginator->items())
            ->map(fn (Order $order): array => $this->formatCompletedArtworkCard($order))
            ->values()
            ->all();

        $searchQuery = $search !== '' ? ['search' => $search] : [];
        $filterTabs = [
            [
                'key' => 'all',
                'label' => 'Semua Karya',
                'count' => $allCount,
                'active' => $activeFilter === 'all',
                'url' => route('user.completed.index', $searchQuery),
            ],
            [
                'key' => 'unreviewed',
                'label' => 'Belum Diulas',
                'count' => $unreviewedTabCount,
                'active' => $activeFilter === 'unreviewed',
                'url' => route('user.completed.index', array_merge($searchQuery, ['filter' => 'unreviewed'])),
            ],
            [
                'key' => 'reviewed',
                'label' => 'Sudah Diulas',
                'count' => $reviewedTabCount,
                'active' => $activeFilter === 'reviewed',
                'url' => route('user.completed.index', array_merge($searchQuery, ['filter' => 'reviewed'])),
            ],
        ];

        $filters = [
            'filter' => $activeFilter,
            'search' => $search,
        ];
        $hasActiveFilters = $activeFilter !== 'all' || $search !== '';

        $pagination = [
            'showing_count' => $paginator->count(),
            'total' => $paginator->total(),
            'current_page' => $paginator->currentPage(),
            'last_page' => max(1, $paginator->lastPage()),
            'has_pages' => $paginator->hasPages(),
            'prev_url' => $paginator->previousPageUrl(),
            'next_url' => $paginator->nextPageUrl(),
            'pages' => $this->buildPaginationItems($paginator),
        ];

        return compact('stats', 'filterTabs', 'filters', 'hasActiveFilters', 'artworks', 'pagination');
    }

    public function serveFinalArtwork(User $client, Order $order, bool $asDownload = false): BinaryFileResponse
    {
        if ((int) $order->client_id !== (int) $client->id) {
            throw new AuthorizationException('Anda tidak berhak mengakses karya final pesanan ini.');
        }

        if ($order->status !== 'completed') {
            throw new AuthorizationException('Berkas karya final tanpa watermark hanya dapat diakses setelah pesanan selesai dan lunas.');
        }

        $hasPaidFinalInvoice = $order->invoices()
            ->where('invoice_type', 'final')
            ->where('status', 'paid')
            ->exists();

        if (! $hasPaidFinalInvoice) {
            throw new AuthorizationException('Berkas karya final hanya dapat diunduh setelah invoice pelunasan berstatus lunas.');
        }

        $track = OrderTrack::query()
            ->where('order_id', $order->id)
            ->where('step_order', 4)
            ->first();

        $path = (string) ($track?->final_file_url ?? '');
        if ($path === '' || ! $this->watermarkService->isValidFinalPath($path, (int) $order->id)) {
            abort(404);
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            abort(404);
        }

        $headers = [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($asDownload) {
            $safeOrderNumber = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $order->order_number) ?: (string) $order->id;
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION) ?: 'png');
            $downloadName = "ARTSY-FINAL-{$safeOrderNumber}.{$ext}";

            return response()->download($disk->path($path), $downloadName, $headers);
        }

        return response()->file($disk->path($path), $headers);
    }

    public function submitReviewByClient(User $client, Order $order, array $validated): Review
    {
        return DB::transaction(function () use ($client, $order, $validated): Review {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedOrder->client_id !== (int) $client->id) {
                throw new AuthorizationException('Anda tidak berhak memberikan ulasan untuk pesanan ini.');
            }

            if ($lockedOrder->status !== 'completed') {
                throw ValidationException::withMessages([
                    'review' => 'Ulasan hanya dapat dikirim untuk pesanan yang sudah selesai.',
                ]);
            }

            $hasPaidFinalInvoice = $lockedOrder->invoices()
                ->where('invoice_type', 'final')
                ->where('status', 'paid')
                ->exists();

            if (! $hasPaidFinalInvoice) {
                throw ValidationException::withMessages([
                    'review' => 'Ulasan hanya dapat dikirim setelah pelunasan akhir terverifikasi lunas.',
                ]);
            }

            if (Review::query()->where('order_id', $lockedOrder->id)->exists()) {
                throw ValidationException::withMessages([
                    'review' => 'Anda sudah memberikan ulasan untuk pesanan ini.',
                ]);
            }

            $rating = max(1, min(5, (int) $validated['rating']));
            $rawComment = $validated['comment'] ?? null;
            $comment = is_string($rawComment) ? trim($rawComment) : null;
            $tipAmount = max(0, (int) ($validated['tip_amount'] ?? 0));

            $review = Review::create([
                'order_id' => $lockedOrder->id,
                'client_id' => $lockedOrder->client_id,
                'artist_id' => $lockedOrder->artist_id,
                'rating' => $rating,
                'comment' => $comment !== '' ? $comment : null,
                'tip_amount' => $tipAmount,
            ]);

            $this->notificationService->notifyReviewSubmitted($review, $lockedOrder);

            return $review;
        });
    }

    private function applySearchFilter(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $pattern = '%' . $this->escapeLike(mb_strtolower($search, 'UTF-8')) . '%';

        $query->where(function (Builder $sub) use ($pattern): void {
            $sub->whereRaw("LOWER(orders.order_number) LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereHas('commissionMenu', fn (Builder $q) => $q->whereRaw("LOWER(title) LIKE ? ESCAPE '!'", [$pattern]))
                ->orWhereHas('artist', fn (Builder $q) => $q->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]));
        });
    }

    private function formatCompletedArtworkCard(Order $order): array
    {
        $artistName = $order->artist?->name ?? 'Artist Artsy';
        $paidFinalInvoice = $order->invoices->first();
        $hasPaidFinalInvoice = $paidFinalInvoice !== null;
        $stageFourTrack = $order->tracks->first();
        $finalPath = (string) ($stageFourTrack?->final_file_url ?? '');
        $disk = Storage::disk('local');

        $hasFinalFile = $hasPaidFinalInvoice
            && $finalPath !== ''
            && $this->watermarkService->isValidFinalPath($finalPath, (int) $order->id)
            && $disk->exists($finalPath);

        $fileExt = $hasFinalFile
            ? strtoupper(pathinfo($finalPath, PATHINFO_EXTENSION) ?: 'PNG')
            : null;
        $fileSizeLabel = $hasFinalFile
            ? $this->formatBytes((int) $disk->size($finalPath))
            : null;

        $completedAt = $paidFinalInvoice?->paid_at ?? $order->updated_at;
        $review = $order->review;

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'menu_title' => $order->commissionMenu?->title ?? 'Paket Komisi',
            'category_name' => $order->commissionMenu?->category?->name ?? 'Umum',
            'menu_url' => $order->commission_menu_id
                ? route('katalog.detail', ['id' => $order->commission_menu_id])
                : route('katalog'),
            'artist_name' => $artistName,
            'artist_initial' => mb_strtoupper(mb_substr($artistName, 0, 1, 'UTF-8'), 'UTF-8'),
            'artist_avatar_url' => self::resolveSafeImageUrl($order->artist?->avatar_url),
            'total_amount' => (int) round((float) $order->total_amount),
            'completed_at_label' => $completedAt
                ? $completedAt->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : '-',
            'has_paid_final_invoice' => $hasPaidFinalInvoice,
            'has_final_file' => $hasFinalFile,
            'final_preview_url' => $hasFinalFile
                ? route('user.completed.preview', ['order' => $order->id])
                : null,
            'final_download_url' => $hasFinalFile
                ? route('user.completed.download', ['order' => $order->id])
                : null,
            'final_file_ext' => $fileExt,
            'final_file_size_label' => $fileSizeLabel,
            'can_review' => $review === null && $hasPaidFinalInvoice,
            'review' => $review ? [
                'id' => $review->id,
                'rating' => max(1, min(5, (int) $review->rating)),
                'comment' => $review->comment ?? '',
                'tip_amount' => (int) round((float) ($review->tip_amount ?? 0)),
                'created_at_label' => $review->created_at
                    ? $review->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                    : '-',
            ] : null,
            'review_store_url' => route('user.completed.review', ['order' => $order->id]),
            'order_detail_url' => route('user.orders.show', ['order' => $order->id]),
            'receipt_url' => $paidFinalInvoice
                ? route('user.invoices.receipt', ['invoice' => $paidFinalInvoice->id])
                : null,
        ];
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
        }

        return max(1, (int) round($bytes / 1024)) . ' KB';
    }
}
