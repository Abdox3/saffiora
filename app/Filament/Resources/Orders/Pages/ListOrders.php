<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make(__('naqsha.common.all')),
            'awaiting_payment' => Tab::make(__('naqsha.order_status.pending_payment'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', OrderStatus::PendingPayment))
                ->badge(fn () => Order::where('status', OrderStatus::PendingPayment)->count()),
            'preparing' => Tab::make(__('naqsha.order_status.preparing'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', OrderStatus::Preparing))
                ->badge(fn () => Order::where('status', OrderStatus::Preparing)->count()),
            'delivering' => Tab::make(__('naqsha.order_status.delivering'))
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [
                    OrderStatus::Delivering,
                    OrderStatus::OutForDelivery,
                ]))
                ->badge(fn () => Order::whereIn('status', [OrderStatus::Delivering, OrderStatus::OutForDelivery])->count()),
            'completed' => Tab::make(__('naqsha.order_status.completed'))
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [
                    OrderStatus::Completed,
                    OrderStatus::Delivered,
                ])),
        ];
    }
}
