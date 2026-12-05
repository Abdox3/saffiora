@php
    $locale = $order->locale ?: 'ar';
    $isRtl = $locale === 'ar';
    $brand = \App\Support\Locale::brand();
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('naqsha.emails.review_invitation_title', [], $locale) }}</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #f8fafc; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; direction: {{ $isRtl ? 'rtl' : 'ltr' }}; text-align: {{ $isRtl ? 'right' : 'left' }}; color: #1e293b;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); border: 1px solid #e2e8f0;">
        <div style="background: linear-gradient(135deg, #1e293b 0%, #334155 100%); padding: 32px 24px; text-align: center; color: #ffffff;">
            <div style="font-size: 36px; margin-bottom: 8px;">⭐ ⭐ ⭐ ⭐ ⭐</div>
            <h1 style="margin: 0; font-size: 22px; font-weight: 700;">{{ __('naqsha.emails.review_invitation_title', [], $locale) }}</h1>
            <p style="margin: 8px 0 0; font-size: 14px; opacity: 0.9;">{{ __('naqsha.checkout.summary', [], $locale) }}: #{{ $order->order_number }}</p>
        </div>

        <div style="padding: 32px 24px;">
            <p style="font-size: 16px; margin: 0 0 12px; font-weight: 600;">
                {{ __('naqsha.emails.hello', ['name' => $order->customer_name], $locale) }}
            </p>
            <p style="font-size: 15px; line-height: 1.6; color: #475569; margin: 0 0 24px;">
                {{ __('naqsha.emails.review_invitation_body', [], $locale) }}
            </p>

            <div style="display: flex; flex-direction: column; gap: 16px;">
                @foreach ($products as $product)
                    @php
                        $productUrl = route('storefront.product', ['slug' => $product->slug, 'order' => $order->order_number]);
                        $productName = $locale === 'ar' ? $product->name_ar : ($product->name_en ?: $product->name_ar);
                        $imageUrl = $product->getFirstMediaUrl('primary_image', 'medium');
                    @endphp
                    <div style="border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; background-color: #fafafa; display: flex; align-items: center; justify-content: space-between; gap: 16px;">
                        <div style="display: flex; align-items: center; gap: 14px;">
                            @if ($imageUrl)
                                <img src="{{ $imageUrl }}" alt="{{ $productName }}" style="width: 56px; height: 56px; border-radius: 8px; object-fit: cover; border: 1px solid #e2e8f0;">
                            @else
                                <div style="width: 56px; height: 56px; border-radius: 8px; background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-size: 20px;">🎁</div>
                            @endif
                            <div>
                                <h4 style="margin: 0 0 4px; font-size: 15px; color: #0f172a;">{{ $productName }}</h4>
                                <div style="color: #f59e0b; font-size: 16px; letter-spacing: 2px;">
                                    @for ($s = 1; $s <= 5; $s++)
                                        <a href="{{ $productUrl }}&rating={{ $s }}" style="text-decoration: none; color: #f59e0b; margin: 0 1px;">★</a>
                                    @endfor
                                </div>
                            </div>
                        </div>

                        <div>
                            <a href="{{ $productUrl }}"
                               style="display: inline-block; background-color: #f59e0b; color: #ffffff; text-decoration: none; padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; white-space: nowrap;">
                                {{ __('naqsha.emails.rate_now', [], $locale) }}
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            <div style="text-align: center; margin-top: 32px;">
                <a href="{{ \App\Support\OrderAccess::signedUrl($order) }}"
                   style="display: inline-block; background-color: #1e293b; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 10px; font-weight: 600; font-size: 14px;">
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
