<?php

declare(strict_types=1);

namespace Boreal;

final class TransporteCurl implements Transporte
{
    public function enviar(string $metodo, #[\SensitiveParameter] string $url, #[\SensitiveParameter] array $cabecalhos, #[\SensitiveParameter] ?string $corpo, int $tempoLimiteMs): RespostaHttp
    {
        if ($metodo === '') {
            throw new \InvalidArgumentException('método HTTP vazio');
        }
        // Zero no cURL é sem limite de tempo.
        if ($tempoLimiteMs <= 0) {
            throw new \InvalidArgumentException('tempoLimiteMs precisa ser positivo');
        }
        $ch = curl_init($url);
        if ($ch === false) {
            throw new FalhaDeRede();
        }

        $linhas = [];
        foreach ($cabecalhos as $nome => $valor) {
            $linhas[] = "{$nome}: {$valor}";
        }
        // Sem corpo, POST e PUT precisam de Content-Length: 0 (alguns proxies respondem 411).
        if ($corpo === null && ($metodo === 'POST' || $metodo === 'PUT')) {
            $linhas[] = 'Content-Length: 0';
        }

        $recebidos = [];
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $metodo);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $linhas);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        // Redirecionamento não é seguido: o destino não recebe o token.
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
        curl_setopt($ch, CURLOPT_REDIR_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, $tempoLimiteMs);
        curl_setopt($ch, CURLOPT_HEADERFUNCTION, static function ($_ch, string $linha) use (&$recebidos): int {
            if (str_starts_with($linha, 'HTTP/')) {
                $recebidos = [];
            } elseif (str_contains($linha, ':')) {
                [$nome, $valor] = explode(':', $linha, 2);
                $recebidos[strtolower(trim($nome))] = trim($valor);
            }

            return strlen($linha);
        });
        if ($corpo !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $corpo);
        }

        $texto = curl_exec($ch);
        if (!is_string($texto)) {
            throw new FalhaDeRede(curl_errno($ch) === CURLE_OPERATION_TIMEDOUT);
        }

        return new RespostaHttp((int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), $recebidos, $texto);
    }
}
