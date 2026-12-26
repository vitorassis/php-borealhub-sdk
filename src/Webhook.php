<?php

declare(strict_types=1);

namespace Boreal;

use Boreal\Gerado\OperacoesDispara;

/**
 * Confere a assinatura do webhook do Dispara. Espelha sdks/node/src/webhook.ts.
 *
 * @phpstan-import-type EventoDispara from OperacoesDispara
 */
final class Webhook
{
    private const TOLERANCIA_S = 300;

    /**
     * `corpo` precisa ser o texto bruto recebido: JSON lido e reescrito invalida a assinatura.
     *
     * @return EventoDispara
     *
     * @throws BorealWebhookErro
     */
    public static function verificar(#[\SensitiveParameter] string $corpo, #[\SensitiveParameter] ?string $assinatura, #[\SensitiveParameter] string $segredo): array
    {
        return self::verificarEm(time(), $corpo, $assinatura, $segredo);
    }

    /**
     * Relógio injetado para teste.
     *
     * @internal
     *
     * @return EventoDispara
     *
     * @throws BorealWebhookErro
     */
    public static function verificarEm(int $agora, #[\SensitiveParameter] string $corpo, #[\SensitiveParameter] ?string $assinatura, #[\SensitiveParameter] string $segredo): array
    {
        // Sem segredo, qualquer assinatura calculada com a string vazia confere. Espaços também são recusados.
        if (trim($segredo) === '') {
            throw new \InvalidArgumentException('segredo do webhook não pode ser vazio');
        }
        $cabecalho = $assinatura === null ? null : self::lerCabecalho($assinatura);
        if ($cabecalho === null) {
            throw new BorealWebhookErro('assinatura_ausente');
        }

        // t fica como veio: a assinatura é calculada sobre o texto recebido, não sobre o número.
        $esperada = hash_hmac('sha256', $cabecalho['t'] . '.' . $corpo, $segredo);
        if (!hash_equals($esperada, $cabecalho['v1'])) {
            throw new BorealWebhookErro('assinatura_invalida');
        }
        if (abs($agora - (int) $cabecalho['t']) > self::TOLERANCIA_S) {
            throw new BorealWebhookErro('horario_vencido');
        }

        // Objeto e lista vazia não se confundem: só o objeto é evento.
        if (!json_decode($corpo) instanceof \stdClass) {
            throw new BorealWebhookErro('corpo_invalido');
        }
        /** @var EventoDispara $evento */
        $evento = json_decode($corpo, true, 512, JSON_THROW_ON_ERROR);

        return $evento;
    }

    /**
     * Lê t e v1 de "t=<segundos>,v1=<hex>". Sem t inteiro ou sem v1, não há assinatura utilizável.
     *
     * @return array{t: string, v1: string}|null
     */
    private static function lerCabecalho(#[\SensitiveParameter] string $cabecalho): ?array
    {
        $t = null;
        $v1 = null;
        foreach (explode(',', $cabecalho) as $parte) {
            $i = strpos($parte, '=');
            if ($i === false) {
                continue;
            }
            $nome = trim(substr($parte, 0, $i));
            $valor = trim(substr($parte, $i + 1));
            if ($nome === 't' && $t === null) {
                $t = $valor;
            }
            if ($nome === 'v1' && $v1 === null) {
                $v1 = $valor;
            }
        }
        if ($t === null || $v1 === null || preg_match('/^\d+\z/', $t) !== 1) {
            return null;
        }

        return ['t' => $t, 'v1' => $v1];
    }
}
