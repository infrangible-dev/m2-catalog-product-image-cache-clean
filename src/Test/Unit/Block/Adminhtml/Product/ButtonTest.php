<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductImageCacheClean\Test\Unit\Block\Adminhtml\Product;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductImageCacheClean\Block\Adminhtml\Product\Button;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests the button "Clean Image Cache" in the product form.
 */
class ButtonTest extends TestCase
{
    /**
     * The button returns to the form in the same store view.
     *
     * @return void
     */
    public function testLinksTheProduct(): void
    {
        $urlBuilder = $this->createMock(UrlInterface::class);
        $urlBuilder->expects($this->once())->method('getUrl')
            ->with('infrangible_catalog_product_image_cache_clean/clean/product', ['id' => 7, 'store' => 2])
            ->willReturn('https://example.com/clean');

        $button = new Button($this->createRequest(['id' => '7', 'store' => '2']), $urlBuilder, new Variables());

        $this->assertSame('https://example.com/clean', $button->getButtonData()['url'] ?? null);
    }

    /**
     * New products have no button.
     *
     * @return void
     */
    public function testNewProduct(): void
    {
        $button = new Button($this->createRequest([]), $this->createStub(UrlInterface::class), new Variables());

        $this->assertSame([], $button->getButtonData());
    }

    /**
     * Creates a request.
     *
     * @param array<string, string> $params
     *
     * @return RequestInterface
     */
    private function createRequest(array $params): RequestInterface
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(
            fn (string $name, mixed $default = null): mixed => $params[$name] ?? $default
        );

        return $request;
    }
}
