<?php

namespace App\Other;

enum CurrencyEnum: string
{
    case CZK = 'CZK';
    case EUR = 'EUR';
    case USD = 'USD';
    case GBP = 'GBP';

    public static function fromString(string $code): ?self
    {
        return self::tryFrom(strtolower($code));
    }

    public function currency(): string
    {
        return match ($this) {
            self::CZK => 'Kč',
            self::EUR => '€',
            self::USD => '$',
            self::GBP => '£',
        };
    }

    public function url(): string
    {
        return '/' . $this->value;
    }
}
