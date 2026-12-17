<?php

namespace App\Filament\Resources\InventoryItems\Pages;

use App\Filament\Resources\InventoryItems\InventoryItemResource;
use App\Models\Product;
use Filament\Resources\Pages\EditRecord;

class EditInventoryItem extends EditRecord
{
    protected static string $resource = InventoryItemResource::class;

    protected function afterSave(): void
    {
        Product::whereKey($this->getRecord()->product_id)
            ->update(['cost_price' => $this->getRecord()->unit_cost]);
    }
}
