# Infrangible Catalog Product List Block

Base for modules that show a list of products on a page, for example recommendations. The module shows nothing by
itself. [Catalog Product Bought](https://www.infrangible.dev/modules/catalog-product-bought) uses it for the products
that other customers also bought.

## What it provides

- **`Block\Products`**, an abstract block with a heading and a list of products: image, name, rating, price and button.
  Products without options are added to the cart directly, the others lead to their page.
- **`Model\ProductLoader`** loads products by their IDs and keeps their order. Products that are disabled, not visible or
  sold out are left out and replaced with the next ones.
- **Full page cache:** the page is renewed when one of the shown products changes.
- Without products, the block renders nothing.

## Usage

A module extends the block:

```php
class Recommendations extends \Infrangible\CatalogProductListBlock\Block\Products
{
    public function getTitle(): string
    {
        return __('Our recommendations')->render();
    }

    protected function getProductCount(): int
    {
        return 4;
    }

    protected function getProductIds(int $limit): array
    {
        return [12, 7, 31, 5, 18];
    }
}
```

and adds it to a page with its layout:

```xml
<referenceContainer name="content.aside">
    <block class="Vendor\Module\Block\Recommendations" name="vendor.recommendations"/>
</referenceContainer>
```

`getProductIds()` should return more IDs than shown products, because some may be sold out. A theme can replace the
template `Infrangible_CatalogProductListBlock::products.phtml`.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

The template is made for Luma and themes based on it.

For the Hyvä theme:
[Infrangible Catalog Product List Block Hyvä](https://www.infrangible.dev/modules/catalog-product-list-block-hyva).

## Installation

The module is installed with the modules that need it. To install it alone:

```bash
composer require infrangible/m2-catalog-product-list-block
bin/magento module:enable Infrangible_CatalogProductListBlock
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile` and `bin/magento setup:static-content:deploy`.

## License

Infrangible Catalog Product List Block is licensed under the MIT License - see the LICENSE file for details.
