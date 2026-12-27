<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductImageCacheClean\Model;

use Magento\Framework\Event\ManagerInterface;

/**
 * Collects products, for example of an import, whose resized images have to be removed, and removes them at once.
 */
class CatalogProductImageCache
{
    /** Name of the event that removes the images. */
    public const EVENT = 'catalog_product_image_cache_clean';

    /** Data of the event: the IDs of the products. */
    public const EVENT_ENTITY_IDS = 'entity_ids';

    /** Data of the event: whether the images are only written to the log. */
    public const EVENT_TEST = 'test';

    /** @var bool */
    private bool $test = false;

    /** @var array<int, int> */
    private array $productIds = [];

    /**
     * @param ManagerInterface $eventManager
     */
    public function __construct(protected ManagerInterface $eventManager)
    {
    }

    /**
     * Returns whether the images are only written to the log.
     *
     * @return bool
     */
    public function isTest(): bool
    {
        return $this->test;
    }

    /**
     * Sets whether the images are only written to the log.
     *
     * @param bool $test
     *
     * @return void
     */
    public function setTest(bool $test = true): void
    {
        $this->test = $test;
    }

    /**
     * Adds a product whose resized images have to be removed.
     *
     * @param int $productId
     *
     * @return void
     */
    public function addCacheEvent(int $productId): void
    {
        $this->productIds[$productId] = $productId;
    }

    /**
     * Removes the resized images of the added products.
     *
     * @return void
     */
    public function clean(): void
    {
        $productIds = array_values($this->productIds);
        $this->productIds = [];

        if ($productIds !== []) {
            $this->eventManager->dispatch(
                self::EVENT,
                [self::EVENT_ENTITY_IDS => $productIds, self::EVENT_TEST => $this->test]
            );
        }
    }
}
