<?php

declare(strict_types=1);

namespace Boreal;

use Boreal\Gerado\OperacoesHub;

/** Cliente da API Hub. Espelha sdks/node/src/hub.ts. */
final class BorealHub extends OperacoesHub
{
    public function __construct(
        #[\SensitiveParameter] string $token,
        string $ambiente = 'producao',
        #[\SensitiveParameter] ?string $urlBase = null,
        int $tempoLimiteMs = 30_000,
        ?Transporte $transporte = null,
    ) {
        parent::__construct(new Http('hub', $token, $ambiente, $urlBase, $tempoLimiteMs, $transporte));
    }
}
