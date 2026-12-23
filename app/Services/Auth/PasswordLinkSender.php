<?php

namespace App\Services\Auth;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordLinkSender
{
    public const DELIVERY_FAILED = 'delivery_failed';

    public function send(string $email, bool $initialOnly = false): string
    {
        $mailer = config('mail.default');
        $transports = [$mailer, ...config("mail.mailers.{$mailer}.mailers", [])];
        $nonDelivery = collect($transports)->contains(
            fn (string $name): bool => in_array(config("mail.mailers.{$name}.transport"), ['log', 'array'], true)
        );

        if ($nonDelivery && ! app()->environment('local', 'testing')) {
            Log::warning('Transport email aktif tidak dapat mengirim tautan kata sandi.');

            return self::DELIVERY_FAILED;
        }

        $credentials = ['email' => $email, 'status' => 'AKTIF'];

        if ($initialOnly) {
            $credentials[] = static fn (Builder $query) => $query->whereNull('password_hash');
            $credentials['role'] = array_keys(AccountIssuer::ROLES);
        }

        try {
            return Password::sendResetLink($credentials);
        } catch (TransportExceptionInterface $exception) {
            // Pertahankan batas broker bila server email sempat menerima pesan.
            Log::warning('Pengiriman tautan kata sandi gagal.', ['type' => $exception::class]);

            return self::DELIVERY_FAILED;
        }
    }
}
