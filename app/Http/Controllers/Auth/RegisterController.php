<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Services\AuthService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function __construct(
        private readonly AuthService $authService
    ) {
    }

    public function index(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        try {
            $this->authService->register($request->validated());

            return redirect()->route('login')->with('success', 'Registrasi berhasil!');
        } catch (Exception $e) {
            return back()->with('error', 'Terjadi kesalahan!');
        }
    }
}
