<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Tests\Service;

use Codechap\Yii3Ai\Exception\AiException;
use Codechap\Yii3Ai\HttpTransportInterface;
use Codechap\Yii3Ai\Service\GoogleService;
use PHPUnit\Framework\TestCase;

final class GoogleServiceTest extends TestCase
{
    public function testQueryReturnsFirstCandidateText(): void
    {
        $mockResponse = [
            'candidates' => [
                ['content' => ['parts' => [['text' => 'Hello, world!']]]],
            ],
        ];

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturn($mockResponse);

        $service = new GoogleService('dummy-key', $httpTransport);

        $this->assertSame('Hello, world!', $service->query('Say hello'));
    }

    public function testQueryAllReturnsAllCandidateTexts(): void
    {
        $mockResponse = [
            'candidates' => [
                ['content' => ['parts' => [['text' => 'Candidate 1']]]],
                ['content' => ['parts' => [['text' => 'Candidate 2']]]],
            ],
        ];

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturn($mockResponse);

        $service = new GoogleService('dummy-key', $httpTransport);

        $this->assertSame(['Candidate 1', 'Candidate 2'], $service->queryAll('Say hello'));
    }

    public function testRequestUsesGenerateContentEndpointWithDefaultModel(): void
    {
        $url = null;
        $data = null;

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturnCallback(
            function (string $requestUrl, array $headers, array $requestData) use (&$url, &$data): array {
                $url = $requestUrl;
                $data = $requestData;

                return ['candidates' => [['content' => ['parts' => [['text' => 'ok']]]]]];
            },
        );

        (new GoogleService('dummy-key', $httpTransport))->query('Hi');

        $this->assertSame(
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.6-flash:generateContent?key=dummy-key',
            $url,
        );
        $this->assertNull($data['generationConfig']);
    }

    public function testSystemPromptIsMergedIntoFirstUserMessage(): void
    {
        $data = null;

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturnCallback(
            function (string $url, array $headers, array $requestData) use (&$data): array {
                $data = $requestData;

                return ['candidates' => [['content' => ['parts' => [['text' => 'ok']]]]]];
            },
        );

        (new GoogleService('dummy-key', $httpTransport))->query('Hi');

        $this->assertSame(
            [
                [
                    'role' => 'user',
                    'parts' => [['text' => "You are a helpful assistant.\n\nHi"]],
                ],
            ],
            $data['contents'],
        );
    }

    public function testGenerationConfigUsesMaxTokensAsFallback(): void
    {
        $data = null;

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturnCallback(
            function (string $url, array $headers, array $requestData) use (&$data): array {
                $data = $requestData;

                return ['candidates' => [['content' => ['parts' => [['text' => 'ok']]]]]];
            },
        );

        (new GoogleService('dummy-key', $httpTransport))
            ->withTemperature(0.5)
            ->withMaxTokens(512)
            ->query('Hi');

        $this->assertSame(['temperature' => 0.5, 'maxOutputTokens' => 512], $data['generationConfig']);
    }

    public function testQueryReturnsFormattedFunctionCall(): void
    {
        $mockResponse = [
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            [
                                'functionCall' => [
                                    'name' => 'get_weather',
                                    'args' => ['city' => 'Cape Town'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturn($mockResponse);

        $service = new GoogleService('dummy-key', $httpTransport);

        $this->assertSame(
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_weather',
                    'arguments' => ['city' => 'Cape Town'],
                ],
            ],
            $service->query('Weather in Cape Town?'),
        );
    }

    public function testQueryWithJsonModeExtractsJsonFromText(): void
    {
        $mockResponse = [
            'candidates' => [
                ['content' => ['parts' => [['text' => "Sure!\n```json\n{\"capital\":\"Pretoria\"}\n```"]]]],
            ],
        ];

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturn($mockResponse);

        $service = (new GoogleService('dummy-key', $httpTransport))->withJson();

        $this->assertSame('{"capital":"Pretoria"}', $service->query('What is the capital?'));
    }

    public function testQueryThrowsWhenPromptIsBlocked(): void
    {
        $mockResponse = [
            'promptFeedback' => ['blockReason' => 'SAFETY'],
        ];

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturn($mockResponse);

        $service = new GoogleService('dummy-key', $httpTransport);

        $this->expectException(AiException::class);
        $this->expectExceptionMessage('Prompt was blocked: SAFETY');

        $service->query('Hi');
    }

    public function testQueryThrowsOnApiError(): void
    {
        $mockResponse = [
            'error' => ['message' => 'Quota exceeded'],
        ];

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturn($mockResponse);

        $service = new GoogleService('dummy-key', $httpTransport);

        $this->expectException(AiException::class);
        $this->expectExceptionMessage('Google API Error: Quota exceeded');

        $service->query('Hi');
    }

    public function testQueryThrowsWhenNoCandidates(): void
    {
        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturn(['candidates' => []]);

        $service = new GoogleService('dummy-key', $httpTransport);

        $this->expectException(AiException::class);
        $this->expectExceptionMessage('No candidates found');

        $service->query('Hi');
    }

    public function testQueryReturnsEmptyStringForStopWithoutParts(): void
    {
        $mockResponse = [
            'candidates' => [
                ['finishReason' => 'STOP'],
            ],
        ];

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturn($mockResponse);

        $service = new GoogleService('dummy-key', $httpTransport);

        $this->assertSame('', $service->query('Hi'));
    }

    public function testQueryAllSkipsCandidatesWithoutParts(): void
    {
        $mockResponse = [
            'candidates' => [
                ['content' => ['parts' => [['text' => 'Kept']]]],
                ['finishReason' => 'MAX_TOKENS'],
            ],
        ];

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturn($mockResponse);

        $service = new GoogleService('dummy-key', $httpTransport);

        $this->assertSame(['Kept'], $service->queryAll('Hi'));
    }

    public function testModelsReturnsModelList(): void
    {
        $models = [
            ['name' => 'models/gemini-3.6-flash'],
            ['name' => 'models/gemini-3.6-pro'],
        ];

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->expects($this->once())
            ->method('getJson')
            ->with('https://generativelanguage.googleapis.com/v1beta/models?key=dummy-key')
            ->willReturn(['models' => $models]);

        $service = new GoogleService('dummy-key', $httpTransport);

        $this->assertSame($models, $service->models());
    }
}
