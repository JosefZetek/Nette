<?php


namespace App\Other;

class ProductVariant
{
    private int $id;
    private array $productAttributes;
    private int $quantity;

    public function __construct(int $id, array $productAttributes = [], int $quantity = 1)
    {
        $this->id = $id;
        $this->productAttributes = $productAttributes;
        $this->quantity = $quantity > 0 ? $quantity : 1;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getAttributes(): array
    {
        return $this->productAttributes;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }
}
