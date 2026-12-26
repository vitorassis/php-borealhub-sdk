<?php

declare(strict_types=1);

namespace Boreal\Tests;

use Boreal\FalhaDeRede;
use Boreal\TransporteCurl;
use PHPUnit\Framework\TestCase;

final class TransporteCurlTest extends TestCase
{
    /** @var resource|null */
    private $processo = null;
    private ?string $registro = null;
    private int $porta = 0;

    protected function setUp(): void
    {
        $this->porta = self::portaLivre();
        $this->registro = tempnam(sys_get_temp_dir(), 'boreal-sdk-');
        $ambiente = ['BOREAL_TESTE_REGISTRO' => (string) $this->registro, 'PATH' => (string) getenv('PATH')];
        $cmd = [PHP_BINARY, '-S', "127.0.0.1:{$this->porta}", __DIR__ . '/servidor.php'];
        $this->processo = proc_open($cmd, [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes, null, $ambiente) ?: null;
        self::assertIsResource($this->processo);
        for ($i = 0; $i < 100; $i++) {
            $sock = @fsockopen('127.0.0.1', $this->porta);
            if ($sock !== false) {
                fclose($sock);

                return;
            }
            usleep(50_000);
        }
        // tearDown não roda quando setUp falha: o processo para aqui, para não ficar órfão.
        proc_terminate($this->processo);
        proc_close($this->processo);
        $this->processo = null;
        self::fail('servidor local não subiu');
    }

    protected function tearDown(): void
    {
        if (is_resource($this->processo)) {
            proc_terminate($this->processo);
            proc_close($this->processo);
        }
        if ($this->registro !== null) {
            @unlink($this->registro);
        }
    }

    private static function portaLivre(): int
    {
        $sock = stream_socket_server('tcp://127.0.0.1:0');
        self::assertIsResource($sock);
        $porta = (int) explode(':', (string) stream_socket_get_name($sock, false))[1];
        fclose($sock);

        return $porta;
    }

    private function url(string $caminho): string
    {
        return "http://127.0.0.1:{$this->porta}{$caminho}";
    }

    public function test_envia_metodo_cabecalhos_e_corpo(): void
    {
        $resposta = (new TransporteCurl())->enviar(
            'POST',
            $this->url('/eco'),
            ['authorization' => 'Bearer teste', 'content-type' => 'application/json'],
            '{"a":1}',
            5_000,
        );

        self::assertSame(200, $resposta->status);
        $eco = json_decode($resposta->corpo, true);
        self::assertSame('POST', $eco['metodo']);
        self::assertSame('Bearer teste', $eco['cabecalhos']['authorization']);
        self::assertSame('application/json', $eco['cabecalhos']['content-type']);
        self::assertSame('{"a":1}', $eco['corpo']);
        self::assertSame('application/json', $resposta->cabecalhos['content-type']);
    }

    public function test_redirecionamento_nao_e_seguido(): void
    {
        $resposta = (new TransporteCurl())->enviar('GET', $this->url('/302'), [], null, 5_000);

        self::assertSame(302, $resposta->status);
        self::assertSame('/alvo', $resposta->cabecalhos['location']);
        self::assertSame('', (string) file_get_contents((string) $this->registro), 'o destino recebeu chamada');
    }

    public function test_resposta_lenta_com_limite_curto_lanca_tempo_esgotado(): void
    {
        try {
            (new TransporteCurl())->enviar('GET', $this->url('/lenta'), [], null, 200);
            self::fail('esperava FalhaDeRede');
        } catch (FalhaDeRede $falha) {
            self::assertTrue($falha->tempoEsgotado);
        }
    }

    public function test_porta_fechada_lanca_falha_sem_tempo_esgotado(): void
    {
        $fechada = self::portaLivre();
        try {
            (new TransporteCurl())->enviar('GET', "http://127.0.0.1:{$fechada}/eco", [], null, 5_000);
            self::fail('esperava FalhaDeRede');
        } catch (FalhaDeRede $falha) {
            self::assertFalse($falha->tempoEsgotado);
        }
    }

    public function test_post_e_put_sem_corpo_mandam_content_length_zero(): void
    {
        foreach (['POST', 'PUT'] as $metodo) {
            $resposta = (new TransporteCurl())->enviar($metodo, $this->url('/eco'), ['authorization' => 'Bearer teste'], null, 5_000);
            $eco = json_decode($resposta->corpo, true);
            self::assertSame('0', $eco['content_length'], $metodo);
            self::assertNull($eco['content_type'], $metodo);
        }
    }
}
