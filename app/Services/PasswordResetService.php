<?php

namespace App\Services;

use App\Mail\ResetPasswordOtpMail;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

class PasswordResetService
{
    public const OTP_EXPIRY_MINUTES = 10;
    public const RESEND_COOLDOWN_SECONDS = 60;
    public const MAX_VERIFY_ATTEMPTS = 5;

    public function sendResetCode(string $email): User
    {
        $user = $this->findActiveResettableUser($email);
        $normalizedEmail = mb_strtolower($user->email);

        $existing = DB::table('password_reset_tokens')
            ->where('email', $normalizedEmail)
            ->first();

        if ($existing && $existing->created_at) {
            $elapsed = now()->getTimestamp() - Carbon::parse($existing->created_at)->getTimestamp();
            if ($elapsed >= 0 && $elapsed < self::RESEND_COOLDOWN_SECONDS) {
                $remaining = max(1, self::RESEND_COOLDOWN_SECONDS - $elapsed);
                throw new DomainException("Tunggu {$remaining} detik sebelum meminta kode verifikasi baru.");
            }
        }

        $otpCode = (string) random_int(100000, 999999);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $normalizedEmail],
            [
                'token'      => Hash::make($otpCode),
                'created_at' => now(),
            ]
        );

        RateLimiter::clear($this->verifyLimitKey($normalizedEmail));

        Mail::to($user->email)->send(new ResetPasswordOtpMail(
            $user->name,
            $otpCode,
            self::OTP_EXPIRY_MINUTES
        ));

        return $user;
    }

    public function verifyResetCode(string $email, string $code): array
    {
        $user = $this->findActiveResettableUser($email);
        $normalizedEmail = mb_strtolower($user->email);
        $limitKey = $this->verifyLimitKey($normalizedEmail);

        if (RateLimiter::tooManyAttempts($limitKey, self::MAX_VERIFY_ATTEMPTS)) {
            throw new DomainException('Terlalu banyak percobaan kode salah. Silakan kirim ulang kode verifikasi baru.');
        }

        $record = DB::table('password_reset_tokens')
            ->where('email', $normalizedEmail)
            ->first();

        if (! $record || ! $record->created_at) {
            throw new DomainException('Kode verifikasi belum dikirim atau sudah kedaluwarsa. Silakan klik Kirim Kode terlebih dahulu.');
        }

        if (Carbon::parse($record->created_at)->addMinutes(self::OTP_EXPIRY_MINUTES)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $normalizedEmail)->delete();
            throw new DomainException('Kode verifikasi sudah kedaluwarsa. Silakan kirim ulang kode baru.');
        }

        if (! Hash::check($code, (string) $record->token)) {
            RateLimiter::hit($limitKey, self::OTP_EXPIRY_MINUTES * 60);
            throw new DomainException('Kode verifikasi tidak sesuai. Silakan periksa kembali email kamu.');
        }

        RateLimiter::clear($limitKey);

        return [
            'email'      => $normalizedEmail,
            'token_hash' => (string) $record->token,
            'expires_at' => now()->addMinutes(self::OTP_EXPIRY_MINUTES)->timestamp,
        ];
    }

    public function resetPassword(string $normalizedEmail, string $expectedTokenHash, string $newPassword): void
    {
        $user = $this->findActiveResettableUser($normalizedEmail);
        $emailKey = mb_strtolower($user->email);

        DB::transaction(function () use ($user, $emailKey, $expectedTokenHash, $newPassword): void {
            $record = DB::table('password_reset_tokens')
                ->where('email', $emailKey)
                ->lockForUpdate()
                ->first();

            if (
                ! $record
                || ! $record->created_at
                || ! hash_equals((string) $record->token, $expectedTokenHash)
                || Carbon::parse($record->created_at)->addMinutes(self::OTP_EXPIRY_MINUTES)->isPast()
            ) {
                throw new DomainException('Sesi reset password sudah kedaluwarsa. Silakan minta kode verifikasi baru.');
            }

            $user->update([
                'password' => Hash::make($newPassword),
            ]);

            DB::table('password_reset_tokens')->where('email', $emailKey)->delete();
        });
    }

    private function findActiveResettableUser(string $email): User
    {
        $normalized = mb_strtolower(trim($email));

        $user = User::whereRaw('LOWER(email) = ?', [$normalized])->first();

        if (! $user) {
            throw new DomainException('Email tidak terdaftar di Artsy ID.');
        }

        if ($user->is_blocked) {
            throw new DomainException('Akun kamu sedang diblokir oleh admin sehingga tidak dapat mereset password. Silakan hubungi admin Artsy ID.');
        }

        return $user;
    }

    private function verifyLimitKey(string $normalizedEmail): string
    {
        return 'password-reset-verify:' . sha1($normalizedEmail);
    }
}
