<?php

namespace App\Enums;

enum DeliveryOutcome: string
{
    case Delivered = 'delivered';
    case CustomerDidNotReceive = 'customer_did_not_receive';
    case Other = 'other';

    public function label(): string
    {
        return __('naqsha.delivery.outcomes.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Delivered => 'success',
            self::CustomerDidNotReceive => 'warning',
            self::Other => 'danger',
        };
    }

    public function isIssue(): bool
    {
        return $this !== self::Delivered;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
