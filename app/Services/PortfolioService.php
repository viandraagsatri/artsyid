<?php

namespace App\Services;

use App\Models\Portfolio;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PortfolioService
{
    private const STORAGE_PREFIX = '/storage/portfolios/';

    public function getArtistPortfolios(int $artistId): Collection
    {
        return Portfolio::where('artist_id', $artistId)
            ->latest()
            ->get();
    }

    public function createPortfolio(array $validatedData, UploadedFile $imageFile, int $artistId): Portfolio
    {
        $path = $imageFile->store("portfolios/{$artistId}", 'public');

        if ($path === false) {
            throw new RuntimeException('Gagal menyimpan file gambar portofolio ke penyimpanan.');
        }

        try {
            return Portfolio::create([
                'artist_id'   => $artistId,
                'title'       => $validatedData['title'],
                'image_url'   => '/storage/' . ltrim($path, '/'),
                'description' => $validatedData['description'] ?? null,
            ]);
        } catch (Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }
    }

    public function deletePortfolio(Portfolio $portfolio): void
    {
        $imageUrl = $portfolio->image_url;
        $portfolio->delete();

        $this->deleteLocalPortfolioFile($imageUrl);
    }

    public function updatePortfolio(Portfolio $portfolio, array $validatedData, ?UploadedFile $newImageFile = null): Portfolio
    {
        //simpen path gambar lama buat cadangan klo" artistnya ga ganti gambar
        $oldImageUrl = $portfolio->image_url;
        $newImageUrl = $oldImageUrl;
        $newStoredPath = null;

        //klo artist mengunggah file gambar baru, simpan ke folder storage/{artist_id}
        if ($newImageFile) {
            $newStoredPath = $newImageFile->store("portfolios/{$portfolio->artist_id}", 'public');

            if ($newStoredPath === false) {
                throw new RuntimeException('Gagal menyimpan file gambar baru ke penyimpanan.');
            }

            //ubah path menjadi '/storage/portfolios/...' untuk disimpan ke kolom image_url
            $newImageUrl = '/storage/' . ltrim($newStoredPath, '/');
        }

        try {
            $portfolio->update([
                'title'       => $validatedData['title'],
                'image_url'   => $newImageUrl,
                'description' => $validatedData['description'] ?? null,
            ]);

            if ($newStoredPath && $oldImageUrl) {
                $this->deleteLocalPortfolioFile($oldImageUrl);
            }

            return $portfolio;
        } catch (Throwable $e) {
            if ($newStoredPath) {
                Storage::disk('public')->delete($newStoredPath);
            }
            throw $e;
        }
    }

    public function servePublicImage(int $artistId, string $filename): StreamedResponse
    {
        if (
            $artistId <= 0
            || str_contains($filename, '..')
            || str_contains($filename, '/')
            || str_contains($filename, '\\')
            || ! preg_match('/^[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp)$/i', $filename)
        ) {
            abort(404);
        }

        $relativePath = "portfolios/{$artistId}/{$filename}";

        if (! Storage::disk('public')->exists($relativePath)) {
            abort(404);
        }

        return Storage::disk('public')->response($relativePath, null, [
            'Cache-Control' => 'public, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function deleteLocalPortfolioFile(?string $imageUrl): void
    {
        if (
            ! is_string($imageUrl)
            || ! str_starts_with($imageUrl, self::STORAGE_PREFIX)
            || str_contains($imageUrl, '..')
        ) {
            return;
        }

        $relativePath = substr($imageUrl, strlen('/storage/'));
        if ($relativePath !== '') {
            Storage::disk('public')->delete($relativePath);
        }
    }
}