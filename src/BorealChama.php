<?php

declare(strict_types=1);

namespace Boreal;

use Boreal\Gerado\OperacoesChama;

/** Cliente da API Chama. Espelha sdks/node/src/chama.ts. */
final class BorealChama extends OperacoesChama
{
    public function __construct(
        #[\SensitiveParameter] string $token,
        string $ambiente = 'producao',
        #[\SensitiveParameter] ?string $urlBase = null,
        int $tempoLimiteMs = 30_000,
        ?Transporte $transporte = null,
    ) {
        parent::__construct(new Http('chama', $token, $ambiente, $urlBase, $tempoLimiteMs, $transporte));
    }
}
