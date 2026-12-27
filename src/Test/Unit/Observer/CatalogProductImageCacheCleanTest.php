<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductImageCacheClean\Test\Unit\Observer;

use Exception;
use Infrangible\CatalogProductImageCacheClean\Helper\Data;
use Infrangible\CatalogProductImageCacheClean\Observer\CatalogProductImageCacheClean;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Tests the observer of the event that removes the images.
 */
class CatalogProductImageCacheCleanTest extends TestCase
{
    /**
     * The products and the test mode are passed on.
     *
     * @return void
     */
    public function testCleansTheProducts(): void
    {
        $helper = $this->createMock(Data::class);
        $helper->expects($this->once())->method('cleanProductImageCache')->with([3, '5'], true);

        (new CatalogProductImageCacheClean($helper, $this->createStub(LoggerInterface::class)))->execute(
            new Observer(['entity_ids' => [3, '5', 'text'], 'test' => true])
        );
    }

    /**
     * Errors are logged and do not stop the caller, for example an import.
     *
     * @return void
     */
    public function testLogsErrors(): void
    {
        $helper = $this->createStub(Data::class);
        $helper->method('cleanProductImageCache')->willThrowException(new Exception('Permission denied'));

        $logging = $this->createMock(LoggerInterface::class);
        $logging->expects($this->once())->method('error')->with('Permission denied');

        (new CatalogProductImageCacheClean($helper, $logging))->execute(new Observer(['entity_ids' => [3]]));
    }
}
