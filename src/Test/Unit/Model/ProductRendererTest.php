<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductListBlock\Test\Unit\Model;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductListBlock\Model\ProductRenderer;
use Magento\Catalog\Block\Product\ImageFactory;
use Magento\Catalog\Block\Product\ReviewRendererInterface;
use Magento\Catalog\Helper\Output;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Type\AbstractType;
use Magento\Checkout\Helper\Cart;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests which products have a button to add them to the cart.
 */
class ProductRendererTest extends TestCase
{
    /**
     * Products with something to select lead to their page.
     *
     * @param bool $isComposite configurable, bundle or grouped product
     * @param bool $isPossibleBuyFromList result of Magento for lists of categories
     * @param bool $expected
     *
     * @dataProvider getProductTypes
     * @return void
     */
    #[DataProvider('getProductTypes')]
    public function testDirectlyAddable(bool $isComposite, bool $isPossibleBuyFromList, bool $expected): void
    {
        $typeInstance = $this->createStub(AbstractType::class);
        $typeInstance->method('isComposite')->willReturn($isComposite);
        $typeInstance->method('isPossibleBuyFromList')->willReturn($isPossibleBuyFromList);

        $product = $this->createStub(Product::class);
        $product->method('getTypeInstance')->willReturn($typeInstance);

        $productRenderer = new ProductRenderer(
            $this->createStub(ImageFactory::class),
            $this->createStub(ReviewRendererInterface::class),
            $this->createStub(Cart::class),
            $this->createStub(Output::class),
            new Variables()
        );

        $this->assertSame($expected, $productRenderer->isDirectlyAddable($product));
    }

    /**
     * Returns product types with the expected result.
     *
     * @return array<string, array{bool, bool, bool}>
     */
    public static function getProductTypes(): array
    {
        return [
            'simple product'                => [false, true, true],
            'simple with required options'  => [false, false, false],
            'configurable with swatches'    => [true, true, false],
            'configurable without swatches' => [true, false, false]
        ];
    }
}
