<?php

declare(strict_types=1);

namespace Boreal\Tests;

use Boreal\BorealArmazem;
use Boreal\BorealChama;
use Boreal\BorealDispara;
use Boreal\BorealGostei;
use Boreal\BorealHub;
use Boreal\BorealVazei;
use Boreal\RespostaHttp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Dumper\CliDumper;

/** Cada operação de sdks/casos.json, chamada pelo cliente PHP, vira a mesma chamada HTTP do contrato. */
final class OperacoesTest extends TestCase
{
    private const TOKEN = 'boreal_0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';
    private const CLASSES = ['hub' => BorealHub::class, 'dispara' => BorealDispara::class, 'gostei' => BorealGostei::class, 'vazei' => BorealVazei::class, 'armazem' => BorealArmazem::class, 'chama' => BorealChama::class];
    private const ITERADORES = ['percorrerContatos', 'percorrerRespostas', 'percorrerClientes'];

    /** @return array<string, mixed> */
    private static function casos(): array
    {
        return json_decode((string) file_get_contents(__DIR__ . '/../../casos.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    /** @return iterable<string, array{string, array<string, mixed>}> */
    public static function operacoes(): iterable
    {
        foreach (self::casos()['operacoes'] as $caso) {
            yield $caso['api'] . '.' . $caso['nome'] => [$caso['api'], $caso];
        }
    }

    public function test_contrato_tem_137_operacoes_e_56_com_chave(): void
    {
        $operacoes = self::casos()['operacoes'];
        $porApi = [];
        foreach ($operacoes as $caso) {
            $porApi[$caso['api']] = ($porApi[$caso['api']] ?? 0) + 1;
        }
        self::assertEqualsCanonicalizing(['dispara' => 24, 'hub' => 18, 'vazei' => 20, 'gostei' => 3, 'armazem' => 58, 'chama' => 14], $porApi);
        self::assertCount(137, $operacoes);
        self::assertCount(56, array_filter($operacoes, static fn (array $c): bool => $c['chave']));
        self::assertCount(33, array_filter($operacoes, static fn (array $c): bool => $c['chave'] && $c['api'] === 'armazem'));
        self::assertCount(7, array_filter($operacoes, static fn (array $c): bool => $c['chave'] && $c['api'] === 'chama'));
    }

    public function test_todo_metodo_publico_fora_dos_iteradores_esta_no_contrato(): void
    {
        foreach (self::CLASSES as $api => $classe) {
            $nomesDoContrato = array_column(array_filter(self::casos()['operacoes'], static fn (array $c): bool => $c['api'] === $api), 'nome');
            $reflexao = new \ReflectionClass($classe);
            foreach ($reflexao->getMethods(\ReflectionMethod::IS_PUBLIC) as $metodo) {
                $nome = $metodo->getName();
                if ($nome === '__construct' || in_array($nome, self::ITERADORES, true)) {
                    continue;
                }
                self::assertContains($nome, $nomesDoContrato, "{$api}::{$nome} não está no contrato");
            }
        }
    }

    #[DataProvider('operacoes')]
    public function test_operacao_faz_a_chamada_do_contrato(string $api, array $caso): void
    {
        $transporte = new TransporteFalso([$this->respostaDo($caso)]);
        $cliente = new (self::CLASSES[$api])(self::TOKEN, 'producao', null, 30_000, $transporte);

        $metodo = new \ReflectionMethod($cliente, $caso['nome']);
        $args = [];
        $indiceId = 1;
        foreach ($metodo->getParameters() as $parametro) {
            $args[] = match ($parametro->getName()) {
                'chaveIdempotencia' => 'chave-1',
                'consulta' => $caso['consulta'],
                'dados' => $caso['corpo'],
                default => 'id-' . $indiceId++,
            };
        }
        $retorno = $metodo->invokeArgs($cliente, $args);

        self::assertCount(1, $transporte->chamadas);
        $chamada = $transporte->chamadas[0];
        self::assertSame($caso['metodo'], $chamada['metodo']);

        $caminho = $caso['caminho'];
        $posicao = 0;
        foreach (array_keys($caso['ids']) as $nome) {
            $caminho = str_replace('{' . $nome . '}', 'id-' . ++$posicao, $caminho);
        }
        self::assertSame('https://api.' . $api . '.boreal-apps.com' . $caminho, strtok($chamada['url'], '?'));
        $busca = [];
        parse_str((string) parse_url($chamada['url'], PHP_URL_QUERY), $busca);
        self::assertEquals(array_map(static fn (mixed $v): string => (string) $v, $caso['consulta']), $busca);

        if ($caso['corpo'] === null) {
            self::assertNull($chamada['corpo']);
        } else {
            // Sem associativo: {} e [] continuam diferentes, e o tipo de cada valor é conferido.
            self::assertSame(
                self::canonico(json_decode(json_encode($caso['corpo'], JSON_THROW_ON_ERROR), false, 512, JSON_THROW_ON_ERROR)),
                self::canonico(json_decode((string) $chamada['corpo'], false, 512, JSON_THROW_ON_ERROR)),
            );
        }

        if ($caso['chave']) {
            self::assertSame('chave-1', $chamada['cabecalhos']['idempotency-key'] ?? null);
        } else {
            self::assertArrayNotHasKey('idempotency-key', $chamada['cabecalhos']);
        }

        match ($caso['status']) {
            204 => self::assertNull($retorno),
            302 => self::assertSame(['url' => 'https://midia.exemplo/arquivo'], $retorno),
            default => self::assertSame($caso['resposta'], $retorno),
        };
    }

    public function test_token_nao_aparece_nos_clientes(): void
    {
        foreach (self::CLASSES as $classe) {
            $cliente = new $classe(self::TOKEN, 'producao', null, 30_000, new TransporteFalso());

            self::assertStringNotContainsString(self::TOKEN, var_export($cliente, true));
            self::assertStringNotContainsString(self::TOKEN, print_r($cliente, true));
            ob_start();
            var_dump($cliente);
            self::assertStringNotContainsString(self::TOKEN, (string) ob_get_clean());
            self::assertStringNotContainsString(self::TOKEN, json_encode($cliente) ?: '');
            $fluxo = fopen('php://memory', 'r+');
            self::assertIsResource($fluxo);
            (new CliDumper($fluxo))->dump((new VarCloner())->cloneVar($cliente));
            rewind($fluxo);
            self::assertStringNotContainsString(self::TOKEN, (string) stream_get_contents($fluxo));
            try {
                serialize($cliente);
                self::fail('serialize aceitou o cliente');
            } catch (\LogicException $erro) {
                self::assertStringNotContainsString(self::TOKEN, $erro->getMessage());
            }
        }
    }

    /** Texto com chaves ordenadas: diferencia {} de [], 42 de '42' e a ordem não importa. */
    private static function canonico(mixed $valor): string
    {
        return json_encode(self::ordenar($valor), JSON_THROW_ON_ERROR);
    }

    private static function ordenar(mixed $valor): mixed
    {
        if ($valor instanceof \stdClass) {
            $itens = get_object_vars($valor);
            ksort($itens);

            return (object) array_map(self::ordenar(...), $itens);
        }
        if (is_array($valor)) {
            if (array_is_list($valor)) {
                return array_map(self::ordenar(...), $valor);
            }
            ksort($valor);

            return (object) array_map(self::ordenar(...), $valor);
        }

        return $valor;
    }

    /** @param array<string, mixed> $caso */
    private function respostaDo(array $caso): RespostaHttp
    {
        if ($caso['status'] === 302) {
            return new RespostaHttp(302, ['location' => 'https://midia.exemplo/arquivo'], '');
        }
        $corpo = $caso['status'] === 204 ? '' : json_encode($caso['resposta'], JSON_THROW_ON_ERROR);

        return new RespostaHttp($caso['status'], [], $corpo);
    }
}
