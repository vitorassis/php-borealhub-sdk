<?php

declare(strict_types=1);

namespace Boreal\Tests;

use Boreal\BorealDispara;
use Boreal\BorealErro;
use Boreal\RespostaHttp;
use Boreal\Webhook;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Casos de setor de sdks/casos.json: a chamada sai do jeito do contrato, e o erro do caso vira BorealErro com o status e o código. */
final class SetoresTest extends TestCase
{
    private const TOKEN = 'boreal_0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    /** @return array<string, mixed> */
    private static function casos(): array
    {
        return json_decode((string) file_get_contents(__DIR__ . '/../../casos.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function casosDeSetor(): iterable
    {
        foreach (self::casos()['casosDeSetor'] as $caso) {
            yield $caso['caso'] => [$caso];
        }
    }

    /** @param array<string, mixed> $caso */
    #[DataProvider('casosDeSetor')]
    public function test_caso_de_setor_faz_a_chamada_do_contrato(array $caso): void
    {
        $status = $caso['status'];
        $corpo = $status === 204 ? '' : json_encode($caso['resposta'], JSON_THROW_ON_ERROR);
        $transporte = new TransporteFalso([new RespostaHttp($status, [], $corpo)]);
        $cliente = new BorealDispara(self::TOKEN, 'producao', null, 30_000, $transporte);

        try {
            $retorno = $this->chamar($cliente, $caso);
            self::assertNull($caso['erro'], 'o caso é de erro e a chamada não lançou');
            self::assertSame($caso['resposta'], $retorno);
        } catch (BorealErro $erro) {
            self::assertNotNull($caso['erro'], 'a chamada lançou e o caso é de sucesso: ' . $erro->getMessage());
            self::assertSame($caso['erro']['status'], $erro->status);
            self::assertSame($caso['erro']['codigo'], $erro->codigo);
        }

        self::assertCount(1, $transporte->chamadas, 'a chamada não saiu');
        $chamada = $transporte->chamadas[0];
        self::assertSame(self::METODOS[$caso['nome']], $chamada['metodo']);

        $caminho = $caso['caminho'];
        foreach ($caso['ids'] as $nome => $valor) {
            $caminho = str_replace('{' . $nome . '}', (string) $valor, $caminho);
        }
        self::assertSame('https://api.dispara.boreal-apps.com' . $caminho, strtok($chamada['url'], '?'));
        $busca = [];
        parse_str((string) parse_url($chamada['url'], PHP_URL_QUERY), $busca);
        self::assertEquals(array_map(static fn (mixed $v): string => (string) $v, $caso['consulta']), $busca);

        if ($caso['corpo'] === null) {
            self::assertNull($chamada['corpo']);
        } else {
            // O corpo enviado é o do caso: sem setor no caso, nenhum setor sai.
            self::assertEquals($caso['corpo'], json_decode((string) $chamada['corpo'], true, 512, JSON_THROW_ON_ERROR));
        }
        self::assertSame($caso['chave'] ? 'chave-1' : null, $chamada['cabecalhos']['idempotency-key'] ?? null);
    }

    /** @var array<string, string> */
    private const METODOS = [
        'solicitarEnvio' => 'POST',
        'definirSetoresConexao' => 'PUT',
        'definirWebhook' => 'PUT',
        'consultarCotaDiaria' => 'GET',
        'listarRespostas' => 'GET',
    ];

    /**
     * @param array<string, mixed> $caso
     * @return mixed
     */
    private function chamar(BorealDispara $cliente, array $caso): mixed
    {
        $ids = array_values($caso['ids']);
        return match ($caso['nome']) {
            'solicitarEnvio' => $cliente->solicitarEnvio($caso['corpo'], 'chave-1'),
            'definirSetoresConexao' => $cliente->definirSetoresConexao($ids[0], $caso['corpo']),
            'definirWebhook' => $cliente->definirWebhook($caso['corpo']),
            'consultarCotaDiaria' => $cliente->consultarCotaDiaria($caso['consulta']),
            'listarRespostas' => $cliente->listarRespostas($caso['consulta']),
            default => throw new \LogicException('caso de setor sem chamada no teste PHP: ' . $caso['nome']),
        };
    }

    /** Código da 0.3.0 chama a cota sem argumento: a chamada continua igual, sem consulta. */
    public function test_cota_sem_argumento_sai_sem_consulta(): void
    {
        $transporte = new TransporteFalso([new RespostaHttp(200, [], '{"hoje":"2026-12-29","conexoes":[]}')]);
        $cliente = new BorealDispara(self::TOKEN, 'producao', null, 30_000, $transporte);

        $cliente->consultarCotaDiaria();

        self::assertSame('https://api.dispara.boreal-apps.com/v1/cota/diaria', $transporte->chamadas[0]['url']);
    }

    /** Respostas com setor: o setor sai nas duas páginas, e o cursor vai junto na segunda. */
    public function test_respostas_com_setor_mantem_o_setor_nas_duas_paginas(): void
    {
        $transporte = new TransporteFalso([
            new RespostaHttp(200, [], '{"respostas":[],"proximo_cursor":7}'),
            new RespostaHttp(200, [], '{"respostas":[],"proximo_cursor":null}'),
        ]);
        $cliente = new BorealDispara(self::TOKEN, 'producao', null, 30_000, $transporte);

        foreach ($cliente->percorrerRespostas(['setor' => 'suporte']) as $resposta) {
            self::fail('a página não tem respostas: ' . json_encode($resposta));
        }

        self::assertCount(2, $transporte->chamadas);
        parse_str((string) parse_url($transporte->chamadas[0]['url'], PHP_URL_QUERY), $primeira);
        parse_str((string) parse_url($transporte->chamadas[1]['url'], PHP_URL_QUERY), $segunda);
        self::assertEqualsCanonicalizing(['setor' => 'suporte'], $primeira);
        self::assertEqualsCanonicalizing(['setor' => 'suporte', 'apos' => '7'], $segunda);
    }

    public function test_evento_com_setores_e_evento_de_antes_sao_lidos(): void
    {
        $dados = json_decode((string) file_get_contents(__DIR__ . '/../../casos.json'), true, 512, JSON_THROW_ON_ERROR)['webhook'];
        $agora = (int) $dados['agora'];
        $porNome = array_column($dados['casos'], null, 'nome');

        $comSetores = Webhook::verificarEm($agora, $porNome['mensagem com setores']['corpo'], $porNome['mensagem com setores']['assinatura'], $dados['segredo']);
        self::assertSame(['suporte'], $comSetores['mensagem']['setores']);

        // Evento de antes da 0.4.0 não traz a chave: o SDK devolve o evento como veio, sem erro.
        $antigo = Webhook::verificarEm($agora, $porNome['texto com acento']['corpo'], $porNome['texto com acento']['assinatura'], $dados['segredo']);
        self::assertArrayNotHasKey('setores', $antigo['mensagem']);
    }
}
