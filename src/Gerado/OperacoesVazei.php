<?php

declare(strict_types=1);

// Gerado por npm run sdk:tipos a partir dos contratos. Não editar.

namespace Boreal\Gerado;

use Boreal\Http;

/** @internal Use Boreal\BorealVazei. */
abstract class OperacoesVazei
{
    protected function __construct(protected readonly Http $http)
    {
    }

    /**
     * Configuração da loja
     *
     * @return array{nome: string, endereco: string|null, visivel: bool, aceita_dinheiro: bool, tempo_sem_pedido_min: int, max_parcelas: int, parcela_minima_centavos: int, limite_sem_historico_centavos: int|null}|null
     */
    public function loja(): ?array
    {
        return $this->http->json(operacao: 'loja', metodo: 'GET', caminho: '/v1/loja', nulo: true);
    }

    /**
     * Substitui a configuração da loja
     *
     * @param array{nome: string, endereco?: string, visivel: bool, tempoSemPedidoMin: int, maxParcelas: int, parcelaMinimaCentavos: int, limiteSemHistoricoCentavos?: int|null} $dados
     * @return array{nome: string, endereco: string|null, visivel: bool, aceita_dinheiro: bool, tempo_sem_pedido_min: int, max_parcelas: int, parcela_minima_centavos: int, limite_sem_historico_centavos: int|null}
     */
    public function lojaEditar(#[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'lojaEditar', metodo: 'PUT', caminho: '/v1/loja', corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Comandas da loja, mais recentes primeiro
     *
     * @param array{status?: 'aberta'|'fechada'} $consulta
     * @return list<array{id: string, status: 'aberta'|'fechada', rotulo: string|null, aberta_em: string, fechada_em: string|null, motivo_fechamento: 'cliente'|'caixa'|'inatividade'|'localizacao'|null, cliente_nome: string|null, cliente_score: array{faixa: 'novo'|'bom'|'atencao'|'risco', score: int|null, pagas_em_dia: int, pagas_com_atraso: int, recusas: int, calotes: int, pix_vencidos: int, sem_sai: int}, total_centavos: int, dinheiro_pedido_em: string|null, mesa_pessoas: int, cobranca_status: 'pendente'|'paga'|'recusada'|'estornada'|'contestada'|null, cobranca: array{id: string, forma: 'pix'|'credito'|'parcelado'|'dinheiro'|'vale', bandeira_vale: string|null, parcelas: int, taxa_bp: int, taxa_antecipada_bp: int, taxa_centavos: int, recusas: int, desconto_centavos: int, antecipada: bool, recebe_em: string|null}|null}>
     */
    public function comandas(#[\SensitiveParameter] array $consulta = []): array
    {
        return $this->http->json(operacao: 'comandas', metodo: 'GET', caminho: '/v1/comandas', consulta: $consulta);
    }

    /**
     * Abre a comanda com o código do QR que o cliente mostra (vale uma vez, por 10 min) e, se quiser, já com o rótulo interno
     *
     * @param array{codigo: string, rotulo?: string} $dados
     * @return array{id: string}
     */
    public function comandaAbrir(#[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'comandaAbrir', metodo: 'POST', caminho: '/v1/comandas', corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Comanda com itens, divisões, pessoas da mesa e cobrança
     *
     * @return array{id: string, status: 'aberta'|'fechada', rotulo: string|null, aberta_em: string, fechada_em: string|null, motivo_fechamento: 'cliente'|'caixa'|'inatividade'|'localizacao'|null, cliente_nome: string|null, cliente_score: array{faixa: 'novo'|'bom'|'atencao'|'risco', score: int|null, pagas_em_dia: int, pagas_com_atraso: int, recusas: int, calotes: int, pix_vencidos: int, sem_sai: int}, total_centavos: int, dinheiro_pedido_em: string|null, aceita_dinheiro: bool, limite_centavos: int|null, ultimo_lancamento_em: string, mesa: list<array{comanda_id: string, nome: string|null, eu: bool}>, lancamentos: list<array{id: string, descricao: string, quantidade: int, valor_unitario_centavos: int, parte_centavos: int, lancado_em: string, cancelado: bool, cancelado_em: string|null, motivo_cancelamento: string|null, compartilhado: bool, dividido_por: int, da_comanda: bool, travado: bool, pessoas: list<string|null>, movimentos: list<array{acao: 'compartilhou'|'voltou', em: string, por: string|null}>}>, cobranca: array{id: string, status: 'pendente'|'paga'|'recusada'|'estornada'|'contestada', forma: 'pix'|'credito'|'parcelado'|'dinheiro'|'vale', bandeira_vale: string|null, parcelas: int, valor_centavos: int, taxa_boreal_centavos: int, recusas: int, criado_em: string, paga_em: string|null, pix_vence_em: string|null, estorno_pedido_em: string|null, estornada_em: string|null, estorno_motivo: string|null, estorno_erro: string|null, contestada_em: string|null}|null}
     */
    public function comanda(string $id): array
    {
        return $this->http->json(operacao: 'comanda', metodo: 'GET', caminho: '/v1/comandas/{id}', ids: ['id' => $id]);
    }

    /**
     * Busca as comandas da loja pelo CPF do cliente; só acha quem cadastrou o CPF no Vazei. Não pede Idempotency-Key. Até 120 buscas por loja a cada 10 min
     *
     * @param array{cpf: string, status?: 'aberta'|'fechada'} $dados
     * @return list<array{id: string, status: 'aberta'|'fechada', rotulo: string|null, aberta_em: string, fechada_em: string|null, motivo_fechamento: 'cliente'|'caixa'|'inatividade'|'localizacao'|null, cliente_nome: string|null, cliente_score: array{faixa: 'novo'|'bom'|'atencao'|'risco', score: int|null, pagas_em_dia: int, pagas_com_atraso: int, recusas: int, calotes: int, pix_vencidos: int, sem_sai: int}, total_centavos: int, dinheiro_pedido_em: string|null, mesa_pessoas: int, cobranca_status: 'pendente'|'paga'|'recusada'|'estornada'|'contestada'|null, cobranca: array{id: string, forma: 'pix'|'credito'|'parcelado'|'dinheiro'|'vale', bandeira_vale: string|null, parcelas: int, taxa_bp: int, taxa_antecipada_bp: int, taxa_centavos: int, recusas: int, desconto_centavos: int, antecipada: bool, recebe_em: string|null}|null}>
     */
    public function comandaBuscar(#[\SensitiveParameter] array $dados): array
    {
        return $this->http->json(operacao: 'comandaBuscar', metodo: 'POST', caminho: '/v1/comandas/buscar', corpo: $dados);
    }

    /**
     * Pede ao cliente, pelo CPF, autorização para abrir a comanda. Vale 3 min; repetir cancela a anterior. A resposta é igual para CPF sem cadastro. Até 5 por CPF e 60 por loja a cada 10 min
     *
     * @param array{cpf: string, rotulo?: string} $dados
     * @return array{id: string, status: 'pendente'|'autorizada'|'recusada'|'expirada'|'cancelada', expira_em: string, automatica: bool, comanda_id: string|null}
     */
    public function solicitacaoCriar(#[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'solicitacaoCriar', metodo: 'POST', caminho: '/v1/comandas/solicitacoes', corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Situação da solicitação. Consulte a cada 3 s e não libere consumo enquanto estiver pendente
     *
     * @return array{id: string, status: 'pendente'|'autorizada'|'recusada'|'expirada'|'cancelada', expira_em: string, automatica: bool, comanda_id: string|null}
     */
    public function solicitacao(string $id): array
    {
        return $this->http->json(operacao: 'solicitacao', metodo: 'GET', caminho: '/v1/comandas/solicitacoes/{id}', ids: ['id' => $id]);
    }

    /**
     * Cancela a solicitação pendente; se já foi respondida, devolve a situação atual
     *
     * @return array{id: string, status: 'pendente'|'autorizada'|'recusada'|'expirada'|'cancelada', expira_em: string, automatica: bool, comanda_id: string|null}
     */
    public function solicitacaoCancelar(string $id, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'solicitacaoCancelar', metodo: 'POST', caminho: '/v1/comandas/solicitacoes/{id}/cancelar', ids: ['id' => $id], chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Troca o rótulo interno. O cliente não vê. Vazio apaga
     *
     * @param array{rotulo: string} $dados
     * @return array{id: string}
     */
    public function comandaRotulo(string $id, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'comandaRotulo', metodo: 'PUT', caminho: '/v1/comandas/{id}/rotulo', ids: ['id' => $id], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Lança um item. compartilhar divide entre as pessoas da mesa
     *
     * @param array{descricao: string, quantidade: int, valorUnitarioCentavos: int, compartilhar?: bool} $dados
     * @return array{id: string}
     */
    public function lancamentoCriar(string $id, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'lancamentoCriar', metodo: 'POST', caminho: '/v1/comandas/{id}/lancamentos', ids: ['id' => $id], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Junta à mesa da comanda a pessoa do QR (abre a comanda dela se preciso)
     *
     * @param array{codigo: string} $dados
     * @return array{id: string}
     */
    public function mesaJuntar(string $id, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'mesaJuntar', metodo: 'POST', caminho: '/v1/comandas/{id}/mesa', ids: ['id' => $id], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Tira a comanda da mesa; o que já foi dividido continua dividido
     *
     * @return array{id: string}
     */
    public function mesaSeparar(string $id, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'mesaSeparar', metodo: 'POST', caminho: '/v1/comandas/{id}/separar', ids: ['id' => $id], chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Divide o item entre a mesa ou volta para quem pediu
     *
     * @param array{compartilhar: bool} $dados
     * @return array{id: string}
     */
    public function lancamentoDividir(string $id, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'lancamentoDividir', metodo: 'PUT', caminho: '/v1/lancamentos/{id}/divisao', ids: ['id' => $id], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Cancela um item com motivo
     *
     * @param array{motivo: string} $dados
     * @return array{id: string}
     */
    public function lancamentoCancelar(string $id, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'lancamentoCancelar', metodo: 'POST', caminho: '/v1/lancamentos/{id}/cancelar', ids: ['id' => $id], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Fecha a comanda e cobra o cartão salvo do cliente
     *
     * @return array{id: string, cobrancaId: string}
     */
    public function comandaFechar(string $id, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'comandaFechar', metodo: 'POST', caminho: '/v1/comandas/{id}/fechar', ids: ['id' => $id], chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Itens já lançados na loja, para sugerir na digitação
     *
     * @return list<string>
     */
    public function descricoes(): array
    {
        return $this->http->json(operacao: 'descricoes', metodo: 'GET', caminho: '/v1/descricoes');
    }

    /**
     * Situação da conta de recebimentos e do último saque
     *
     * @return array{ativa: bool, status?: mixed, criado_em?: string|null, documento?: string|null, ultimo_saque_em?: string|null, saque_pedido_em?: string|null}
     */
    public function recebimentos(): array
    {
        return $this->http->json(operacao: 'recebimentos', metodo: 'GET', caminho: '/v1/recebimentos');
    }

    /**
     * Pede o saque de todo o saldo para a chave Pix do CPF/CNPJ da conta
     *
     * @return array{pedido: bool}
     */
    public function saquePedir(string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'saquePedir', metodo: 'POST', caminho: '/v1/recebimentos/saque', chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Pede o estorno total de uma cobrança paga no cartão ou no Pix; o resultado aparece no status da cobrança
     *
     * @param array{motivo: string} $dados
     * @return array{id: string}
     */
    public function cobrancaEstornar(string $id, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'cobrancaEstornar', metodo: 'POST', caminho: '/v1/cobrancas/{id}/estornar', ids: ['id' => $id], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }
}
