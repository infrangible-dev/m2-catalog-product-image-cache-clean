<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductImageCacheClean\Observer;

use Exception;
use Infrangible\CatalogProductImageCacheClean\Helper\Data;
use Infrangible\CatalogProductImageCacheClean\Model\CatalogProductImageCache;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface;

/**
 * Removes the resized images of the products of the event.
 */
class CatalogProductImageCacheClean implements ObserverInterface
{
    /**
     * @param Data $helper
     * @param LoggerInterface $logging
     */
    public function __construct(protected Data $helper, protected LoggerInterface $logging)
    {
    }

    /**
     * Removes the images. Errors are written to the log, they must not stop an import.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $productIds = $observer->getData(CatalogProductImageCache::EVENT_ENTITY_IDS);

        if (! is_array($productIds)) {
            return;
        }

        try {
            $this->helper->cleanProductImageCache(
                array_filter($productIds, is_numeric(...)),
                (bool)$observer->getData(CatalogProductImageCache::EVENT_TEST)
            );
        } catch (Exception $exception) {
            $this->logging->error($exception->getMessage());
        }
    }
}
