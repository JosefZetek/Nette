<?php


namespace App\Presentation\BasePresenter;

use App\Model\CartService;
use App\Model\DatabaseConnection;
use App\Localization\Translator;

use App\Other\CurrencyManager;
use Nette\Application\UI\Presenter;

use App\Controls\Navbar\Navbar;

use App\Controls\Footer\Footer;

abstract class BasePresenter extends Presenter
{
    public CartService $cartService;
    protected Translator $translator;
    protected DatabaseConnection $databaseConnection;
    protected CurrencyManager $currencyManager;

    private Navbar $navbar;
    private Footer $footer;

    public function __construct()
    {
        parent::__construct();

        $this->translator = new Translator(__DIR__ . '/../../Localization/');
        $this->currencyManager = new CurrencyManager();
        $this->databaseConnection = new DatabaseConnection();
    }

    protected function startup(): void
    {
        parent::startup();
        $this->initTranslator();

        $this->navbar = new Navbar($this->databaseConnection, $this->translator, $this->cartService);
        $this->footer = new Footer($this->translator);
    }

    protected function beforeRender()
    {
        parent::beforeRender();
    }

    public function getPresenterHeading(): string {
        return strtolower($this->getName());
    }

    public function injectCartService(CartService $cartService): void
    {
        $this->cartService = $cartService;
    }

    protected function createComponentNavbar(): Navbar {
        return $this->navbar ?? new Navbar($this->databaseConnection, $this->translator, $this->cartService);
    }

    protected function createComponentFooter(): Footer {
        return $this->footer ?? new Footer($this->translator);
    }

    private function initTranslator(): void
    {
        $lang = $this->getParameter('lang');
        $this->translator->setLocale($lang);
    }

    function link(string $destination, $args = []): string
    {
        if(!isset($args['lang']))
            $args['lang'] = $this->translator->getLocale()->value;

        return parent::link($destination, $args);
    }

    public function handleAddToCart(int $variantID): void
    {
        $this->cartService->addItem($variantID);

        if ($this->isAjax()) {
            $this->redrawControl('allProducts');
            $this['navbar']->redrawControl('cartSnippet');
        } else {
            $this->redirect('this');
        }
    }

    public function handleRemoveFromCart(int $variantID): void
    {
        $this->cartService->removeItem($variantID);

        if ($this->isAjax()) {
            $this->redrawControl('allProducts');
            $this['navbar']->redrawControl('cartSnippet');
        } else {
            $this->redirect('this');
        }
    }
}