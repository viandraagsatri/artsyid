<?php

namespace App\Jobs;

use App\Models\OrderTrack;
use App\Services\WatermarkService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class WatermarkImageJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(
        public readonly int $trackId,
        public readonly string $sourceRelativePath,
        public readonly bool $deleteSourceAfter = true
    ) {
    }

    public function handle(WatermarkService $watermarkService): void
    {
        $disk = Storage::disk('local');
        $track = OrderTrack::query()->find($this->trackId);

        if (! $track) {
            if ($this->deleteSourceAfter && preg_match('#^order-tracks/\d+/raw/[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp)$#i', $this->sourceRelativePath)) {
                $disk->delete($this->sourceRelativePath);
            }

            return;
        }

        if (! $disk->exists($this->sourceRelativePath)) {
            return;
        }

        $orderId = (int) $track->order_id;

        if ($track->step_order === 4 && ! $this->deleteSourceAfter && $track->final_file_url !== $this->sourceRelativePath) {
            return;
        }

        $watermarkedPath = $watermarkService->generateWatermarkedPreview($this->sourceRelativePath, $orderId);

        $previousWatermark = null;
        $updated = DB::transaction(function () use ($watermarkService, $watermarkedPath, $disk, $orderId, &$previousWatermark): bool {
            $lockedTrack = OrderTrack::query()
                ->whereKey($this->trackId)
                ->lockForUpdate()
                ->first();

            if (! $lockedTrack || $lockedTrack->status !== 'review') {
                return false;
            }

            if ($lockedTrack->step_order === 4 && ! $this->deleteSourceAfter && $lockedTrack->final_file_url !== $this->sourceRelativePath) {
                return false;
            }

            $existing = (string) ($lockedTrack->watermarked_image_url ?? '');
            if ($existing !== '' && $existing !== $watermarkedPath && $watermarkService->isValidWatermarkedPath($existing, $orderId)) {
                $previousWatermark = $existing;
            }

            $lockedTrack->update([
                'watermarked_image_url' => $watermarkedPath,
            ]);

            return true;
        });

        if (! $updated) {
            $disk->delete($watermarkedPath);

            return;
        }

        if ($previousWatermark !== null) {
            $disk->delete($previousWatermark);
        }

        if ($this->deleteSourceAfter && $watermarkService->isValidRawPath($this->sourceRelativePath, $orderId)) {
            $disk->delete($this->sourceRelativePath);
        }
    }
}
