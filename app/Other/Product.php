<?php

namespace App\Other;

class Product
{
    private ProductDetails $productDetails;
    private array $productVariants;

    public function __construct(ProductDetails $productDetails, $productVariants)
    {
        $this->productDetails = $productDetails;
        $this->productVariants = is_array($productVariants) ? $productVariants : [$productVariants];
    }

    /**
     * @return ProductDetails
     */
    public function getProductDetails(): ProductDetails
    {
        return $this->productDetails;
    }

    /**
     * @return array
     */
    public function getProductVariants(): array
    {
        return $this->productVariants;
    }

    public function addProductVariant(ProductVariant $productVariant): void
    {
        $this->productVariants[] = $productVariant;
    }
}