<?php

declare(strict_types=1);

use Codechap\Yii3Ai\AiFactory;
use Codechap\Yii3Ai\AiFactoryInterface;
use Codechap\Yii3Ai\HttpTransport;
use Codechap\Yii3Ai\HttpTransportInterface;

/** @var array $params */

return [
    HttpTransportInterface::class => HttpTransport::class,
    AiFactoryInterface::class => [
        'class' => AiFactory::class,
        '__construct()' => [
            'config' => $params['codechap/yii3-ai'],
        ],
    ],
];
