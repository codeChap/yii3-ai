<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Tests\Service;

use Codechap\Yii3Ai\Exception\AiException;
use Codechap\Yii3Ai\HttpTransportInterface;
use Codechap\Yii3Ai\Service\XaiService;
use PHPUnit\Framework\TestCase;

final class XaiServiceTest extends TestCase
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

        $service = new XaiService('dummy-key', $httpTransport);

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

        $service = new XaiService('dummy-key', $httpTransport);

        $this->assertSame(['Response 1', 'Response 2'], $service->queryAll('Say hello'));
    }

    public function testRequestUsesXaiEndpointAndDefaultModel(): void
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

        (new XaiService('dummy-key', $httpTransport))->query('Hi');

        $this->assertSame('https://api.x.ai/v1/chat/completions', $url);
        $this->assertSame('grok-4.5', $data['model']);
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

        $service = new XaiService('dummy-key', $httpTransport);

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

    public function testQueryReturnsCitationsWhenPresent(): void
    {
        $mockResponse = [
            'choices' => [
                ['message' => ['content' => 'Latest news summary.']],
            ],
            'citations' => ['https://example.com/article'],
            'usage' => ['num_sources_used' => 3],
        ];

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturn($mockResponse);

        $service = new XaiService('dummy-key', $httpTransport);

        $this->assertSame(
            [
                'content' => 'Latest news summary.',
                'citations' => ['https://example.com/article'],
                'num_sources_used' => 3,
            ],
            $service->query('What is the latest news?'),
        );
    }

    public function testQueryAllReturnsCitationsPerChoice(): void
    {
        $mockResponse = [
            'choices' => [
                ['message' => ['content' => 'Answer A']],
                ['message' => ['content' => 'Answer B']],
            ],
            'citations' => ['https://example.com/article'],
            'usage' => ['num_sources_used' => 2],
        ];

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturn($mockResponse);

        $service = new XaiService('dummy-key', $httpTransport);

        $this->assertSame(
            [
                [
                    'content' => 'Answer A',
                    'citations' => ['https://example.com/article'],
                    'num_sources_used' => 2,
                ],
                [
                    'content' => 'Answer B',
                    'citations' => ['https://example.com/article'],
                    'num_sources_used' => 2,
                ],
            ],
            $service->queryAll('What is the latest news?'),
        );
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

        $service = (new XaiService('dummy-key', $httpTransport))->withJson();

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

        $service = (new XaiService('dummy-key', $httpTransport))->withJson();

        $this->expectException(AiException::class);

        $service->query('What is the capital?');
    }

    public function testSearchParametersAreSent(): void
    {
        $data = null;

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturnCallback(
            function (string $url, array $headers, array $requestData) use (&$data): array {
                $data = $requestData;

                return ['choices' => [['message' => ['content' => 'ok']]]];
            },
        );

        (new XaiService('dummy-key', $httpTransport))
            ->withSearchParameters(['mode' => 'auto', 'return_citations' => true])
            ->query('Hi');

        $this->assertSame(['mode' => 'auto', 'return_citations' => true], $data['search_parameters']);
    }

    public function testWithMethodsAreImmutable(): void
    {
        $httpTransport = $this->createMock(HttpTransportInterface::class);

        $service1 = new XaiService('dummy-key', $httpTransport);
        $service2 = $service1->withModel('grok-4');
        $service3 = $service1->withSeed(42);

        $this->assertNotSame($service1, $service2);
        $this->assertNotSame($service1, $service3);
        $this->assertNotSame($service2, $service3);
    }
}
