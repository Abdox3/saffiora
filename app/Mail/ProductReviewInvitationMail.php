<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class ProductReviewInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  Collection<int, Product>  $products
     */
    public function __construct(
        public Order $order,
        public Collection $products,
    ) {
        $this->locale($this->order->locale ?: 'ar');
    }

    public function envelope(): Envelope
    {
        $locale = $this->order->locale ?: 'ar';

        return new Envelope(
            subject: __('naqsha.emails.review_invitation_subject', [
                'number' => $this->order->order_number,
            ], $locale),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.product-review-invitation',
            with: [
                'order' => $this->order,
                'products' => $this->products,
                'locale' => $this->order->locale ?: 'ar',
                'isRtl' => ($this->order->locale ?: 'ar') === 'ar',
            ],
        );
    }
}
