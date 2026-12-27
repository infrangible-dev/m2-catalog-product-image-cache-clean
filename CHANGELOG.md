# Changelog

## 2.0.0

### Breaking changes

- Requires Magento 2.4.6 or newer and PHP 8.1 or newer. Older versions of Magento and PHP 7.1 to 8.0 are no longer
  supported; use version 1.x for these.
- Requires `infrangible/m2-core` 5.0 and `infrangible/m2-foundation` 3.0.
- `Helper\Data::cleanProductImageCache()` and `Model\CatalogProductImageCache::addCacheEvent()` have no parameter for
  the store ID any more, and the event `catalog_product_image_cache_clean` has no `store_id`: the store views share the
  image cache, so the images were always removed for all of them. The event is dispatched once instead of once per
  store view.

### Fixed

- If cached images could not be deleted, for example because of the permissions of the files, the product form showed
  a success message. It shows an error now; for imports, the error is written to the log.
- `Model\CatalogProductImageCache::clean()` cleaned the products of earlier calls again.
- `composer.json` did not require `infrangible/m2-core` and `fewedev/base`, although the module uses them.

### Added

- Translations into 24 languages and regions.
- Unit tests.
