<?php
declare(strict_types=1);

namespace App\Notifications;

interface WhatsAppTransport
{
    /** Unknown responses must never be classified as retryable. */
    public function send(string $recipient, string $message, string $eventKey): WhatsAppDeliveryResult;
}
