<?php

declare(strict_types=1);

return [
    'codechap/yii3-ai' => [
        'default' => 'openai',
        'services' => [
            // Configure only the services you need in your application's params.php.
            // The "model" key is optional — each service ships with a current default.
            //
            // 'openai' => [
            //     'apiKey' => '',
            //     'model' => 'gpt-5.5',
            //     'systemPrompt' => '',
            //     'temperature' => null,
            //     'maxTokens' => null,
            // ],
            // 'anthropic' => [
            //     'apiKey' => '',
            //     'model' => 'claude-opus-5',
            // ],
            // 'mistral' => [
            //     'apiKey' => '',
            //     'model' => 'mistral-large-latest',
            // ],
            // 'xai' => [
            //     'apiKey' => '',
            //     'model' => 'grok-4.5',
            // ],
            // 'google' => [
            //     'apiKey' => '',
            //     'model' => 'gemini-3.6-flash',
            // ],
            // 'openrouter' => [
            //     'apiKey' => '',
            //     // Any OpenRouter model id, or "openrouter/auto" to let it choose.
            //     'model' => 'anthropic/claude-opus-5',
            //     // Optional attribution shown on the openrouter.ai rankings.
            //     'referer' => 'https://example.com',
            //     'title' => 'My App',
            // ],
        ],
    ],
];
