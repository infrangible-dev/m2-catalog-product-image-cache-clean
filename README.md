# Infrangible Catalog Product Image Cache Clean

Adds a "Clean Image Cache" button to the product edit page that removes the resized images of just this product. Import
routines and other modules can remove the images of the products they changed the same way.

## Behavior

- Magento keeps resized copies of the product images in `pub/media/catalog/product/cache`. If an image file is replaced
  under the same name, the store keeps showing the old copies.
- The button **Clean Image Cache** in the form of a saved product removes all copies of the images in its gallery, for
  all store views: they share the image cache. Magento creates the copies again when they are displayed.
- If copies cannot be deleted, for example because of the permissions of the files, the form shows an error.
- Browsers and content delivery networks can still have the old copies, because their addresses stay the same.

## Use in code

`Infrangible\CatalogProductImageCacheClean\Model\CatalogProductImageCache` collects the products of, for example, an
import and removes their images at once:

```php
$catalogProductImageCache->addCacheEvent($productId);
$catalogProductImageCache->clean();
```

`clean()` dispatches the event `catalog_product_image_cache_clean` with the data `entity_ids` and `test`; the module
removes the images in its observer and writes errors to the log. With `setTest()`, the images are only written to the
log. `Infrangible\CatalogProductImageCacheClean\Helper\Data::cleanProductImageCache()` removes the images directly and
throws an exception if some could not be deleted.

## Permissions

The button needs the permission to edit products (`Magento_Catalog::products`).

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

## Installation

```bash
composer require infrangible/m2-catalog-product-image-cache-clean
bin/magento module:enable Infrangible_CatalogProductImageCacheClean
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile`.

## License

Infrangible Catalog Product Image Cache Clean is licensed under the MIT License - see the LICENSE file for details.
