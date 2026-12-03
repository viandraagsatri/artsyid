<?php

namespace App\Services;

use App\Models\Portfolio;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PortfolioService
{
    public function createPortfolio(array $validatedData, UploadedFile $imageFile, int $artistId): Portfolio
    {
        $path = $imageFile->store("portfolios/{$artistId}", 'public');

        if ($path === false) {
            throw new \RuntimeException('Gagal menyimpan file gambar portofolio ke penyimpanan.');
        }

        try {
            return Portfolio::create([
                'artist_id'   => $artistId,
                'title'       => $validatedData['title'],
                'image_url'   => '/storage/' . ltrim($path, '/'),
                'description' => $validatedData['description'] ?? null,
            ]);
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }
    }

    public function deletePortfolio(Portfolio $portfolio): void
    {
        $imageUrl = $portfolio->image_url;
        $portfolio->delete();

        if ($imageUrl) {
            $relativePath = ltrim(str_replace('/storage/', '', $imageUrl), '/');
            Storage::disk('public')->delete($relativePath);
        }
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
                throw new \RuntimeException('Gagal menyimpan file gambar baru ke penyimpanan.');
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
                $oldRelativePath = ltrim(str_replace('/storage/', '', $oldImageUrl), '/');
                Storage::disk('public')->delete($oldRelativePath);
            }

            return $portfolio;
        } catch (\Throwable $e) {
            if ($newStoredPath) {
                Storage::disk('public')->delete($newStoredPath);
            }
            throw $e;
        }
    }
}