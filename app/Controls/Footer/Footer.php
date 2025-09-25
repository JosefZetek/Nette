<?php

declare(strict_types=1);

namespace App\Controls\Footer;

use App\Localization\Translator;
use Nette\Application\UI\Control;

final class Footer extends Control
{
    private Translator $translator;

    public function __construct(Translator $translator)
    {
        $this->translator = $translator;
    }
    public function render(): void
    {
        $this->template->setFile(__DIR__ . '/Footer.latte');
        $this->template->setTranslator($this->translator);
        $this->template->lang = $this->translator->getLocale()->value;
        $this->template->render();
    }
}
