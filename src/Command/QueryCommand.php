<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Command;

use Codechap\Yii3Ai\AiFactoryInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'ai:query',
    description: 'Send a query to an AI service and display the response',
)]
final class QueryCommand extends Command
{
    public function __construct(
        private readonly AiFactoryInterface $aiFactory,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('prompt', InputArgument::REQUIRED, 'The prompt to send to the AI service')
            ->addOption('service', 's', InputOption::VALUE_REQUIRED, 'AI service type (openai, anthropic, mistral, xai, google, openrouter)')
            ->addOption('model', 'm', InputOption::VALUE_REQUIRED, 'Model to use (overrides configured default)')
            ->addOption('json', 'j', InputOption::VALUE_NONE, 'Request JSON output from the AI');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var string $prompt */
        $prompt = $input->getArgument('prompt');

        /** @var string|null $serviceType */
        $serviceType = $input->getOption('service');

        try {
            $service = $this->aiFactory->create($serviceType);
        } catch (\InvalidArgumentException $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');

            return Command::FAILURE;
        }

        /** @var string|null $model */
        $model = $input->getOption('model');

        if ($model !== null) {
            $service = $service->withModel($model);
        }

        if ($input->getOption('json')) {
            $service = $service->withJson();
        }

        try {
            $result = $service->query($prompt);
        } catch (\Throwable $e) {
            $output->writeln('<error>AI query failed: ' . $e->getMessage() . '</error>');

            return Command::FAILURE;
        }

        if (is_array($result)) {
            $output->writeln(
                (string) json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            );
        } else {
            $output->writeln($result);
        }

        return Command::SUCCESS;
    }
}
