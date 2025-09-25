<?php


declare(strict_types=1);

namespace App\Controls\Navbar;

use App\Localization\Translator;
use App\Model\CartService;
use App\Model\DatabaseConnection;
use Nette\Application\UI\Control;


final class Navbar extends Control
{
    private DatabaseConnection $databaseConnection;
    private Translator $translator;
    private CartService $cartService;

    public function __construct(DatabaseConnection $databaseConnection, Translator $translator, CartService $cartService)
    {
        $this->databaseConnection = $databaseConnection;
        $this->translator = $translator;
        $this->cartService = $cartService;
    }

    public function render(): void
    {
        $this->template->setFile(__DIR__ . '/Navbar.latte');
        $this->template->setTranslator($this->translator);
        $this->template->lang = $this->translator->getLocale();
        $this->template->databaseConnection = $this->databaseConnection;
        $this->template->cartService = $this->cartService;

        $this->template->render();
    }

    public function renderCartSnippet(): void
    {
        $this->render();
    }
}
