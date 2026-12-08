# MageSuite_PerformancePreload

## Overview

- Module: `MageSuite_PerformancePreload`
- Namespace: `MageSuite\PerformancePreload`
- Package: `creativestyle/magesuite-performance-preload`
- GitLab repo: `magesuite/performance-preload`
- Project: reusable MageSuite module
- Depends on:
  - `Magento_Catalog`: the product collection the plugin wraps (not declared in `module.xml` sequence)

## Summary

Infrastructure module for lazy preloading on the storefront: after a product collection loads, it stores the collection itself in every loaded product under the data key `origins_from_collection`. Other MageSuite modules (discount, lowest-price-logger, product-symbols) read that key the first time they need extra data for one product and then fetch it for the whole collection in one query, instead of preloading eagerly or querying per product.

## Features

### 1. Origin collection injected into products (MGS-5261)

- Why: preloading used to run for every collection; it should run only when a method that needs the data is actually called
- Entry: `Plugin/Catalog/Model/ResourceModel/Product/Collection/InjectOriginCollectionIntoProductEntity.php`, `afterLoad` on `Magento\Catalog\Model\ResourceModel\Product\Collection`, `etc/frontend/di.xml` (frontend only), sortOrder 20
- Logic:
  - runs once per collection, guarded by the collection flag `collection_passed_to_product_objects`
  - sets `origins_from_collection` only on products that do not have it yet, so a product loaded by several collections keeps the first one
- Gotchas:
  - consumers: `creativestyle/magesuite-discount` (`Helper/Discount.php`, `Model/Command/GetMaxPriceForConfigurableProduct.php`, `GetMinSpecialPriceForConfigurableProduct.php`), `creativestyle/magesuite-lowest-price-logger` (`ViewModel/LowestPrice.php`), `creativestyle/magesuite-product-symbols` (`Model/Symbol.php`); renaming the key breaks them silently (they fall back to per-product loading or skip preloading)
  - frontend area only: in `adminhtml`, `graphql`, `webapi_rest`, cron and CLI the key is never set and consumers take their per-product path
  - the product holds a reference to its collection (circular reference), which keeps the whole collection in memory as long as any of its products is referenced
  - the after-plugin must return `$result` (IPET-3608: after-plugins returning nothing broke with `creatuity/magento2-interceptors` 1.3.8)

## Known inaccuracies

- `etc/module.xml` declares no sequence, although the plugin targets a `Magento_Catalog` class

## Tests

- None in this package; the preloading behaviour is covered only indirectly by the consumers' tests
