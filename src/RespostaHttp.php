<?php

declare(strict_types=1);

namespace Boreal;

final readonly class RespostaHttp
{
    /**
     * @param array<string, string> $cabecalhos nomes em minúsculas
     */
    public function __construct(
        public int $status,
        public array $cabecalhos,
        public string $corpo,
    ) {
    }
}
