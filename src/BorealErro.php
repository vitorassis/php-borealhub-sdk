<?php

declare(strict_types=1);

namespace Boreal;

/** Erro de uma chamada à API. Nunca encadeia a exceção anterior: ela poderia levar o token. */
final class BorealErro extends \RuntimeException
{
    public readonly int $status;
    public readonly ?string $codigo;
    /** @var string|list<string>|null */
    public readonly string|array|null $detalhe;
    public readonly string $operacao;
    public readonly ?int $tentarDeNovoEm;

    /**
     * @param string|list<string>|null $detalhe
     */
    public function __construct(
        string $mensagem,
        int $status,
        ?string $codigo,
        string $operacao,
        string|array|null $detalhe = null,
        ?int $tentarDeNovoEm = null,
    ) {
        parent::__construct($mensagem);
        $this->status = $status;
        $this->codigo = $codigo;
        $this->detalhe = $detalhe;
        $this->operacao = $operacao;
        $this->tentarDeNovoEm = $tentarDeNovoEm;
    }
}
