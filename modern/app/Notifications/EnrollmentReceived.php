<?php
declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class EnrollmentReceived extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $enrollmentId,
        public readonly string $name,
        public readonly string $program,
        public readonly int $amount,
        public readonly string $paymentMethod,
        public readonly string $channel,
    ) {}

    public function via(object $notifiable): array { return ['mail']; }

    public function toMail(object $notifiable): MailMessage
    {
        $payment = match ($this->paymentMethod) {
            'bank' => 'Transfer bank'.($this->channel !== '' ? ' · '.$this->channel : ''),
            'ewallet' => 'E-wallet'.($this->channel !== '' ? ' · '.$this->channel : ''),
            'qris' => 'QRIS',
            default => $this->paymentMethod,
        };

        return (new MailMessage)
            ->subject('Pengajuan program diterima')
            ->greeting('Yth. '.$this->name.',')
            ->line('Pengajuan program '.$this->program.' Anda telah kami terima.')
            ->line('Enrollment ID: '.$this->enrollmentId)
            ->line('Total yang harus dibayar: Rp '.number_format($this->amount, 0, ',', '.'))
            ->line('Metode pembayaran: '.$payment)
            ->line('Batas pembayaran: 24 jam sejak pendaftaran.')
            ->line('Instruksi pembayaran resmi belum dikirim melalui pilot ini.');
    }
}
