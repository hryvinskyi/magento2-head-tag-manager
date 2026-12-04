<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\HeadTagManager\Test\Integration;

use Hryvinskyi\HeadTagManager\Api\HeadTagManagerInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\View\Layout;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A storefront page rendered through the real layout, the head template and the result plugins
 *
 * The storefront's default theme prints the head placeholder ahead of the page's encoding declaration, so this is
 * the page on which the elements would push the declaration down.
 *
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 */
class StorefrontPageHeadTest extends TestCase
{
    private const ELEMENT_NAME = 'head-tag-manager-placement-test';

    public function testTheHeadElementsAreWrittenOnceBehindTheEncodingDeclaration(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $headTagManager = $objectManager->get(HeadTagManagerInterface::class);
        self::assertInstanceOf(HeadTagManagerInterface::class, $headTagManager);
        $headTagManager->addMetaName(self::ELEMENT_NAME, 'placed', 'placement_test');

        $html = $this->render($this->page());

        $headEnd = strpos($html, '</head>');
        self::assertNotFalse($headEnd);
        $head = substr($html, 0, $headEnd);
        $declaration = stripos($head, '<meta charset=');
        $element = strpos($head, self::ELEMENT_NAME);
        self::assertNotFalse($declaration, 'The head declares its encoding.');
        self::assertNotFalse($element, 'The element is in the head.');
        self::assertLessThan($element, $declaration, 'The encoding declaration comes first.');
        self::assertSame(1, substr_count($html, self::ELEMENT_NAME), 'The element is written once.');
        self::assertStringNotContainsString('HRYVINSKYI:PLACEHOLDER', $html);
    }

    /**
     * Build the default page under the one-column page layout
     *
     * @return Page
     */
    private function page(): Page
    {
        $pageFactory = Bootstrap::getObjectManager()->create(PageFactory::class);
        self::assertInstanceOf(PageFactory::class, $pageFactory);
        $page = $pageFactory->create();
        $layout = $page->getLayout();
        self::assertInstanceOf(Layout::class, $layout);
        $layout->getUpdate()->addHandle(['default']);
        $page->getConfig()->setPageLayout('1column');

        return $page;
    }

    /**
     * Render a page result into a fresh response, as the storefront does
     *
     * @param Page $page
     * @return string
     */
    private function render(Page $page): string
    {
        $response = Bootstrap::getObjectManager()->create(HttpResponse::class);
        self::assertInstanceOf(HttpResponse::class, $response);
        $page->renderResult($response);

        $html = $response->getContent();
        self::assertIsString($html);

        return $html;
    }
}
