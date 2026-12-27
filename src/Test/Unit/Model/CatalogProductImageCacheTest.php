<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductImageCacheClean\Test\Unit\Model;

use Infrangible\CatalogProductImageCacheClean\Model\CatalogProductImageCache;
use Magento\Framework\Event\ManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests collecting products and removing their images at once.
 */
class CatalogProductImageCacheTest extends TestCase
{
    /**
     * Every product is sent once, and not again with the next call.
     *
     * @return void
     */
    public function testCleansEveryProductOnce(): void
    {
        $events = [];

        $eventManager = $this->createStub(ManagerInterface::class);
        $eventManager->method('dispatch')->willReturnCallback(
            function (string $name, array $data) use (&$events): void {
                $events[] = [$name, $data];
            }
        );

        $imageCache = new CatalogProductImageCache($eventManager);

        $imageCache->addCacheEvent(3);
        $imageCache->addCacheEvent(5);
        $imageCache->addCacheEvent(3);
        $imageCache->clean();
        $imageCache->clean();

        $imageCache->setTest();
        $imageCache->addCacheEvent(7);
        $imageCache->clean();

        $this->assertSame(
            [
                ['catalog_product_image_cache_clean', ['entity_ids' => [3, 5], 'test' => false]],
                ['catalog_product_image_cache_clean', ['entity_ids' => [7], 'test' => true]]
            ],
            $events
        );
    }
}
