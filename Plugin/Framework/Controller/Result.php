<?php
/**
 * Copyright (c) 2025-2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\HeadTagManager\Plugin\Framework\Controller;

use Hryvinskyi\HeadTagManager\Api\HeadRendererInterface;
use Hryvinskyi\HeadTagManager\Api\Page\HeadPlaceholderInterface;
use Laminas\Http\Header\HeaderInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Writes the head elements into a rendered page, before the page cache stores the page
 *
 * A page is an HTTP response that declares no content type other than HTML and whose body carries the head
 * placeholder. A response that declares another type, a JSON answer for instance, is never read: text inside its
 * body is data, whatever it looks like. An HTML response without the placeholder (a fragment, a page whose head
 * template did not render) costs one search of its body and keeps it.
 *
 * In a page the placeholder is always removed, with nothing written when there are no elements or rendering them
 * failed, so neither the page nor its cached copy ever carries it.
 */
class Result
{
    /**
     * @param HeadRendererInterface $headRenderer renders the head elements
     * @param HeadPlaceholderInterface $placeholder finds the placeholder in a page and writes the elements into it
     * @param LoggerInterface $logger records a rendering failure
     * @param array<string,class-string> $skipClasses response classes or interfaces left untouched, by item name
     */
    public function __construct(
        private readonly HeadRendererInterface $headRenderer,
        private readonly HeadPlaceholderInterface $placeholder,
        private readonly LoggerInterface $logger,
        private readonly array $skipClasses = []
    ) {
    }

    /**
     * Write the head elements into the rendered HTTP response
     *
     * @param ResultInterface $subject the intercepted result; the signature of an after plugin requires it
     * @param ResultInterface $result
     * @param ResponseInterface $response
     * @return ResultInterface
     */
    public function afterRenderResult(
        ResultInterface $subject,
        ResultInterface $result,
        ResponseInterface $response
    ): ResultInterface {
        if (!$response instanceof HttpResponse
            || $this->isClassSkipped($response)
            || $this->declaresAnotherContentType($response)
        ) {
            return $result;
        }

        $content = $response->getContent();
        if (!is_string($content) || !$this->placeholder->isIn($content)) {
            return $result;
        }

        $response->setContent($this->placeholder->fill($content, $this->renderHead()));

        return $result;
    }

    /**
     * Check if the response class should be skipped
     *
     * @param HttpResponse $response
     * @return bool
     */
    private function isClassSkipped(HttpResponse $response): bool
    {
        foreach ($this->skipClasses as $skipClass) {
            if ($response instanceof $skipClass) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if the response declares a content type other than HTML
     *
     * A page result sets no content type header of its own, and PHP then sends its default, HTML. A result of
     * another kind declares its type before it renders.
     *
     * @param HttpResponse $response
     * @return bool
     */
    private function declaresAnotherContentType(HttpResponse $response): bool
    {
        $contentType = $response->getHeader('Content-Type');

        return $contentType instanceof HeaderInterface && stripos($contentType->getFieldValue(), 'html') === false;
    }

    /**
     * Render the head elements, or nothing when rendering fails
     *
     * @return string
     */
    private function renderHead(): string
    {
        try {
            return $this->headRenderer->render();
        } catch (Throwable $exception) {
            $this->logger->error(
                'Error while adding head elements to Result response: ' . $exception->getMessage(),
                ['exception' => $exception]
            );

            return '';
        }
    }
}
