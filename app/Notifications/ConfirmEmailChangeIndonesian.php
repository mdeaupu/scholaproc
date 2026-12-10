<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class ConfirmEmailChangeIndonesian extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $url = URL::temporarySignedRoute(
            'verification.email-change',
            now()->addMinutes(60),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1((string) $notifiable->pending_email),
            ]
        );

        return (new MailMessage)
            ->subject('Konfirmasi Perubahan Alamat Email Akun - Scholaproc')
            ->greeting('Halo, '.($notifiable->name ?? 'Pengguna').'!')
            ->line('Kami menerima permintaan untuk mengubah alamat email akun Anda di Scholaproc.')
            ->line('Alamat email baru yang Anda minta adalah: '.((string) $notifiable->pending_email).'.')
            ->action('Konfirmasi Perubahan Email', $url)
            ->line('Tautan konfirmasi ini akan kedaluwarsa dalam 60 menit.')
            ->line('Jika Anda tidak meminta perubahan alamat email ini, segera abaikan pesan ini dan pertimbangkan untuk mengganti kata sandi akun Anda sebagai langkah keamanan.')
            ->salutation("Hormat kami,\nTim Scholaproc");
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'email-change-requested',
            'pending_email' => $notifiable->pending_email,
        ];
    }
}
