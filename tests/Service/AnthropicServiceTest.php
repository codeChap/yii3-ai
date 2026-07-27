<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Tests\Service;

use Codechap\Yii3Ai\Exception\AiException;
use Codechap\Yii3Ai\HttpTransportInterface;
use Codechap\Yii3Ai\Service\AnthropicService;
use PHPUnit\Framework\TestCase;

final class AnthropicServiceTest extends TestCase
{
    public function testQueryReturnsFirstContentText(): void
    {
        $mockResponse = [
            'content' => [
                ['type' => 'text', 'text' => 'Hello, world!'],
            ],
        ];

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturn($mockResponse);

        $service = new AnthropicService('dummy-key', $httpTransport);

        $this->assertSame('Hello, world!', $service->query('Say hello'));
    }

    public function testQueryAllReturnsAllContentBlocks(): void
    {
        $blocks = [
            ['type' => 'text', 'text' => 'Block 1'],
            ['type' => 'text', 'text' => 'Block 2'],
        ];

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturn(['content' => $blocks]);

        $service = new AnthropicService('dummy-key', $httpTransport);

        $this->assertSame($blocks, $service->queryAll('Say hello'));
    }

    public function testQueryWithJsonModeExtractsJsonFromText(): void
    {
        $mockResponse = [
            'content' => [
                ['type' => 'text', 'text' => "Sure!\n```json\n{\"capital\":\"Pretoria\"}\n```"],
            ],
        ];

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturn($mockResponse);

        $service = (new AnthropicService('dummy-key', $httpTransport))->withJson();

        $this->assertSame('{"capital":"Pretoria"}', $service->query('What is the capital?'));
    }

    public function testQueryWithJsonModeThrowsOnNonJsonResponse(): void
    {
        $mockResponse = [
            'content' => [
                ['type' => 'text', 'text' => 'No JSON here.'],
            ],
        ];

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturn($mockResponse);

        $service = (new AnthropicService('dummy-key', $httpTransport))->withJson();

        $this->expectException(AiException::class);

        $service->query('What is the capital?');
    }

    public function testRequestUsesMessagesEndpointAndDefaults(): void
    {
        $url = null;
        $headers = null;
        $data = null;

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturnCallback(
            function (string $requestUrl, array $requestHeaders, array $requestData) use (&$url, &$headers, &$data): array {
                $url = $requestUrl;
                $headers = $requestHeaders;
                $data = $requestData;

                return ['content' => [['type' => 'text', 'text' => 'ok']]];
            },
        );

        (new AnthropicService('dummy-key', $httpTransport))->query('Hi');

        $this->assertSame('https://api.anthropic.com/v1/messages', $url);
        $this->assertSame('dummy-key', $headers['x-api-key']);
        $this->assertSame('2023-06-01', $headers['anthropic-version']);

        $this->assertSame([['role' => 'user', 'content' => 'Hi']], $data['messages']);
        $this->assertSame('You are Claude, a helpful AI assistant.', $data['system']);
        $this->assertSame('claude-opus-5', $data['model']);
        $this->assertSame(16000, $data['max_tokens']);
    }

    public function testSamplingOptionsAreSent(): void
    {
        $data = null;

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturnCallback(
            function (string $url, array $headers, array $requestData) use (&$data): array {
                $data = $requestData;

                return ['content' => [['type' => 'text', 'text' => 'ok']]];
            },
        );

        (new AnthropicService('dummy-key', $httpTransport))
            ->withTemperature(0.3)
            ->withTopP(0.9)
            ->withTopK(40.0)
            ->withStop(['END'])
            ->query('Hi');

        $this->assertSame(0.3, $data['temperature']);
        $this->assertSame(0.9, $data['top_p']);
        $this->assertSame(40.0, $data['top_k']);
        $this->assertSame(['END'], $data['stop']);
    }

    public function testWithMethodsAreImmutable(): void
    {
        $httpTransport = $this->createMock(HttpTransportInterface::class);

        $service1 = new AnthropicService('dummy-key', $httpTransport);
        $service2 = $service1->withModel('claude-sonnet-5');
        $service3 = $service1->withTopP(0.5);

        $this->assertNotSame($service1, $service2);
        $this->assertNotSame($service1, $service3);
        $this->assertNotSame($service2, $service3);
    }
}
