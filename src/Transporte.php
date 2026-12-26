<?php

declare(strict_types=1);

namespace Boreal;

interface Transporte
{
    /**
     * @param array<string, string> $cabecalhos
     *
     * @throws FalhaDeRede
     */
    public function enviar(string $metodo, #[\SensitiveParameter] string $url, #[\SensitiveParameter] array $cabecalhos, #[\SensitiveParameter] ?string $corpo, int $tempoLimiteMs): RespostaHttp;
}
