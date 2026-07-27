<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Tests\Service;

use Codechap\Yii3Ai\Exception\AiException;
use Codechap\Yii3Ai\HttpTransportInterface;
use Codechap\Yii3Ai\Service\OpenRouterService;
use PHPUnit\Framework\TestCase;

final class OpenRouterServiceTest extends TestCase
{
    public function testQueryReturnsFirstResponse(): void
    {
        $mockResponse = [
            'choices' => [
                ['message' => ['content' => 'Hello, world!']],
            ],
        ];

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturn($mockResponse);

        $service = new OpenRouterService('dummy-key', $httpTransport);

        $this->assertSame('Hello, world!', $service->query('Say hello'));
    }

    public function testQueryAllReturnsAllResponses(): void
    {
        $mockResponse = [
            'choices' => [
                ['message' => ['content' => 'Response 1']],
                ['message' => ['content' => 'Response 2']],
            ],
        ];

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturn($mockResponse);

        $service = new OpenRouterService('dummy-key', $httpTransport);

        $this->assertSame(['Response 1', 'Response 2'], $service->queryAll('Say hello'));
    }

    public function testQueryWithJsonModeExtractsJsonFromText(): void
    {
        $mockResponse = [
            'choices' => [
                ['message' => ['content' => "Sure!\n```json\n{\"capital\":\"Pretoria\"}\n```"]],
            ],
        ];

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturn($mockResponse);

        $service = (new OpenRouterService('dummy-key', $httpTransport))->withJson();

        $this->assertSame('{"capital":"Pretoria"}', $service->query('What is the capital?'));
    }

    public function testQueryWithJsonModeThrowsOnNonJsonResponse(): void
    {
        $mockResponse = [
            'choices' => [
                ['message' => ['content' => 'No JSON here.']],
            ],
        ];

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturn($mockResponse);

        $service = (new OpenRouterService('dummy-key', $httpTransport))->withJson();

        $this->expectException(AiException::class);

        $service->query('What is the capital?');
    }

    public function testQueryReturnsFormattedToolCall(): void
    {
        $mockResponse = [
            'choices' => [
                [
                    'message' => [
                        'tool_calls' => [
                            [
                                'id' => 'call_1',
                                'type' => 'function',
                                'function' => [
                                    'name' => 'get_weather',
                                    'arguments' => '{"city":"Cape Town"}',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturn($mockResponse);

        $service = new OpenRouterService('dummy-key', $httpTransport);

        $this->assertSame(
            [
                'id' => 'call_1',
                'type' => 'function',
                'function' => [
                    'name' => 'get_weather',
                    'arguments' => ['city' => 'Cape Town'],
                ],
            ],
            $service->query('Weather in Cape Town?'),
        );
    }

    public function testRequestUsesOpenRouterEndpointAndDefaultModel(): void
    {
        $url = null;
        $data = null;

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturnCallback(
            function (string $requestUrl, array $headers, array $requestData) use (&$url, &$data): array {
                $url = $requestUrl;
                $data = $requestData;

                return ['choices' => [['message' => ['content' => 'ok']]]];
            },
        );

        (new OpenRouterService('dummy-key', $httpTransport))->query('Hi');

        $this->assertSame('https://openrouter.ai/api/v1/chat/completions', $url);
        $this->assertSame('anthropic/claude-opus-5', $data['model']);
    }

    public function testRoutingOptionsAndAttributionHeadersAreSent(): void
    {
        $headers = null;
        $data = null;

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturnCallback(
            function (string $url, array $requestHeaders, array $requestData) use (&$headers, &$data): array {
                $headers = $requestHeaders;
                $data = $requestData;

                return ['choices' => [['message' => ['content' => 'ok']]]];
            },
        );

        (new OpenRouterService('dummy-key', $httpTransport))
            ->withModel('openai/gpt-5.5')
            ->withModels(['anthropic/claude-opus-5'])
            ->withProvider(['order' => ['openai'], 'allow_fallbacks' => false])
            ->withTransforms(['middle-out'])
            ->withReasoningEffort('high')
            ->withReferer('https://example.com')
            ->withTitle('My App')
            ->query('Hi');

        $this->assertSame('Bearer dummy-key', $headers['Authorization']);
        $this->assertSame('https://example.com', $headers['HTTP-Referer']);
        $this->assertSame('My App', $headers['X-Title']);

        $this->assertSame('openai/gpt-5.5', $data['model']);
        $this->assertSame(['anthropic/claude-opus-5'], $data['models']);
        $this->assertSame(['order' => ['openai'], 'allow_fallbacks' => false], $data['provider']);
        $this->assertSame(['middle-out'], $data['transforms']);
        $this->assertSame(['effort' => 'high'], $data['reasoning']);
    }

    public function testAttributionHeadersAreOmittedWhenUnset(): void
    {
        $headers = null;

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturnCallback(
            function (string $url, array $requestHeaders, array $data) use (&$headers): array {
                $headers = $requestHeaders;

                return ['choices' => [['message' => ['content' => 'ok']]]];
            },
        );

        (new OpenRouterService('dummy-key', $httpTransport))->query('Hi');

        $this->assertArrayNotHasKey('HTTP-Referer', $headers);
        $this->assertArrayNotHasKey('X-Title', $headers);
    }

    public function testModelsReturnsCatalogueColumn(): void
    {
        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->expects($this->once())
            ->method('getJson')
            ->with('https://openrouter.ai/api/v1/models')
            ->willReturn([
                'data' => [
                    ['id' => 'anthropic/claude-opus-5'],
                    ['id' => 'openai/gpt-5.5'],
                ],
            ]);

        $service = new OpenRouterService('dummy-key', $httpTransport);

        $this->assertSame(
            ['anthropic/claude-opus-5', 'openai/gpt-5.5'],
            $service->models('id'),
        );
    }

    public function testWithMethodsAreImmutable(): void
    {
        $httpTransport = $this->createMock(HttpTransportInterface::class);

        $service1 = new OpenRouterService('dummy-key', $httpTransport);
        $service2 = $service1->withModel('openai/gpt-5.5');
        $service3 = $service1->withTitle('My App');

        $this->assertNotSame($service1, $service2);
        $this->assertNotSame($service1, $service3);
        $this->assertNotSame($service2, $service3);
    }

    public function testEmptyApiKeyThrows(): void
    {
        $httpTransport = $this->createMock(HttpTransportInterface::class);

        $this->expectException(\InvalidArgumentException::class);

        new OpenRouterService('  ', $httpTransport);
    }
}
