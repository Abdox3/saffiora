@php
    $locale = $order->locale ?: 'ar';
    $isRtl = $locale === 'ar';
    $brand = \App\Support\Locale::brand();
    $statusMessage = match ($order->status) {
        \App\Enums\OrderStatus::PendingPayment => __('naqsha.emails.pending_payment_body', [], $locale),
        \App\Enums\OrderStatus::Preparing => $order->isCashOnDelivery() && ! $order->isPaid()
            ? __('naqsha.emails.preparing_body_cash', [], $locale)
            : __('naqsha.emails.preparing_body', [], $locale),
        \App\Enums\OrderStatus::Delivering, \App\Enums\OrderStatus::OutForDelivery => __('naqsha.emails.delivering_body', [], $locale),
        \App\Enums\OrderStatus::Completed, \App\Enums\OrderStatus::Delivered => __('naqsha.emails.completed_body', [], $locale),
        \App\Enums\OrderStatus::Cancelled => __('naqsha.emails.cancelled_body', [], $locale),
        default => __('naqsha.emails.status_now', ['status' => $order->status->label()], $locale),
    };
    $statusColor = match ($order->status) {
        \App\Enums\OrderStatus::Preparing => '#0284c7',
        \App\Enums\OrderStatus::Delivering, \App\Enums\OrderStatus::OutForDelivery => '#4f46e5',
        \App\Enums\OrderStatus::Completed, \App\Enums\OrderStatus::Delivered => '#16a34a',
        \App\Enums\OrderStatus::Cancelled => '#dc2626',
        default => '#eab308',
    };
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('naqsha.emails.order_status_title', [], $locale) }}</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #f8fafc; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; direction: {{ $isRtl ? 'rtl' : 'ltr' }}; text-align: {{ $isRtl ? 'right' : 'left' }}; color: #1e293b;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); border: 1px solid #e2e8f0;">
        <div style="background: #1e293b; padding: 28px 24px; text-align: center; color: #ffffff;">
            <h1 style="margin: 0; font-size: 24px; font-weight: 700; letter-spacing: -0.5px;">{{ $brand }}</h1>
            <p style="margin: 6px 0 0; font-size: 14px; opacity: 0.85;">{{ __('naqsha.emails.order_status_title', [], $locale) }}</p>
        </div>

        <div style="padding: 32px 24px;">
            <p style="font-size: 16px; margin: 0 0 16px; font-weight: 600;">
                {{ __('naqsha.emails.hello', ['name' => $order->customer_name], $locale) }}
            </p>

            <div style="background-color: #f1f5f9; border-radius: 12px; padding: 20px; margin-bottom: 24px; text-align: center;">
                <span style="display: inline-block; padding: 6px 16px; border-radius: 9999px; background-color: {{ $statusColor }}; color: #ffffff; font-weight: 700; font-size: 15px; margin-bottom: 12px;">
                    {{ $order->status->label() }}
                </span>
                <p style="margin: 0; font-size: 15px; line-height: 1.6; color: #334155;">
                    {{ $statusMessage }}
                </p>

                @if ($order->status === \App\Enums\OrderStatus::Cancelled && $reason)
                    <div style="margin-top: 14px; padding: 12px; background: #fee2e2; border-radius: 8px; border: 1px solid #fca5a5; color: #991b1b; font-size: 14px;">
                        <strong>{{ __('naqsha.emails.rejection_reason', ['reason' => $reason], $locale) }}</strong>
                    </div>
                @endif
            </div>

            <div style="border-top: 1px solid #e2e8f0; padding-top: 20px; margin-bottom: 24px;">
                <h3 style="margin: 0 0 12px; font-size: 16px; color: #0f172a;">{{ __('naqsha.checkout.summary', [], $locale) }} ({{ $order->order_number }})</h3>
                <ul style="list-style: none; padding: 0; margin: 0;">
                    @foreach ($order->items as $item)
                        <li style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px dashed #f1f5f9; font-size: 14px;">
                            <span>{{ $item->product_name }} × {{ $item->quantity }}</span>
                            <span style="font-weight: 600;">{{ number_format((float) $item->line_total) }} {{ __('naqsha.common.currency', [], $locale) }}</span>
                        </li>
                    @endforeach
                </ul>

                <div style="margin-top: 16px; display: flex; justify-content: space-between; font-weight: 700; font-size: 16px;">
                    <span>{{ __('naqsha.common.total', [], $locale) }}:</span>
                    <span style="color: #0f172a;">{{ number_format((float) $order->total) }} {{ __('naqsha.common.currency', [], $locale) }}</span>
                </div>
            </div>

            <div style="text-align: center; margin-top: 32px;">
                <a href="{{ \App\Support\OrderAccess::signedUrl($order) }}"
                   style="display: inline-block; background-color: #1e293b; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 10px; font-weight: 600; font-size: 15px;">
                    {{ __('naqsha.emails.view_order', [], $locale) }}
                </a>
            </div>
        </div>

        <div style="background-color: #f8fafc; padding: 16px; text-align: center; border-top: 1px solid #e2e8f0; font-size: 12px; color: #64748b;">
            <p style="margin: 0;">&copy; {{ date('Y') }} {{ $brand }}. {{ __('naqsha.tagline', [], $locale) }}</p>
        </div>
    </div>
</body>
</html>
