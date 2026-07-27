<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Tests\Service;

use Codechap\Yii3Ai\Exception\AiException;
use Codechap\Yii3Ai\HttpTransportInterface;
use Codechap\Yii3Ai\Service\MistralService;
use PHPUnit\Framework\TestCase;

final class MistralServiceTest extends TestCase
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

        $service = new MistralService('dummy-key', $httpTransport);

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

        $service = new MistralService('dummy-key', $httpTransport);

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

        $service = (new MistralService('dummy-key', $httpTransport))->withJson();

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

        $service = (new MistralService('dummy-key', $httpTransport))->withJson();

        $this->expectException(AiException::class);

        $service->query('What is the capital?');
    }

    public function testRequestUsesChatCompletionsEndpointAndDefaults(): void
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

                return ['choices' => [['message' => ['content' => 'ok']]]];
            },
        );

        (new MistralService('dummy-key', $httpTransport))
            ->withSafeMode(true)
            ->withTopP(0.9)
            ->withStop(['END'])
            ->query('Hi');

        $this->assertSame('https://api.mistral.ai/v1/chat/completions', $url);
        $this->assertSame('Bearer dummy-key', $headers['Authorization']);

        $this->assertSame('mistral-large-latest', $data['model']);
        $this->assertTrue($data['safe_mode']);
        $this->assertSame(0.9, $data['top_p']);
        $this->assertSame(['END'], $data['stop']);
        $this->assertSame(
            [
                ['role' => 'system', 'content' => 'You are a helpful assistant.'],
                ['role' => 'user', 'content' => 'Hi'],
            ],
            $data['messages'],
        );
    }

    public function testModelsReturnsCatalogueColumn(): void
    {
        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->expects($this->once())
            ->method('getJson')
            ->with('https://api.mistral.ai/v1/models')
            ->willReturn([
                'data' => [
                    ['id' => 'mistral-large-latest'],
                    ['id' => 'mistral-small-latest'],
                ],
            ]);

        $service = new MistralService('dummy-key', $httpTransport);

        $this->assertSame(
            ['mistral-large-latest', 'mistral-small-latest'],
            $service->models('id'),
        );
    }

    public function testWithMethodsAreImmutable(): void
    {
        $httpTransport = $this->createMock(HttpTransportInterface::class);

        $service1 = new MistralService('dummy-key', $httpTransport);
        $service2 = $service1->withModel('mistral-small-latest');
        $service3 = $service1->withSafeMode(true);

        $this->assertNotSame($service1, $service2);
        $this->assertNotSame($service1, $service3);
        $this->assertNotSame($service2, $service3);
    }
}
