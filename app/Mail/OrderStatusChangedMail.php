<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderStatusChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public ?string $reason = null,
    ) {
        $this->locale($this->order->locale ?: 'ar');
    }

    public function envelope(): Envelope
    {
        $locale = $this->order->locale ?: 'ar';

        return new Envelope(
            subject: __('naqsha.emails.subject_status', [
                'number' => $this->order->order_number,
                'status' => $this->order->status->label(),
            ], $locale),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-status-changed',
            with: [
                'order' => $this->order,
                'status' => $this->order->status,
                'reason' => $this->reason ?: $this->order->rejection_reason ?: $this->order->cancellation_reason,
                'locale' => $this->order->locale ?: 'ar',
                'isRtl' => ($this->order->locale ?: 'ar') === 'ar',
            ],
        );
    }
}
