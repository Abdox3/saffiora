<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Facades\URL;

/**
 * Who may open an order's page.
 *
 * An order page shows a name, a phone number, a delivery address and a map pin, and it
 * accepts payment details, so knowing the order number is not enough. The customer gets
 * in because they placed the order in this browser, because they are signed in to the
 * account that placed it, because they followed the signed link in one of our emails,
 * or because they typed the phone number the order was placed with.
 */
final class OrderAccess
{
    public const SESSION_KEY = 'saffiora.orders';

    public static function grant(Order $order): void
    {
        $numbers = session()->get(self::SESSION_KEY, []);

        if (! in_array($order->order_number, $numbers, true)) {
            // Keep the list short; a browser only ever needs its recent orders.
            $numbers = array_slice([...$numbers, $order->order_number], -20);
            session()->put(self::SESSION_KEY, $numbers);
        }
    }

    public static function allows(Order $order): bool
    {
        if (in_array($order->order_number, session()->get(self::SESSION_KEY, []), true)) {
            return true;
        }

        return $order->user_id !== null && auth()->id() === $order->user_id;
    }

    /** A link that opens the order without asking for the phone number — for our own emails. */
    public static function signedUrl(Order $order): string
    {
        return URL::signedRoute('storefront.confirmation', ['orderNumber' => $order->order_number]);
    }
}
