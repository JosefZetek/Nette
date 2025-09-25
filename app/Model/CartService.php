<?php

namespace App\Model;

use Nette\Http\Request;
use Nette\Http\Response;

class CartService
{
    private Request $request;
    private Response $response;
    private const COOKIE_NAME = 'cart';
    private ?array $runtimeCart = null;

    public function __construct(Request $request, Response $response)
    {
        $this->request = $request;
        $this->response = $response;
    }

    public function getCart(): array
    {
        if ($this->runtimeCart !== null) {
            return $this->runtimeCart;
        }

        $cookie = $this->request->getCookie(self::COOKIE_NAME);
        $raw = $cookie ? json_decode($cookie, true) : [];
        if (!is_array($raw))
            return $this->runtimeCart = [];

        $cart = [];
        foreach ($raw as $vid => $amount) {
            $vid = (int) $vid;
            $amount = (int) $amount;

            if ($vid <= 0 || $amount <= 0)
                continue;

            $cart[$vid] = $amount;
        }

        if ($cart !== $raw)
            $this->persist($cart);

        return $this->runtimeCart = $cart;
    }

    public function addItem(int $variantID): void
    {
        $cart = $this->getCart();
        if ($variantID <= 0) return;
        $cart[$variantID] = ($cart[$variantID] ?? 0) + 1;
        $this->persist($cart);
    }

    public function removeItem(int $variantID): void
    {
        $cart = $this->getCart();
        if ($variantID <= 0 || !isset($cart[$variantID])) return;
        $cart[$variantID] -= 1;
        if ($cart[$variantID] <= 0) unset($cart[$variantID]);
        $this->persist($cart);
    }

    public function getItemCount(): int
    {
        return array_sum($this->getCart());
    }

    public function getItems(): array
    {
        return $this->getCart();
    }

    public function clear(): void
    {
        $this->runtimeCart = [];
        $this->response->deleteCookie(self::COOKIE_NAME);
    }

    private function persist(array $cart): void
    {
        $this->runtimeCart = $cart; // update in-request stav
        $this->response->setCookie(self::COOKIE_NAME, json_encode($cart), '7 days');
    }
}
