<?php

declare(strict_types=1);

namespace Boreal\Laravel;

use Boreal\FalhaDeRede;
use Boreal\RespostaHttp;
use Boreal\Transporte;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;

/**
 * Transporte pelo cliente Http do Laravel, para que Http::fake() intercepte as chamadas do SDK.
 * As mesmas regras do TransporteCurl: sem redirecionamento, cabeçalhos em minúsculas, 4xx e 5xx devolvidos.
 */
final class TransporteLaravel implements Transporte
{
    /**
     * Invólucro nativo: o Factory aponta para o container, que guarda a configuração (com o token da conta).
     *
     * @var \SensitiveParameterValue<Factory>
     */
    private readonly \SensitiveParameterValue $fabrica;

    public function __construct(Factory $fabrica)
    {
        $this->fabrica = new \SensitiveParameterValue($fabrica);
    }

    public function enviar(string $metodo, #[\SensitiveParameter] string $url, #[\SensitiveParameter] array $cabecalhos, #[\SensitiveParameter] ?string $corpo, int $tempoLimiteMs): RespostaHttp
    {
        if ($metodo === '') {
            throw new \InvalidArgumentException('método HTTP vazio');
        }
        if ($tempoLimiteMs <= 0) {
            throw new \InvalidArgumentException('tempoLimiteMs precisa ser positivo');
        }

        $cabecalhos = array_change_key_case($cabecalhos, CASE_LOWER);
        // O tipo vem do corpo: sem corpo, não há content-type.
        unset($cabecalhos['content-type']);
        if ($corpo !== null) {
            $cabecalhos['content-type'] = 'application/json';
        } elseif ($metodo === 'POST' || $metodo === 'PUT') {
            // Como no TransporteCurl: alguns proxies respondem 411 sem Content-Length.
            $cabecalhos['content-length'] = '0';
        }

        try {
            // withoutRedirecting é chamado depois das opções globais do Http::globalOptions: a chamada vence.
            $resposta = $this->fabrica->getValue()->withoutRedirecting()
                ->timeout($tempoLimiteMs / 1000)
                ->withHeaders($cabecalhos)
                ->send($metodo, $url, $corpo === null ? [] : ['body' => $corpo]);
        } catch (ConnectionException | TransferException $falha) {
            // Sem $falha como anterior: a exceção do Guzzle leva o cabeçalho Authorization no rastreamento.
            throw new FalhaDeRede(self::tempoEsgotado($falha));
        }

        /** @var array<string, list<string>> $recebidosBrutos */
        $recebidosBrutos = $resposta->headers();
        $recebidos = [];
        foreach ($recebidosBrutos as $nome => $valores) {
            // Repetido: fica o último valor, como o TransporteCurl.
            $ultimo = end($valores);
            $recebidos[strtolower((string) $nome)] = $ultimo === false ? '' : $ultimo;
        }

        return new RespostaHttp($resposta->status(), $recebidos, $resposta->body());
    }

    /**
     * cURL 28 é tempo esgotado. Guzzle 7 (Laravel 12) e 8 (Laravel 13) são diferentes nas classes e no código guardado,
     * mas os dois escrevem "cURL error N" na mensagem: esse texto é o que vale.
     */
    private static function tempoEsgotado(\Throwable $falha): bool
    {
        $mensagem = $falha->getPrevious()?->getMessage() ?? $falha->getMessage();

        return str_contains($mensagem, 'cURL error 28');
    }
}
