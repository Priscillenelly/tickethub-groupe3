<?php

namespace App\Http\Resources\V2;

final class Money
{
    public const CURRENCY = 'XOF';

    /**
     * @return array{amount: int, currency: string}|null
     */
    public static function from(int|float|string|null $value): ?array
    {
        if ($value === null) {
            return null;
        }

        return [
            'amount' => (int) round((float) $value),
            'currency' => self::CURRENCY,
        ];
    }
}
