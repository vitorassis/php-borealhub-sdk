<?php

declare(strict_types=1);

// Exemplo da integração com o Laravel: pedido, início do envio, job de envio, controller do webhook
// e job de processamento de eventos. Os nomes são do parceiro, não do pacote.
// Use o namespace do seu projeto no lugar de Exemplos\Laravel.

namespace Exemplos\Laravel;

use Boreal\Laravel\Boreal;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

/** Cofre de segredos do parceiro: o token do usuário nunca vai para a fila. */
interface CofreDeTokens
{
    public function tokenDoUsuario(string $pedidoId): string;
}

/** Loja do Vazei. O token da loja fica cifrado no banco. */
final class LojaVazei extends Model
{
    protected $fillable = ['nome', 'token_loja'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['token_loja' => 'encrypted'];
    }
}

/**
 * Pedido de boas-vindas. A coluna chave_envio guarda a chave de idempotência do envio.
 *
 * @property int $id
 * @property int $contato_id
 * @property ?string $chave_envio
 */
final class PedidoBoasVindas extends Model
{
    protected $fillable = ['contato_id', 'chave_envio'];
}

/**
 * Envio de boas-vindas em fila. A chave chega pronta: foi gravada no pedido antes do despacho.
 * Com a mesma chave, a repetição do job não cria um segundo envio.
 */
final class EnviarBoasVindas implements ShouldQueue
{
    use Dispatchable;
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly string $pedidoId,
        public readonly string $contatoId,
        public readonly string $chaveIdempotencia,
    ) {
    }

    public function handle(Boreal $boreal, CofreDeTokens $cofre): void
    {
        $dispara = $boreal->dispara($cofre->tokenDoUsuario($this->pedidoId));
        $dispara->solicitarEnvio(
            ['canais' => ['whatsapp'], 'mensagem' => 'boas-vindas', 'contatos' => [$this->contatoId]],
            chaveIdempotencia: $this->chaveIdempotencia,
        );
    }
}

/** Lê ou grava a chave no pedido e só depois despacha o job. */
final class IniciarBoasVindas
{
    public static function para(PedidoBoasVindas $pedido): void
    {
        // Lê a chave já gravada no pedido; só cria e grava se ainda não existir. Repetir o despacho usa a mesma chave.
        $pedido->chave_envio ??= 'pedido-' . $pedido->id;
        $pedido->save();

        EnviarBoasVindas::dispatch((string) $pedido->id, (string) $pedido->contato_id, (string) $pedido->chave_envio);
    }
}

/**
 * Processa um evento do Dispara já verificado. Aqui entra o seu código: abrir a conversa,
 * avisar o atendente, gravar a resposta. O evento chega como array, com os campos da API.
 */
final class ProcessarEventoBoreal implements ShouldQueue
{
    use Dispatchable;
    use Queueable;

    public int $tries = 3;

    /** @param array<string, mixed> $evento */
    public function __construct(public readonly array $evento)
    {
    }

    public function handle(): void
    {
        // Confira o tipo antes de ler os outros campos: tipo novo chega com assinatura válida.
        if (($this->evento['evento'] ?? null) === 'mensagem_recebida') {
            // Seu código para mensagem recebida.
            return;
        }

        if (($this->evento['evento'] ?? null) === 'canal_em_espera') {
            // Seu código para canal em espera. proximo_canal nulo: não há próximo canal.
            return;
        }
    }
}

/**
 * Recebe o webhook do Dispara. O middleware `boreal.webhook` já conferiu a assinatura e
 * deixou o evento em `boreal_evento`.
 */
final class ControladorWebhookBoreal
{
    public function __invoke(Request $request): JsonResponse
    {
        $evento = $request->attributes->get('boreal_evento');
        // O middleware sempre deixa o evento; sem ele, algo na rota está errado.
        if (!is_array($evento) || !is_string($evento['id'] ?? null)) {
            return response()->json(['erro' => 'evento_ausente'], 500);
        }

        // O Dispara reenvia o mesmo evento em falhas. Cache::add grava só se a chave ainda não existe,
        // então a segunda entrega não vai para a fila de novo.
        $chave = 'boreal:evento:' . $evento['id'];
        if (!Cache::add($chave, true, now()->addDays(7))) {
            return response()->json(['ok' => true]);
        }

        try {
            ProcessarEventoBoreal::dispatch($evento);
        } catch (Throwable $erro) {
            // Sem o job na fila, a marca sai: a resposta de erro faz o Dispara reenviar o evento.
            Cache::forget($chave);
            throw $erro;
        }

        return response()->json(['ok' => true]);
    }
}
