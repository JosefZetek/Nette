<?php

declare(strict_types=1);

namespace App\Presentation\Home;

use App\Presentation\BasePresenter\BasePresenter;
use Nette\Application\UI\Form;
use Nette\Utils\ArrayHash;

final class HomePresenter extends BasePresenter
{

    protected function startup(): void
    {
        parent::startup();
        $this->getSession()->start();
    }

    public function actionCart(): void
    {
        $this['orderForm'];
    }

    public function renderDefault(): void
    {
        $locale = $this->translator->getLocale();
        $products = $this->databaseConnection->getCategoryProducts($locale);
        $this->setView('default');
        $this->passTemplateArguments($products);
    }

    public function renderCategory(): void
    {
        $id = $this->getParameter('id');
        $locale = $this->translator->getLocale();
        $products = $this->databaseConnection->getCategoryProducts($locale, $id);
        $this->setView('default');
        $this->passTemplateArguments($products);
    }

    public function renderTag(): void
    {
        $id = $this->getParameter('id');
        $locale = $this->translator->getLocale();
        $products = $this->databaseConnection->getTagProducts($locale, $id);
        $this->setView('default');
        $this->passTemplateArguments($products);
    }

    public function renderCart(): void {
        $locale = $this->translator->getLocale();
        $cart = $this->cartService->getCart();
        $products = $this->databaseConnection->getCartProduct($locale, $cart);
        $this->setView('default');
        $this->passTemplateArguments($products);
    }

    private function passTemplateArguments(array $products): void
    {
        $this->template->setTranslator($this->translator);
        $this->template->products = $products;
        $this->template->currencyManager = $this->currencyManager;
        $this->template->databaseConnection = $this->databaseConnection;
    }

    public function getPresenterHeading(): string
    {
        return match ($this->getAction()) {
            'category' => $this->databaseConnection->getCategoryName($this->getParameter('id')) ?? 'all_products',
            'tag'      => $this->databaseConnection->getTagName((int)$this->getParameter('id')) ?? 'tags',
            'cart'     => 'cart',
            default    => parent::getPresenterHeading(),
        };
    }

    protected function createComponentOrderForm(): Form
    {
        $form = new Form;

        $form->addText('customerName', 'Jméno a příjmení')
            ->setRequired('Vyplňte jméno a příjmení.')
            ->setHtmlAttribute('class', 'form-control');

        $form->addEmail('email', 'E‑mail')
            ->setRequired('Vyplňte e‑mail.')
            ->setHtmlAttribute('class', 'form-control');

        $form->addText('phone', 'Telefon')
            ->setHtmlAttribute('class', 'form-control');

        $form->addTextArea('address', 'Adresa pro doručení')
            ->setRequired('Vyplňte adresu.')
            ->setHtmlAttribute('rows', 3)
            ->setHtmlAttribute('class', 'form-control');

        $form->addTextArea('note', 'Poznámka')
            ->setHtmlAttribute('rows', 3)
            ->setHtmlAttribute('class', 'form-control');

        $form->addProtection();

        $form->addSubmit('submit', 'Odeslat objednávku')
            ->setHtmlAttribute('class', 'btn btn-primary');

        $form->onSuccess[] = function (Form $form, ArrayHash $values): void {
            $cart = $this->cartService->getCart();
            $error_item = $this->databaseConnection->checkAvailability($cart);

            if($error_item) {
                $error_message = $this->translator->translate('variant_unavailable', [
                    'name' => $error_item->getName(),
                    'available' => $error_item->getValue(),
                ]);

                $this->flashMessage($error_message, 'danger');

                if(!$this->isAjax())
                    $this->redirect('this');

                $this->redrawControl('flashes');
            }

            $this->databaseConnection->addOrder(
                (string) $values->customerName,
                (string) $values->email,
                (string) ($values->phone ?? ''),
                (string) $values->address,
                (string) ($values->note ?? ''),
                $cart
            );

            $this->cartService->clear();
            $this->flashMessage($this->translator->translate('order_success'), 'success');

            if ($this->isAjax()) {
                $this->redrawControl('flashes');
                $this->redrawControl('allProducts');
                $this->redrawControl('cartSection');
                $this['navbar']->redrawControl('cartSnippet');
            }
            else {
                $this->redirect('this');
            }
        };

        $form->getElementPrototype()->addAttributes(['class' => 'needs-validation']);
        return $form;
    }
}