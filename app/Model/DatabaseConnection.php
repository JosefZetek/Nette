<?php

namespace App\Model;

use App\Other\LanguageEnum;
use App\Other\Product;
use App\Other\ProductAttribute;
use App\Other\ProductDetails;
use App\Other\ProductVariant;
use Nette\Caching\Storages\DevNullStorage;
use Nette\Database\Connection;
use Nette\Database\Conventions\DiscoveredConventions;
use Nette\Database\Explorer;
use Nette\Database\SqlLiteral;
use Nette\Database\Structure;

class DatabaseConnection
{
    private const DB_HOST = '127.0.0.1';
    private const DB_PORT = '3305';
    private const DB_NAME = 'rtsoft-eshop';
    private const DB_CHARSET = 'utf8mb4';
    private const DB_USER = 'root';
    private const DB_PASSWORD = '';

    public Explorer $database;

    public function __construct(?Explorer $explorer = null)
    {
        if ($explorer !== null) {
            $this->database = $explorer;
            return;
        }

        $connection = new Connection(
            sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                self::DB_HOST,
                self::DB_PORT,
                self::DB_NAME,
                self::DB_CHARSET
            ),
            self::DB_USER,
            self::DB_PASSWORD
        );

        $structure = new Structure($connection, new DevNullStorage());
        $conventions = new DiscoveredConventions($structure);

        $this->database = new Explorer($connection, $structure, $conventions);
    }


    /* Methods for fetching list of categories and tags */
    public function getRootCategories(): array
    {
        return $this->database->table('category')
            ->where('parent_category IS NULL')
            ->fetchAll();
    }
    public function getSubcategories(int $parentCategory): array
    {
        return $this->database->table('category')
            ->where('parent_category = ?', $parentCategory)
            ->fetchAll();
    }

    public function getTags(): array
    {
        return $this->database->table('tag')
            ->fetchAll();
    }
    public function getCategoryName($categoryID): ?string
    {
        if (!is_numeric($categoryID))
            return null;

        $category = $this->database->table('category')
            ->select('name')
            ->where('id = ?', $categoryID)
            ->fetch();

        return $category?->name;
    }

    public function getTagName($tagID): ?string
    {
        if (!is_numeric($tagID))
            return null;

        $tag = $this->database->table('tag')
            ->select('tag_name')
            ->where('id = ?', $tagID)
            ->fetch();

        return $tag?->tag_name;
    }

    /* Methods for fetching products */

public function getCartProduct(LanguageEnum $languageEnum, array $cart): array
{
    $products = [];
    if (empty( $cart))
        return $products;

    foreach ($cart as $variantID => $count) {

        if (!is_numeric($variantID) || !is_numeric($count) || $count <= 0)
            continue;

        $productID = $this->getProductID($variantID);
        if ($productID === null)
            continue;

        if(!isset($products[$productID])) {
            $productDetails = $this->getProductDetails($productID, $languageEnum);
            $productVariants = new ProductVariant($variantID, $this->getVariantAttributes($variantID), $count);
            $products[$productID] = new Product($productDetails, $productVariants);
        }
        else {
            $products[$productID]
                ->addProductVariant(
                    new ProductVariant(
                        $variantID,
                        $this->getVariantAttributes($variantID),
                        $count
                    ));
        }
    }

    return array_values($products);
}
    public function getCategoryProducts(LanguageEnum $languageEnum, $categoryID = null): array
    {
        $products = $this->database->table('product')
            ->where(':variant.stock > 0')
            ->where(':product_description.language.language_code', $languageEnum->value);

        if (is_numeric($categoryID)) {
            $childCategories = $this->getChildCategoriesID((int)$categoryID);
            $products->where('product.category_id IN (?)', $childCategories);
        }

        $products
            ->select('DISTINCT product.id')
            ->fetchAll();

        $filteredProducts = [];

        foreach ($products as $product)
            $filteredProducts[] = $this->getProduct($languageEnum, $product->id);

        return $filteredProducts;
    }

    public function getTagProducts(LanguageEnum $languageEnum, $tagID = null): array
    {
        $products = $this->database->table('product')
            ->where(':variant.stock > 0')
            ->where(':product_description.language.language_code', $languageEnum->value);

        if (is_numeric($tagID))
            $products->where(':product_tag.tag_id IN (?)', $tagID);
        else
            $products->where(':product_tag.tag_id IS NOT NULL');

        $products
            ->select('DISTINCT product.id')
            ->fetchAll();

        $filteredProducts = [];

        foreach ($products as $product)
            $filteredProducts[] = $this->getProduct($languageEnum, $product->id);

        return $filteredProducts;
    }

    public function getProduct(LanguageEnum $languageEnum, $productID): ?Product
    {
        if (!is_numeric($productID))
            return null;

        $product = $this->database->table('product')
            ->where('id = ?', $productID)
            ->fetch();

        if (!$product || !$product->id)
            return null;

        $productDetails = $this->getProductDetails($product->id, $languageEnum);
        $productVariants = $this->getProductVariants($productDetails->getId());

        return new Product($productDetails, $productVariants);
    }

    private function getProductDetails($product, LanguageEnum $languageEnum): ProductDetails
    {
        $product = $this->database->table('product')
            ->where('product.id = ?', $product)
            ->where(':product_description.language.language_code', $languageEnum->value)
            ->select('product.id, product.name, product.base_price, product.main_photo, :product_description.description')
            ->fetch();

        $product_tags = $this->database->table('product_tag')
            ->where('product_id = ?', $product->id)
            ->select('tag.tag_name')
            ->fetchAll();

        $product_tags = array_map(fn($tag) => $tag->tag_name, $product_tags);

        return new ProductDetails(
            $product->id,
            $product->name,
            $product->description,
            $product->base_price,
            $product->main_photo,
            $product_tags
        );
    }

    private function getProductVariants($productID, int $quantity = 1): array
    {
        $variantsArray = [];
        $variants = $this->database->table('variant')
            ->where('product_id = ? AND stock > 0', $productID)
            ->select('id')
            ->fetchAll();

        foreach ($variants as $variant)
        {
            $variantsArray[] = new ProductVariant(
                $variant->id,
                $this->getVariantAttributes($variant->id),
                $quantity
            );
        }

        return $variantsArray;
    }

    private function getVariantAttributes($variantID): array
    {
        $attributes = $this->database->table('variant_attribute')
            ->where('variant_id', $variantID)
            ->select('attribute_value.value')
            ->select('attribute_value.attribute.name')
            ->fetchAll();

        $attributesArray = [];
        foreach ($attributes as $attribute)
        {
            $attributesArray[] = new ProductAttribute(
                $attribute->name,
                $attribute->value
            );
        }

        return $attributesArray;
    }

    private function getProductID(int $variantID): ?int {
        $variant = $this->database->table('variant')
            ->where('id = ?', $variantID)
            ->fetch();

        return $variant ? $variant->product_id : null;
    }

    private function getChildCategoriesID(int $parentID): array
    {
        $ids = [$parentID];

        $children = $this->database->table('category')
            ->select('id')
            ->where('parent_category = ?', $parentID)
            ->fetchAll();

        foreach ($children as $child) {
            $ids = array_merge($ids, $this->getChildCategoriesID($child->id));
        }

        return $ids;
    }

    public function checkAvailability(array $cart): ?ProductAttribute
    {
        foreach ($cart as $variantID => $amount) {
            $row = $this->database->table('variant')
                ->where('variant.id = ?', $variantID)
                ->select('variant.stock, product.name AS product_name')
                ->fetch();

            if(!$row)
                return new ProductAttribute('Unknown product', '0');

            if ((int) $row->stock < $amount)
                return new ProductAttribute($row->product_name, (string)($row->stock ?? 0));
        }

        return null;
    }
    public function addOrder(string $name, string $email, string $phone, string $address, string $note, array $cart): void
    {
        if(empty($cart))
            return;

        $conn = $this->database->getConnection();
        $conn->beginTransaction();

        try {
            $orderRow = $this->database->table('order')->insert([
                'name'    => $name,
                'email'   => $email,
                'phone'   => $phone,
                'address' => $address,
                'note'    => $note,
            ]);

            if (!$orderRow || !$orderRow->id) {
                throw new \RuntimeException('Nelze získat ID objednávky.');
            }
            $orderID = (int)$orderRow->id;

            foreach ($cart as $variantID => $qty) {
                $this->database->table('order_product')->insert([
                    'order_id'   => $orderID,
                    'variant_id' => $variantID,
                    'quantity'   => $qty,
                ]);

                $this->database->table('variant')
                    ->where('id', $variantID)
                    ->update([
                        'stock' => new SqlLiteral('GREATEST(0, stock - ?)', [$qty])
                    ]);
            }

            $conn->commit();
        } catch (\Throwable $e) {
            $conn->rollBack();
            throw $e;
        }
    }
}

