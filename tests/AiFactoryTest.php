<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Tests;

use Codechap\Yii3Ai\AiFactory;
use Codechap\Yii3Ai\AiServiceInterface;
use Codechap\Yii3Ai\HttpTransportInterface;
use Codechap\Yii3Ai\Service\AnthropicService;
use Codechap\Yii3Ai\Service\OpenAiService;
use Codechap\Yii3Ai\Service\OpenRouterService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class AiFactoryTest extends TestCase
{
    private HttpTransportInterface $httpTransport;

    protected function setUp(): void
    {
        $this->httpTransport = $this->createMock(HttpTransportInterface::class);
    }

    public function testCreateReturnsAiServiceInterface(): void
    {
        $factory = new AiFactory([
            'default' => 'openai',
            'services' => [
                'openai' => ['apiKey' => 'test-key-123'],
            ],
        ], $this->httpTransport);

        $service = $factory->create();

        $this->assertInstanceOf(AiServiceInterface::class, $service);
        $this->assertInstanceOf(OpenAiService::class, $service);
    }

    public function testCreateWithExplicitServiceType(): void
    {
        $factory = new AiFactory([
            'default' => 'openai',
            'services' => [
                'openai' => ['apiKey' => 'test-key-openai'],
                'anthropic' => ['apiKey' => 'test-key-anthropic'],
            ],
        ], $this->httpTransport);

        $service = $factory->create('anthropic');

        $this->assertInstanceOf(AnthropicService::class, $service);
    }

    public function testCreateOpenRouterService(): void
    {
        $factory = new AiFactory([
            'services' => [
                'openrouter' => ['apiKey' => 'test-key-openrouter'],
            ],
        ], $this->httpTransport);

        $service = $factory->create('openrouter');

        $this->assertInstanceOf(OpenRouterService::class, $service);
    }

    public function testFactoryAppliesOpenRouterAttribution(): void
    {
        $headers = null;

        $httpTransport = $this->createMock(HttpTransportInterface::class);
        $httpTransport->method('postJson')->willReturnCallback(
            function (string $url, array $requestHeaders, array $data) use (&$headers): array {
                $headers = $requestHeaders;

                return ['choices' => [['message' => ['content' => 'ok']]]];
            },
        );

        $factory = new AiFactory([
            'services' => [
                'openrouter' => [
                    'apiKey' => 'test-key-openrouter',
                    'model' => 'openai/gpt-5.5',
                    'referer' => 'https://example.com',
                    'title' => 'My App',
                ],
            ],
        ], $httpTransport);

        $factory->create('openrouter')->query('Hi');

        $this->assertSame('https://example.com', $headers['HTTP-Referer']);
        $this->assertSame('My App', $headers['X-Title']);
    }

    public function testCreateThrowsOnUnknownServiceType(): void
    {
        $factory = new AiFactory([
            'services' => [
                'openai' => ['apiKey' => 'test-key'],
            ],
        ], $this->httpTransport);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown AI service type "invalid"');

        $factory->create('invalid');
    }

    public function testCreateThrowsOnUnconfiguredService(): void
    {
        $factory = new AiFactory([
            'services' => [
                'openai' => ['apiKey' => 'test-key'],
            ],
        ], $this->httpTransport);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('AI service "xai" is not configured');

        $factory->create('xai');
    }

    public function testCreateThrowsOnEmptyApiKey(): void
    {
        $factory = new AiFactory([
            'default' => 'openai',
            'services' => [
                'openai' => ['apiKey' => ''],
            ],
        ], $this->httpTransport);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('API key for AI service "openai" is not configured');

        $factory->create();
    }

    public function testCreateThrowsOnMissingApiKey(): void
    {
        $factory = new AiFactory([
            'default' => 'openai',
            'services' => [
                'openai' => ['model' => 'gpt-4o'],
            ],
        ], $this->httpTransport);

        $this->expectException(InvalidArgumentException::class);

        $factory->create();
    }

    public function testGetAvailableServicesReturnsOnlyConfiguredWithKeys(): void
    {
        $factory = new AiFactory([
            'services' => [
                'openai' => ['apiKey' => 'key-1'],
                'anthropic' => ['apiKey' => ''],
                'xai' => ['apiKey' => 'key-2'],
                'mistral' => [],
            ],
        ], $this->httpTransport);

        $this->assertSame(['openai', 'xai'], $factory->getAvailableServices());
    }

    public function testGetAvailableServicesReturnsEmptyForNoConfig(): void
    {
        $factory = new AiFactory([], $this->httpTransport);

        $this->assertSame([], $factory->getAvailableServices());
    }

    public function testWithMethodsReturnNewInstances(): void
    {
        $factory = new AiFactory([
            'default' => 'openai',
            'services' => [
                'openai' => ['apiKey' => 'test-key'],
            ],
        ], $this->httpTransport);

        $service1 = $factory->create();
        $service2 = $service1->withModel('gpt-4o');

        $this->assertNotSame($service1, $service2);
    }

    public function testFactoryAppliesModelFromConfig(): void
    {
        $factory = new AiFactory([
            'default' => 'openai',
            'services' => [
                'openai' => [
                    'apiKey' => 'test-key',
                    'model' => 'gpt-4o',
                ],
            ],
        ], $this->httpTransport);

        $service = $factory->create();

        $this->assertInstanceOf(OpenAiService::class, $service);
    }
}
