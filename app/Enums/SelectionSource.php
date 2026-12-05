<?php

namespace App\Enums;

/** How a customer filled a can — the raw material for the set adoption rate. */
enum SelectionSource: string
{
    case SetAccepted = 'set_accepted';
    case SetCustomized = 'set_customized';
    case Custom = 'custom';

    public function label(): string
    {
        return __('naqsha.selection_source.'.$this->value);
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
