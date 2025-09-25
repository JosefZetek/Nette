<?php

namespace App\Other;

class ProductDetails
{
    private int $id;
    private string $name;
    private string $description;
    private float $price;
    private $photo;
    private array $product_tags;

    public function __construct(int $id, string $name, string $description, float $price, $photo, array $product_tags)
    {
        $this->id = $id;
        $this->name = $name;
        $this->description = $description;
        $this->price = $price;
        $this->photo = $photo;
        $this->product_tags = $product_tags;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getPrice(): float
    {
        return $this->price;
    }

    public function getPhoto()
    {
        return $this->photo;
    }

    public function getTags()
    {
        return $this->product_tags;
    }
}
