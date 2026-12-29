<?php

declare(strict_types=1);

namespace Boreal;

use Boreal\Gerado\OperacoesDispara;

/**
 * Cliente da API Dispara. Espelha sdks/node/src/dispara.ts.
 *
 * @phpstan-import-type Contato from OperacoesDispara
 * @phpstan-import-type RespostaRecebida from OperacoesDispara
 */
final class BorealDispara extends OperacoesDispara
{
    public function __construct(
        #[\SensitiveParameter] string $token,
        string $ambiente = 'producao',
        #[\SensitiveParameter] ?string $urlBase = null,
        int $tempoLimiteMs = 30_000,
        ?Transporte $transporte = null,
    ) {
        parent::__construct(new Http('dispara', $token, $ambiente, $urlBase, $tempoLimiteMs, $transporte));
    }

    /**
     * Todos os contatos, página a página. O filtro vai em todas as páginas; `cursor` inicial vale na primeira.
     *
     * @param array{origem?: 'dispara'|'gostei', unidade?: string, limite?: int, cursor?: string} $consulta
     *
     * @return \Generator<int, Contato>
     *
     * @throws BorealErro
     */
    public function percorrerContatos(#[\SensitiveParameter] array $consulta = []): \Generator
    {
        return Paginas::percorrer(
            'exportarContatos',
            fn (?string $cursor) => $this->exportarContatos($cursor === null ? $consulta : [...$consulta, 'cursor' => $cursor]),
            'contatos',
            $this->http->esperar(...),
        );
    }

    /**
     * Todas as respostas recebidas, página a página. `apos` inicial vale na primeira página.
     *
     * @param array{apos?: int, limite?: int, setor?: string} $consulta
     *
     * @return \Generator<int, RespostaRecebida>
     *
     * @throws BorealErro
     */
    public function percorrerRespostas(#[\SensitiveParameter] array $consulta = []): \Generator
    {
        return Paginas::percorrer(
            'listarRespostas',
            fn (?int $apos) => $this->listarRespostas($apos === null ? $consulta : [...$consulta, 'apos' => $apos]),
            'respostas',
            $this->http->esperar(...),
        );
    }
}
