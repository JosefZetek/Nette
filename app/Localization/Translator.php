<?php


namespace App\Localization;

use App\Other\CurrencyEnum;
use App\Other\LanguageEnum;
use JetBrains\PhpStorm\Language;
use Nette\Neon\Neon;
use Nette\Localization\Translator as ITranslator;

class Translator implements ITranslator
{
    private const DEFAULT_LOCALE = LanguageEnum::Czech;

    private LanguageEnum $locale;

    private string $langLocation;

    private array $messages = [];

    public function __construct(string $langLocation) {
        $this->langLocation = $langLocation;
        $this->locale = self::DEFAULT_LOCALE;

        $file = $this->langLocation . $this->locale->value . '.neon';
        if (file_exists($file)) {
            $this->messages = Neon::decode(file_get_contents($file));
        }
    }

    public function setLocale(?string $locale): void {

        if ($locale === null)
            return;

        $newLocale = LanguageEnum::fromString($locale);
        if (!$newLocale)
            return;

        if (file_exists($this->getDictionaryPath($newLocale->value))) {
            $this->locale = $newLocale;
            $this->messages = Neon::decode(file_get_contents($this->getDictionaryPath($newLocale->value)));
        }
    }

    public function translate($message, ...$parameters): string {
        $translated = $this->messages[$message] ?? $message;
        if ($parameters) {
            $translated = strtr($translated, $parameters[0]);
        }
        return $translated;
    }

    public function getLocale(): LanguageEnum {
        return $this->locale;
    }

    private function getDictionaryPath(string $locale) {
        return $this->langLocation . $locale . '.neon';
    }
}
