<?php

declare(strict_types=1);

namespace Boreal;

/**
 * Chamada à API com repetição, erros e envio. Espelha sdks/node/src/http.ts.
 */
final class Http
{
    private const TOKEN = '/^boreal_[0-9a-f]{96}\z/';
    private const APIS = ['hub', 'dispara', 'gostei', 'vazei', 'armazem', 'chama'];
    private const TENTATIVAS_EXTRAS = 2;
    private const CODIFICACAO = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION;

    private readonly string $api;
    private readonly string $base;
    /** Invólucro nativo: var_dump, VarDumper e var_export não mostram o valor. */
    private readonly \SensitiveParameterValue $token;
    private readonly Transporte $transporte;
    private readonly int $tempoLimiteMs;
    /** @var \Closure(int): void */
    private readonly \Closure $pausa;

    /**
     * @param ?\Closure(int): void $esperar milissegundos; só para teste
     */
    public function __construct(
        string $api,
        #[\SensitiveParameter] string $token,
        string $ambiente = 'producao',
        #[\SensitiveParameter] ?string $urlBase = null,
        int $tempoLimiteMs = 30_000,
        ?Transporte $transporte = null,
        ?\Closure $esperar = null,
    ) {
        if (preg_match(self::TOKEN, $token) !== 1) {
            throw new \InvalidArgumentException('token inválido: formato boreal_ seguido de 96 caracteres hexadecimais');
        }
        if (!in_array($api, self::APIS, true)) {
            throw new \InvalidArgumentException('API desconhecida');
        }
        if (!in_array($ambiente, ['producao', 'homologacao'], true)) {
            throw new \InvalidArgumentException('ambiente inválido: producao ou homologacao');
        }

        $this->api = $api;
        $this->token = new \SensitiveParameterValue($token);
        $this->base = $urlBase !== null
            ? self::urlBaseValida($urlBase)
            : 'https://api.' . $api . ($ambiente === 'homologacao' ? '.hom' : '') . '.boreal-apps.com';
        if ($tempoLimiteMs <= 0) {
            throw new \InvalidArgumentException('tempoLimiteMs precisa ser positivo: 0 faria o cURL não ter limite');
        }
        $this->tempoLimiteMs = $tempoLimiteMs;
        $this->transporte = $transporte ?? new TransporteCurl();
        $this->pausa = $esperar ?? static function (int $ms): void {
            usleep($ms * 1000);
        };
    }

    /**
     * @param array<string, string> $ids
     * @param array<string, string|int|float|bool|null> $consulta
     * @param ?array<string, mixed> $corpo
     * @param list<string>          $mapas   campos de primeiro nível que são mapas: vazio vai como {}
     *
     * @throws BorealErro
     * @throws \JsonException
     */
    public function json(
        string $operacao,
        string $metodo,
        string $caminho,
        array $ids = [],
        #[\SensitiveParameter] array $consulta = [],
        #[\SensitiveParameter] ?array $corpo = null,
        array $mapas = [],
        ?string $chaveIdempotencia = null,
        bool $nulo = false,
    ): mixed {
        $resposta = $this->executar($operacao, $metodo, $caminho, $ids, $consulta, $corpo, $mapas, $chaveIdempotencia);
        if (!self::sucesso($resposta->status)) {
            throw $this->erroDe($operacao, $resposta);
        }

        try {
            $dados = json_decode($resposta->corpo, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw $this->respostaInvalida($operacao, $resposta->status);
        }
        if ($dados === null && $nulo) {
            return null;
        }
        if (is_array($dados)) {
            return $dados;
        }

        throw $this->respostaInvalida($operacao, $resposta->status);
    }

    /**
     * @param array<string, string> $ids
     * @param array<string, string|int|float|bool|null> $consulta
     * @param ?array<string, mixed> $corpo
     * @param list<string>          $mapas
     *
     * @throws BorealErro
     * @throws \JsonException
     */
    public function vazio(
        string $operacao,
        string $metodo,
        string $caminho,
        array $ids = [],
        #[\SensitiveParameter] array $consulta = [],
        #[\SensitiveParameter] ?array $corpo = null,
        array $mapas = [],
        ?string $chaveIdempotencia = null,
    ): void {
        $resposta = $this->executar($operacao, $metodo, $caminho, $ids, $consulta, $corpo, $mapas, $chaveIdempotencia);
        if (!self::sucesso($resposta->status)) {
            throw $this->erroDe($operacao, $resposta);
        }
    }

    /**
     * @param array<string, string> $ids
     * @param array<string, string|int|float|bool|null> $consulta
     * @param ?array<string, mixed> $corpo
     * @param list<string>          $mapas
     *
     * @throws BorealErro
     * @throws \JsonException
     */
    public function redirecionamento(
        string $operacao,
        string $metodo,
        string $caminho,
        array $ids = [],
        #[\SensitiveParameter] array $consulta = [],
        #[\SensitiveParameter] ?array $corpo = null,
        array $mapas = [],
        ?string $chaveIdempotencia = null,
    ): string {
        $resposta = $this->executar($operacao, $metodo, $caminho, $ids, $consulta, $corpo, $mapas, $chaveIdempotencia);
        $location = $resposta->cabecalhos['location'] ?? '';
        if ($resposta->status >= 300 && $resposta->status < 400 && $location !== '') {
            return $location;
        }
        if (!self::sucesso($resposta->status)) {
            throw $this->erroDe($operacao, $resposta);
        }

        throw $this->respostaInvalida($operacao, $resposta->status);
    }

    public function esperar(int $ms): void
    {
        ($this->pausa)($ms);
    }

    /**
     * @param array<string, string> $ids
     * @param array<string, string|int|float|bool|null> $consulta
     * @param ?array<string, mixed> $corpo
     * @param list<string>          $mapas
     *
     * @throws BorealErro
     * @throws \JsonException
     */
    private function executar(
        string $operacao,
        string $metodo,
        string $caminho,
        array $ids,
        #[\SensitiveParameter] array $consulta,
        #[\SensitiveParameter] ?array $corpo,
        array $mapas,
        ?string $chaveIdempotencia,
    ): RespostaHttp {
        // Chave com controle vira cabeçalho extra no cURL: recusa antes de qualquer envio.
        if ($chaveIdempotencia !== null && (preg_match('/^[\x20-\x7E]+$/D', $chaveIdempotencia) !== 1 || trim($chaveIdempotencia) === '')) {
            throw new \InvalidArgumentException("chave de idempotência inválida em {$operacao}");
        }
        // Monta e codifica antes de qualquer envio: falha aqui não chega à rede.
        $url = $this->url($operacao, $caminho, $ids, $consulta);
        $texto = $corpo === null ? null : self::codificar($corpo, $mapas);

        // Repete só leitura ou escrita com chave: a mesma chave devolve a mesma resposta.
        $extras = $metodo === 'GET' || $chaveIdempotencia !== null ? self::TENTATIVAS_EXTRAS : 0;
        for ($tentativa = 0; ; $tentativa++) {
            $ultima = $tentativa === $extras;
            try {
                $resposta = $this->transporte->enviar(
                    $metodo,
                    $url,
                    $this->cabecalhos($corpo !== null, $chaveIdempotencia),
                    $texto,
                    $this->tempoLimiteMs,
                );
                if ($resposta->status !== 503 || $ultima) {
                    return $resposta;
                }
            } catch (FalhaDeRede $falha) {
                // Sem repetição no tempo esgotado: a API pode ter processado a chamada.
                if ($falha->tempoEsgotado) {
                    throw new BorealErro("Tempo esgotado em {$operacao}", 0, 'tempo_esgotado', $operacao);
                }
                if ($ultima) {
                    throw new BorealErro("Falha de rede em {$operacao}", 0, 'falha_de_rede', $operacao);
                }
            }
            ($this->pausa)(500 * 2 ** $tentativa);
        }
    }

    /** @return array<string, string> */
    private function cabecalhos(bool $temCorpo, ?string $chaveIdempotencia): array
    {
        $token = $this->token->getValue();
        if (!is_string($token)) {
            throw new \LogicException('token interno inválido');
        }
        $cabecalhos = [
            'authorization' => 'Bearer ' . $token,
            'accept' => 'application/json',
        ];
        if ($temCorpo) {
            $cabecalhos['content-type'] = 'application/json';
        }
        if ($chaveIdempotencia !== null) {
            $cabecalhos['idempotency-key'] = $chaveIdempotencia;
        }

        return $cabecalhos;
    }

    /**
     * @param array<string, string> $ids
     * @param array<string, string|int|float|bool|null> $consulta
     */
    private function url(string $operacao, string $caminho, array $ids, #[\SensitiveParameter] array $consulta): string
    {
        $trecho = (string) preg_replace_callback(
            '/\{(\w+)\}/',
            static function (array $m) use ($operacao, $ids): string {
                $valor = $ids[$m[1]] ?? '';
                if ($valor === '' || $valor === '.' || $valor === '..') {
                    throw new \InvalidArgumentException("identificador inválido em {$operacao}: {$m[1]}");
                }

                return rawurlencode($valor);
            },
            $caminho,
        );

        $busca = [];
        foreach ($consulta as $nome => $valor) {
            if ($valor === null) {
                continue;
            }
            $busca[$nome] = is_bool($valor) ? ($valor ? 'true' : 'false') : (string) $valor;
        }
        $query = http_build_query($busca, '', '&');

        return $this->base . $trecho . ($query !== '' ? '?' . $query : '');
    }

    /**
     * @param array<string, mixed> $corpo
     * @param list<string>         $mapas
     *
     * @throws \JsonException
     */
    private static function codificar(#[\SensitiveParameter] array $corpo, array $mapas): string
    {
        if ($corpo === []) {
            return '{}';
        }
        foreach ($mapas as $campo) {
            // Objeto, e não lista: chaves 0..n continuam objeto no JSON.
            if (is_array($corpo[$campo] ?? null)) {
                $corpo[$campo] = (object) $corpo[$campo];
            }
        }

        return json_encode($corpo, self::CODIFICACAO);
    }

    private static function urlBaseValida(#[\SensitiveParameter] string $texto): string
    {
        // Consulta, fragmento e credenciais não podem ir ao caminho da API nem a mensagens de erro.
        if (str_contains($texto, '?') || str_contains($texto, '#')) {
            throw new \InvalidArgumentException('urlBase não pode ter consulta, fragmento, usuário ou senha');
        }
        $partes = parse_url($texto);
        if ($partes === false || !isset($partes['scheme'], $partes['host'])) {
            throw new \InvalidArgumentException('urlBase inválida');
        }
        if (isset($partes['user']) || isset($partes['pass'])) {
            throw new \InvalidArgumentException('urlBase não pode ter consulta, fragmento, usuário ou senha');
        }
        $esquema = strtolower($partes['scheme']);
        $host = strtolower($partes['host']);
        if ($esquema === 'https' || ($esquema === 'http' && $host === 'localhost')) {
            return rtrim($texto, '/');
        }

        throw new \InvalidArgumentException('urlBase precisa usar HTTPS, exceto em localhost');
    }

    private function erroDe(string $operacao, #[\SensitiveParameter] RespostaHttp $resposta): BorealErro
    {
        $dados = self::lerObjeto($resposta->corpo);
        $codigo = self::texto($dados['erro'] ?? null) ?? self::texto($dados['codigo'] ?? null);
        $titulo = self::texto($dados['title'] ?? null);
        $redirecionou = $resposta->status >= 300 && $resposta->status < 400;

        $detalhe = self::detalheDe($dados['detail'] ?? null);

        $ra = $resposta->cabecalhos['retry-after'] ?? '';
        $tentar = preg_match('/^\d+$/', $ra) === 1 ? (int) $ra : null;

        $mensagem = $titulo
            ?? $codigo
            ?? ($redirecionou ? "Redirecionamento não seguido em {$operacao}" : "Falha HTTP {$resposta->status} em {$operacao}");

        return new BorealErro($mensagem, $resposta->status, $codigo, $operacao, $detalhe, $tentar);
    }

    private function respostaInvalida(string $operacao, int $status): BorealErro
    {
        return new BorealErro("Resposta inválida em {$operacao}", $status, 'resposta_invalida', $operacao);
    }

    /** @return array<array-key, mixed> */
    private static function lerObjeto(#[\SensitiveParameter] string $texto): array
    {
        try {
            $dados = json_decode($texto, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            // Corpo que não é JSON (proxy, página de erro): vale só o status.
            return [];
        }

        return is_array($dados) ? $dados : [];
    }

    private static function texto(#[\SensitiveParameter] mixed $valor): ?string
    {
        return is_string($valor) ? $valor : null;
    }

    /** @return string|list<string>|null */
    private static function detalheDe(#[\SensitiveParameter] mixed $valor): string|array|null
    {
        if (is_string($valor)) {
            return $valor;
        }
        if (!is_array($valor) || !array_is_list($valor)) {
            return null;
        }
        $textos = [];
        foreach ($valor as $item) {
            if (!is_string($item)) {
                return null;
            }
            $textos[] = $item;
        }

        return $textos;
    }

    private static function sucesso(int $status): bool
    {
        return $status >= 200 && $status < 300;
    }

    /** @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return ['api' => $this->api, 'base' => $this->base];
    }

    public function __serialize(): array
    {
        throw new \LogicException('Http não pode ser serializado: ele guarda o token');
    }
}
