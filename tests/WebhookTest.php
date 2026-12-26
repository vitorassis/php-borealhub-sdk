<?php

declare(strict_types=1);

namespace Boreal\Tests;

use Boreal\BorealWebhookErro;
use Boreal\Webhook;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Os casos vêm de sdks/casos.json, o mesmo arquivo que os testes Node e .NET percorrem. */
final class WebhookTest extends TestCase
{
    /** @return array<string, mixed> */
    private static function dados(): array
    {
        return json_decode((string) file_get_contents(__DIR__ . '/../../casos.json'), true, 512, JSON_THROW_ON_ERROR)['webhook'];
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function casos(): iterable
    {
        foreach (self::dados()['casos'] as $caso) {
            yield $caso['nome'] => [$caso];
        }
    }

    /** @param array<string, mixed> $caso */
    #[DataProvider('casos')]
    public function test_caso_do_contrato(array $caso): void
    {
        $dados = self::dados();
        $agora = (int) $dados['agora'];
        if ($caso['motivo'] === null) {
            $evento = Webhook::verificarEm($agora, $caso['corpo'], $caso['assinatura'], $dados['segredo']);
            self::assertEquals(json_decode($caso['corpo'], true, 512, JSON_THROW_ON_ERROR), $evento);

            return;
        }

        try {
            Webhook::verificarEm($agora, $caso['corpo'], $caso['assinatura'], $dados['segredo']);
            self::fail('deveria ter lançado');
        } catch (BorealWebhookErro $erro) {
            self::assertSame($caso['motivo'], $erro->motivo);
        }
    }

    public function test_mensagem_de_erro_nao_mostra_segredo_assinatura_nem_corpo(): void
    {
        $dados = self::dados();
        $corpo = str_replace('pão', 'pao', self::corpoDeTeste());
        $assinatura = self::assinar($dados['segredo'], self::corpoDeTeste(), (int) $dados['agora']);
        try {
            Webhook::verificarEm((int) $dados['agora'], $corpo, $assinatura, $dados['segredo']);
            self::fail('deveria ter lançado');
        } catch (BorealWebhookErro $erro) {
            $texto = $erro->getMessage() . print_r($erro->getTrace(), true) . (string) $erro;
            self::assertStringNotContainsString($dados['segredo'], $texto);
            self::assertStringNotContainsString(substr($assinatura, strpos($assinatura, 'v1=') + 3), $texto);
            self::assertStringNotContainsString($corpo, $texto);
        }
    }

    public function test_objeto_vazio_assinado_e_evento_vazio_e_lista_vazia_assinada_e_corpo_invalido(): void
    {
        $dados = self::dados();
        $agora = (int) $dados['agora'];
        $segredo = $dados['segredo'];

        $objeto = '{}';
        self::assertSame([], Webhook::verificarEm($agora, $objeto, self::assinar($segredo, $objeto, $agora), $segredo));

        $lista = '[]';
        try {
            Webhook::verificarEm($agora, $lista, self::assinar($segredo, $lista, $agora), $segredo);
            self::fail('lista vazia não é evento');
        } catch (BorealWebhookErro $erro) {
            self::assertSame('corpo_invalido', $erro->motivo);
        }
    }

    public function test_segredo_vazio_e_recusado_antes_de_qualquer_conferencia(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Webhook::verificarEm(1_800_000_000, '{}', 't=1800000000,v1=00', '');
    }

    public function test_segredo_so_com_espacos_e_recusado(): void
    {
        foreach ([' ', "\t", " \n "] as $segredo) {
            try {
                Webhook::verificarEm(1_800_000_000, '{}', 't=1800000000,v1=00', $segredo);
                self::fail('segredo só com espaços deveria ser recusado');
            } catch (\InvalidArgumentException) {
                self::assertTrue(true);
            }
        }
    }

    public function test_verificar_usa_o_relogio_do_sistema(): void
    {
        $corpo = self::corpoDeTeste();
        $segredo = self::dados()['segredo'];
        $evento = Webhook::verificar($corpo, self::assinar($segredo, $corpo, time()), $segredo);
        self::assertSame('6f1b8a2e-4c3d-4e5f-8a9b-0c1d2e3f4a5b', $evento['id']);
    }

    public function test_argumentos_sensiveis_nao_vao_ao_rastreamento(): void
    {
        $anterior = (string) ini_get('zend.exception_ignore_args');
        if (ini_set('zend.exception_ignore_args', '0') === false || ini_get('zend.exception_ignore_args') !== '0') {
            self::markTestSkipped('zend.exception_ignore_args não pode ser 0 neste PHP: o teste de rastreamento NÃO foi executado.');
        }
        $dados = self::dados();
        $corpo = self::corpoDeTeste() . ' ';
        $assinatura = 't=1800000000,v1=' . str_repeat('a', 64);
        try {
            Webhook::verificarEm((int) $dados['agora'], $corpo, $assinatura, $dados['segredo']);
            self::fail('deveria ter lançado');
        } catch (BorealWebhookErro $erro) {
            $rastro = print_r($erro->getTrace(), true) . (string) $erro;
            self::assertStringNotContainsString($dados['segredo'], $rastro);
            self::assertStringNotContainsString(str_repeat('a', 64), $rastro);
            self::assertStringNotContainsString('6f1b8a2e-4c3d', $rastro);
        } finally {
            ini_set('zend.exception_ignore_args', $anterior);
        }
    }

    private static function corpoDeTeste(): string
    {
        return '{"id":"6f1b8a2e-4c3d-4e5f-8a9b-0c1d2e3f4a5b","evento":"mensagem_recebida","criado_em":"2026-12-26T10:00:00.000Z","licenca_id":"0a1b2c3d-4e5f-4a6b-8c7d-9e0f1a2b3c4d","mensagem":{"tipo":"texto","texto":"Olá, pão de queijo? Não"}}';
    }

    private static function assinar(string $segredo, string $corpo, int $t): string
    {
        return 't=' . $t . ',v1=' . hash_hmac('sha256', $t . '.' . $corpo, $segredo);
    }
}
