<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductImageCacheClean\Controller\Adminhtml\Clean;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\CatalogProductImageCacheClean\Helper\Data;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpGetActionInterface;

/**
 * Removes the resized images of a product and returns to its form.
 */
class Product extends Action implements HttpGetActionInterface
{
    /** @var string */
    public const ADMIN_RESOURCE = 'Magento_Catalog::products';

    /**
     * @param Context $context
     * @param Data $helper
     * @param Variables $variables
     */
    public function __construct(Context $context, protected Data $helper, protected Variables $variables)
    {
        parent::__construct($context);
    }

    /**
     * Removes the images and returns to the form in the same store view.
     *
     * @return Redirect
     */
    public function execute(): Redirect
    {
        $productId = $this->getParam('id');

        try {
            if ($productId > 0) {
                $this->helper->cleanProductImageCache([$productId]);

                $this->messageManager->addSuccessMessage(
                    __('The catalog product image cache was successfully cleaned')->render()
                );
            }
        } catch (Exception $exception) {
            $this->messageManager->addErrorMessage(
                __('The catalog product image cache could not be cleaned: %1', $exception->getMessage())->render()
            );
        }

        /** @var Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();

        return $resultRedirect->setPath(
            'catalog/product/edit',
            array_filter(['id' => $productId, 'set' => $this->getParam('set'), 'store' => $this->getParam('store')])
        );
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
        return $this->variables->intValue($this->getRequest()->getParam($name, 0));
    }
}
