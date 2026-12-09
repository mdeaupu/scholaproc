<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordIndonesian extends ResetPassword
{
    /**
     * Build the mail representation of the notification.
     */
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Atur Ulang Kata Sandi - Scholaproc')
            ->greeting('Halo, '.($notifiable->name ?? 'Pengguna').'!')
            ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun Scholaproc Anda.')
            ->action('Atur Ulang Kata Sandi', $this->resetUrl($notifiable))
            ->line('Tautan atur ulang kata sandi ini akan kedaluwarsa dalam '.config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60).' menit.')
            ->line('Jika Anda tidak meminta pengaturan ulang kata sandi ini, Anda dapat mengabaikan pesan ini.')
            ->salutation("Hormat kami,\nTim Scholaproc");
    }
}
