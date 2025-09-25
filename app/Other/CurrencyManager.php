<?php

namespace App\Other;

use App\Other\CurrencyEnum;

class CurrencyManager
{
    private const URL = 'https://www.cnb.cz/cs/financni_trhy/devizovy_trh/kurzy_devizoveho_trhu/denni_kurz.txt';
    private const SEPARATOR = '|';
    private const CODE_LABEL = 'kód';
    private const RATE_LABEL = 'kurz';

    private array $rates = [];

    public function __construct()
    {
        $data = file_get_contents(self::URL);

        if ($data === false) {
            throw new \Exception("Unable to fetch exchange rates.");
        }

        $lines = explode("\n", $data);

        $headerLine = $this->getHeaderLine($lines);
        if ($headerLine === null) {
            throw new \Exception("Invalid format: Header line not found.");
        }

        $headers = explode(self::SEPARATOR, $headerLine);

        $codeIndex = array_search(self::CODE_LABEL, $headers);
        $rateIndex = array_search(self::RATE_LABEL, $headers);

        if ($codeIndex === false || $rateIndex === false) {
            throw new \Exception("Invalid format: 'kód' or 'kurz' not found in header.");
        }

        $currencySet = $this->getCurrencySet();


        for ($i = 2; $i < count($lines); $i++) {
            if (trim($lines[$i]) === "") {
                continue;
            }
            $parts = explode(self::SEPARATOR, $lines[$i]);
            $code = $parts[$codeIndex] ?? null;
            $rate = $parts[$rateIndex] ?? null;


            if ($code && $rate && isset($currencySet[strtoupper($code)])) {
                $this->rates[$currencySet[strtoupper($code)]->value] = (float)str_replace(',', '.', $rate);
            }
        }
    }

    public function getRate(CurrencyEnum $currency): ?float
    {
        if ($currency === CurrencyEnum::CZK)
            return 1.0;

        return isset($this->rates[$currency->value]) ? (float)$this->rates[$currency->value] : null;
    }

    private function getHeaderLine($lines): ?string
    {
        if (count($lines) < 2)
            return null;

        return $lines[1];
    }

    private function getCurrencySet(): array {
        $currencySet = [];
        foreach (CurrencyEnum::cases() as $case) {
            $currencySet[$case->value] = $case;
        }

        return $currencySet;
    }
}
