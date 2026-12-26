<?php

declare(strict_types=1);

// Gerado por npm run sdk:tipos a partir dos contratos. Não editar.

namespace Boreal\Gerado;

use Boreal\Http;

/**
 * @internal Use Boreal\BorealGostei.
 * @phpstan-type Cliente array{id: string, nome: string, email: string|null, telefone: string, marketing_email: bool}
 */
abstract class OperacoesGostei
{
    protected function __construct(protected readonly Http $http)
    {
    }

    /**
     * Consultar a filial da licença
     *
     * @return array{restaurantes: list<array{id: string, nome: string, unidades: list<array{id: string, nome: string, ativo: bool}>}>}
     */
    public function listarUnidades(): array
    {
        return $this->http->json(operacao: 'listarUnidades', metodo: 'GET', caminho: '/v1/unidades');
    }

    /**
     * Exportar clientes
     *
     * @param array{unidade_id?: string, cursor?: string, limite?: int} $consulta
     * @return array{clientes: list<Cliente>, proximo_cursor: string|null}
     */
    public function exportarClientes(#[\SensitiveParameter] array $consulta = []): array
    {
        return $this->http->json(operacao: 'exportarClientes', metodo: 'GET', caminho: '/v1/clientes', consulta: $consulta);
    }

    /**
     * Importar clientes
     *
     * @param array{unidade_id?: string, clientes: list<array{nome: string, email?: string|null, telefone: string}>} $dados
     * @return array{inseridos: int, existentes: int}
     */
    public function importarClientes(#[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'importarClientes', metodo: 'POST', caminho: '/v1/clientes', corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }
}
