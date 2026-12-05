<?php

namespace App\Support;

/** Role separation: admin sees everything, order manager runs the pipeline, packer only packs. */
final class Roles
{
    public const ADMIN = 'admin';

    public const ORDER_MANAGER = 'order_manager';

    public const PACKER = 'packer';

    public const ALL = [self::ADMIN, self::ORDER_MANAGER, self::PACKER];

    public static function label(string $role): string
    {
        return __('naqsha.roles.'.$role);
    }
}
