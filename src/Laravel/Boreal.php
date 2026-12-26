<?php

declare(strict_types=1);

namespace Boreal\Laravel;

use Boreal\BorealArmazem;
use Boreal\BorealChama;
use Boreal\BorealDispara;
use Boreal\BorealGostei;
use Boreal\BorealHub;
use Boreal\BorealVazei;
use Illuminate\Http\Client\Factory;

/**
 * Entrega os clientes do SDK com a configuração do Laravel. O token da conta fica em invólucro nativo:
 * var_dump, dump(), print_r e var_export não o mostram.
 */
final class Boreal
{
    private readonly TransporteLaravel $transporte;
    /** @var ?\SensitiveParameterValue<string> */
    private readonly ?\SensitiveParameterValue $tokenConta;

    public function __construct(
        private readonly string $ambiente,
        #[\SensitiveParameter] ?string $tokenConta,
        Factory $fabrica,
    ) {
        $this->tokenConta = $tokenConta === null ? null : new \SensitiveParameterValue($tokenConta);
        $this->transporte = new TransporteLaravel($fabrica);
    }

    public function hub(): BorealHub
    {
        $token = $this->tokenConta?->getValue();
        if ($token === null || $token === '') {
            throw new \LogicException('BOREAL_TOKEN_CONTA não configurado: defina a variável no .env para usar o Hub.');
        }

        return new BorealHub($token, ambiente: $this->ambiente, transporte: $this->transporte);
    }

    public function armazem(#[\SensitiveParameter] string $token): BorealArmazem
    {
        return new BorealArmazem($token, ambiente: $this->ambiente, transporte: $this->transporte);
    }

    public function chama(#[\SensitiveParameter] string $token): BorealChama
    {
        return new BorealChama($token, ambiente: $this->ambiente, transporte: $this->transporte);
    }

    public function dispara(#[\SensitiveParameter] string $token): BorealDispara
    {
        return new BorealDispara($token, ambiente: $this->ambiente, transporte: $this->transporte);
    }

    public function gostei(#[\SensitiveParameter] string $token): BorealGostei
    {
        return new BorealGostei($token, ambiente: $this->ambiente, transporte: $this->transporte);
    }

    public function vazei(#[\SensitiveParameter] string $token): BorealVazei
    {
        return new BorealVazei($token, ambiente: $this->ambiente, transporte: $this->transporte);
    }
}
