<?php

declare(strict_types=1);

namespace Boreal;

/**
 * Iterador das listas com cursor. Espelha sdks/node/src/paginas.ts.
 *
 * @internal Use os métodos percorrer* de BorealDispara e BorealGostei.
 */
final class Paginas
{
    private const ESPERA_PADRAO_S = 60;
    // Espera acima disso não é feita: o erro 429 vai ao chamador com tentarDeNovoEm.
    private const ESPERA_MAXIMA_S = 600;
    private const ESPERAS_429_SEGUIDAS = 2;

    /**
     * Espera o Retry-After em 429 (até 600 s) e pede a mesma página de novo, até duas vezes seguidas.
     * Cursor já visto nesta listagem encerra com resposta_invalida: a API não avançou.
     *
     * @template C of int|string
     *
     * @param \Closure(C|null): array{proximo_cursor: C|null, ...<mixed>} $buscar recebe o cursor (null na primeira página)
     * @param \Closure(int): void $esperar milissegundos
     *
     * @return \Generator<int, mixed>
     *
     * @throws BorealErro
     */
    public static function percorrer(string $operacao, \Closure $buscar, string $itens, \Closure $esperar): \Generator
    {
        $cursor = null;
        $seguidas = 0;
        $posicao = 0;
        $vistos = [];
        for (;;) {
            try {
                $pagina = $buscar($cursor);
            } catch (BorealErro $erro) {
                $espera = $erro->tentarDeNovoEm ?? self::ESPERA_PADRAO_S;
                if ($erro->status !== 429 || $seguidas === self::ESPERAS_429_SEGUIDAS || $espera > self::ESPERA_MAXIMA_S) {
                    throw $erro;
                }
                $seguidas++;
                $esperar($espera * 1000);
                continue;
            }
            $seguidas = 0;
            // Página sem a lista, ou com um objeto no lugar dela, não é vazia: a API quebrou o contrato.
            $lista = $pagina[$itens] ?? null;
            if (!is_array($lista) || !array_is_list($lista)) {
                throw new BorealErro("Resposta inválida em {$operacao}", 0, 'resposta_invalida', $operacao);
            }
            foreach ($lista as $item) {
                yield $posicao++ => $item;
            }

            // Na última página a API manda null; ausente também encerra.
            $seguinte = $pagina['proximo_cursor'] ?? null;
            if ($seguinte === null) {
                return;
            }
            if (isset($vistos[$seguinte])) {
                throw new BorealErro("Cursor repetido em {$operacao}", 0, 'resposta_invalida', $operacao);
            }
            $vistos[$seguinte] = true;
            $cursor = $seguinte;
        }
    }
}
