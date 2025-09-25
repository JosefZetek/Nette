<?php

namespace App\Other;

enum LanguageEnum: string
{
    case Czech = 'cs';
    case English = 'en';

    public static function fromString(string $lang): ?self
    {
        return self::tryFrom(strtolower($lang));
    }

    public function title(): string
    {
        return match ($this) {
            self::Czech => 'Čeština',
            self::English => 'English',
        };
    }

    public function defaultCurrency(): CurrencyEnum
    {
        return match ($this) {
            self::Czech => CurrencyEnum::CZK,
            self::English => CurrencyEnum::EUR,
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Czech => '🇨🇿',
            self::English => '🇬🇧',
        };
    }

    public function url(): string
    {
        return '/' . $this->value;
    }
}
