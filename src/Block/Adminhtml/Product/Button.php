<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductImageCacheClean\Block\Adminhtml\Product;

use FeWeDev\Base\Variables;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

/**
 * The button "Clean Image Cache" in the form of a saved product.
 */
class Button implements ButtonProviderInterface
{
    /**
     * @param RequestInterface $request
     * @param UrlInterface $urlBuilder
     * @param Variables $variables
     */
    public function __construct(
        protected RequestInterface $request,
        protected UrlInterface $urlBuilder,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the button, or an empty array for a new product.
     *
     * @return array<string, mixed>
     */
    public function getButtonData(): array
    {
        $productId = $this->getParam('id');

        if ($productId === 0) {
            return [];
        }

        return [
            'name'       => 'catalog_product_image_cache_clean',
            'label'      => __('Clean Image Cache'),
            'class'      => 'action-secondary',
            'url'        => $this->urlBuilder->getUrl(
                'infrangible_catalog_product_image_cache_clean/clean/product',
                array_filter(
                    ['id' => $productId, 'set' => $this->getParam('set'), 'store' => $this->getParam('store')]
                )
            ),
            'sort_order' => 20
        ];
    }

    /**
     * Returns the value of a parameter of the request as integer, 0 if it is missing.
     *
     * @param string $name
     *
     * @return int
     */
    private function getParam(string $name): int
    {
        return $this->variables->intValue($this->request->getParam($name, 0));
    }
}
