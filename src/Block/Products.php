<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductListBlock\Block;

use Infrangible\CatalogProductListBlock\Model\ProductLoader;
use Infrangible\CatalogProductListBlock\Model\ProductRenderer;
use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Element\Template;

/**
 * List of products with a heading. Modules extend it and name the products.
 */
abstract class Products extends Template implements IdentityInterface
{
    /** @var string */
    protected $_template = 'Infrangible_CatalogProductListBlock::products.phtml';

    /** @var Product[]|null */
    private ?array $products = null;

    /**
     * @param Template\Context $context
     * @param ProductLoader $productLoader
     * @param ProductRenderer $productRenderer
     * @param array $data
     *
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Template\Context $context,
        protected ProductLoader $productLoader,
        protected ProductRenderer $productRenderer,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Returns the heading of the list.
     *
     * @return string
     */
    abstract public function getTitle(): string;

    /**
     * Returns the highest number of shown products, or 0 to show no list.
     *
     * @return int
     */
    abstract protected function getProductCount(): int;

    /**
     * Returns the IDs of the products in the order of the list. Products that cannot be bought are left out later.
     *
     * @param int $limit highest number of useful IDs, more than the number of shown products
     *
     * @return int[]
     */
    abstract protected function getProductIds(int $limit): array;

    /**
     * Returns the products of the list.
     *
     * @return Product[]
     */
    public function getProducts(): array
    {
        $this->products ??= $this->loadProducts();

        return $this->products;
    }

    /**
     * Loads the products, if the list is shown.
     *
     * @return Product[]
     */
    private function loadProducts(): array
    {
        $count = $this->getProductCount();

        return $count > 0 ?
            $this->productLoader->getProducts($this->getProductIds($count * ProductLoader::RESERVE), $count) : [];
    }

    /**
     * Returns the cache tags of the products, so that cached pages are renewed when one of them changes.
     *
     * @return string[]
     */
    public function getIdentities(): array
    {
        $identities = array_map(
            static fn (Product $product): array => $product->getIdentities(),
            $this->getProducts()
        );

        return array_values(array_unique(array_merge(...$identities)));
    }

    /**
     * Returns the image of a product.
     *
     * @param Product $product
     *
     * @return string
     */
    public function getImageHtml(Product $product): string
    {
        return $this->productRenderer->getImageHtml($product);
    }

    /**
     * Returns the name of a product.
     *
     * @param Product $product
     *
     * @return string
     */
    public function getNameHtml(Product $product): string
    {
        try {
            return $this->productRenderer->getNameHtml($product);
        } catch (LocalizedException) {
            return $this->_escaper->escapeHtml((string)$product->getName());
        }
    }

    /**
     * Returns the rating of a product, or an empty string without reviews.
     *
     * @param Product $product
     *
     * @return string
     */
    public function getReviewsHtml(Product $product): string
    {
        return $this->productRenderer->getReviewsHtml($product);
    }

    /**
     * Returns the price of a product, or an empty string if the page has no renderer for prices.
     *
     * @param Product $product
     *
     * @return string
     */
    public function getPriceHtml(Product $product): string
    {
        try {
            return $this->productRenderer->getPriceHtml($product, $this->getLayout());
        } catch (LocalizedException) {
            return '';
        }
    }

    /**
     * Tells whether a product can be added to the cart without selecting options.
     *
     * @param Product $product
     *
     * @return bool
     */
    public function isDirectlyAddable(Product $product): bool
    {
        return $this->productRenderer->isDirectlyAddable($product);
    }

    /**
     * Returns the URL that adds a product to the cart.
     *
     * @param Product $product
     *
     * @return string
     */
    public function getAddToCartUrl(Product $product): string
    {
        return $this->productRenderer->getAddToCartUrl($product);
    }

    /**
     * Renders nothing without products.
     *
     * @return string
     */
    protected function _toHtml(): string
    {
        return $this->getProducts() === [] ? '' : parent::_toHtml();
    }
}
