<?php

declare(strict_types=1);

namespace Boreal;

use Boreal\Gerado\OperacoesGostei;

/**
 * Cliente da API Gostei. Espelha sdks/node/src/gostei.ts.
 *
 * @phpstan-import-type Cliente from OperacoesGostei
 */
final class BorealGostei extends OperacoesGostei
{
    public function __construct(
        #[\SensitiveParameter] string $token,
        string $ambiente = 'producao',
        #[\SensitiveParameter] ?string $urlBase = null,
        int $tempoLimiteMs = 30_000,
        ?Transporte $transporte = null,
    ) {
        parent::__construct(new Http('gostei', $token, $ambiente, $urlBase, $tempoLimiteMs, $transporte));
    }

    /**
     * Todos os clientes, página a página. O filtro vai em todas as páginas; `cursor` inicial vale na primeira.
     *
     * @param array{unidade_id?: string, limite?: int, cursor?: string} $consulta
     *
     * @return \Generator<int, Cliente>
     *
     * @throws BorealErro
     */
    public function percorrerClientes(#[\SensitiveParameter] array $consulta = []): \Generator
    {
        return Paginas::percorrer(
            'exportarClientes',
            fn (?string $cursor) => $this->exportarClientes($cursor === null ? $consulta : [...$consulta, 'cursor' => $cursor]),
            'clientes',
            $this->http->esperar(...),
        );
    }
}
