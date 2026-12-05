<?php

namespace App\Http\Requests;

use App\Enums\FulfillmentType;
use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isDelivery = $this->input('fulfillment_type', 'delivery') === FulfillmentType::Delivery->value;

        return [
            'fulfillment_type' => ['nullable', Rule::enum(FulfillmentType::class)],
            'customer_name' => ['required', 'string', 'min:3', 'max:120'],
            'customer_phone' => ['required', 'string', 'regex:/^(\+?963|0)?9\d{8}$/'],
            'customer_alt_phone' => ['nullable', 'string', 'regex:/^(\+?963|0)?9\d{8}$/'],
            'customer_email' => ['nullable', 'email', 'max:190'],
            'delivery_zone_id' => [
                Rule::requiredIf($isDelivery),
                'nullable',
                Rule::exists('delivery_zones', 'id')->where('is_active', true),
            ],
            'address_line' => [
                Rule::requiredIf($isDelivery),
                'nullable',
                'string',
                'min:5',
                'max:500',
            ],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', Rule::in(array_map(fn (PaymentMethod $m) => $m->value, PaymentMethod::available()))],
            'payment_reference' => [
                Rule::requiredIf(fn () => $this->input('payment_method') === PaymentMethod::ShamCash->value),
                'nullable', 'string', 'max:120',
            ],
            'lines' => ['required', 'array', 'min:1', 'max:'.config('naqsha.checkout.max_cans_per_order', 20)],
            'lines.*.product_id' => ['nullable', 'integer'],
            'lines.*.can_product_id' => ['nullable', 'integer'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'lines.*.recommendation_set_id' => ['nullable', 'integer'],
            'lines.*.custom_fields' => ['nullable', 'array'],
            'lines.*.items' => ['nullable', 'array'],
            'lines.*.items.*.product_id' => ['required_with:lines.*.items', 'integer'],
            'lines.*.items.*.quantity' => ['required_with:lines.*.items', 'integer', 'min:1', 'max:99'],
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_name' => __('naqsha.checkout.name'),
            'customer_phone' => __('naqsha.checkout.phone'),
            'delivery_zone_id' => __('naqsha.checkout.zone'),
            'address_line' => __('naqsha.checkout.address'),
            'payment_method' => __('naqsha.checkout.payment'),
            'payment_reference' => __('naqsha.checkout.payment_reference'),
        ];
    }
}
