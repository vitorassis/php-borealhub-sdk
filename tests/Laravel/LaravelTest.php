<?php

declare(strict_types=1);

namespace Boreal\Tests\Laravel;

use Boreal\BorealArmazem;
use Boreal\BorealChama;
use Boreal\BorealDispara;
use Boreal\BorealErro;
use Boreal\BorealHub;
use Boreal\FalhaDeRede;
use Boreal\Laravel\Boreal;
use Boreal\Laravel\BorealServiceProvider;
use Boreal\Laravel\ConferirWebhook;
use Boreal\Laravel\TransporteLaravel;
use Boreal\RespostaHttp;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request as RequisicaoHttp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\TestCase;
use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Dumper\CliDumper;

final class LaravelTest extends TestCase
{
    private const TOKEN_CONTA = 'boreal_111111111111111111111111111111111111111111111111111111111111111111111111111111111111111111111111';
    private const TOKEN_LICENCA = 'boreal_222222222222222222222222222222222222222222222222222222222222222222222222222222222222222222222222';
    private const SEGREDO = 'segredo-de-teste-do-webhook';

    /** @var resource|null */
    private $processo = null;
    private string $registro = '';
    private int $porta = 0;

    protected function getPackageProviders($app): array
    {
        // A raiz do pacote não está em vendor/composer/installed.json: o Testbench lê o composer.json, como o Laravel faria.
        $composer = json_decode((string) file_get_contents(__DIR__ . '/../../composer.json'), true, 512, JSON_THROW_ON_ERROR);

        return $composer['extra']['laravel']['providers'];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('boreal.ambiente', 'homologacao');
        $app['config']->set('boreal.token_conta', self::TOKEN_CONTA);
        $app['config']->set('boreal.webhook_segredo', self::SEGREDO);
    }

    protected function tearDown(): void
    {
        if (is_resource($this->processo)) {
            proc_terminate($this->processo);
            proc_close($this->processo);
        }
        $this->processo = null;
        if ($this->registro !== '') {
            @unlink($this->registro);
        }
        parent::tearDown();
    }

    // Provider e container

    public function test_provider_vem_do_composer_json_e_boreal_e_unico(): void
    {
        $composer = json_decode((string) file_get_contents(__DIR__ . '/../../composer.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame([BorealServiceProvider::class], $composer['extra']['laravel']['providers']);
        self::assertArrayHasKey(BorealServiceProvider::class, $this->app->getLoadedProviders());

        self::assertSame($this->app->make(Boreal::class), $this->app->make(Boreal::class));
    }

    public function test_alias_do_middleware_e_configuracao_publicavel(): void
    {
        self::assertSame(ConferirWebhook::class, $this->app['router']->getMiddleware()['boreal.webhook']);
        self::assertNotEmpty(BorealServiceProvider::pathsToPublish(BorealServiceProvider::class, 'boreal-config'));
        self::assertSame('homologacao', config('boreal.ambiente'));
    }

    public function test_config_nao_tem_env_fora_do_arquivo_de_configuracao(): void
    {
        $arquivos = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(__DIR__ . '/../../src', \FilesystemIterator::SKIP_DOTS));
        foreach ($arquivos as $arquivo) {
            if ($arquivo->getExtension() !== 'php') {
                continue;
            }
            self::assertDoesNotMatchRegularExpression('/(?<![\w>:$])env\s*\(/', (string) file_get_contents($arquivo->getPathname()), $arquivo->getPathname());
        }
    }

    public function test_config_padrao_de_ambiente_e_producao(): void
    {
        // O env() do Laravel lê $_SERVER e $_ENV, não o putenv.
        $anterior = $_SERVER['BOREAL_AMBIENTE'] ?? null;
        $this->definirVariavel('BOREAL_AMBIENTE', null);
        try {
            $config = require __DIR__ . '/../../config/boreal.php';
        } finally {
            $this->definirVariavel('BOREAL_AMBIENTE', $anterior);
        }
        self::assertSame('producao', $config['ambiente']);
    }

    public function test_config_cache_com_boreal_mesclado_sobe_sem_variaveis_de_ambiente(): void
    {
        // O Testbench ignora o config:cache; por isso sobe uma Application do próprio Laravel, no mesmo esqueleto,
        // que lê bootstrap/cache/config.php com o LoadConfiguration do framework.
        $arquivo = $this->app->getCachedConfigPath();
        self::assertFileDoesNotExist($arquivo);
        $variaveis = ['BOREAL_AMBIENTE', 'BOREAL_TOKEN_CONTA', 'BOREAL_WEBHOOK_SEGREDO'];
        $anteriores = $this->guardarVariaveis($variaveis);
        try {
            // Como o config:cache: a configuração já mesclada, com o token, vai para o arquivo.
            $this->definirVariavel('BOREAL_AMBIENTE', 'homologacao');
            $this->definirVariavel('BOREAL_TOKEN_CONTA', self::TOKEN_LICENCA);
            $this->definirVariavel('BOREAL_WEBHOOK_SEGREDO', self::SEGREDO);
            $configuracao = $this->app['config']->all();
            $configuracao['boreal'] = require __DIR__ . '/../../config/boreal.php';
            file_put_contents($arquivo, '<?php return ' . var_export($configuracao, true) . ";\n");

            // Sem as variáveis, só o arquivo pode trazer os valores.
            $this->restaurarVariaveis($variaveis, null);
            $app = new \Illuminate\Foundation\Application($this->app->basePath());
            $app->make(\Illuminate\Foundation\Bootstrap\LoadConfiguration::class)->bootstrap($app);
            (new BorealServiceProvider($app))->register();

            self::assertTrue($app->configurationIsCached());
            self::assertSame(self::TOKEN_LICENCA, $app['config']->get('boreal.token_conta'));
            self::assertInstanceOf(BorealHub::class, $app->make(Boreal::class)->hub());
        } finally {
            $this->restaurarVariaveis($variaveis, $anteriores);
            @unlink($arquivo);
        }
        self::assertFileDoesNotExist($arquivo);
    }

    public function test_sem_cache_o_provider_mescla_o_padrao(): void
    {
        $arquivo = $this->app->getCachedConfigPath();
        self::assertFileDoesNotExist($arquivo);
        $variaveis = ['BOREAL_AMBIENTE', 'BOREAL_TOKEN_CONTA'];
        $anteriores = $this->guardarVariaveis($variaveis);
        try {
            $this->definirVariavel('BOREAL_AMBIENTE', null);
            $this->definirVariavel('BOREAL_TOKEN_CONTA', self::TOKEN_LICENCA);
            $this->app['config']->set('boreal', []);

            (new BorealServiceProvider($this->app))->register();

            self::assertSame(self::TOKEN_LICENCA, $this->app['config']->get('boreal.token_conta'));
            self::assertSame('producao', $this->app['config']->get('boreal.ambiente'));
        } finally {
            $this->restaurarVariaveis($variaveis, $anteriores);
        }
    }

    public function test_sem_laravel_o_cliente_funciona_e_nao_carrega_illuminate(): void
    {
        $autoload = realpath(__DIR__ . '/../../vendor/autoload.php');
        $codigo = 'require ' . var_export((string) $autoload, true) . ';'
            . ' $hub = new Boreal\BorealHub("boreal_" . str_repeat("0", 96));'
            . ' echo count(array_filter(get_declared_classes(), static fn (string $c): bool => str_starts_with($c, "Illuminate\\\\"))), "|", get_class($hub);';
        $processo = proc_open([PHP_BINARY, '-r', $codigo], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        self::assertIsResource($processo);
        $saida = (string) stream_get_contents($pipes[1]);
        $erro = (string) stream_get_contents($pipes[2]);
        $codigoSaida = proc_close($processo);

        self::assertSame(0, $codigoSaida, $erro);
        self::assertSame('0|Boreal\BorealHub', $saida, $erro);
    }

    // Cliente e transporte

    public function test_boreal_entrega_clientes_com_transporte_laravel(): void
    {
        $boreal = $this->app->make(Boreal::class);
        self::assertInstanceOf(BorealHub::class, $boreal->hub());
        self::assertInstanceOf(BorealDispara::class, $boreal->dispara(self::TOKEN_LICENCA));
    }

    public function test_hub_sem_token_lanca_erro_que_cita_a_variavel(): void
    {
        $this->app['config']->set('boreal.token_conta', null);
        $this->app->forgetInstance(Boreal::class);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('BOREAL_TOKEN_CONTA');
        $this->app->make(Boreal::class)->hub();
    }

    public function test_armazem_e_chama_entregam_clientes_com_transporte_laravel(): void
    {
        $boreal = $this->app->make(Boreal::class);
        self::assertInstanceOf(BorealArmazem::class, $boreal->armazem(self::TOKEN_LICENCA));
        self::assertInstanceOf(BorealChama::class, $boreal->chama(self::TOKEN_LICENCA));
    }

    public function test_armazem_e_chama_usam_o_transporte_laravel_e_o_ambiente(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $this->app->make(Boreal::class)->armazem(self::TOKEN_LICENCA)->lojas();
        $this->app->make(Boreal::class)->chama(self::TOKEN_LICENCA)->contato('c-1');

        Http::assertSent(static fn (RequisicaoHttp $r): bool => $r->url() === 'https://api.armazem.hom.boreal-apps.com/v1/lojas'
            && $r->toPsrRequest()->getHeaderLine('Authorization') === 'Bearer ' . self::TOKEN_LICENCA);
        Http::assertSent(static fn (RequisicaoHttp $r): bool => $r->url() === 'https://api.chama.hom.boreal-apps.com/v1/contatos/c-1');
    }

    public function test_http_fake_intercepta_o_cliente_criado_antes_do_fake(): void
    {
        // O cliente é criado antes do fake: o transporte precisa ler o Http no momento do envio.
        $dispara = $this->app->make(Boreal::class)->dispara(self::TOKEN_LICENCA);
        Http::fake(['*' => Http::response(['disponivel' => 7], 200)]);

        self::assertSame(['disponivel' => 7], $dispara->consultarCotaDiaria());
        Http::assertSent(static fn (RequisicaoHttp $r): bool => $r->url() === 'https://api.dispara.hom.boreal-apps.com/v1/cota/diaria'
            && $r->toPsrRequest()->getHeaderLine('Authorization') === 'Bearer ' . self::TOKEN_LICENCA);
    }

    public function test_status_de_erro_volta_como_resposta_e_nao_como_excecao_de_transporte(): void
    {
        Http::fake(['*' => Http::response('', 500)]);
        $transporte = new TransporteLaravel($this->app->make(Factory::class));
        $resposta = $transporte->enviar('GET', 'https://api.dispara.hom.boreal-apps.com/v1/cota/diaria', ['accept' => 'application/json'], null, 5000);

        self::assertSame(500, $resposta->status);
    }

    public function test_cabecalhos_em_minusculas_e_repetidos_ficam_com_o_ultimo_valor(): void
    {
        Http::fake(['*' => Http::response('', 200, ['X-Caixa-Alta' => 'v', 'X-Repetido' => ['a', 'b']])]);
        $resposta = (new TransporteLaravel($this->app->make(Factory::class)))->enviar('GET', 'https://exemplo.test/x', [], null, 5000);

        self::assertSame('v', $resposta->cabecalhos['x-caixa-alta']);
        self::assertSame('b', $resposta->cabecalhos['x-repetido']);
    }

    public function test_redirecionamento_nao_e_seguido_mesmo_com_opcao_global(): void
    {
        Http::globalOptions(['allow_redirects' => true]);
        $url = $this->servidor();
        $resposta = $this->transporte()->enviar('GET', $url . '/302', ['accept' => 'application/json'], null, 5000);

        self::assertSame(302, $resposta->status);
        self::assertSame('/alvo', $resposta->cabecalhos['location']);
        // O registro existe vazio (tempnam); o /alvo escreve nele só se o cliente seguir o redirecionamento.
        self::assertSame('', (string) file_get_contents($this->registro));
    }

    public function test_corpo_vai_byte_a_byte_com_content_type_json(): void
    {
        $corpo = '{"texto":"ção \/ ü","n":1.0}';
        $eco = $this->eco('POST', $corpo);

        self::assertSame($corpo, $eco['corpo']);
        self::assertSame('application/json', $eco['content_type']);
        self::assertSame((string) strlen($corpo), $eco['content_length']);
    }

    public function test_post_sem_corpo_nao_manda_content_type_e_manda_content_length_zero(): void
    {
        $eco = $this->eco('POST', null);

        self::assertNull($eco['content_type']);
        self::assertSame('0', $eco['content_length']);
    }

    public function test_get_sem_corpo_nao_manda_content_type(): void
    {
        $eco = $this->eco('GET', null);

        self::assertNull($eco['content_type']);
    }

    public function test_tempo_esgotado_vira_falha_de_rede_sem_encadear(): void
    {
        $url = $this->servidor();
        try {
            $this->transporte()->enviar('GET', $url . '/lenta', ['accept' => 'application/json'], null, 200);
            self::fail('deveria ter lançado');
        } catch (FalhaDeRede $falha) {
            self::assertTrue($falha->tempoEsgotado);
            self::assertNull($falha->getPrevious());
        }
    }

    public function test_conexao_recusada_vira_falha_de_rede_sem_encadear(): void
    {
        try {
            $this->transporte()->enviar('GET', 'http://127.0.0.1:1/x', ['accept' => 'application/json'], null, 2000);
            self::fail('deveria ter lançado');
        } catch (FalhaDeRede $falha) {
            self::assertFalse($falha->tempoEsgotado);
            self::assertNull($falha->getPrevious());
        }
    }

    public function test_falha_de_rede_vira_boreal_erro_falha_de_rede_no_cliente(): void
    {
        // Porta fechada: o erro chega ao usuário como BorealErro, sem exceção encadeada.
        $cliente = new BorealDispara(self::TOKEN_LICENCA, urlBase: 'http://localhost:1', transporte: $this->transporte());
        try {
            $cliente->consultarCotaDiaria();
            self::fail('deveria ter lançado');
        } catch (BorealErro $erro) {
            self::assertSame('falha_de_rede', $erro->codigo);
            self::assertNull($erro->getPrevious());
        }
    }

    public function test_parametros_com_dados_sensiveis_sao_marcados(): void
    {
        foreach ([[TransporteLaravel::class, 'enviar'], [Boreal::class, '__construct']] as [$classe, $metodo]) {
            $parametros = (new \ReflectionMethod($classe, $metodo))->getParameters();
            $sensiveis = array_filter($parametros, static fn (\ReflectionParameter $p): bool => $p->getAttributes(\SensitiveParameter::class) !== []);
            self::assertNotEmpty($sensiveis, $classe . '::' . $metodo);
        }
    }

    // Token protegido

    public function test_token_da_conta_nao_aparece_em_despejos(): void
    {
        $boreal = $this->app->make(Boreal::class);
        $saidas = [
            $this->despejoVarDumper($boreal),
            $this->despejoNativo($boreal),
            $this->despejoVarDumper($boreal->dispara(self::TOKEN_LICENCA)),
            $this->despejoVarDumper($boreal->armazem(self::TOKEN_LICENCA)),
            $this->despejoVarDumper($boreal->chama(self::TOKEN_LICENCA)),
        ];

        foreach ($saidas as $saida) {
            self::assertStringNotContainsString(self::TOKEN_CONTA, $saida);
        }
    }

    // Webhook

    public function test_webhook_com_assinatura_boa_entrega_o_evento(): void
    {
        $executou = false;
        $this->rotaWebhook($executou);
        $corpo = '{"evento":  "resposta.recebida", "dados": {}}';

        $this->call('POST', '/webhook', [], [], [], ['HTTP_BOREAL_ASSINATURA' => $this->assinar($corpo, time())], $corpo)
            ->assertOk()
            ->assertJson(['evento' => 'resposta.recebida', 'dados' => []]);
        self::assertTrue($executou);
    }

    public function test_webhook_com_assinatura_ruim_ou_ausente_responde_401_sem_executar(): void
    {
        $executou = false;
        $this->rotaWebhook($executou);
        $corpo = '{"evento":"x","dados":{}}';

        $ruim = $this->call('POST', '/webhook', [], [], [], ['HTTP_BOREAL_ASSINATURA' => $this->assinar('{"outro":1}', time())], $corpo);
        $ausente = $this->call('POST', '/webhook', [], [], [], [], $corpo);

        $ruim->assertUnauthorized();
        $ausente->assertUnauthorized();
        self::assertStringNotContainsString(self::SEGREDO, $ruim->getContent());
        self::assertFalse($executou);
    }

    public function test_webhook_com_dois_cabecalhos_assinatura_e_recusado(): void
    {
        $corpo = '{"evento":"x","dados":{}}';
        $assinatura = $this->assinar($corpo, time());
        $request = Request::create('/webhook', 'POST', [], [], [], [], $corpo);
        $request->headers->set('Boreal-Assinatura', $assinatura);
        $request->headers->set('Boreal-Assinatura', $assinatura, false);

        $resposta = $this->app->make(ConferirWebhook::class)->handle($request, static fn () => response('executou'));

        self::assertSame(401, $resposta->getStatusCode());
    }

    public function test_webhook_sem_segredo_lanca_erro_e_nunca_deixa_passar(): void
    {
        $this->app['config']->set('boreal.webhook_segredo', null);
        $executou = false;
        $this->rotaWebhook($executou);
        $this->withoutExceptionHandling();
        $corpo = '{"evento":"x","dados":{}}';

        try {
            $this->call('POST', '/webhook', [], [], [], ['HTTP_BOREAL_ASSINATURA' => $this->assinar($corpo, time(), '')], $corpo);
            self::fail('deveria ter lançado');
        } catch (\LogicException $erro) {
            self::assertStringContainsString('BOREAL_WEBHOOK_SEGREDO', $erro->getMessage());
        }
        self::assertFalse($executou);
    }

    // Auxiliares

    /** @param list<string> $nomes @return array<string, ?string> */
    private function guardarVariaveis(array $nomes): array
    {
        $guardadas = [];
        foreach ($nomes as $nome) {
            $guardadas[$nome] = $_SERVER[$nome] ?? null;
        }

        return $guardadas;
    }

    /** @param list<string> $nomes @param ?array<string, ?string> $valores null remove todas */
    private function restaurarVariaveis(array $nomes, ?array $valores): void
    {
        foreach ($nomes as $nome) {
            $this->definirVariavel($nome, $valores[$nome] ?? null);
        }
    }

    private function definirVariavel(string $nome, ?string $valor): void
    {
        if ($valor === null) {
            unset($_SERVER[$nome], $_ENV[$nome]);

            return;
        }
        $_SERVER[$nome] = $valor;
        $_ENV[$nome] = $valor;
    }

    private function rotaWebhook(bool &$executou): void
    {
        Route::post('/webhook', function (Request $request) use (&$executou) {
            $executou = true;

            return response()->json($request->attributes->get('boreal_evento'));
        })->middleware('boreal.webhook');
    }

    private function assinar(string $corpo, int $agora, string $segredo = self::SEGREDO): string
    {
        return 't=' . $agora . ',v1=' . hash_hmac('sha256', $agora . '.' . $corpo, $segredo);
    }

    private function transporte(): TransporteLaravel
    {
        return new TransporteLaravel($this->app->make(Factory::class));
    }

    /** @return array{metodo: string, corpo: string, content_type: ?string, content_length: ?string} */
    private function eco(string $metodo, ?string $corpo): array
    {
        $url = $this->servidor();
        $cabecalhos = ['accept' => 'application/json'];
        if ($corpo !== null) {
            $cabecalhos['content-type'] = 'application/json';
        }
        $resposta = $this->transporte()->enviar($metodo, $url . '/eco', $cabecalhos, $corpo, 5000);
        self::assertSame(200, $resposta->status);

        return json_decode($resposta->corpo, true, 512, JSON_THROW_ON_ERROR);
    }

    private function servidor(): string
    {
        if (is_resource($this->processo)) {
            return 'http://127.0.0.1:' . $this->porta;
        }
        $this->porta = self::portaLivre();
        $this->registro = (string) tempnam(sys_get_temp_dir(), 'boreal-laravel-');
        $ambiente = ['BOREAL_TESTE_REGISTRO' => $this->registro, 'PATH' => (string) getenv('PATH')];
        $processo = proc_open([PHP_BINARY, '-S', "127.0.0.1:{$this->porta}", __DIR__ . '/../servidor.php'], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes, null, $ambiente);
        self::assertIsResource($processo);
        $this->processo = $processo;
        for ($i = 0; $i < 100; $i++) {
            $sock = @fsockopen('127.0.0.1', $this->porta);
            if ($sock !== false) {
                fclose($sock);

                return 'http://127.0.0.1:' . $this->porta;
            }
            usleep(50_000);
        }
        self::fail('servidor local não subiu');
    }

    private static function portaLivre(): int
    {
        $sock = stream_socket_server('tcp://127.0.0.1:0');
        self::assertIsResource($sock);
        $porta = (int) explode(':', (string) stream_socket_get_name($sock, false))[1];
        fclose($sock);

        return $porta;
    }

    private function despejoVarDumper(mixed $valor): string
    {
        $memoria = fopen('php://memory', 'r+');
        self::assertIsResource($memoria);
        (new CliDumper(null, null, 0))->dump((new VarCloner())->cloneVar($valor), $memoria);
        rewind($memoria);

        return (string) stream_get_contents($memoria) . json_encode($valor);
    }

    private function despejoNativo(mixed $valor): string
    {
        ob_start();
        var_dump($valor);
        print_r($valor);
        echo var_export($valor, true);

        return (string) ob_get_clean();
    }
}
