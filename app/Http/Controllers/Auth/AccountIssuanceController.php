<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\IssueAccountRequest;
use App\Http\Requests\Auth\ResendAccountLinkRequest;
use App\Services\Auth\AccountIssuer;
use App\Services\Auth\PasswordLinkSender;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class AccountIssuanceController extends Controller
{
    public function create(): View
    {
        return view('auth.issue-account', ['roles' => AccountIssuer::ROLES]);
    }

    public function store(IssueAccountRequest $request, AccountIssuer $issuer, PasswordLinkSender $sender): RedirectResponse
    {
        try {
            $account = $issuer->create(
                $request->user(),
                $request->string('nama')->toString(),
                $request->string('email')->toString(),
                $request->string('role')->toString(),
                $request->ip(),
            );
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->withErrors(['email' => 'Email sudah digunakan oleh akun lain.']);
        }

        return $this->deliveryResponse($account->email, $sender, 'Akun berhasil diterbitkan. ');
    }

    public function resend(ResendAccountLinkRequest $request, PasswordLinkSender $sender): RedirectResponse
    {
        return $this->deliveryResponse($request->string('email_ulang')->toString(), $sender);
    }

    private function deliveryResponse(string $email, PasswordLinkSender $sender, string $prefix = ''): RedirectResponse
    {
        $status = $sender->send($email, initialOnly: true);
        $response = redirect()->route('admin.accounts.create');

        return match ($status) {
            Password::RESET_LINK_SENT => $response->with('success', $prefix.'Tautan pengaturan kata sandi diserahkan ke layanan email.'),
            Password::RESET_THROTTLED => $response->with('error', $prefix.'Tunggu satu menit sebelum mengirim ulang tautan.')
                ->withInput(['email_ulang' => $email]),
            PasswordLinkSender::DELIVERY_FAILED => $response->with('error', $prefix.'Layanan email gagal mengirim tautan. Coba kirim ulang setelah satu menit.')
                ->withInput(['email_ulang' => $email]),
            default => $response->withErrors(['email_ulang' => 'Email ini tidak memiliki akun aktif yang masih menunggu kata sandi awal.'])
                ->withInput(['email_ulang' => $email]),
        };
    }
}
