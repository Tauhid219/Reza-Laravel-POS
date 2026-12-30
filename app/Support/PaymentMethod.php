<?php

namespace App\Support;

class PaymentMethod
{
    public const LABELS = [
        'cash' => 'Cash',
        'card' => 'Card',
        'bkash' => 'bKash',
        'nagad' => 'Nagad',
        'rocket' => 'Rocket',
        'mobile_banking' => 'Mobile Banking',
        'bank' => 'Bank Transfer',
    ];

    public static function normalize(string $method): string
    {
        return str_replace([' ', '-'], '_', strtolower(trim($method)));
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::LABELS);
    }

    public static function label(?string $method): string
    {
        return $method === 'trade_in' ? 'Trade-in' : (self::LABELS[$method] ?? ucwords(str_replace('_', ' ', (string) $method)));
    }

    /** Value for the coarse `orders.payment_type` enum. */
    public static function orderType(string $method): string
    {
        return match ($method) {
            'cash', 'card' => $method,
            'bank' => 'card',
            default => 'mobile_banking',
        };
    }
}
