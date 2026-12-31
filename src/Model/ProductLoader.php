<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductListBlock\Model;

use FeWeDev\Base\Variables;
use Magento\Catalog\Model\Config;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;

/**
 * Loads products that can be bought in the current store view, with everything that a list shows.
 */
class ProductLoader
{
    /** Number of products to look up for each shown one, because some may be sold out or disabled. */
    public const RESERVE = 3;

    /**
     * @param CollectionFactory $collectionFactory
     * @param Visibility $visibility
     * @param Config $catalogConfig
     * @param Variables $variables
     */
    public function __construct(
        protected CollectionFactory $collectionFactory,
        protected Visibility $visibility,
        protected Config $catalogConfig,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the products in the order of their IDs, without the ones that are sold out, disabled or not visible.
     *
     * @param int[] $productIds
     * @param int $count highest number of products
     *
     * @return Product[]
     */
    public function getProducts(array $productIds, int $count): array
    {
        if ($productIds === []) {
            return [];
        }

        $collection = $this->collectionFactory->create();

        $collection->addIdFilter($productIds);
        $collection->addStoreFilter();
        $collection->setVisibility($this->visibility->getVisibleInCatalogIds());
        $collection->addAttributeToSelect($this->catalogConfig->getProductAttributes());
        $collection->addMinimalPrice();
        $collection->addFinalPrice();
        $collection->addTaxPercents();
        $collection->addUrlRewrite();

        $products = [];

        foreach ($collection->getItems() as $product) {
            if ($product instanceof Product && $product->isSalable()) {
                $products[ $this->variables->intValue($product->getId()) ] = $product;
            }
        }

        // the collection has no order, so the products are sorted like their IDs
        $sortedProducts = [];

        foreach ($productIds as $productId) {
            if (array_key_exists($productId, $products)) {
                $sortedProducts[ $productId ] = $products[ $productId ];
            }
        }

        return array_slice(array_values($sortedProducts), 0, $count);
    }
}
