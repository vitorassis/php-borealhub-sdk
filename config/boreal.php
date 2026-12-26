<?php

declare(strict_types=1);

// Única leitura do .env do pacote: o resto recebe estes valores pelo config, o que deixa o config:cache funcionar.
return [
    'ambiente' => env('BOREAL_AMBIENTE', 'producao'),
    'token_conta' => env('BOREAL_TOKEN_CONTA'),
    'webhook_segredo' => env('BOREAL_WEBHOOK_SEGREDO'),
];
