<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductImageCacheClean\Helper;

use Exception;
use Infrangible\Core\Helper\Database;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\Product\Media\Config;
use Magento\Catalog\Model\ResourceModel\Product\Gallery;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\EntityManager\MetadataPool;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Filesystem;
use Psr\Log\LoggerInterface;

/**
 * Removes the resized images of products from Magento's image cache.
 */
class Data
{
    /** Prefix of the cache entries with the sizes of the resized images, see the product image model of Magento. */
    private const IMAGE_INFO_PREFIX = 'IMG_INFO';

    /** Number of products whose images are read with one query. */
    private const BATCH_SIZE = 1000;

    /**
     * @param LoggerInterface $logging
     * @param Database $databaseHelper
     * @param MetadataPool $metadataPool
     * @param Config $mediaConfig
     * @param Filesystem $filesystem
     * @param CacheInterface $cache
     */
    public function __construct(
        protected LoggerInterface $logging,
        protected Database $databaseHelper,
        protected MetadataPool $metadataPool,
        protected Config $mediaConfig,
        protected Filesystem $filesystem,
        protected CacheInterface $cache
    ) {
    }

    /**
     * Removes all resized images of the products. Magento creates them again when they are displayed.
     *
     * The images of all store views are removed, because the store views share the image cache.
     *
     * @param array $productIds
     * @phpstan-param array<int|string, float|int|string> $productIds
     * @param bool $isTest only write to the log which images would be removed
     *
     * @return int number of the removed images
     * @throws LocalizedException if images could not be deleted; all others are removed
     * @throws Exception
     */
    public function cleanProductImageCache(array $productIds, bool $isTest = false): int
    {
        $productIds = array_unique(array_map('intval', $productIds));

        $mediaDirectory = $this->filesystem->getDirectoryWrite(DirectoryList::MEDIA);
        $cachePath = $this->mediaConfig->getBaseMediaPath() . '/cache';

        if ($productIds === [] || ! $mediaDirectory->isExist($cachePath)) {
            return 0;
        }

        $cacheDirectories = array_filter(
            $mediaDirectory->read($cachePath),
            $mediaDirectory->isDirectory(...)
        );

        $removed = 0;
        $failed = 0;

        foreach ($this->getImages($productIds) as $image) {
            foreach ($cacheDirectories as $cacheDirectory) {
                $path = $cacheDirectory . '/' . ltrim($image, '/');

                if (! $isTest) {
                    // the entry can exist without the file, Magento then takes the image as cached
                    $this->cache->remove(self::IMAGE_INFO_PREFIX . $mediaDirectory->getAbsolutePath($path));
                }

                if (! $mediaDirectory->isExist($path)) {
                    continue;
                }

                $this->logging->debug(sprintf('Deleting cached image: %s', $path));

                try {
                    if (! $isTest) {
                        $mediaDirectory->delete($path);
                    }

                    $removed++;
                } catch (FileSystemException $exception) {
                    $failed++;
                    $this->logging->error($exception->getMessage());
                }
            }
        }

        $this->logging->info(sprintf('Removed %d cached images of %d products', $removed, count($productIds)));

        if ($failed > 0) {
            throw new LocalizedException(
                __('%1 cached images could not be deleted. Please check the permissions of the files.', $failed)
            );
        }

        return $removed;
    }

    /**
     * Returns the files of the images in the galleries of the products, for example "/m/b/mb01-blue-0.jpg".
     *
     * @param int[] $productIds
     *
     * @return string[]
     * @throws Exception
     */
    private function getImages(array $productIds): array
    {
        $linkField = $this->metadataPool->getMetadata(ProductInterface::class)->getLinkField();
        $images = [];

        foreach (array_chunk($productIds, self::BATCH_SIZE) as $batch) {
            $select = $this->databaseHelper->select(
                ['gallery' => $this->databaseHelper->getTableName(Gallery::GALLERY_TABLE)],
                ['value']
            );

            $select->join(
                ['link' => $this->databaseHelper->getTableName(Gallery::GALLERY_VALUE_TO_ENTITY_TABLE)],
                'link.value_id = gallery.value_id',
                []
            );
            $select->join(
                ['product' => $this->databaseHelper->getTableName('catalog_product_entity')],
                sprintf('product.%1$s = link.%1$s', $linkField),
                []
            );
            $select->where('product.entity_id IN (?)', $batch);

            foreach ($this->databaseHelper->fetchCol($select) as $image) {
                if (is_string($image) && $image !== '') {
                    $images[$image] = $image;
                }
            }
        }

        return array_values($images);
    }
}
