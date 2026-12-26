<?php

declare(strict_types=1);

namespace Boreal\Tests;

use Boreal\BorealDispara;
use Boreal\BorealErro;
use Boreal\BorealGostei;
use Boreal\Paginas;
use Boreal\RespostaHttp;
use PHPUnit\Framework\TestCase;

final class PaginasTest extends TestCase
{
    private const TOKEN = 'boreal_0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';
    private const SEM_ESPERA = ['retry-after' => '0'];

    private static function json(int $status, mixed $corpo, array $cabecalhos = []): RespostaHttp
    {
        return new RespostaHttp($status, $cabecalhos, json_encode($corpo, JSON_THROW_ON_ERROR));
    }

    public function test_exportar_contatos_percorre_duas_paginas_e_repete_o_filtro(): void
    {
        $t = new TransporteFalso([
            self::json(200, ['contatos' => [['id' => 'a']], 'proximo_cursor' => 'c2']),
            self::json(200, ['contatos' => [['id' => 'b']], 'proximo_cursor' => null]),
        ]);
        $cliente = new BorealDispara(self::TOKEN, 'producao', null, 30_000, $t);
        $ids = [];
        foreach ($cliente->percorrerContatos(['origem' => 'dispara']) as $contato) {
            $ids[] = $contato['id'];
        }

        self::assertSame(['a', 'b'], $ids);
        self::assertSame('https://api.dispara.boreal-apps.com/v1/contatos?origem=dispara', $t->chamadas[0]['url']);
        self::assertSame('https://api.dispara.boreal-apps.com/v1/contatos?origem=dispara&cursor=c2', $t->chamadas[1]['url']);
    }

    public function test_listar_respostas_envia_o_cursor_em_apos_e_o_inicial_vale_na_primeira_pagina(): void
    {
        $t = new TransporteFalso([
            self::json(200, ['respostas' => [['seq' => 1]], 'proximo_cursor' => 42]),
            self::json(200, ['respostas' => [['seq' => 2]], 'proximo_cursor' => null]),
        ]);
        $cliente = new BorealDispara(self::TOKEN, 'producao', null, 30_000, $t);
        $seqs = [];
        foreach ($cliente->percorrerRespostas(['apos' => 10]) as $resposta) {
            $seqs[] = $resposta['seq'];
        }

        self::assertSame([1, 2], $seqs);
        self::assertSame('https://api.dispara.boreal-apps.com/v1/respostas?apos=10', $t->chamadas[0]['url']);
        self::assertSame('https://api.dispara.boreal-apps.com/v1/respostas?apos=42', $t->chamadas[1]['url']);
    }

    public function test_chaves_do_iterador_sao_sequenciais_e_iterator_to_array_nao_perde_itens(): void
    {
        $t = new TransporteFalso([
            self::json(200, ['respostas' => [['seq' => 1], ['seq' => 2]], 'proximo_cursor' => 2]),
            self::json(200, ['respostas' => [['seq' => 3]], 'proximo_cursor' => null]),
        ]);
        $itens = iterator_to_array((new BorealDispara(self::TOKEN, 'producao', null, 30_000, $t))->percorrerRespostas(), false);

        self::assertSame([1, 2, 3], array_column($itens, 'seq'));
        self::assertSame([0, 1, 2], array_keys($itens));
    }

    public function test_exportar_clientes_percorre_duas_paginas_com_filtro_de_unidade(): void
    {
        $t = new TransporteFalso([
            self::json(200, ['clientes' => [['id' => 'a']], 'proximo_cursor' => 'c2']),
            self::json(200, ['clientes' => [['id' => 'b']], 'proximo_cursor' => null]),
        ]);
        $cliente = new BorealGostei(self::TOKEN, 'producao', null, 30_000, $t);
        $ids = [];
        foreach ($cliente->percorrerClientes(['unidade_id' => 'u-1']) as $item) {
            $ids[] = $item['id'];
        }

        self::assertSame(['a', 'b'], $ids);
        self::assertSame('https://api.gostei.boreal-apps.com/v1/clientes?unidade_id=u-1&cursor=c2', $t->chamadas[1]['url']);
    }

    public function test_429_repete_a_mesma_pagina_sem_perder_nem_duplicar_item(): void
    {
        $t = new TransporteFalso([
            self::json(200, ['clientes' => [['id' => 'a']], 'proximo_cursor' => 'c2']),
            self::json(429, ['erro' => 'limite'], self::SEM_ESPERA),
            self::json(200, ['clientes' => [['id' => 'b']], 'proximo_cursor' => null]),
        ]);
        $ids = [];
        foreach ((new BorealGostei(self::TOKEN, 'producao', null, 30_000, $t))->percorrerClientes() as $item) {
            $ids[] = $item['id'];
        }

        self::assertSame(['a', 'b'], $ids);
        self::assertCount(3, $t->chamadas);
        self::assertSame($t->chamadas[1]['url'], $t->chamadas[2]['url']);
    }

    public function test_tres_429_seguidos_lancam_erro_depois_da_pagina_entregue(): void
    {
        $t = new TransporteFalso([
            self::json(200, ['clientes' => [['id' => 'a']], 'proximo_cursor' => 'c2']),
            self::json(429, [], self::SEM_ESPERA),
            self::json(429, [], self::SEM_ESPERA),
            self::json(429, [], self::SEM_ESPERA),
        ]);
        $ids = [];
        try {
            foreach ((new BorealGostei(self::TOKEN, 'producao', null, 30_000, $t))->percorrerClientes() as $item) {
                $ids[] = $item['id'];
            }
            self::fail('esperava BorealErro');
        } catch (BorealErro $erro) {
            self::assertSame(429, $erro->status);
        }
        self::assertSame(['a'], $ids);
        self::assertCount(4, $t->chamadas);
    }

    public function test_429_sem_retry_after_espera_60_000_ms_sem_esperar_de_verdade(): void
    {
        $esperas = [];
        $chamadas = 0;
        $buscar = static function (?string $cursor) use (&$chamadas): array {
            $chamadas++;
            if ($chamadas === 1) {
                throw new BorealErro('limite', 429, 'limite', 'exportarClientes');
            }

            return ['clientes' => [['id' => 'a']], 'proximo_cursor' => null];
        };
        $itens = iterator_to_array(Paginas::percorrer('exportarClientes', $buscar, 'clientes', static function (int $ms) use (&$esperas): void {
            $esperas[] = $ms;
        }), false);

        self::assertSame([60_000], $esperas);
        self::assertSame([['id' => 'a']], $itens);
    }

    public function test_break_na_primeira_pagina_nao_pede_a_segunda(): void
    {
        $t = new TransporteFalso([
            self::json(200, ['clientes' => [['id' => 'a'], ['id' => 'b']], 'proximo_cursor' => 'c2']),
        ]);
        foreach ((new BorealGostei(self::TOKEN, 'producao', null, 30_000, $t))->percorrerClientes() as $item) {
            self::assertSame('a', $item['id']);
            break;
        }
        self::assertCount(1, $t->chamadas);
    }

    public function test_ultima_pagina_sem_cursor_encerra_sem_pedir_de_novo(): void
    {
        $t = new TransporteFalso([self::json(200, ['contatos' => [['id' => 'a']]])]);
        $ids = [];
        foreach ((new BorealDispara(self::TOKEN, 'producao', null, 30_000, $t))->percorrerContatos() as $contato) {
            $ids[] = $contato['id'];
        }
        self::assertSame(['a'], $ids);
        self::assertCount(1, $t->chamadas);
    }

    public function test_cursor_repetido_lanca_resposta_invalida_depois_de_entregar_a_pagina(): void
    {
        $t = new TransporteFalso([
            self::json(200, ['clientes' => [['id' => 'a']], 'proximo_cursor' => 'c2']),
            self::json(200, ['clientes' => [['id' => 'b']], 'proximo_cursor' => 'c2']),
        ]);
        $ids = [];
        try {
            foreach ((new BorealGostei(self::TOKEN, 'producao', null, 30_000, $t))->percorrerClientes() as $item) {
                $ids[] = $item['id'];
            }
            self::fail('esperava BorealErro');
        } catch (BorealErro $erro) {
            self::assertSame('resposta_invalida', $erro->codigo);
            self::assertSame('exportarClientes', $erro->operacao);
        }
        self::assertSame(['a', 'b'], $ids);
        self::assertCount(2, $t->chamadas);
    }

    public function test_cursor_numerico_repetido_em_listar_respostas_tambem_para(): void
    {
        $t = new TransporteFalso([
            self::json(200, ['respostas' => [['seq' => 1]], 'proximo_cursor' => 42]),
            self::json(200, ['respostas' => [['seq' => 2]], 'proximo_cursor' => 42]),
        ]);
        $seqs = [];
        try {
            foreach ((new BorealDispara(self::TOKEN, 'producao', null, 30_000, $t))->percorrerRespostas() as $resposta) {
                $seqs[] = $resposta['seq'];
            }
            self::fail('esperava BorealErro');
        } catch (BorealErro $erro) {
            self::assertSame('resposta_invalida', $erro->codigo);
            self::assertSame('listarRespostas', $erro->operacao);
        }
        self::assertSame([1, 2], $seqs);
        self::assertCount(2, $t->chamadas);
    }

    public function test_pagina_sem_a_lista_ou_com_lista_que_nao_e_lista_lanca_resposta_invalida(): void
    {
        $paginas = [
            ['proximo_cursor' => null],
            ['clientes' => ['x' => ['id' => 'a']], 'proximo_cursor' => null],
            ['clientes' => 'a', 'proximo_cursor' => null],
        ];
        foreach ($paginas as $pagina) {
            $t = new TransporteFalso([self::json(200, $pagina)]);
            $ids = [];
            try {
                foreach ((new BorealGostei(self::TOKEN, 'producao', null, 30_000, $t))->percorrerClientes() as $item) {
                    $ids[] = $item['id'];
                }
                self::fail('esperava BorealErro para ' . json_encode($pagina));
            } catch (BorealErro $erro) {
                self::assertSame('resposta_invalida', $erro->codigo);
                self::assertSame('exportarClientes', $erro->operacao);
            }
            self::assertSame([], $ids);
        }
    }


    public function test_429_com_espera_acima_de_600_s_lanca_sem_esperar(): void
    {
        $esperas = [];
        $chamadas = 0;
        $buscar = static function (?string $cursor) use (&$chamadas): array {
            $chamadas++;
            if ($chamadas === 1) {
                return ['clientes' => [['id' => 'a']], 'proximo_cursor' => 'c2'];
            }

            throw new BorealErro('limite', 429, 'limite', 'exportarClientes', null, 700);
        };
        $ids = [];
        try {
            foreach (Paginas::percorrer('exportarClientes', $buscar, 'clientes', static function (int $ms) use (&$esperas): void {
                $esperas[] = $ms;
            }) as $item) {
                $ids[] = $item['id'];
            }
            self::fail('esperava BorealErro');
        } catch (BorealErro $erro) {
            self::assertSame(429, $erro->status);
            self::assertSame(700, $erro->tentarDeNovoEm);
        }
        self::assertSame([], $esperas);
        self::assertSame(['a'], $ids);
        self::assertSame(2, $chamadas);
    }

    public function test_429_de_600_s_espera_exatamente_600_000_ms(): void
    {
        $esperas = [];
        $chamadas = 0;
        $buscar = static function (?string $cursor) use (&$chamadas): array {
            $chamadas++;
            if ($chamadas === 1) {
                throw new BorealErro('limite', 429, 'limite', 'exportarClientes', null, 600);
            }

            return ['clientes' => [['id' => 'a']], 'proximo_cursor' => null];
        };
        iterator_to_array(Paginas::percorrer('exportarClientes', $buscar, 'clientes', static function (int $ms) use (&$esperas): void {
            $esperas[] = $ms;
        }), false);

        self::assertSame([600_000], $esperas);
    }

    public function test_cursor_que_volta_a_um_ja_visto_lanca_depois_da_pagina(): void
    {
        $t = new TransporteFalso([
            self::json(200, ['clientes' => [['id' => 'a']], 'proximo_cursor' => 'c2']),
            self::json(200, ['clientes' => [['id' => 'b']], 'proximo_cursor' => 'c3']),
            self::json(200, ['clientes' => [['id' => 'c']], 'proximo_cursor' => 'c2']),
        ]);
        $ids = [];
        try {
            foreach ((new BorealGostei(self::TOKEN, 'producao', null, 30_000, $t))->percorrerClientes() as $item) {
                $ids[] = $item['id'];
            }
            self::fail('esperava BorealErro');
        } catch (BorealErro $erro) {
            self::assertSame('resposta_invalida', $erro->codigo);
        }
        self::assertSame(['a', 'b', 'c'], $ids);
        self::assertCount(3, $t->chamadas);
    }

    public function test_retry_after_absurdo_nao_vira_tipo_errado_no_iterador(): void
    {
        $esperas = [];
        $buscar = static function (?string $cursor): array {
            throw new BorealErro('limite', 429, 'limite', 'exportarClientes', null, PHP_INT_MAX);
        };
        try {
            iterator_to_array(Paginas::percorrer('exportarClientes', $buscar, 'clientes', static function (int $ms) use (&$esperas): void {
                $esperas[] = $ms;
            }), false);
            self::fail('esperava BorealErro');
        } catch (BorealErro $erro) {
            self::assertSame(429, $erro->status);
        }
        self::assertSame([], $esperas);
    }
}
