<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductImageCacheClean\Test\Unit\Helper;

use Exception;
use Infrangible\CatalogProductImageCacheClean\Helper\Data;
use Infrangible\Core\Helper\Database;
use Magento\Catalog\Model\Product\Media\Config;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\EntityManager\EntityMetadataInterface;
use Magento\Framework\EntityManager\MetadataPool;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use Magento\Framework\Phrase;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Tests removing the resized images of products. The image cache has the directories "one" and "two".
 */
class DataTest extends TestCase
{
    /** @var string[] files that were deleted */
    private array $deleted = [];

    /** @var string[] cache entries that were removed */
    private array $cacheIds = [];

    /**
     * All sizes of the images of the product are deleted, with the cache entries of their sizes.
     *
     * @return void
     * @throws Exception
     */
    public function testRemovesAllSizesOfTheImages(): void
    {
        $helper = $this->createHelper(['/a/b/image.jpg', '/a/b/image.jpg'], ['one/a/b/image.jpg', 'two/a/b/image.jpg']);

        $this->assertSame(2, $helper->cleanProductImageCache([1, '1']));
        $this->assertSame(['one/a/b/image.jpg', 'two/a/b/image.jpg'], $this->deleted);
        $this->assertSame(['IMG_INFO/media/one/a/b/image.jpg', 'IMG_INFO/media/two/a/b/image.jpg'], $this->cacheIds);
    }

    /**
     * Cache entries are removed for missing files, too.
     *
     * @return void
     * @throws Exception
     */
    public function testRemovesCacheEntriesOfMissingFiles(): void
    {
        $this->assertSame(0, $this->createHelper(['/a/b/image.jpg'], [])->cleanProductImageCache([1]));
        $this->assertSame([], $this->deleted);
        $this->assertCount(2, $this->cacheIds);
    }

    /**
     * A test counts the images without removing anything.
     *
     * @return void
     * @throws Exception
     */
    public function testTestRemovesNothing(): void
    {
        $helper = $this->createHelper(['/a/b/image.jpg'], ['one/a/b/image.jpg']);

        $this->assertSame(1, $helper->cleanProductImageCache([1], true));
        $this->assertSame([], $this->deleted);
        $this->assertSame([], $this->cacheIds);
    }

    /**
     * Files that cannot be deleted are reported after all others were deleted.
     *
     * @return void
     * @throws Exception
     */
    public function testReportsFilesThatCannotBeDeleted(): void
    {
        $helper = $this->createHelper(
            ['/a/b/image.jpg'],
            ['one/a/b/image.jpg', 'two/a/b/image.jpg'],
            'one/a/b/image.jpg'
        );

        try {
            $helper->cleanProductImageCache([1]);
            $this->fail('The error was not reported.');
        } catch (LocalizedException $exception) {
            $this->assertStringStartsWith('1 cached images could not be deleted.', $exception->getMessage());
        }

        $this->assertSame(['two/a/b/image.jpg'], $this->deleted);
    }

    /**
     * Nothing happens without products.
     *
     * @return void
     * @throws Exception
     */
    public function testWithoutProducts(): void
    {
        $helper = $this->createHelper(['/a/b/image.jpg'], ['one/a/b/image.jpg']);

        $this->assertSame(0, $helper->cleanProductImageCache([]));
        $this->assertSame([], $this->deleted);
    }

    /**
     * Creates the helper.
     *
     * @param string[] $images images in the galleries of the products
     * @param string[] $files cached images
     * @param string|null $lockedFile file that cannot be deleted
     *
     * @return Data
     */
    private function createHelper(array $images, array $files, ?string $lockedFile = null): Data
    {
        $databaseHelper = $this->createStub(Database::class);
        $databaseHelper->method('select')->willReturn($this->createStub(Select::class));
        $databaseHelper->method('fetchCol')->willReturn($images);

        $metadata = $this->createStub(EntityMetadataInterface::class);
        $metadata->method('getLinkField')->willReturn('entity_id');

        $metadataPool = $this->createStub(MetadataPool::class);
        $metadataPool->method('getMetadata')->willReturn($metadata);

        $mediaConfig = $this->createStub(Config::class);
        $mediaConfig->method('getBaseMediaPath')->willReturn('catalog/product');

        $directory = $this->createStub(WriteInterface::class);
        $directory->method('read')->willReturn(['one', 'two', 'file.txt']);
        $directory->method('isDirectory')->willReturnCallback(fn (string $path): bool => $path !== 'file.txt');
        $directory->method('getAbsolutePath')->willReturnCallback(fn (string $path): string => '/media/' . $path);
        $directory->method('isExist')->willReturnCallback(
            fn (string $path): bool => $path === 'catalog/product/cache' || in_array($path, $files, true)
        );
        $directory->method('delete')->willReturnCallback(
            function (string $path) use ($lockedFile): bool {
                if ($path === $lockedFile) {
                    throw new FileSystemException(new Phrase('Permission denied'));
                }

                $this->deleted[] = $path;

                return true;
            }
        );

        $filesystem = $this->createStub(Filesystem::class);
        $filesystem->method('getDirectoryWrite')->willReturn($directory);

        $cache = $this->createStub(CacheInterface::class);
        $cache->method('remove')->willReturnCallback(
            function (string $cacheId): bool {
                $this->cacheIds[] = $cacheId;

                return true;
            }
        );

        return new Data(
            $this->createStub(LoggerInterface::class),
            $databaseHelper,
            $metadataPool,
            $mediaConfig,
            $filesystem,
            $cache
        );
    }
}
