<?php

declare(strict_types=1);

namespace Boreal;

/** Falha de transporte antes de haver resposta. Não vaza ao usuário: o Http a converte em BorealErro. */
final class FalhaDeRede extends \RuntimeException
{
    public function __construct(public readonly bool $tempoEsgotado = false)
    {
        parent::__construct('Falha de rede na chamada à API Boreal');
    }
}
