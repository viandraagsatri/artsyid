<?php

namespace App\Services;

use App\Models\ArtistProfile;
use App\Models\CommissionMenu;
use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProfileService
{
    private const PROFILE_STORAGE_PREFIX = '/storage/profiles/';

    private const ALLOWED_MEDIA_FOLDERS = ['avatars', 'banner'];

    public function updateProfile(User $user, array $data): bool
    {
        return $user->update([
            'name' => $data['name'],
            'bio'  => $data['bio'] ?? null,
        ]);
    }

    public function updatePassword(User $user, string $newPassword): bool
    {
        return $user->update([
            'password' => Hash::make($newPassword),
        ]);
    }

    public function updateArtistProfile(User $user, array $data): ArtistProfile
    {
        return ArtistProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'bank_name'      => $data['bank_name'],
                'account_number' => $data['account_number'],
                'account_holder' => $data['account_holder'],
                'tos'            => [
                    'bisa_digambar'  => $this->toLines($data['tos_bisa']),
                    'tidak_menerima' => $this->toLines($data['tos_tidak']),
                ],
            ]
        );
    }

    public function formatTosText(?ArtistProfile $artistProfile): array
    {
        $tos = is_array($artistProfile?->tos) ? $artistProfile->tos : [];

        $bisa = is_array($tos['bisa_digambar'] ?? null)
            ? implode("\n", array_filter(array_map('strval', $tos['bisa_digambar']), fn (string $line) => trim($line) !== ''))
            : '';

        $tidak = is_array($tos['tidak_menerima'] ?? null)
            ? implode("\n", array_filter(array_map('strval', $tos['tidak_menerima']), fn (string $line) => trim($line) !== ''))
            : '';

        return [
            'tos_bisa'  => $bisa,
            'tos_tidak' => $tidak,
        ];
    }

    public function getArtistCatalogMenus(User $artist, bool $onlyActive): Collection
    {
        $query = CommissionMenu::with([
            'category',
            'samples' => fn ($q) => $q->orderBy('id'),
        ])->where('artist_id', $artist->id);

        if ($onlyActive) {
            $query->where('is_active', true);
        }

        return $query->orderBy('id')->get();
    }

    public function getArtistPortfolios(User $artist): Collection
    {
        return Portfolio::where('artist_id', $artist->id)
            ->latest()
            ->get();
    }

    public function updatePhoto(User $user, UploadedFile $foto): bool
    {
        $oldFotoUrl = $user->foto_url;
        $oldAvatarUrl = $user->avatar_url;

        $newPath = $foto->store('profiles/avatars', 'public');
        if ($newPath === false) {
            throw new RuntimeException('Gagal menyimpan foto profil ke penyimpanan.');
        }

        $newUrl = '/storage/' . ltrim($newPath, '/');

        try {
            $updated = $user->update([
                'foto_url'   => $newUrl,
                'avatar_url' => $newUrl,
            ]);

            $this->deleteLocalProfileFile($oldFotoUrl);
            if ($oldAvatarUrl !== $oldFotoUrl) {
                $this->deleteLocalProfileFile($oldAvatarUrl);
            }

            return $updated;
        } catch (Throwable $e) {
            if (Storage::disk('public')->exists($newPath)) {
                Storage::disk('public')->delete($newPath);
            }

            throw $e;
        }
    }

    public function updateBanner(User $user, UploadedFile $foto): bool
    {
        $oldBannerUrl = $user->banner_url;

        $newPath = $foto->store('profiles/banner', 'public');
        if ($newPath === false) {
            throw new RuntimeException('Gagal menyimpan banner profil ke penyimpanan.');
        }

        try {
            $updated = $user->update([
                'banner_url' => '/storage/' . ltrim($newPath, '/'),
            ]);

            $this->deleteLocalProfileFile($oldBannerUrl);

            return $updated;
        } catch (Throwable $e) {
            if (Storage::disk('public')->exists($newPath)) {
                Storage::disk('public')->delete($newPath);
            }

            throw $e;
        }
    }

    public function servePublicMedia(string $folder, string $filename): StreamedResponse
    {
        if (
            ! in_array($folder, self::ALLOWED_MEDIA_FOLDERS, true)
            || str_contains($filename, '..')
            || str_contains($filename, '/')
            || str_contains($filename, '\\')
            || ! preg_match('/^[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp)$/i', $filename)
        ) {
            abort(404);
        }

        $relativePath = "profiles/{$folder}/{$filename}";

        if (! Storage::disk('public')->exists($relativePath)) {
            abort(404);
        }

        return Storage::disk('public')->response($relativePath, null, [
            'Cache-Control' => 'public, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function deleteLocalProfileFile(?string $url): void
    {
        if (
            ! is_string($url)
            || ! str_starts_with($url, self::PROFILE_STORAGE_PREFIX)
            || str_contains($url, '..')
        ) {
            return;
        }

        $relativePath = substr($url, strlen('/storage/'));
        if ($relativePath !== '') {
            Storage::disk('public')->delete($relativePath);
        }
    }

    private function toLines(string $text): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $text) ?: []),
            fn (string $line) => $line !== ''
        ));
    }
}
