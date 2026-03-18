<?php

namespace App\Enums;

enum OrderStatus: string
{
    case New = 'new';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public static function transitions(): array
    {
        return [
            self::New->value => [self::Confirmed->value, self::Cancelled->value],
            self::Confirmed->value => [self::Processing->value, self::Cancelled->value],
            self::Processing->value => [self::Shipped->value],
            self::Shipped->value => [self::Completed->value],
            self::Completed->value => [],
            self::Cancelled->value => [],
        ];
    }

    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::transitions()[$from] ?? [], true);
    }
}

