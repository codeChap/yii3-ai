<?php

declare(strict_types=1);

use Codechap\Yii3Ai\Command\QueryCommand;

return [
    'yiisoft/yii-console' => [
        'commands' => [
            'ai:query' => QueryCommand::class,
        ],
    ],
];
