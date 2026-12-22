<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Services\Auth\PasswordLinkSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * FND-03 (SYM-3): permintaan tautan reset kata sandi lewat email.
 */
class PasswordResetLinkController extends Controller
{
    /**
     * Pesan yang sama untuk semua kasus, supaya halaman ini tidak bisa dipakai menebak email terdaftar.
     */
    public const GENERIC_MESSAGE = 'Jika email terdaftar dan akun aktif, periksa kotak masuk untuk tautan kata sandi. Jika email belum tiba, coba lagi setelah satu menit.';

    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(ForgotPasswordRequest $request, PasswordLinkSender $sender): RedirectResponse
    {
        $email = $request->string('email')->lower()->toString();

        $sender->send($email);

        return back()->with('success', self::GENERIC_MESSAGE);
    }
}
