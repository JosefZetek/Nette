<?php


declare(strict_types=1);

namespace App\Presentation\Detail;

use App\Other\Product;
use App\Presentation\BasePresenter\BasePresenter;


final class DetailPresenter extends BasePresenter
{

    public function __construct()
    {
        parent::__construct();
    }

    public function renderDefault(): void
    {
        $id = $this->getParameter('id');

        if( $id === null)
            $this->redirectToHomepage();

        $product = $this->databaseConnection->getProduct($this->translator->getLocale(), $id);

        if ($product === null)
            $this->redirectToHomepage();

        $this->passTemplateArguments($product);
    }

    private function passTemplateArguments(Product $product): void
    {
        $this->template->setTranslator($this->translator);
        $this->template->product = $product;
        $this->template->currencyManager = $this->currencyManager;
        $this->template->databaseConnection = $this->databaseConnection;
    }

    private function redirectToHomepage(): void {
        $this->redirect('Home:default');
    }
}
