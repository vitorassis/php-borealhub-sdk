<?php

declare(strict_types=1);

// Gerado por npm run sdk:tipos a partir dos contratos. Não editar.

namespace Boreal\Gerado;

use Boreal\Http;

/** @internal Use Boreal\BorealChama. */
abstract class OperacoesChama
{
    protected function __construct(protected readonly Http $http)
    {
    }

    /**
     * Contatos (100 por página)
     *
     * @param array{pagina?: int, busca?: string} $consulta
     * @return array{total: int, itens: list<array{id: string, nome: string, empresa: string|null, instagram: string|null, origem: 'gostei'|'dispara'|'manual', aceitaMarketing: bool, email: string|null, telefone: string|null}>}
     */
    public function contatos(#[\SensitiveParameter] array $consulta = []): array
    {
        return $this->http->json(operacao: 'contatos', metodo: 'GET', caminho: '/v1/contatos', consulta: $consulta);
    }

    /**
     * Cadastra um contato
     *
     * @param array{nome: string, empresaId?: string, cpf?: string, dataNascimento?: string, instagram?: string} $dados
     * @return array{id: string}
     */
    public function contatoCriar(#[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'contatoCriar', metodo: 'POST', caminho: '/v1/contatos', corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Ficha de um contato
     *
     * @return array{id: string, nome: string, empresaId: string|null, empresa: string|null, cpf: string|null, dataNascimento: string|null, instagram: string|null, origens: list<array{origem: 'gostei'|'dispara', restaurante: string|null, unidade: string|null}>, negocios: list<array{id: string, nome: string, resultado: 'aberto'|'ganho'|'perdido', papel: 'principal'|'participante'}>, emails: list<array{id: string, email: string, descricao: string|null, principal: bool, aceitaMarketing: bool, aceitaMarketingEm: string|null}>, telefones: list<array{id: string, ddd: int|null, numero: string, descricao: string|null, principal: bool}>, enderecos: list<array{id: string, logradouro: string|null, numero: string|null, complemento: string|null, cep: string|null, bairro: string|null, cidade: string|null, uf: string|null, descricao: string|null, principal: bool}>, categoriaIds: list<string>, camposExtras: array<string, string>, naoGerarNegocio: bool}
     */
    public function contato(string $id): array
    {
        return $this->http->json(operacao: 'contato', metodo: 'GET', caminho: '/v1/contatos/{id}', ids: ['id' => $id]);
    }

    /**
     * Substitui o cadastro: campo omitido fica vazio
     *
     * @param array{nome: string, empresaId?: string, cpf?: string, dataNascimento?: string, instagram?: string} $dados
     * @return array{id: string}
     */
    public function contatoEditar(string $id, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'contatoEditar', metodo: 'PUT', caminho: '/v1/contatos/{id}', ids: ['id' => $id], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Empresas (100 por página)
     *
     * @param array{pagina?: int, busca?: string} $consulta
     * @return array{total: int, itens: list<array{id: string, nome: string, nomeFantasia: string|null, cnpj: string|null, contatos: int, negocios: int}>}
     */
    public function empresas(#[\SensitiveParameter] array $consulta = []): array
    {
        return $this->http->json(operacao: 'empresas', metodo: 'GET', caminho: '/v1/empresas', consulta: $consulta);
    }

    /**
     * Cadastra uma empresa
     *
     * @param array{nome: string, nomeFantasia?: string, cnpj?: string, inscricaoEstadual?: string, inscricaoMunicipal?: string} $dados
     * @return array{id: string}
     */
    public function empresaCriar(#[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'empresaCriar', metodo: 'POST', caminho: '/v1/empresas', corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Ficha de uma empresa
     *
     * @return array{id: string, nome: string, nomeFantasia: string|null, cnpj: string|null, inscricaoEstadual: string|null, inscricaoMunicipal: string|null, responsavelId: string|null, contatos: list<array{id: string, nome: string}>, negocios: list<array{id: string, nome: string, resultado: 'aberto'|'ganho'|'perdido'}>, emails: list<array{id: string, email: string, descricao: string|null, principal: bool, aceitaMarketing: bool, aceitaMarketingEm: string|null}>, telefones: list<array{id: string, ddd: int|null, numero: string, descricao: string|null, principal: bool}>, enderecos: list<array{id: string, logradouro: string|null, numero: string|null, complemento: string|null, cep: string|null, bairro: string|null, cidade: string|null, uf: string|null, descricao: string|null, principal: bool}>, categoriaIds: list<string>}
     */
    public function empresa(string $id): array
    {
        return $this->http->json(operacao: 'empresa', metodo: 'GET', caminho: '/v1/empresas/{id}', ids: ['id' => $id]);
    }

    /**
     * Substitui o cadastro: campo omitido fica vazio
     *
     * @param array{nome: string, nomeFantasia?: string, cnpj?: string, inscricaoEstadual?: string, inscricaoMunicipal?: string} $dados
     * @return array{id: string}
     */
    public function empresaEditar(string $id, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'empresaEditar', metodo: 'PUT', caminho: '/v1/empresas/{id}', ids: ['id' => $id], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Fluxos, etapas e origens de lead
     *
     * @return array{fluxos: list<array{id: string, nome: string, etapas: list<array{id: string, nome: string, ordem: int}>}>, origens: list<array{id: string, descricao: string}>}
     */
    public function fluxos(): array
    {
        return $this->http->json(operacao: 'fluxos', metodo: 'GET', caminho: '/v1/fluxos');
    }

    /**
     * Negócios de um fluxo (até 500)
     *
     * @param array{fluxoId: string, resultado?: 'aberto'|'ganho'|'perdido'|'todos'} $consulta
     * @return array{fluxo: array{id: string, nome: string}, etapas: list<array{id: string, nome: string, ordem: int}>, negocios: list<array{id: string, nome: string, etapaId: string|null, resultado: 'aberto'|'ganho'|'perdido', contato: string, empresa: string|null, previsao: string|null, responsavel: string|null, diasNaEtapa: int, proximaAtividade: array{titulo: string, fim: string|null, vencida: bool}|null}>, valores: array<string, int|float>}
     */
    public function negocios(#[\SensitiveParameter] array $consulta): array
    {
        return $this->http->json(operacao: 'negocios', metodo: 'GET', caminho: '/v1/negocios', consulta: $consulta);
    }

    /**
     * Cria um negócio
     *
     * @param array{nome: string, fluxoId: string, etapaId?: string, contatoId: string, empresaId?: string, origemId?: string, responsavelId?: string, dataFechamentoPrevista?: string} $dados
     * @return array{id: string}
     */
    public function negocioCriar(#[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'negocioCriar', metodo: 'POST', caminho: '/v1/negocios', corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Um negócio
     *
     * @return array{id: string, nome: string, resultado: 'aberto'|'ganho'|'perdido', fluxoId: string, fluxo: string, etapaId: string|null, etapa: string|null, diasNaEtapa: int, previsao: string|null, fechamento: string|null, responsavelId: string|null, contatoId: string, contato: string, empresaId: string|null, empresa: string|null, origemId: string|null, indicadoPorId: string|null, indicadoPor: string|null, etapas: list<array{id: string, nome: string, ordem: int}>, participantes: list<array{id: string, nome: string}>, anotacoes: list<array{id: string, texto: string, criadoEm: string, autor: string|null}>, atividades: list<array{id: string, tipo: 'chamada'|'mensagem'|'reuniao'|'tarefa'|'email'|'cafe_almoco_jantar'|'prazo', titulo: string, descricao: string|null, inicio: string|null, fim: string|null, prioridade: 'baixa'|'media'|'alta', responsavelId: string|null, concluidaEm: string|null, vencida: bool}>, historico: list<array{ocorridoEm: string, fluxo: string, etapa: string|null, usuario: string|null}>, valor: int|float|null, motivoPerdaId: string|null, motivoPerda: string|null, observacaoPerda: string|null}
     */
    public function negocio(string $id): array
    {
        return $this->http->json(operacao: 'negocio', metodo: 'GET', caminho: '/v1/negocios/{id}', ids: ['id' => $id]);
    }

    /**
     * Move de etapa
     *
     * @param array{etapaId: string} $dados
     * @return array{id: string}
     */
    public function negocioMover(string $id, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'negocioMover', metodo: 'PUT', caminho: '/v1/negocios/{id}/etapa', ids: ['id' => $id], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Marca como ganho ou perdido
     *
     * @param array{resultado: 'ganho'|'perdido', fluxoId?: string, etapaId?: string} $dados
     * @return array{id: string}
     */
    public function negocioResultado(string $id, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'negocioResultado', metodo: 'POST', caminho: '/v1/negocios/{id}/resultado', ids: ['id' => $id], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }
}
