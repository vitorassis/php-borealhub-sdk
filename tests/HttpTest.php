<?php

declare(strict_types=1);

namespace Boreal\Tests;

use Boreal\BorealErro;
use Boreal\FalhaDeRede;
use Boreal\Http;
use Boreal\RespostaHttp;
use Boreal\Transporte;
use Boreal\Gerado\OperacoesHub;
use PHPUnit\Framework\TestCase;
use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Dumper\CliDumper;

final class HttpTest extends TestCase
{
    private const TOKEN = 'boreal_0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    /** @var list<int> */
    private array $esperas = [];

    /**
     * @param list<RespostaHttp|FalhaDeRede> $fila
     */
    private function http(string $api, array $fila, ?string $urlBase = null, ?TransporteFalso &$transporte = null, string $ambiente = 'producao'): Http
    {
        $transporte = new TransporteFalso($fila);

        return new Http(
            $api,
            self::TOKEN,
            $ambiente,
            $urlBase,
            30_000,
            $transporte,
            function (int $ms): void {
                $this->esperas[] = $ms;
            },
        );
    }

    private static function json(int $status, string $corpo, array $cabecalhos = ['content-type' => 'application/json']): RespostaHttp
    {
        return new RespostaHttp($status, $cabecalhos, $corpo);
    }

    private static function erro(callable $chamada): BorealErro
    {
        try {
            $chamada();
        } catch (BorealErro $erro) {
            return $erro;
        }
        self::fail('esperava BorealErro');
    }

    private function chamarPing(Http $http): mixed
    {
        return $http->json('teste', 'GET', '/v1/ping');
    }

    public function test_endereco_por_ambiente_e_url_base(): void
    {
        $http = $this->http('vazei', [self::json(200, '{}')], null, $t);
        $this->chamarPing($http);
        self::assertSame('https://api.vazei.boreal-apps.com/v1/ping', $t->chamadas[0]['url']);

        $http = $this->http('vazei', [self::json(200, '{}')], null, $t, 'homologacao');
        $this->chamarPing($http);
        self::assertSame('https://api.vazei.hom.boreal-apps.com/v1/ping', $t->chamadas[0]['url']);

        $http = $this->http('vazei', [self::json(200, '{}')], 'http://localhost:3005', $t, 'homologacao');
        $this->chamarPing($http);
        self::assertSame('http://localhost:3005/v1/ping', $t->chamadas[0]['url']);
    }

    public function test_url_base_com_prefixo_continua_valida(): void
    {
        $http = $this->http('vazei', [self::json(200, '{}')], 'https://exemplo.com/prefixo/', $t);
        $this->chamarPing($http);
        self::assertSame('https://exemplo.com/prefixo/v1/ping', $t->chamadas[0]['url']);
    }

    public function test_url_base_com_consulta_fragmento_ou_credencial_e_recusada_sem_ecoar(): void
    {
        $urls = [
            'https://exemplo.com/?chave=segredo-xyz',
            'https://exemplo.com/#segredo-xyz',
            'https://usuario:segredo-xyz@exemplo.com',
            'https://usuario@exemplo.com',
            'http://exemplo.com',
        ];
        foreach ($urls as $url) {
            try {
                new Http('hub', self::TOKEN, 'producao', $url);
                self::fail("aceitou {$url}");
            } catch (\InvalidArgumentException $erro) {
                self::assertStringNotContainsString('segredo-xyz', $erro->getMessage());
                self::assertStringNotContainsString('usuario', $erro->getMessage());
                self::assertStringNotContainsString('exemplo.com', $erro->getMessage());
            }
        }
    }

    public function test_token_fora_do_formato_e_recusado_sem_mostrar_o_token(): void
    {
        try {
            new Http('hub', 'boreal_curto');
            self::fail('aceitou token curto');
        } catch (\InvalidArgumentException $erro) {
            self::assertStringNotContainsString('boreal_curto', $erro->getMessage());
        }
    }

    public function test_cabecalhos_e_consulta_sem_nulos(): void
    {
        $http = $this->http('dispara', [self::json(200, '{}'), self::json(200, '{}')], null, $t);
        $http->json('teste', 'GET', '/v1/ping', consulta: ['origem' => 'dispara', 'cursor' => null, 'limite' => 10, 'ativo' => false]);
        $http->json('enviar', 'POST', '/v1/solicitacoes', corpo: ['a' => 1], chaveIdempotencia: 'pedido-1');

        self::assertSame('https://api.dispara.boreal-apps.com/v1/ping?origem=dispara&limite=10&ativo=false', $t->chamadas[0]['url']);
        self::assertSame('Bearer ' . self::TOKEN, $t->chamadas[0]['cabecalhos']['authorization']);
        self::assertSame('application/json', $t->chamadas[0]['cabecalhos']['accept']);
        self::assertArrayNotHasKey('content-type', $t->chamadas[0]['cabecalhos']);
        self::assertArrayNotHasKey('idempotency-key', $t->chamadas[0]['cabecalhos']);
        self::assertNull($t->chamadas[0]['corpo']);

        self::assertSame('pedido-1', $t->chamadas[1]['cabecalhos']['idempotency-key']);
        self::assertSame('application/json', $t->chamadas[1]['cabecalhos']['content-type']);
        self::assertSame('{"a":1}', $t->chamadas[1]['corpo']);
    }

    public function test_identificador_vazio_ponto_ou_ponto_ponto_e_recusado_sem_chamada(): void
    {
        foreach (['', '.', '..'] as $id) {
            $http = $this->http('hub', [], null, $t);
            try {
                $http->json('teste', 'GET', '/v1/licencas/{id}', ids: ['id' => $id]);
                self::fail("aceitou id {$id}");
            } catch (\InvalidArgumentException) {
                self::assertCount(0, $t->chamadas);
            }
        }
    }

    public function test_identificador_com_barra_e_codificado(): void
    {
        $http = $this->http('hub', [self::json(200, '{}')], null, $t);
        $http->json('teste', 'GET', '/v1/licencas/{id}', ids: ['id' => 'a/b']);
        self::assertSame('https://api.hub.boreal-apps.com/v1/licencas/a%2Fb', $t->chamadas[0]['url']);
    }

    public function test_erro_do_hub_usa_o_campo_erro(): void
    {
        $http = $this->http('hub', [self::json(409, '{"erro":"cartao_necessario"}')]);
        $erro = self::erro(fn () => $this->chamarPing($http));
        self::assertSame(409, $erro->status);
        self::assertSame('cartao_necessario', $erro->codigo);
        self::assertSame('cartao_necessario', $erro->getMessage());
        self::assertSame('teste', $erro->operacao);
        self::assertNull($erro->detalhe);
    }

    public function test_erro_problem_json_do_dispara_e_do_vazei(): void
    {
        $dispara = $this->http('dispara', [self::json(409, '{"type":"about:blank","title":"Conflito","status":409,"codigo":"DS001"}', ['content-type' => 'application/problem+json'])]);
        $d = self::erro(fn () => $this->chamarPing($dispara));
        self::assertSame('DS001', $d->codigo);
        self::assertSame('Conflito', $d->getMessage());
        self::assertNull($d->detalhe);

        $texto = $this->http('vazei', [self::json(409, '{"title":"Conflito","status":409,"detail":"sem caixa aberto"}')]);
        self::assertSame('sem caixa aberto', self::erro(fn () => $this->chamarPing($texto))->detalhe);

        $lista = $this->http('vazei', [self::json(422, '{"title":"Inválido","status":422,"detail":["a","b"]}')]);
        self::assertSame(['a', 'b'], self::erro(fn () => $this->chamarPing($lista))->detalhe);
    }

    public function test_erro_que_nao_e_json_vale_so_pelo_status(): void
    {
        $http = $this->http('hub', [self::json(502, '<html>Bad gateway</html>', ['content-type' => 'text/html'])]);
        $erro = self::erro(fn () => $this->chamarPing($http));
        self::assertSame(502, $erro->status);
        self::assertNull($erro->codigo);
    }

    public function test_200_com_corpo_que_nao_e_json_vira_resposta_invalida(): void
    {
        $http = $this->http('hub', [self::json(200, '<html>login</html>')]);
        self::assertSame('resposta_invalida', self::erro(fn () => $this->chamarPing($http))->codigo);
    }

    public function test_json_aceita_objeto_e_lista_como_array(): void
    {
        $http = $this->http('hub', [self::json(200, '{"a":1}'), self::json(200, '[1,2]')]);
        self::assertSame(['a' => 1], $this->chamarPing($http));
        self::assertSame([1, 2], $this->chamarPing($http));
    }

    public function test_json_nulo_so_devolve_null_quando_permitido(): void
    {
        $permitido = $this->http('vazei', [self::json(200, 'null')]);
        self::assertNull($permitido->json('loja', 'GET', '/v1/loja', nulo: true));

        $recusado = $this->http('vazei', [self::json(200, 'null')]);
        self::assertSame('resposta_invalida', self::erro(fn () => $this->chamarPing($recusado))->codigo);
    }

    public function test_json_escalar_vira_resposta_invalida_mesmo_com_nulo(): void
    {
        foreach (['"texto"', '5', 'true'] as $corpo) {
            $http = $this->http('vazei', [self::json(200, $corpo)]);
            $erro = self::erro(fn () => $http->json('loja', 'GET', '/v1/loja', nulo: true));
            self::assertSame('resposta_invalida', $erro->codigo, $corpo);
        }
    }

    public function test_302_em_json_nao_e_seguido(): void
    {
        $http = $this->http('gostei', [new RespostaHttp(302, ['location' => 'https://outro.exemplo/x'], '')]);
        $erro = self::erro(fn () => $this->chamarPing($http));
        self::assertSame(302, $erro->status);
        self::assertNull($erro->codigo);
    }

    public function test_302_em_redirecionamento_devolve_location(): void
    {
        $http = $this->http('dispara', [new RespostaHttp(302, ['location' => 'https://arquivo.exemplo/x'], '')], null, $t);
        self::assertSame('https://arquivo.exemplo/x', $http->redirecionamento('teste', 'GET', '/v1/ping'));
        self::assertCount(1, $t->chamadas);
    }

    public function test_redirecionamento_sem_location_e_resposta_invalida(): void
    {
        $http = $this->http('dispara', [self::json(200, '{}')]);
        self::assertSame('resposta_invalida', self::erro(fn () => $http->redirecionamento('teste', 'GET', '/v1/ping'))->codigo);
    }

    public function test_get_repete_em_503_e_depois_funciona(): void
    {
        $http = $this->http('hub', [self::json(503, '{}'), self::json(503, '{}'), self::json(200, '{"ok":true}')], null, $t);
        self::assertSame(['ok' => true], $this->chamarPing($http));
        self::assertCount(3, $t->chamadas);
        self::assertSame([500, 1000], $this->esperas);
    }

    public function test_escrita_sem_chave_nao_repete(): void
    {
        $http = $this->http('dispara', [self::json(503, '{}')], null, $t);
        $erro = self::erro(fn () => $http->json('salvar', 'POST', '/v1/mensagens', corpo: []));
        self::assertSame(503, $erro->status);
        self::assertCount(1, $t->chamadas);
    }

    public function test_escrita_com_chave_repete_com_a_mesma_chave(): void
    {
        $http = $this->http('dispara', [self::json(503, '{}'), self::json(503, '{}'), self::json(503, '{}')], null, $t);
        self::erro(fn () => $http->json('salvar', 'POST', '/v1/mensagens', corpo: [], chaveIdempotencia: 'pedido-9'));
        self::assertCount(3, $t->chamadas);
        foreach ($t->chamadas as $chamada) {
            self::assertSame('pedido-9', $chamada['cabecalhos']['idempotency-key']);
            self::assertSame('{}', $chamada['corpo']);
        }
    }

    public function test_falha_de_rede_em_get_repete_tres_vezes_e_vira_status_zero(): void
    {
        $http = $this->http('hub', [new FalhaDeRede(), new FalhaDeRede(), new FalhaDeRede()], null, $t);
        $erro = self::erro(fn () => $this->chamarPing($http));
        self::assertCount(3, $t->chamadas);
        self::assertSame([500, 1000], $this->esperas);
        self::assertSame(0, $erro->status);
        self::assertSame('falha_de_rede', $erro->codigo);
    }

    public function test_429_sai_na_hora_com_tentar_de_novo_em(): void
    {
        $http = $this->http('hub', [self::json(429, '{"erro":"limite"}', ['content-type' => 'application/json', 'retry-after' => '60'])], null, $t);
        $erro = self::erro(fn () => $this->chamarPing($http));
        self::assertCount(1, $t->chamadas);
        self::assertSame(429, $erro->status);
        self::assertSame(60, $erro->tentarDeNovoEm);
    }

    public function test_tempo_esgotado_nao_repete(): void
    {
        $http = $this->http('hub', [new FalhaDeRede(true)], null, $t);
        $erro = self::erro(fn () => $this->chamarPing($http));
        self::assertCount(1, $t->chamadas);
        self::assertSame(0, $erro->status);
        self::assertSame('tempo_esgotado', $erro->codigo);
    }

    public function test_mapa_vazio_vai_como_objeto_e_lista_vazia_do_corpo_vai_como_objeto(): void
    {
        $http = $this->http('dispara', [self::json(200, '{}'), self::json(200, '{}')], null, $t);
        $http->json('teste', 'POST', '/v1/x', corpo: ['dados' => []], mapas: ['dados']);
        $http->json('teste', 'POST', '/v1/x', corpo: []);
        self::assertSame('{"dados":{}}', $t->chamadas[0]['corpo']);
        self::assertSame('{}', $t->chamadas[1]['corpo']);
    }

    public function test_campo_de_mapa_ausente_continua_ausente(): void
    {
        $http = $this->http('dispara', [self::json(200, '{}')], null, $t);
        $http->json('teste', 'POST', '/v1/x', corpo: ['outro' => []], mapas: ['dados']);
        self::assertSame('{"outro":[]}', $t->chamadas[0]['corpo']);
    }

    public function test_corpo_com_recurso_ou_utf8_invalido_lanca_antes_de_enviar(): void
    {
        $http = $this->http('dispara', [], null, $t);
        $recurso = fopen('php://memory', 'r');
        self::assertIsResource($recurso);
        try {
            $http->json('teste', 'POST', '/v1/x', corpo: ['arquivo' => $recurso]);
            self::fail('aceitou recurso');
        } catch (\JsonException) {
        }
        try {
            $http->json('teste', 'POST', '/v1/x', corpo: ['nome' => "\xB1"]);
            self::fail('aceitou UTF-8 inválido');
        } catch (\JsonException) {
        }
        self::assertCount(0, $t->chamadas);
    }

    public function test_corpo_mantem_acentos_barras_e_decimal_zero(): void
    {
        $http = $this->http('dispara', [self::json(200, '{}')], null, $t);
        $http->json('teste', 'POST', '/v1/x', corpo: ['nome' => 'ação/x', 'valor' => 1.0]);
        self::assertSame('{"nome":"ação/x","valor":1.0}', $t->chamadas[0]['corpo']);
    }

    public function test_token_nao_aparece_em_depuracao_nem_em_erro(): void
    {
        // Transporte sem estado, como o real: o falso guarda cabeçalhos e não serve para este teste.
        $sem_estado = new class () implements \Boreal\Transporte {
            public function enviar(string $metodo, string $url, array $cabecalhos, ?string $corpo, int $tempoLimiteMs): RespostaHttp
            {
                return new RespostaHttp(401, [], '{"erro":"token_invalido"}');
            }
        };
        $http = new Http('hub', self::TOKEN, 'producao', null, 30_000, $sem_estado);
        $erro = self::erro(fn () => $this->chamarPing($http));

        self::assertStringNotContainsString(self::TOKEN, var_export($http, true));
        self::assertStringNotContainsString(self::TOKEN, print_r($http, true));
        ob_start();
        var_dump($http);
        self::assertStringNotContainsString(self::TOKEN, (string) ob_get_clean());
        self::assertStringNotContainsString(self::TOKEN, json_encode($http) ?: '');
        self::assertStringNotContainsString(self::TOKEN, (string) $erro);
        self::assertStringNotContainsString(self::TOKEN, print_r($erro->getTrace(), true));
        self::assertNull($erro->getPrevious());
    }

    public function test_http_nao_serializa(): void
    {
        $http = $this->http('hub', []);
        $this->expectException(\LogicException::class);
        serialize($http);
    }

    public function test_esperar_usa_o_callback(): void
    {
        $http = $this->http('hub', []);
        $http->esperar(250);
        self::assertSame([250], $this->esperas);
    }

    private static function transporteSemEstado(int $status, string $corpo): Transporte
    {
        return new class ($status, $corpo) implements Transporte {
            public function __construct(private readonly int $status, private readonly string $corpo)
            {
            }

            public function enviar(string $metodo, string $url, array $cabecalhos, ?string $corpo, int $tempoLimiteMs): RespostaHttp
            {
                return new RespostaHttp($this->status, [], $this->corpo);
            }
        };
    }

    public function test_token_com_quebra_de_linha_no_fim_e_recusado(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Http('hub', self::TOKEN . "\n");
    }

    public function test_token_nao_aparece_no_var_dumper(): void
    {
        $http = new Http('hub', self::TOKEN, 'producao', null, 30_000, self::transporteSemEstado(401, '{"erro":"x"}'));
        $erro = self::erro(fn () => $this->chamarPing($http));

        foreach ([$http, $erro] as $objeto) {
            $fluxo = fopen('php://memory', 'w+');
            self::assertIsResource($fluxo);
            (new CliDumper($fluxo))->dump((new VarCloner())->cloneVar($objeto));
            rewind($fluxo);
            self::assertStringNotContainsString(self::TOKEN, (string) stream_get_contents($fluxo));
        }
    }

    public function test_chave_de_idempotencia_vazia_ou_com_controle_e_recusada_antes_do_envio(): void
    {
        foreach (["", "a\r\nx-injetado: 1", "a\x00b", "a\x7Fb", "a\tb"] as $chave) {
            $http = $this->http('dispara', [], null, $t);
            try {
                $http->json('salvar', 'POST', '/v1/x', chaveIdempotencia: $chave);
                self::fail('aceitou chave');
            } catch (\InvalidArgumentException $erro) {
                self::assertStringContainsString('salvar', $erro->getMessage());
                self::assertStringNotContainsString('injetado', $erro->getMessage());
                self::assertCount(0, $t->chamadas);
            }
        }
    }

    public function test_consulta_usa_e_comercial_mesmo_com_arg_separator_diferente(): void
    {
        $anterior = (string) ini_get('arg_separator.output');
        ini_set('arg_separator.output', '&amp;');
        try {
            $http = $this->http('dispara', [self::json(200, '{}')], null, $t);
            $http->json('teste', 'GET', '/v1/ping', consulta: ['a' => '1', 'b' => '2']);
            self::assertSame('https://api.dispara.boreal-apps.com/v1/ping?a=1&b=2', $t->chamadas[0]['url']);
        } finally {
            ini_set('arg_separator.output', $anterior);
        }
    }

    public function test_tempo_limite_zero_ou_negativo_e_recusado(): void
    {
        foreach ([0, -1] as $ms) {
            try {
                new Http('hub', self::TOKEN, 'producao', null, $ms);
                self::fail("aceitou tempo {$ms}");
            } catch (\InvalidArgumentException $erro) {
                self::assertStringContainsString('tempoLimiteMs', $erro->getMessage());
            }
        }
    }

    public function test_mapa_com_chaves_numericas_continua_objeto(): void
    {
        $http = $this->http('dispara', [self::json(200, '{}')], null, $t);
        $http->json('teste', 'POST', '/v1/x', corpo: ['dados' => ['0' => 'x']], mapas: ['dados']);
        self::assertSame('{"dados":{"0":"x"}}', $t->chamadas[0]['corpo']);
    }

    public function test_rastreamento_nao_mostra_corpo_consulta_nem_resposta(): void
    {
        if (ini_set('zend.exception_ignore_args', '0') === false || ini_get('zend.exception_ignore_args') !== '0') {
            self::markTestSkipped('zend.exception_ignore_args não pode ser 0 neste PHP: o teste de rastreamento NÃO foi executado.');
        }
        $anterior = (string) ini_get('zend.exception_ignore_args');
        try {
            $http = new Http('hub', self::TOKEN, 'producao', null, 30_000, self::transporteSemEstado(500, 'resposta-secreta-xyz'));
            $hub = new class ($http) extends OperacoesHub {
                public function __construct(Http $http)
                {
                    parent::__construct($http);
                }
            };
            try {
                $hub->criarLicenca(['rotulo' => 'segredo-enviado-xyz']);
                self::fail('esperava BorealErro');
            } catch (BorealErro $erro) {
                $quadros = array_values(array_filter($erro->getTrace(), static fn (array $q): bool => ($q['function'] ?? '') === 'json'));
                self::assertNotEmpty($quadros);
                self::assertArrayHasKey('args', $quadros[0], 'o teste precisa de args no rastreamento');
                $rastro = print_r($erro->getTrace(), true) . (string) $erro;
                self::assertStringNotContainsString('segredo-enviado-xyz', $rastro);
                self::assertStringNotContainsString('resposta-secreta-xyz', $rastro);
            }
        } finally {
            ini_set('zend.exception_ignore_args', $anterior);
        }
    }


    public function test_retry_after_absurdo_vira_inteiro_e_nao_quebra(): void
    {
        $http = $this->http('hub', [self::json(429, '{}', ['content-type' => 'application/json', 'retry-after' => '99999999999999999999'])]);
        $erro = self::erro(fn () => $http->json('listarX', 'GET', '/v1/x'));
        self::assertSame(429, $erro->status);
        self::assertIsInt($erro->tentarDeNovoEm);
    }

    public function test_chave_de_idempotencia_invalida_e_recusada_antes_do_envio(): void
    {
        foreach (['', '   ', "chave\n", 'ção', "a\tb"] as $chave) {
            $t = new TransporteFalso([]);
            $http = new Http('dispara', self::TOKEN, 'producao', null, 30_000, $t);
            try {
                $http->json('solicitarEnvio', 'POST', '/v1/solicitacoes', corpo: ['a' => 1], chaveIdempotencia: $chave);
                self::fail('chave ' . json_encode($chave) . ' deveria ser recusada');
            } catch (\InvalidArgumentException) {
                self::assertCount(0, $t->chamadas);
            }
        }
    }
}
