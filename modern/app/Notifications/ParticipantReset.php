<?php
namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class ParticipantReset extends Notification
{
    public function __construct(public readonly string $url) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Pemulihan akun peserta Al-Mutqon')
            ->line('Tautan ini berlaku selama 30 menit dan hanya bisa digunakan satu kali.')
            ->action('Buat password baru', $this->url)
            ->line('Abaikan pesan ini jika Anda tidak meminta perubahan password.');
    }
}
