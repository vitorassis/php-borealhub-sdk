<?php

declare(strict_types=1);

namespace Boreal\Tests;

use Boreal\BorealArmazem;
use Boreal\BorealChama;
use Boreal\BorealErro;
use Boreal\RespostaHttp;
use PHPUnit\Framework\TestCase;

/** Casos que o contrato não cobre sozinho: DELETE com chave, caminho codificado e lista na raiz. */
final class ArmazemChamaTest extends TestCase
{
    private const TOKEN = 'boreal_0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    public function test_delete_com_chave_manda_a_chave_e_nenhum_corpo(): void
    {
        $transporte = new TransporteFalso([new RespostaHttp(200, ['content-type' => 'application/json'], '{"ok":true}')]);
        $cliente = new BorealArmazem(self::TOKEN, 'producao', null, 30_000, $transporte);

        self::assertSame(['ok' => true], $cliente->entradaExcluir('entrada-1', 'chave-1'));

        $chamada = $transporte->chamadas[0];
        self::assertSame('DELETE', $chamada['metodo']);
        self::assertSame('https://api.armazem.boreal-apps.com/v1/entradas/entrada-1', $chamada['url']);
        self::assertNull($chamada['corpo']);
        self::assertSame('chave-1', $chamada['cabecalhos']['idempotency-key'] ?? null);
        self::assertArrayNotHasKey('content-type', $chamada['cabecalhos']);
    }

    public function test_identificador_com_barra_espaco_e_acento_vai_codificado(): void
    {
        $transporte = new TransporteFalso([new RespostaHttp(200, ['content-type' => 'application/json'], '{}')]);
        $cliente = new BorealArmazem(self::TOKEN, 'producao', null, 30_000, $transporte);

        $cliente->etiquetaCancelar('A/1 é', 'chave-1');

        self::assertSame('https://api.armazem.boreal-apps.com/v1/etiquetas/A%2F1%20%C3%A9', $transporte->chamadas[0]['url']);
    }

    public function test_cadastro_excluir_codifica_entidade_e_id(): void
    {
        $transporte = new TransporteFalso([new RespostaHttp(200, ['content-type' => 'application/json'], '{"ok":true}')]);
        $cliente = new BorealArmazem(self::TOKEN, 'producao', null, 30_000, $transporte);

        $cliente->cadastroExcluir('fornecedor', 'x/y', 'chave-1');

        self::assertSame('https://api.armazem.boreal-apps.com/v1/cadastros/fornecedor/x%2Fy', $transporte->chamadas[0]['url']);
    }

    public function test_lote_busca_devolve_lista_na_raiz_com_item(): void
    {
        $item = ['id' => 'lote-1', 'lote' => 'L1', 'validade' => null, 'quantidade' => 2.5];
        $transporte = new TransporteFalso([new RespostaHttp(200, ['content-type' => 'application/json'], json_encode([$item], JSON_THROW_ON_ERROR))]);
        $cliente = new BorealArmazem(self::TOKEN, 'producao', null, 30_000, $transporte);

        $lotes = $cliente->loteBuscar(['lote' => 'L1']);

        self::assertSame([$item], $lotes);
        self::assertSame('https://api.armazem.boreal-apps.com/v1/lotes/busca?lote=L1', $transporte->chamadas[0]['url']);
    }

    public function test_chama_usa_o_host_do_chama(): void
    {
        $transporte = new TransporteFalso([new RespostaHttp(200, ['content-type' => 'application/json'], '{"id":"c-1"}')]);
        $cliente = new BorealChama(self::TOKEN, 'homologacao', null, 30_000, $transporte);

        $cliente->contato('c-1');

        self::assertSame('https://api.chama.hom.boreal-apps.com/v1/contatos/c-1', $transporte->chamadas[0]['url']);
    }

    public function test_erro_do_armazem_vira_boreal_erro(): void
    {
        $transporte = new TransporteFalso([new RespostaHttp(404, ['content-type' => 'application/json'], '{"erro":"nao_encontrado"}')]);
        $cliente = new BorealArmazem(self::TOKEN, 'producao', null, 30_000, $transporte);

        $this->expectException(BorealErro::class);
        $cliente->produto('p-1');
    }
}
