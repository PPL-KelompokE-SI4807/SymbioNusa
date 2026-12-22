<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * FND-03 (SYM-3): email tautan reset kata sandi dalam Bahasa Indonesia.
 */
class ResetPasswordNotification extends ResetPassword
{
    /**
     * @param  User  $notifiable
     */
    public function toMail($notifiable): MailMessage
    {
        $url = rtrim((string) config('app.url'), '/').route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], absolute: false);

        $broker = config('auth.defaults.passwords');
        $minutes = (int) config("auth.passwords.{$broker}.expire", 60);

        if ($notifiable->password_hash === null) {
            return (new MailMessage)
                ->subject('Siapkan akun SymbioNusa Anda')
                ->greeting('Halo, '.$notifiable->nama.'!')
                ->line('Admin/DLH telah menyiapkan akun SymbioNusa Anda. Buat kata sandi sebelum masuk.')
                ->action('Buat Kata Sandi', $url)
                ->line("Tautan ini berlaku selama {$minutes} menit.")
                ->line('Jika Anda tidak meminta akun SymbioNusa, abaikan email ini.')
                ->salutation('Salam, Tim SymbioNusa');
        }

        return (new MailMessage)
            ->subject('Atur ulang kata sandi SymbioNusa')
            ->greeting('Halo, '.$notifiable->nama.'!')
            ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun SymbioNusa Anda.')
            ->action('Atur Ulang Kata Sandi', $url)
            ->line("Tautan ini berlaku selama {$minutes} menit.")
            ->line('Jika Anda tidak meminta pengaturan ulang, abaikan email ini; kata sandi Anda tidak berubah.')
            ->salutation('Salam, Tim SymbioNusa');
    }
}
