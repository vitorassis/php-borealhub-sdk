<?php

declare(strict_types=1);

namespace Boreal;

use Boreal\Gerado\OperacoesArmazem;

/** Cliente da API Armazém. Espelha sdks/node/src/armazem.ts. */
final class BorealArmazem extends OperacoesArmazem
{
    public function __construct(
        #[\SensitiveParameter] string $token,
        string $ambiente = 'producao',
        #[\SensitiveParameter] ?string $urlBase = null,
        int $tempoLimiteMs = 30_000,
        ?Transporte $transporte = null,
    ) {
        parent::__construct(new Http('armazem', $token, $ambiente, $urlBase, $tempoLimiteMs, $transporte));
    }
}
