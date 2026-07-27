<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Tests\Service;

use Codechap\Yii3Ai\HttpTransportInterface;
use Codechap\Yii3Ai\Service\OpenAiService;
use PHPUnit\Framework\TestCase;

final class OpenAiServiceTest extends TestCase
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

        $service = (new OpenAiService('dummy-key', $httpTransport))
            ->withModel('gpt-4o')
            ->withTemperature(0.0);

        $result = $service->query('Say hello');

        $this->assertSame('Hello, world!', $result);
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

        $service = new OpenAiService('dummy-key', $httpTransport);

        $result = $service->queryAll('Say hello');

        $this->assertSame(['Response 1', 'Response 2'], $result);
    }

    public function testQueryWithJsonMode(): void
    {
        $jsonContent = json_encode(['capital' => 'Pretoria']);

        $mockResponse = [
            'choices' => [
                ['message' => ['content' => $jsonContent]],
            ],
        ];

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturn($mockResponse);

        $service = (new OpenAiService('dummy-key', $httpTransport))
            ->withJson();

        $result = $service->query('What is the capital?');

        $this->assertSame($jsonContent, $result);
    }

    public function testWithMethodsAreImmutable(): void
    {
        $httpTransport = $this->createMock(HttpTransportInterface::class);

        $service1 = new OpenAiService('dummy-key', $httpTransport);
        $service2 = $service1->withModel('gpt-4o');
        $service3 = $service1->withTemperature(0.5);

        $this->assertNotSame($service1, $service2);
        $this->assertNotSame($service1, $service3);
        $this->assertNotSame($service2, $service3);
    }

    public function testDefaultModelIsCurrent(): void
    {
        $data = null;

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturnCallback(
            function (string $url, array $headers, array $requestData) use (&$data): array {
                $data = $requestData;

                return ['choices' => [['message' => ['content' => 'ok']]]];
            },
        );

        (new OpenAiService('dummy-key', $httpTransport))->query('Hi');

        $this->assertSame('gpt-5.5', $data['model']);
    }

    public function testMaxTokensIsSentAsMaxCompletionTokensForReasoningModels(): void
    {
        $data = null;

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturnCallback(
            function (string $url, array $headers, array $requestData) use (&$data): array {
                $data = $requestData;

                return ['choices' => [['message' => ['content' => 'ok']]]];
            },
        );

        (new OpenAiService('dummy-key', $httpTransport))
            ->withModel('gpt-5.5')
            ->withMaxTokens(256)
            ->query('Hi');

        $this->assertSame(256, $data['max_completion_tokens']);
        $this->assertNull($data['max_tokens']);
    }

    public function testMaxTokensIsSentAsMaxTokensForLegacyModels(): void
    {
        $data = null;

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturnCallback(
            function (string $url, array $headers, array $requestData) use (&$data): array {
                $data = $requestData;

                return ['choices' => [['message' => ['content' => 'ok']]]];
            },
        );

        (new OpenAiService('dummy-key', $httpTransport))
            ->withModel('gpt-4o')
            ->withMaxTokens(256)
            ->query('Hi');

        $this->assertSame(256, $data['max_tokens']);
        $this->assertNull($data['max_completion_tokens']);
    }

    public function testWithReasoningEffort(): void
    {
        $mockResponse = [
            'choices' => [
                ['message' => ['content' => 'Result']],
            ],
        ];

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturn($mockResponse);

        $service = (new OpenAiService('dummy-key', $httpTransport))
            ->withReasoningEffort('low');

        $result = $service->query('Quick question');

        $this->assertSame('Result', $result);
    }
}
