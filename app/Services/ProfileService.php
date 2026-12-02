<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfileService
{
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

    public function updatePhoto(User $user, UploadedFile $foto) : bool
    {
        $oldPath = $user->foto_url ? str_replace('/storage/', '', $user->foto_url) : null;
        
        $newPath = $foto->store('profiles/avatars', 'public');

        try {
            $updated = $user->update([
                'foto_url' => '/storage/' . $newPath,
            ]);

            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            return $updated;

        } catch (\Throwable $e) {
            if (Storage::disk('public')->exists($newPath)) {
                Storage::disk('public')->delete($newPath);
            }

            throw $e;
        }
    }
    
    public function updateBanner(User $user, UploadedFile $foto) : bool
    {
        $oldPath = $user->banner_url ? str_replace('/storage/', '', $user->banner_url) : null;
        
        $newPath = $foto->store('profiles/banner', 'public');

        try {
            $updated = $user->update([
                'banner_url' => '/storage/' . $newPath,
            ]);

            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            return $updated;

        } catch (\Throwable $e) {
            if (Storage::disk('public')->exists($newPath)) {
                Storage::disk('public')->delete($newPath);
            }

            throw $e;
        }
    }
}
