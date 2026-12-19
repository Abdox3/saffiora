<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\DeliveryOutcome;
use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('naqsha.admin.orders.customer'))
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(3)->schema([
                            TextEntry::make('order_number')
                                ->label(__('naqsha.admin.orders.number'))
                                ->copyable(),
                            TextEntry::make('customer_name')->label(__('naqsha.checkout.name')),
                            TextEntry::make('customer_phone')
                                ->label(__('naqsha.checkout.phone'))
                                ->copyable(),
                            TextEntry::make('customer_email')
                                ->label(__('naqsha.auth.email'))
                                ->copyable()
                                ->placeholder('—'),
                            TextEntry::make('customer_alt_phone')
                                ->label(__('naqsha.checkout.alt_phone'))
                                ->placeholder('—'),
                            TextEntry::make('fulfillment_type')
                                ->label(__('naqsha.fulfillment.type'))
                                ->badge()
                                ->formatStateUsing(fn (FulfillmentType $state) => $state->label())
                                ->color(fn (FulfillmentType $state) => $state === FulfillmentType::Pickup ? 'warning' : 'info'),
                            TextEntry::make('deliveryZone.area_name_ar')
                                ->label(__('naqsha.checkout.zone'))
                                ->placeholder('—')
                                ->visible(fn (Order $record) => $record->isDelivery()),
                            TextEntry::make('created_at')
                                ->label(__('naqsha.fields.created_at'))
                                ->dateTime(),
                        ]),
                        TextEntry::make('address_line')
                            ->label(__('naqsha.checkout.address'))
                            ->placeholder('—')
                            ->visible(fn (Order $record) => $record->isDelivery())
                            ->columnSpanFull(),
                        TextEntry::make('map_location')
                            ->label(__('naqsha.fulfillment.pin_location'))
                            ->state(function (Order $record) {
                                if (! $record->latitude || ! $record->longitude) {
                                    return '—';
                                }

                                return "{$record->latitude}, {$record->longitude}";
                            })
                            ->url(function (Order $record) {
                                if (! $record->latitude || ! $record->longitude) {
                                    return null;
                                }

                                return "https://www.google.com/maps?q={$record->latitude},{$record->longitude}";
                            }, shouldOpenInNewTab: true)
                            ->visible(fn (Order $record) => $record->isDelivery() && $record->latitude !== null)
                            ->columnSpanFull(),
                        TextEntry::make('notes')
                            ->label(__('naqsha.checkout.notes'))
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),

                Section::make(__('naqsha.admin.orders.payment'))
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(4)->schema([
                            TextEntry::make('status')
                                ->label(__('naqsha.admin.orders.state'))
                                ->badge()
                                ->formatStateUsing(fn (OrderStatus $state) => $state->label())
                                ->color(fn (OrderStatus $state) => $state->color()),
                            TextEntry::make('payment_method')
                                ->label(__('naqsha.checkout.payment'))
                                ->formatStateUsing(fn (PaymentMethod $state) => $state->label()),
                            TextEntry::make('payment_status')
                                ->label(__('naqsha.admin.orders.payment_state'))
                                ->badge()
                                ->formatStateUsing(fn (PaymentStatus $state) => $state->label())
                                ->color(fn (PaymentStatus $state) => $state->color()),
                            TextEntry::make('payment_reference')
                                ->label(__('naqsha.checkout.payment_reference'))
                                ->placeholder('—'),
                            TextEntry::make('payment_verified_at')
                                ->label(__('naqsha.admin.orders.payment_verified_at'))
                                ->dateTime()
                                ->placeholder('—'),
                            TextEntry::make('paymentVerifier.name')
                                ->label(__('naqsha.admin.orders.payment_verified_by'))
                                ->placeholder('—'),
                            TextEntry::make('reservation_expires_at')
                                ->label(__('naqsha.checkout.reservation_note', ['hours' => config('naqsha.inventory.reservation_hours')]))
                                ->dateTime()
                                ->placeholder('—'),
                            TextEntry::make('stock_committed_at')
                                ->label(__('naqsha.admin.orders.stock_committed_at'))
                                ->dateTime()
                                ->placeholder('—'),
                        ]),
                        TextEntry::make('rejection_reason')
                            ->label(__('naqsha.admin.orders.reject_reason'))
                            ->color('danger')
                            ->visible(fn (Order $record) => ! empty($record->rejection_reason ?: $record->cancellation_reason))
                            ->state(fn (Order $record) => $record->rejection_reason ?: $record->cancellation_reason)
                            ->columnSpanFull(),
                        TextEntry::make('payment_receipt')
                            ->label('إشعار الدفع / الوصل')
                            ->visible(fn (Order $record) => ! empty($record->payment_receipt))
                            ->url(fn (Order $record) => $record->payment_receipt ? asset('storage/'.$record->payment_receipt) : null, shouldOpenInNewTab: true)
                            ->columnSpanFull(),
                    ]),

                Section::make(__('naqsha.delivery.section'))
                    ->columnSpanFull()
                    ->visible(fn (Order $record) => $record->isDelivery())
                    ->schema([
                        Grid::make(4)->schema([
                            TextEntry::make('storeLocation.name_ar')
                                ->label(__('naqsha.delivery.pickup_location'))
                                ->placeholder('—'),
                            TextEntry::make('deliveryDriver.name')
                                ->label(__('naqsha.delivery.driver'))
                                ->placeholder('—'),
                            TextEntry::make('expected_distance')
                                ->label(__('naqsha.delivery.expected_distance'))
                                ->state(fn (Order $record) => ($km = $record->expectedDeliveryDistanceKm()) !== null ? $km.' km' : '—'),
                            TextEntry::make('delivery_outcome')
                                ->label(__('naqsha.delivery.outcome'))
                                ->badge()
                                ->formatStateUsing(fn (?DeliveryOutcome $state) => $state?->label())
                                ->color(fn (?DeliveryOutcome $state) => $state?->color() ?? 'gray')
                                ->placeholder('—'),
                            TextEntry::make('delivery_claimed_at')
                                ->label(__('naqsha.delivery.claimed_at'))
                                ->dateTime()
                                ->placeholder('—'),
                            TextEntry::make('delivery_approved_at')
                                ->label(__('naqsha.delivery.approved_at'))
                                ->dateTime()
                                ->placeholder('—'),
                        ]),
                        TextEntry::make('delivery_issue_note')
                            ->label(__('naqsha.delivery.issue_note'))
                            ->color('danger')
                            ->visible(fn (Order $record) => filled($record->delivery_issue_note))
                            ->columnSpanFull(),
                    ]),

                Section::make(__('naqsha.admin.orders.items'))
                    ->columnSpanFull()
                    ->schema([
                        View::make('filament.order-contents')
                            ->viewData(fn (Order $record) => ['order' => $record])
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
