<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\SendResetCodeRequest;
use App\Http\Requests\Auth\VerifyResetCodeRequest;
use App\Services\PasswordResetService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LupaPasswordController extends Controller
{
    private const SESSION_EMAIL = 'password_reset.email';
    private const SESSION_VERIFIED_EMAIL = 'password_reset.verified_email';
    private const SESSION_VERIFIED_TOKEN = 'password_reset.verified_token';
    private const SESSION_VERIFIED_EXPIRES = 'password_reset.verified_expires_at';

    public function __construct(
        private readonly PasswordResetService $passwordResetService,
    ) {
    }

    public function index(Request $request): View|RedirectResponse
    {
        if ($request->boolean('ulang')) {
            $this->clearResetSession($request);

            return redirect()->route('lupa-password');
        }

        $verifiedEmail = $request->session()->get(self::SESSION_VERIFIED_EMAIL);
        $verifiedToken = $request->session()->get(self::SESSION_VERIFIED_TOKEN);
        $verifiedExpires = (int) $request->session()->get(self::SESSION_VERIFIED_EXPIRES, 0);

        $isVerified = is_string($verifiedEmail)
            && $verifiedEmail !== ''
            && is_string($verifiedToken)
            && $verifiedToken !== ''
            && $verifiedExpires > time();

        if (! $isVerified && $verifiedEmail !== null) {
            $this->clearVerifiedSession($request);
        }

        $resetEmail = (string) ($isVerified
            ? $verifiedEmail
            : $request->session()->get(self::SESSION_EMAIL, ''));

        return view('auth.lupa_password', compact('isVerified', 'resetEmail'));
    }

    public function sendCode(SendResetCodeRequest $request): RedirectResponse
    {
        $email = $request->validated('email');

        try {
            $user = $this->passwordResetService->sendResetCode($email);
        } catch (DomainException $e) {
            return redirect()
                ->route('lupa-password')
                ->withInput()
                ->withErrors(['email' => $e->getMessage()]);
        }

        $request->session()->put(self::SESSION_EMAIL, mb_strtolower($user->email));
        $this->clearVerifiedSession($request);

        return redirect()
            ->route('lupa-password')
            ->with('success', 'Kode verifikasi 6 digit telah dikirim ke email kamu. Berlaku selama 10 menit.');
    }

    public function verifyCode(VerifyResetCodeRequest $request): RedirectResponse
    {
        $email = $request->validated('email');
        $code = $request->validated('code');

        try {
            $verified = $this->passwordResetService->verifyResetCode($email, $code);
        } catch (DomainException $e) {
            $request->session()->put(self::SESSION_EMAIL, $email);

            return redirect()
                ->route('lupa-password')
                ->withInput()
                ->withErrors(['code' => $e->getMessage()]);
        }

        $request->session()->put(self::SESSION_EMAIL, $verified['email']);
        $request->session()->put(self::SESSION_VERIFIED_EMAIL, $verified['email']);
        $request->session()->put(self::SESSION_VERIFIED_TOKEN, $verified['token_hash']);
        $request->session()->put(self::SESSION_VERIFIED_EXPIRES, $verified['expires_at']);

        return redirect()
            ->route('lupa-password')
            ->with('success', 'Kode berhasil diverifikasi. Silakan buat password baru kamu.');
    }

    public function resetPassword(ResetPasswordRequest $request): RedirectResponse
    {
        $verifiedEmail = $request->session()->get(self::SESSION_VERIFIED_EMAIL);
        $verifiedToken = $request->session()->get(self::SESSION_VERIFIED_TOKEN);
        $verifiedExpires = (int) $request->session()->get(self::SESSION_VERIFIED_EXPIRES, 0);

        if (
            ! is_string($verifiedEmail)
            || $verifiedEmail === ''
            || ! is_string($verifiedToken)
            || $verifiedToken === ''
            || $verifiedExpires <= time()
        ) {
            $this->clearVerifiedSession($request);

            return redirect()
                ->route('lupa-password')
                ->withErrors(['code' => 'Sesi verifikasi sudah kedaluwarsa. Silakan ulangi verifikasi kode.']);
        }

        try {
            $this->passwordResetService->resetPassword(
                $verifiedEmail,
                $verifiedToken,
                $request->validated('password')
            );
        } catch (DomainException $e) {
            $this->clearVerifiedSession($request);

            return redirect()
                ->route('lupa-password')
                ->withErrors(['email' => $e->getMessage()]);
        }

        $this->clearResetSession($request);
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Password berhasil diperbarui. Silakan masuk dengan password baru kamu.');
    }

    private function clearVerifiedSession(Request $request): void
    {
        $request->session()->forget([
            self::SESSION_VERIFIED_EMAIL,
            self::SESSION_VERIFIED_TOKEN,
            self::SESSION_VERIFIED_EXPIRES,
        ]);
    }

    private function clearResetSession(Request $request): void
    {
        $this->clearVerifiedSession($request);
        $request->session()->forget(self::SESSION_EMAIL);
    }
}
