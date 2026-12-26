<?php

declare(strict_types=1);

namespace Boreal\Laravel;

use Boreal\BorealWebhookErro;
use Boreal\Webhook;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Middleware `boreal.webhook`: confere a assinatura sobre o corpo bruto e entrega o evento em `boreal_evento`. */
final class ConferirWebhook
{
    /** @param \Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $segredo = config('boreal.webhook_segredo');
        // Sem segredo, nenhuma assinatura confere: a falha de configuração é um erro, não um 401.
        if (!is_string($segredo) || $segredo === '') {
            throw new \LogicException('BOREAL_WEBHOOK_SEGREDO não configurado: defina a variável no .env. Sem ela, nenhum webhook passa.');
        }

        $assinaturas = $request->headers->all('Boreal-Assinatura');
        if (count($assinaturas) > 1) {
            return new Response('Não autorizado.', 401);
        }
        try {
            $evento = Webhook::verificar($request->getContent(), $assinaturas[0] ?? null, $segredo);
        } catch (BorealWebhookErro) {
            // Resposta genérica: não diz qual conferência falhou.
            return new Response('Não autorizado.', 401);
        }

        $request->attributes->set('boreal_evento', $evento);

        return $next($request);
    }
}
