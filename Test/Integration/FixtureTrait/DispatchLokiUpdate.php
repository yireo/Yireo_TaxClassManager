<?php

declare(strict_types=1);

namespace Yireo\TaxClassManager\Test\Integration\FixtureTrait;

use Laminas\Http\Header\GenericHeader;
use Laminas\Http\Headers;
use Loki\Components\Util\Security\AjaxSignature;
use Loki\Components\ViewModel\Messages;
use Magento\Framework\App\Request\Http as HttpRequest;

/**
 * Post a signed component update to the Loki Components endpoint, like the Alpine components in the browser do
 */
trait DispatchLokiUpdate
{
    private function dispatchLokiUpdate(
        string $blockName,
        array $handles,
        array $update,
        array $params = [],
        array $targets = []
    ): void {
        $payload = [
            'targets' => $targets,
            'handles' => $handles,
            'pageHandles' => [],
            'updates' => [['blockName' => $blockName, 'update' => $update]],
            'request' => ['params' => $params],
        ];

        $payload['signature'] = $this->_objectManager->get(AjaxSignature::class)->sign([
            'handles' => $payload['handles'],
            'pageHandles' => $payload['pageHandles'],
            'request' => $payload['request'],
        ]);

        $headers = new Headers();
        $headers->addHeader(GenericHeader::fromString('X-Alpine-Request: 1'));

        /** @var HttpRequest $request */
        $request = $this->getRequest();
        $request->setHeaders($headers);
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setContent((string)json_encode($payload));

        $this->dispatch('backend/loki_components/index/html');
    }

    /**
     * Return the texts of the messages that the Loki endpoint collected from the message manager
     *
     * @return string[]
     */
    private function getLokiMessages(string $type): array
    {
        $messages = json_decode($this->_objectManager->get(Messages::class)->getMessagesAsJson(), true);

        $texts = [];
        foreach ((array)$messages as $message) {
            if (($message['type'] ?? '') === $type) {
                $texts[] = html_entity_decode((string)$message['text'], ENT_QUOTES | ENT_HTML5);
            }
        }

        return $texts;
    }
}
