<?php
declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class PaymentConfirmed extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $enrollmentId,
        public readonly string $name,
        public readonly int $amount,
        public readonly string $invoice,
    ) {}

    public function via(object $notifiable): array { return ['mail']; }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pembayaran program dikonfirmasi')
            ->greeting('Yth. '.$this->name.',')
            ->line('Pembayaran untuk pendaftaran '.$this->enrollmentId.' telah dikonfirmasi.')
            ->line('Nomor invoice: '.$this->invoice)
            ->line('Total tercatat: Rp '.number_format($this->amount, 0, ',', '.'));
    }
}
