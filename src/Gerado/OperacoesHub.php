<?php

declare(strict_types=1);

// Gerado por npm run sdk:tipos a partir dos contratos. Não editar.

namespace Boreal\Gerado;

use Boreal\Http;

/** @internal Use Boreal\BorealHub. */
abstract class OperacoesHub
{
    protected function __construct(protected readonly Http $http)
    {
    }

    /**
     * Listar licenças da conta com os sistemas de cada uma
     *
     * @param array{limite?: int} $consulta
     * @return list<array{id: string, rotulo: string|null, status: string, referencia_externa: string|null, criada_em: string, sistemas: list<array{id: string, slug: string, nome: string}>}>
     */
    public function listarLicencasDaConta(#[\SensitiveParameter] array $consulta = []): array
    {
        return $this->http->json(operacao: 'listarLicencasDaConta', metodo: 'GET', caminho: '/v1/licencas', consulta: $consulta);
    }

    /**
     * Criar licença do cliente
     *
     * @param array{referencia_externa: string, rotulo: string, limite_conexoes?: int, email_contratante?: string} $dados
     * @return array{id: string, rotulo: string|null, status: string, contratante?: 'recebido'}
     */
    public function criarLicenca(#[\SensitiveParameter] array $dados): array
    {
        return $this->http->json(operacao: 'criarLicenca', metodo: 'POST', caminho: '/v1/licencas', corpo: $dados);
    }

    /**
     * Emitir token de API de um sistema da licença
     *
     * @param array{rotulo: string, validade: bool, escopo: list<string>} $dados
     * @return array{id: string, segredo: string, sistema: string, sistema_id: string, rotulo: string, validade: bool, escopo: list<string>}
     */
    public function emitirTokenDoSistemaDaLicenca(string $id, string $sistema, #[\SensitiveParameter] array $dados): array
    {
        return $this->http->json(operacao: 'emitirTokenDoSistemaDaLicenca', metodo: 'POST', caminho: '/v1/licencas/{id}/sistemas/{sistema}/tokens', ids: ['id' => $id, 'sistema' => $sistema], corpo: $dados);
    }

    /**
     * Conceder perfil a um usuário da licença
     *
     * @param array{sistema: string, email: string, perfil: string, extras?: array<string, string|bool>, convidar?: bool, nome?: string} $dados
     * @return array{permissao_id: string, sistema: string, perfil: string, status: 'OK'|'JA_VINCULADO', numero_pre_cadastrado: bool, convite?: 'enviado'|'falhou'|'nao_enviado'}
     */
    public function concederAcessoDaLicenca(string $id, #[\SensitiveParameter] array $dados): array
    {
        return $this->http->json(operacao: 'concederAcessoDaLicenca', metodo: 'POST', caminho: '/v1/licencas/{id}/permissoes', ids: ['id' => $id], corpo: $dados, mapas: ['extras']);
    }

    /**
     * Emitir token de API do próprio usuário
     *
     * @param array{sistema: string, rotulo: string, validade: bool, escopo: list<string>} $dados
     * @return array{id: string, segredo: string, sistema: string, sistema_id: string, permissao_id: string, rotulo: string, validade: bool, escopo: list<string>}
     */
    public function emitirTokenDoUsuarioDaLicenca(string $id, string $permissao, #[\SensitiveParameter] array $dados): array
    {
        return $this->http->json(operacao: 'emitirTokenDoUsuarioDaLicenca', metodo: 'POST', caminho: '/v1/licencas/{id}/permissoes/{permissao}/tokens', ids: ['id' => $id, 'permissao' => $permissao], corpo: $dados);
    }

    /**
     * Consultar licença e conexões ativas
     *
     * @return array{id: string, rotulo: string|null, status: string, conexoes: list<array{id: string, rotulo: string|null, vendedor_externo_id: string|null, estado: string|null, criada_em: string}>}
     */
    public function lerLicenca(string $id): array
    {
        return $this->http->json(operacao: 'lerLicenca', metodo: 'GET', caminho: '/v1/licencas/{id}', ids: ['id' => $id]);
    }

    /**
     * Cancelar licença
     *
     * @return array{id: string, acesso_ate: string|null}
     */
    public function cancelarLicenca(string $id): array
    {
        return $this->http->json(operacao: 'cancelarLicenca', metodo: 'POST', caminho: '/v1/licencas/{id}/cancelar', ids: ['id' => $id]);
    }

    /**
     * Listar chaves da licença
     *
     * @return list<array{id: string, rotulo: string, validade: bool, criada_em: string, expira_em: string|null, revogada_em: string|null}>
     */
    public function listarChavesDaLicenca(string $id): array
    {
        return $this->http->json(operacao: 'listarChavesDaLicenca', metodo: 'GET', caminho: '/v1/licencas/{id}/chaves', ids: ['id' => $id]);
    }

    /**
     * Emitir chave de disparo
     *
     * @param array{rotulo: string, validade: bool, escopo: list<'dispara_gerir_contatos'|'dispara_autorizar_disparos'|'dispara_ver_respostas'>} $dados
     * @return array{id: string, segredo: string, rotulo: string, validade: bool, escopo: list<string>}
     */
    public function emitirChaveDaLicenca(string $id, #[\SensitiveParameter] array $dados): array
    {
        return $this->http->json(operacao: 'emitirChaveDaLicenca', metodo: 'POST', caminho: '/v1/licencas/{id}/chaves', ids: ['id' => $id], corpo: $dados);
    }

    /**
     * Revogar chave
     */
    public function revogarChaveDaLicenca(string $id, string $chaveId): void
    {
        $this->http->vazio(operacao: 'revogarChaveDaLicenca', metodo: 'DELETE', caminho: '/v1/licencas/{id}/chaves/{chave_id}', ids: ['id' => $id, 'chave_id' => $chaveId]);
    }

    /**
     * Renovar chave com validade
     *
     * @return array{id: string, segredo: string}
     */
    public function renovarChaveDaLicenca(string $id, string $chaveId): array
    {
        return $this->http->json(operacao: 'renovarChaveDaLicenca', metodo: 'POST', caminho: '/v1/licencas/{id}/chaves/{chave_id}/renovar', ids: ['id' => $id, 'chave_id' => $chaveId]);
    }

    /**
     * Definir URL e segredo do webhook
     *
     * @param array{url: string, segredo: string} $dados
     * @return array{url: string, atualizado_em: string}
     */
    public function definirWebhookDoParceiro(#[\SensitiveParameter] array $dados): array
    {
        return $this->http->json(operacao: 'definirWebhookDoParceiro', metodo: 'PUT', caminho: '/v1/webhook', corpo: $dados);
    }

    /**
     * Faturamento por licença no mês
     *
     * @param array{periodo: string} $consulta
     * @return list<array{licenca_id: string, tipo: 'CONEXAO'|'ENVIO'|'PLANO', quantidade: int, total_centavos: int}>
     */
    public function lerFaturamentoDoParceiro(#[\SensitiveParameter] array $consulta): array
    {
        return $this->http->json(operacao: 'lerFaturamentoDoParceiro', metodo: 'GET', caminho: '/v1/faturamento', consulta: $consulta);
    }

    /**
     * Sistemas cadastrados
     *
     * @return array{sistemas: list<array{id: string, nome: string, slug: string}>}
     */
    public function listarSistemasDoParceiro(): array
    {
        return $this->http->json(operacao: 'listarSistemasDoParceiro', metodo: 'GET', caminho: '/v1/sistemas');
    }

    /**
     * Planos mensais de um sistema
     *
     * @return array{planos: list<array{id: string, nome: string, valor_centavos: int}>}
     */
    public function listarPlanosDoSistema(string $sistemaId): array
    {
        return $this->http->json(operacao: 'listarPlanosDoSistema', metodo: 'GET', caminho: '/v1/planos/{sistema_id}', ids: ['sistema_id' => $sistemaId]);
    }

    /**
     * Contratar plano da licença
     *
     * @param array{preco_id: string} $dados
     * @return array{licenca_id: string, sistema_id: string, preco_id: string, valor_centavos: int}
     */
    public function contratarPlanoDaLicenca(string $id, #[\SensitiveParameter] array $dados): array
    {
        return $this->http->json(operacao: 'contratarPlanoDaLicenca', metodo: 'POST', caminho: '/v1/licencas/{id}/plano', ids: ['id' => $id], corpo: $dados);
    }

    /**
     * Cobranças em aberto
     *
     * @return array{pendencias: list<array{id: string, tipo: 'CICLO'|'RECUPERACAO', periodo: string, valor_centavos: int, situacao: 'ABERTA'|'PENDENTE'|'FALHOU'|'ENCERRADA', tentativas: int, motivo_falha?: string|null}>}
     */
    public function listarPendenciasDoParceiro(): array
    {
        return $this->http->json(operacao: 'listarPendenciasDoParceiro', metodo: 'GET', caminho: '/v1/faturamento/pendencias');
    }

    /**
     * Eventos de gestão da conta
     *
     * @param array{licenca?: string, limite?: int} $consulta
     * @return list<array{acao: string, licenca_id?: string|null, token_conta_id?: string|null, chave_id?: string|null, antes?: mixed, depois?: mixed, criado_em: string}>
     */
    public function listarAuditoria(#[\SensitiveParameter] array $consulta = []): array
    {
        return $this->http->json(operacao: 'listarAuditoria', metodo: 'GET', caminho: '/v1/auditoria', consulta: $consulta);
    }
}
