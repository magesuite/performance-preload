<?php

declare(strict_types=1);

namespace MageSuite\PerformancePreload\Plugin\Catalog\Model\ResourceModel\Product\Collection;

class InjectOriginCollectionIntoProductEntity
{
    /*
     * In order to implement lazy-preloading, we need to know information about origin collection in product entity
     */
    public function afterLoad(\Magento\Catalog\Model\ResourceModel\Product\Collection $subject, $result)
    {
        if ($subject->hasFlag('collection_passed_to_product_objects')) {
            return $result;
        }

        $subject->setFlag('collection_passed_to_product_objects', true);

        foreach ($subject->getItems() as $product) {
            if ($product->getData('origins_from_collection') !== null) {
                continue;
            }

            $product->setData('origins_from_collection', $subject);
        }

        return $result;
    }
}
