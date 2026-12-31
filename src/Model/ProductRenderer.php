<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductListBlock\Model;

use FeWeDev\Base\Variables;
use Magento\Catalog\Block\Product\ImageFactory;
use Magento\Catalog\Block\Product\ReviewRendererInterface;
use Magento\Catalog\Helper\Output;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Pricing\Price\FinalPrice;
use Magento\Checkout\Helper\Cart;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Pricing\Render;
use Magento\Framework\View\LayoutInterface;

/**
 * Renders the parts of a product in a list.
 */
class ProductRenderer
{
    /** The size of the images, from the file view.xml of the theme. */
    private const IMAGE_ID = 'upsell_products_list';

    /**
     * @param ImageFactory $imageFactory
     * @param ReviewRendererInterface $reviewRenderer
     * @param Cart $cartHelper
     * @param Output $outputHelper
     * @param Variables $variables
     */
    public function __construct(
        protected ImageFactory $imageFactory,
        protected ReviewRendererInterface $reviewRenderer,
        protected Cart $cartHelper,
        protected Output $outputHelper,
        protected Variables $variables
    ) {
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
        return $this->imageFactory->create($product, self::IMAGE_ID, [])->toHtml();
    }

    /**
     * Returns the name like the lists of categories, so that other modules can extend it.
     *
     * @param Product $product
     *
     * @return string
     * @throws LocalizedException
     */
    public function getNameHtml(Product $product): string
    {
        return $this->variables->stringValueOrDefault(
            $this->outputHelper->productAttribute($product, $product->getName(), 'name')
        );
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
        return $this->variables->stringValueOrDefault(
            $this->reviewRenderer->getReviewsSummaryHtml($product, ReviewRendererInterface::SHORT_VIEW)
        );
    }

    /**
     * Returns the price of a product, or an empty string if the page has no renderer for prices.
     *
     * @param Product $product
     * @param LayoutInterface $layout
     *
     * @return string
     */
    public function getPriceHtml(Product $product, LayoutInterface $layout): string
    {
        $renderer = $layout->getBlock('product.price.render.default');

        if (! $renderer instanceof Render) {
            return '';
        }

        return $renderer->render(
            FinalPrice::PRICE_CODE,
            $product,
            [
                'include_container'     => true,
                'display_minimal_price' => true,
                'zone'                  => Render::ZONE_ITEM_LIST,
                'list_category_page'    => false
            ]
        );
    }

    /**
     * Tells whether a product can be added to the cart without selecting options.
     *
     * Magento also allows it for configurable products whose attributes are shown as swatches in lists of categories,
     * but this list has no swatches.
     *
     * @param Product $product
     *
     * @return bool
     */
    public function isDirectlyAddable(Product $product): bool
    {
        $typeInstance = $product->getTypeInstance();

        return ! $typeInstance->isComposite($product) && $typeInstance->isPossibleBuyFromList($product);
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
        return $this->cartHelper->getAddUrl($product);
    }
}
