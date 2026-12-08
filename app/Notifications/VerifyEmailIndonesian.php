<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmailIndonesian extends VerifyEmail
{
    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('Verifikasi Alamat Email Akun - Scholaproc')
            ->greeting('Halo, '.($this->notifiable->name ?? 'Pengguna').'!')
            ->line('Kami menerima permintaan untuk memverifikasi alamat email akun Anda di Scholaproc.')
            ->action('Verifikasi Email Sekarang', $url)
            ->line('Tautan verifikasi ini akan kedaluwarsa dalam 60 menit.')
            ->line('Jika Anda tidak meminta verifikasi alamat email ini, Anda dapat mengabaikan pesan ini.')
            ->salutation("Hormat kami,\nTim Scholaproc");
    }
}
