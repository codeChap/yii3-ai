<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Tests\Command;

use Codechap\Yii3Ai\AiFactoryInterface;
use Codechap\Yii3Ai\AiServiceInterface;
use Codechap\Yii3Ai\Command\QueryCommand;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class QueryCommandTest extends TestCase
{
    public function testSuccessfulQuery(): void
    {
        $service = $this->createMock(AiServiceInterface::class);
        $service->method('query')->willReturn('Paris is the capital of France.');
        $service->method('withModel')->willReturnSelf();
        $service->method('withJson')->willReturnSelf();

        $factory = $this->createMock(AiFactoryInterface::class);
        $factory->method('create')->willReturn($service);

        $command = new QueryCommand($factory);
        $tester = new CommandTester($command);

        $tester->execute(['prompt' => 'What is the capital of France?']);

        $this->assertSame(0, $tester->getStatusCode());
        $this->assertStringContainsString('Paris', $tester->getDisplay());
    }

    public function testMissingApiKeyShowsError(): void
    {
        $factory = $this->createMock(AiFactoryInterface::class);
        $factory->method('create')
            ->willThrowException(new InvalidArgumentException('API key for AI service "openai" is not configured.'));

        $command = new QueryCommand($factory);
        $tester = new CommandTester($command);

        $tester->execute(['prompt' => 'Hello']);

        $this->assertSame(1, $tester->getStatusCode());
        $this->assertStringContainsString('API key', $tester->getDisplay());
    }

    public function testQueryFailureShowsError(): void
    {
        $service = $this->createMock(AiServiceInterface::class);
        $service->method('query')->willThrowException(new \RuntimeException('Connection failed'));
        $service->method('withModel')->willReturnSelf();
        $service->method('withJson')->willReturnSelf();

        $factory = $this->createMock(AiFactoryInterface::class);
        $factory->method('create')->willReturn($service);

        $command = new QueryCommand($factory);
        $tester = new CommandTester($command);

        $tester->execute(['prompt' => 'Hello']);

        $this->assertSame(1, $tester->getStatusCode());
        $this->assertStringContainsString('Connection failed', $tester->getDisplay());
    }

    public function testArrayResultOutputsJson(): void
    {
        $result = ['content' => 'Hello', 'citations' => ['source1']];

        $service = $this->createMock(AiServiceInterface::class);
        $service->method('query')->willReturn($result);
        $service->method('withModel')->willReturnSelf();
        $service->method('withJson')->willReturnSelf();

        $factory = $this->createMock(AiFactoryInterface::class);
        $factory->method('create')->willReturn($service);

        $command = new QueryCommand($factory);
        $tester = new CommandTester($command);

        $tester->execute(['prompt' => 'Hello']);

        $this->assertSame(0, $tester->getStatusCode());
        $this->assertStringContainsString('"content": "Hello"', $tester->getDisplay());
    }
}
