<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductListBlock\Test\Unit\Model;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductListBlock\Model\ProductLoader;
use Magento\Catalog\Model\Config;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use PHPUnit\Framework\TestCase;

/**
 * Tests the selection of the products that are shown.
 */
class ProductLoaderTest extends TestCase
{
    /**
     * The products keep the order of their IDs, sold out and missing ones are replaced with the next ones.
     *
     * @return void
     */
    public function testProducts(): void
    {
        $productLoader = $this->createProductLoader(
            [
                $this->createProduct(1, true),
                $this->createProduct(3, false),
                $this->createProduct(5, true),
                $this->createProduct(7, true)
            ]
        );

        $this->assertSame([5, 7], $this->getIds($productLoader->getProducts([5, 3, 9, 7, 1], 2)));
    }

    /**
     * Without IDs, no products are loaded.
     *
     * @return void
     */
    public function testNoProducts(): void
    {
        $this->assertSame([], $this->createProductLoader([$this->createProduct(1, true)])->getProducts([], 2));
    }

    /**
     * Returns the IDs of products.
     *
     * @param Product[] $products
     *
     * @return int[]
     */
    private function getIds(array $products): array
    {
        $variables = new Variables();

        return array_map(static fn (Product $product): int => $variables->intValue($product->getId()), $products);
    }

    /**
     * Creates a product.
     *
     * @param int $productId
     * @param bool $isSalable
     *
     * @return Product
     */
    private function createProduct(int $productId, bool $isSalable): Product
    {
        $product = $this->createStub(Product::class);
        $product->method('getId')->willReturn((string)$productId);
        $product->method('isSalable')->willReturn($isSalable);

        return $product;
    }

    /**
     * Creates the loader for the products of the catalog.
     *
     * @param Product[] $products
     *
     * @return ProductLoader
     */
    private function createProductLoader(array $products): ProductLoader
    {
        $collection = $this->createStub(Collection::class);
        $collection->method('getItems')->willReturn($products);

        $collectionFactory = $this->createStub(CollectionFactory::class);
        $collectionFactory->method('create')->willReturn($collection);

        return new ProductLoader(
            $collectionFactory,
            $this->createStub(Visibility::class),
            $this->createStub(Config::class),
            new Variables()
        );
    }
}
