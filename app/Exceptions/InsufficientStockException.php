<?php

namespace App\Exceptions;

use App\Models\Product;
use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    /** @param  array<int, array{product: Product, requested: int, available: int}>  $shortages */
    public function __construct(public readonly array $shortages)
    {
        parent::__construct('Insufficient stock for '.count($shortages).' product(s).');
    }
}
