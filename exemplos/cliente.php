<?php

declare(strict_types=1);

// Começo rápido para clientes: uma leitura e um envio com chave, com o token gerado no Hub.
// RegistroDeChaves está em parceiro.php. Carregue esse arquivo, ou o autoload do seu projeto, antes deste.

use Boreal\BorealDispara;
use Boreal\Laravel\Boreal;

/**
 * @return array{respostas: list<array<string, mixed>>}
 */
function primeiraChamadaCliente(string $tokenDoUsuario, string $contatoId, RegistroDeChaves $registro): array
{
    // Leitura: as últimas respostas recebidas.
    $dispara = new BorealDispara(token: $tokenDoUsuario);
    $respostas = $dispara->listarRespostas(['limite' => 5]);

    // Escrita: envio com chave. A chave vem do registro (veja Chaves de idempotência).
    $chave = $registro->chavePara('solicitarEnvio', 'teste-inicial');
    $dispara->solicitarEnvio(
        ['canais' => ['whatsapp'], 'mensagem' => 'boas-vindas', 'contatos' => [$contatoId]],
        chaveIdempotencia: $chave,
    );

    return $respostas;
}

/**
 * Mesma leitura, com o Laravel: o container monta o cliente com a configuração do .env.
 *
 * @return array{respostas: list<array<string, mixed>>}
 */
function primeiraLeituraLaravel(string $tokenDoUsuario): array
{
    $dispara = app(Boreal::class)->dispara($tokenDoUsuario);
    $respostas = $dispara->listarRespostas(['limite' => 5]);

    return $respostas;
}
