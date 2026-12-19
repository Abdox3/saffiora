<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Tables\OrdersTable;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            OrdersTable::approvePaymentAction(),
            OrdersTable::rejectPaymentAction(),
            OrdersTable::approveDeliveryHandoverAction(),
            OrdersTable::releaseDeliveryClaimAction(),
            OrdersTable::markDeliveringAction(),
            OrdersTable::markCompletedAction(),
            OrdersTable::changeStatusAction(),
            OrdersTable::cancelAction(),
        ];
    }
}
