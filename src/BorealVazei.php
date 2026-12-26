<?php

declare(strict_types=1);

namespace Boreal;

use Boreal\Gerado\OperacoesVazei;

/** Cliente da API Vazei. Espelha sdks/node/src/vazei.ts. */
final class BorealVazei extends OperacoesVazei
{
    public function __construct(
        #[\SensitiveParameter] string $token,
        string $ambiente = 'producao',
        #[\SensitiveParameter] ?string $urlBase = null,
        int $tempoLimiteMs = 30_000,
        ?Transporte $transporte = null,
    ) {
        parent::__construct(new Http('vazei', $token, $ambiente, $urlBase, $tempoLimiteMs, $transporte));
    }
}
