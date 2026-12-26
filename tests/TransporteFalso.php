<?php

declare(strict_types=1);

namespace Boreal\Tests;

use Boreal\FalhaDeRede;
use Boreal\RespostaHttp;
use Boreal\Transporte;

/** Transporte de teste: devolve a fila de respostas ou falhas, e guarda as chamadas. */
final class TransporteFalso implements Transporte
{
    /** @var list<array{metodo: string, url: string, cabecalhos: array<string, string>, corpo: ?string, tempoLimiteMs: int}> */
    public array $chamadas = [];

    /** @param list<RespostaHttp|FalhaDeRede> $fila */
    public function __construct(private array $fila = [])
    {
    }

    public function enviar(string $metodo, string $url, array $cabecalhos, ?string $corpo, int $tempoLimiteMs): RespostaHttp
    {
        $this->chamadas[] = ['metodo' => $metodo, 'url' => $url, 'cabecalhos' => $cabecalhos, 'corpo' => $corpo, 'tempoLimiteMs' => $tempoLimiteMs];
        $proxima = array_shift($this->fila);
        if ($proxima === null) {
            throw new \LogicException('transporte falso sem resposta');
        }
        if ($proxima instanceof FalhaDeRede) {
            throw $proxima;
        }

        return $proxima;
    }
}
