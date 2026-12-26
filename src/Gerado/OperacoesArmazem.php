<?php

declare(strict_types=1);

// Gerado por npm run sdk:tipos a partir dos contratos. Não editar.

namespace Boreal\Gerado;

use Boreal\Http;

/** @internal Use Boreal\BorealArmazem. */
abstract class OperacoesArmazem
{
    protected function __construct(protected readonly Http $http)
    {
    }

    /**
     * Estabelecimentos
     *
     * @param array{pagina?: int} $consulta
     * @return array{total: int, itens: list<array{id: string, nome: string, cnpj: string|null, razaoSocial: string|null, regimeTributario: 'MEI'|'SIMPLES'|'SIMPLES_EXCESSO'|'PRESUMIDO'|'REAL'|'NORMAL'|null, uf: string|null, inscricaoEstadual: string|null, municipio: string|null, endereco: string|null, ativo: bool}>}
     */
    public function lojas(#[\SensitiveParameter] array $consulta = []): array
    {
        return $this->http->json(operacao: 'lojas', metodo: 'GET', caminho: '/v1/lojas', consulta: $consulta);
    }

    /**
     * Locais de estoque
     *
     * @param array{pagina?: int} $consulta
     * @return array{total: int, itens: list<array{id: string, nome: string, estabelecimentoId: string, estabelecimento: string, estabelecimentoAtivo: bool, ativo: bool, temMovimento: bool}>}
     */
    public function locais(#[\SensitiveParameter] array $consulta = []): array
    {
        return $this->http->json(operacao: 'locais', metodo: 'GET', caminho: '/v1/locais', consulta: $consulta);
    }

    /**
     * Fornecedores
     *
     * @param array{pagina?: int} $consulta
     * @return array{total: int, itens: list<array{id: string, nome: string, documento: string|null, nomeFantasia: string|null, inscricaoEstadual: string|null, email: string|null, telefone: string|null, municipio: string|null, uf: string|null, ativo: bool}>}
     */
    public function fornecedores(#[\SensitiveParameter] array $consulta = []): array
    {
        return $this->http->json(operacao: 'fornecedores', metodo: 'GET', caminho: '/v1/fornecedores', consulta: $consulta);
    }

    /**
     * Catálogo de produtos
     *
     * @param array{pagina?: int} $consulta
     * @return array{total: int, itens: list<array{id: string, subgrupoId: string, descricao: string, unidadeBase: string, ativo: bool, controlaLote: bool, controlaValidade: bool, referencia: string|null, codigoBarras: string|null, validadeDias: int|null, habilitadoEm: list<string>, embalagens: list<array{id: string, descricao: string, fator: int|float, codigoBarras: string|null}>}>}
     */
    public function produtos(#[\SensitiveParameter] array $consulta = []): array
    {
        return $this->http->json(operacao: 'produtos', metodo: 'GET', caminho: '/v1/produtos', consulta: $consulta);
    }

    /**
     * Cria ou altera um produto (com id, altera)
     *
     * @param array{id?: string, descricao: string, unidade: string, subgrupoId: string, fabricanteId: string, producao: 'PROPRIA'|'TERCEIROS', tipo?: 'PRODUTO'|'INSUMO'|'AMBOS', ativo?: bool, cmv?: bool, baixarInsumoVenda?: bool, ncm?: string|null, cest?: string|null, codigoBarras?: string|null, controlaLote?: bool, controlaValidade?: bool, validadeDias?: int|null, lojas: list<array{estabelecimentoId: string, habilitado?: bool, icms?: int|float|null, situacaoTributaria?: string|null, csosn?: string|null, cstPisCofins?: string|null, cfop?: string|null, precoCusto?: int|float|null, precoVenda?: int|float|null, precoPrazo?: int|float|null}>, embalagens?: list<array{id?: string, descricao: string, fator: int|float, codigoBarras?: string|null}>} $dados
     * @return array{id: string}
     */
    public function produtoSalvar(#[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'produtoSalvar', metodo: 'POST', caminho: '/v1/produtos', corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Ficha de um produto
     *
     * @return array{id: string, descricao: string, referencia: string|null, unidade: string, subgrupoId: string, fabricanteId: string|null, producao: 'PROPRIA'|'TERCEIROS'|null, tipo: 'PRODUTO'|'INSUMO'|'AMBOS', ativo: bool, cmv: bool, baixarInsumoVenda: bool, ncm: string|null, cest: string|null, codigoBarras: string|null, controlaLote: bool, controlaValidade: bool, validadeDias: int|null, lojas: list<array{estabelecimentoId: string, habilitado: bool, icms: int|float|null, situacaoTributaria: string|null, csosn: string|null, cstPisCofins: string|null, cfop: string|null, precoCusto: int|float|null, precoVenda: int|float|null, precoPrazo: int|float|null}>, embalagens: list<array{id: string, descricao: string, fator: int|float, codigoBarras: string|null}>}
     */
    public function produto(string $id): array
    {
        return $this->http->json(operacao: 'produto', metodo: 'GET', caminho: '/v1/produtos/{id}', ids: ['id' => $id]);
    }

    /**
     * Grupos e subgrupos
     *
     * @return array{grupos: list<array{id: string, nome: string}>, subgrupos: list<array{id: string, grupoId: string, nome: string}>}
     */
    public function grupos(): array
    {
        return $this->http->json(operacao: 'grupos', metodo: 'GET', caminho: '/v1/grupos');
    }

    /**
     * Motivos de ajuste e inventário
     *
     * @return array{itens: list<array{id: string, nome: string, manual: bool, ativo: bool}>}
     */
    public function motivos(): array
    {
        return $this->http->json(operacao: 'motivos', metodo: 'GET', caminho: '/v1/motivos');
    }

    /**
     * Saldo por produto
     *
     * @param array{pagina?: int, produto?: string, estabelecimentoId?: string, localId?: string} $consulta
     * @return array{total: int, linhas: list<array{produtoId: string, produto: string, referencia: string|null, unidade: string, quantidade: int|float, locais: list<array{estabelecimento: string, local: string, quantidade: int|float}>}>}
     */
    public function saldo(#[\SensitiveParameter] array $consulta = []): array
    {
        return $this->http->json(operacao: 'saldo', metodo: 'GET', caminho: '/v1/saldo', consulta: $consulta);
    }

    /**
     * Saldo por lote e validade
     *
     * @param array{pagina?: int, produto?: string, localId?: string, situacao?: string} $consulta
     * @return array{total: int, linhas: list<array{loteId: string, produtoId: string, produto: string, unidade: string, codigo: string, fabricacao: string|null, validade: string|null, local: string, localId: string, quantidade: int|float, situacao: 'ATIVO'|'ESGOTADO'|'VENCIDO'|'BLOQUEADO', motivo: string|null}>}
     */
    public function saldoLotes(#[\SensitiveParameter] array $consulta = []): array
    {
        return $this->http->json(operacao: 'saldoLotes', metodo: 'GET', caminho: '/v1/saldo/lotes', consulta: $consulta);
    }

    /**
     * Extrato de movimentos
     *
     * @param array{pagina?: int, produtoId?: string, localId?: string, loteId?: string, de?: string, ate?: string, tipo?: string} $consulta
     * @return array{total: int, linhas: list<array{id: int, dataHora: string, tipo: 'ENTRADA'|'SAIDA'|'AJUSTE'|'TRANSFERENCIA', origem: 'NOTA'|'ETIQUETA'|'SALDO_INICIAL'|'ESTORNO'|'BIPAGEM'|'DESCARTE'|'PERDA'|'INVENTARIO'|'AJUSTE_MANUAL'|'TRANSFERENCIA'|'PRODUCAO'|'CONSUMO'|'PERDA_PRODUCAO'|'SAIDA_MERCADORIA', quantidade: int|float, saldoApos: int|float|null, produto: string, unidade: string, lote: string|null, local: string, estabelecimento: string}>}
     */
    public function movimentos(#[\SensitiveParameter] array $consulta = []): array
    {
        return $this->http->json(operacao: 'movimentos', metodo: 'GET', caminho: '/v1/movimentos', consulta: $consulta);
    }

    /**
     * Entradas de compra
     *
     * @param array{pagina?: int, de?: string, ate?: string, tipo?: 'NOTA'|'CUPOM', situacao?: 'PENDENTE'|'INTEGRADA'|'IGNORADA'} $consulta
     * @return array{total: int, linhas: list<array{id: string, tipo: 'NOTA'|'CUPOM', numero: string, serie: string|null, fornecedor: string, dataEmissao: string, situacao: 'PENDENTE'|'INTEGRADA'|'IGNORADA', porEtiqueta: bool, financeiro: 'PENDENTE'|'INTEGRADO'|'IGNORADO', valor: int|float}>}
     */
    public function entradas(#[\SensitiveParameter] array $consulta = []): array
    {
        return $this->http->json(operacao: 'entradas', metodo: 'GET', caminho: '/v1/entradas', consulta: $consulta);
    }

    /**
     * Grava nota ou cupom como rascunho (com id, altera)
     *
     * @param array{id?: string, tipo: 'NOTA'|'CUPOM', fornecedorId: string, numero: string, serie?: string|null, dataEmissao: string, dataHoraEntrada?: string|null, frete?: int|float, seguro?: int|float, despesas?: int|float, desconto?: int|float, itens?: list<array{id?: string, codigoFornecedor?: string|null, unidadeNota?: string|null, produtoId?: string|null, embalagemId?: string|null, quantidadeNota: int|float, fator: int|float, localId?: string|null, cfop?: string|null, tributacao?: string|null, valorTotal?: int|float, ipi?: int|float, st?: int|float, lotes?: list<array{codigo?: string|null, fabricacao?: string|null, validade?: string|null, agregacao?: string|null, quantidade?: int|float}>, produtoNovo?: array{grupoId: string, subgrupoId: string, descricao: string, tipo: 'PRODUTO'|'INSUMO'|'AMBOS', unidade?: string|null}|null}>} $dados
     * @return array{id: string}
     */
    public function entradaSalvar(#[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'entradaSalvar', metodo: 'POST', caminho: '/v1/entradas', corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Uma entrada com itens e lotes
     *
     * @return array{id: string, tipo: 'NOTA'|'CUPOM', fornecedorId: string, fornecedor: string, numero: string, serie: string|null, dataEmissao: string, dataHoraEntrada: string|null, frete: int|float, seguro: int|float, despesas: int|float, desconto: int|float, situacao: 'PENDENTE'|'INTEGRADA'|'IGNORADA', porEtiqueta: bool, itens: list<array{id: string, codigoFornecedor: string|null, descricaoFornecedor: string|null, produtoNovo: array{grupoId: string, subgrupoId: string, descricao: string, tipo: string, unidade: string|null}|null, unidadeNota: string|null, produtoId: string|null, embalagemId: string|null, produto: string|null, unidade: string|null, controlaLote: bool, controlaValidade: bool, validadeDias: int|null, quantidadeNota: int|float|null, fator: int|float|null, quantidade: int|float, localId: string|null, cfop: string|null, tributacao: string|null, valorTotal: int|float, ipi: int|float, st: int|float, etiquetas: int, pendentes: int, lotes: list<array{codigo: string|null, fabricacao: string|null, loteId: string|null, validade: string|null, agregacao: string|null, quantidade: int|float}>}>}
     */
    public function entrada(string $id): array
    {
        return $this->http->json(operacao: 'entrada', metodo: 'GET', caminho: '/v1/entradas/{id}', ids: ['id' => $id]);
    }

    /**
     * Exclui uma entrada pendente
     *
     * @return array{ok: bool}
     */
    public function entradaExcluir(string $id, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'entradaExcluir', metodo: 'DELETE', caminho: '/v1/entradas/{id}', ids: ['id' => $id], chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Saldos alterados desde o cursor
     *
     * @param array{estabelecimentoId: string, cursor?: int, limite?: int} $consulta
     * @return array{cursor: int, temMais: bool, itens: list<array{produtoId: string, localId: string, loteId: string|null, lote: string|null, validade: string|null, bloqueado: bool, quantidade: int|float}>}
     */
    public function sincronizacaoSaldos(#[\SensitiveParameter] array $consulta): array
    {
        return $this->http->json(operacao: 'sincronizacaoSaldos', metodo: 'GET', caminho: '/v1/sincronizacao/saldos', consulta: $consulta);
    }

    /**
     * Baixa de estoque (receita e lote que vence primeiro)
     *
     * @param array{identificador: string, localId: string, itens: list<array{produtoId?: string, referencia?: string, codigoBarras?: string, loteId?: string, quantidade: int|float}>} $dados
     * @return array{baixaId: string, identificador: string, itens: list<array{produtoId: string, loteId: string|null, quantidade: int|float}>, estornada?: bool}
     */
    public function baixaRegistrar(#[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'baixaRegistrar', metodo: 'POST', caminho: '/v1/baixas', corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Saídas registradas. Até 50 por página; menos de 50 indica a última página
     *
     * @param array{pagina?: int} $consulta
     * @return array{itens: list<array{id: string, referencia: string, criado_em: string, estornado_em: string|null, local: string, itens: list<array{produto: string, quantidade: int|float, unidade: string, lote: string|null}>|null}>}
     */
    public function baixas(#[\SensitiveParameter] array $consulta = []): array
    {
        return $this->http->json(operacao: 'baixas', metodo: 'GET', caminho: '/v1/baixas', consulta: $consulta);
    }

    /**
     * Uma baixa pelo identificador externo
     *
     * @return array{baixaId: string, identificador: string, itens: list<array{produtoId: string, loteId: string|null, quantidade: int|float}>, estornada: bool}
     */
    public function baixaConsultar(string $identificador): array
    {
        return $this->http->json(operacao: 'baixaConsultar', metodo: 'GET', caminho: '/v1/baixas/{identificador}', ids: ['identificador' => $identificador]);
    }

    /**
     * Estorna uma baixa
     *
     * @return array{baixaId: string, identificador: string, itens: list<array{produtoId: string, loteId: string|null, quantidade: int|float}>, estornada: bool}
     */
    public function baixaEstornar(string $identificador, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'baixaEstornar', metodo: 'POST', caminho: '/v1/baixas/{identificador}/estorno', ids: ['identificador' => $identificador], chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Integra o estoque
     *
     * @return array{avisos: list<string>}
     */
    public function entradaIntegrar(string $id, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'entradaIntegrar', metodo: 'POST', caminho: '/v1/entradas/{id}/integracao', ids: ['id' => $id], chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Desfaz a integração
     *
     * @return array{ok: bool}
     */
    public function entradaDesfazer(string $id, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'entradaDesfazer', metodo: 'DELETE', caminho: '/v1/entradas/{id}/integracao', ids: ['id' => $id], chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Ignora ou reativa
     *
     * @param array{ignorar: bool} $dados
     * @return array{ok: bool}
     */
    public function entradaIgnorar(string $id, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'entradaIgnorar', metodo: 'PUT', caminho: '/v1/entradas/{id}/ignorada', ids: ['id' => $id], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Move entradas pendentes para outra loja
     *
     * @param array{ids: list<string>, localId: string} $dados
     * @return array{naoHabilitados: list<string>}
     */
    public function entradasTransferir(#[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'entradasTransferir', metodo: 'POST', caminho: '/v1/entradas/transferencia', corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Listas usadas no cadastro de produto
     *
     * @return array{grupos: list<array{id: string, nome: string}>, subgrupos: list<array{id: string, grupoId: string, nome: string}>, fabricantes: list<array{id: string, nome: string}>, unidades: list<array{sigla: string, descricao: string}>, lojas: list<array{id: string, nome: string, regime: 'MEI'|'SIMPLES'|'SIMPLES_EXCESSO'|'PRESUMIDO'|'REAL'|'NORMAL'|null, uf: string|null, cfops: list<string>}>}
     */
    public function produtoApoio(): array
    {
        return $this->http->json(operacao: 'produtoApoio', metodo: 'GET', caminho: '/v1/produtos/apoio');
    }

    /**
     * Cria ou altera um cadastro (com id, altera)
     *
     * @param array{id?: string, nome: string, estabelecimentoId?: string, grupoId?: string, manual?: bool, tipos?: list<'FORNECEDOR'|'CLIENTE'|'OUTRO'>, documento?: string, nomeFantasia?: string, inscricaoEstadual?: string, email?: string, telefone?: string, cep?: string, logradouro?: string, numero?: string, complemento?: string, bairro?: string, municipio?: string, uf?: 'AC'|'AL'|'AM'|'AP'|'BA'|'CE'|'DF'|'ES'|'GO'|'MA'|'MG'|'MS'|'MT'|'PA'|'PB'|'PE'|'PI'|'PR'|'RJ'|'RN'|'RO'|'RR'|'RS'|'SC'|'SE'|'SP'|'TO'} $dados
     * @return array{id: string}
     */
    public function cadastroSalvar(string $entidade, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'cadastroSalvar', metodo: 'POST', caminho: '/v1/cadastros/{entidade}', ids: ['entidade' => $entidade], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Ativa ou inativa
     *
     * @param array{ativo: bool} $dados
     * @return array{ok: bool}
     */
    public function cadastroSituacao(string $entidade, string $id, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'cadastroSituacao', metodo: 'PUT', caminho: '/v1/cadastros/{entidade}/{id}/situacao', ids: ['entidade' => $entidade, 'id' => $id], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Exclui um cadastro sem uso
     *
     * @return array{ok: bool}
     */
    public function cadastroExcluir(string $entidade, string $id, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'cadastroExcluir', metodo: 'DELETE', caminho: '/v1/cadastros/{entidade}/{id}', ids: ['entidade' => $entidade, 'id' => $id], chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Receita de um produto
     *
     * @return array{rendimento: int|float|null, subreceitas: bool, insumos: list<array{produtoId: string, quantidade: int|float}>}
     */
    public function receita(string $produtoId): array
    {
        return $this->http->json(operacao: 'receita', metodo: 'GET', caminho: '/v1/produtos/{produtoId}/receita', ids: ['produtoId' => $produtoId]);
    }

    /**
     * Grava a receita
     *
     * @param array{rendimento: int|float, subreceitas: bool, insumos: list<array{produtoId: string, quantidade: int|float}>} $dados
     * @return array{ok: bool}
     */
    public function receitaSalvar(string $produtoId, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'receitaSalvar', metodo: 'PUT', caminho: '/v1/produtos/{produtoId}/receita', ids: ['produtoId' => $produtoId], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Ajuste manual de entrada ou saída
     *
     * @param array{motivoId: string, dataHora: string, linhas: list<array{produtoId: string, localId: string, loteId?: string|null, lote?: array{codigo: string, fabricacao?: string, validade?: string}, sentido: 'ENTRADA'|'SAIDA', quantidade: int|float}>} $dados
     * @return array{id: string}
     */
    public function ajuste(#[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'ajuste', metodo: 'POST', caminho: '/v1/ajustes', corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Estorna um ajuste
     *
     * @return array{ok: bool}
     */
    public function ajusteEstornar(string $id, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'ajusteEstornar', metodo: 'DELETE', caminho: '/v1/ajustes/{id}', ids: ['id' => $id], chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Transferência entre locais
     *
     * @param array{origemLocalId: string, destinoLocalId: string, dataHora: string, linhas: list<array{produtoId: string, loteId?: string|null, quantidade: int|float}>} $dados
     * @return array{id: string}
     */
    public function transferencia(#[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'transferencia', metodo: 'POST', caminho: '/v1/transferencias', corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Estorna uma transferência
     *
     * @return array{ok: bool}
     */
    public function transferenciaEstornar(string $id, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'transferenciaEstornar', metodo: 'DELETE', caminho: '/v1/transferencias/{id}', ids: ['id' => $id], chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Abre um inventário
     *
     * @param array{descricao: string, data: string, estabelecimentoId: string, localIds: list<string>} $dados
     * @return array{id: string}
     */
    public function inventarioAbrir(#[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'inventarioAbrir', metodo: 'POST', caminho: '/v1/inventarios', corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Inventários. Retorna só os 50 mais recentes
     *
     * @return array{itens: list<array{id: string, descricao: string, data: string, loja: string, aplicadoEm: string|null, linhas: int, contadas: int}>}
     */
    public function inventarios(): array
    {
        return $this->http->json(operacao: 'inventarios', metodo: 'GET', caminho: '/v1/inventarios');
    }

    /**
     * Um inventário
     *
     * @return array{id: string, descricao: string, data: string, estabelecimentoId: string, aplicadoEm: string|null, linhas: list<array{produtoId: string, produto: string, unidade: string, referencia: string|null, ean: string|null, localId: string, local: string, loteId: string|null, lote: string|null, validade: string|null, contado: int|float|null, saldoAtual: int|float, etiquetadas: int, movimentou: bool}>}
     */
    public function inventario(string $id): array
    {
        return $this->http->json(operacao: 'inventario', metodo: 'GET', caminho: '/v1/inventarios/{id}', ids: ['id' => $id]);
    }

    /**
     * Grava a contagem
     *
     * @param array{linhas: list<array{produtoId: string, localId: string, loteId?: string|null, lote?: array{codigo: string, fabricacao?: string, validade?: string}, contado: int|float|null}>} $dados
     * @return array{ok: bool}
     */
    public function inventarioContar(string $id, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'inventarioContar', metodo: 'PUT', caminho: '/v1/inventarios/{id}/contagem', ids: ['id' => $id], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Aplica a contagem ao saldo
     *
     * @param array{motivoId: string, dataHora: string} $dados
     * @return array{ok: bool}
     */
    public function inventarioAplicar(string $id, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'inventarioAplicar', metodo: 'POST', caminho: '/v1/inventarios/{id}/aplicacao', ids: ['id' => $id], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Entrada de produção
     *
     * @param array{localEntradaId: string, localSaidaId: string, dataHora: string, itens: list<array{produtoId: string, passagens: int|float, nivel: int, lote?: array{codigo: string, fabricacao?: string, validade?: string}, consumos: list<array{produtoId: string, loteId: string|null, quantidade: int|float}>, perdas: list<array{produtoId: string, loteId: string|null, quantidade: int|float}>}>} $dados
     * @return array{id: string}
     */
    public function producao(#[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'producao', metodo: 'POST', caminho: '/v1/producoes', corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Produções. Retorna só as 30 mais recentes
     *
     * @return array{itens: list<array{id: string, dataHora: string, estornadaEm: string|null, localId: string, local: string, itens: list<array{produto: string, quantidade: int|float, unidade: string, custo: int|float, loteId: string|null, lote: string|null, consumos: list<array{produto: string, lote: string|null, quantidade: int|float, perda: bool}>}>}>}
     */
    public function producoes(): array
    {
        return $this->http->json(operacao: 'producoes', metodo: 'GET', caminho: '/v1/producoes');
    }

    /**
     * Estorna uma produção
     *
     * @return array{ok: bool}
     */
    public function producaoEstornar(string $id, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'producaoEstornar', metodo: 'DELETE', caminho: '/v1/producoes/{id}', ids: ['id' => $id], chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Bloqueia ou libera um lote
     *
     * @param array{bloquear: bool, motivo?: string} $dados
     * @return array{ok: bool}
     */
    public function loteBloquear(string $loteId, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'loteBloquear', metodo: 'PUT', caminho: '/v1/lotes/{loteId}/bloqueio', ids: ['loteId' => $loteId], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Gera as etiquetas de um item de nota
     *
     * @return array{geradas: int}
     */
    public function etiquetasGerar(string $id, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'etiquetasGerar', metodo: 'POST', caminho: '/v1/entradas/itens/{id}/etiquetas', ids: ['id' => $id], chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Cria a remessa de impressão da nota
     *
     * @param array{impressora?: string} $dados
     * @return array{id: string}
     */
    public function remessaCriar(string $id, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'remessaCriar', metodo: 'POST', caminho: '/v1/entradas/{id}/remessas', ids: ['id' => $id], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Remessas de impressão
     *
     * @return array{itens: list<array{id: string, tipo: 'ORIGINAL'|'REIMPRESSAO', status: 'ABERTA'|'ENVIADA'|'CONCLUIDA'|'CONCLUIDA_COM_ERROS'|'CANCELADA', motivo: string|null, impressora: string|null, nota: string|null, notaId: string|null, criadaEm: string, origemId: string|null, total: int, impressas: int, erros: int, pendentes: int}>}
     */
    public function remessas(): array
    {
        return $this->http->json(operacao: 'remessas', metodo: 'GET', caminho: '/v1/remessas');
    }

    /**
     * Etiquetas de uma remessa
     *
     * @return array{id: string, tipo: 'ORIGINAL'|'REIMPRESSAO', status: 'ABERTA'|'ENVIADA'|'CONCLUIDA'|'CONCLUIDA_COM_ERROS'|'CANCELADA', motivo: string|null, impressora: string|null, itens: list<array{etiquetaId: int, codigo: string, tipo: 'CAIXA'|'UNIDADE', paiCodigo: string|null, ordem: int, status: 'PENDENTE'|'IMPRESSA'|'ERRO', erro: string|null, impressoes: int, statusImpressao: 'PENDENTE'|'IMPRESSA'|'CANCELADA', produto: string, lote: string|null, validade: string|null}>}
     */
    public function remessa(string $id): array
    {
        return $this->http->json(operacao: 'remessa', metodo: 'GET', caminho: '/v1/remessas/{id}', ids: ['id' => $id]);
    }

    /**
     * Marca a remessa como enviada à impressora
     *
     * @return array{ok: bool}
     */
    public function remessaEnviar(string $id, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'remessaEnviar', metodo: 'POST', caminho: '/v1/remessas/{id}/envio', ids: ['id' => $id], chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Confirma etiquetas impressas
     *
     * @param array{etiquetas: list<int>} $dados
     * @return array{confirmadas: int}
     */
    public function remessaConfirmar(string $id, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'remessaConfirmar', metodo: 'POST', caminho: '/v1/remessas/{id}/confirmacao', ids: ['id' => $id], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Registra erro de impressão
     *
     * @param array{etiquetas: list<int>, mensagem: string} $dados
     * @return array{comErro: int}
     */
    public function remessaErro(string $id, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'remessaErro', metodo: 'POST', caminho: '/v1/remessas/{id}/erro', ids: ['id' => $id], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Cria remessa de reimpressão
     *
     * @param array{motivo: string, etiquetas?: list<int>} $dados
     * @return array{id: string}
     */
    public function remessaReimprimir(string $id, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'remessaReimprimir', metodo: 'POST', caminho: '/v1/remessas/{id}/reimpressao', ids: ['id' => $id], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Dados da etiqueta do lote
     *
     * @param array{localId: string} $consulta
     * @return array{loteId: string, localId: string, produto: string, referencia: string|null, ean: string|null, unidade: string, lote: string, fabricacao: string|null, validade: string|null, controlaValidade: bool, local: string, quantidade: int|float, numero: int, preco: int|float|null, precoPrazo: int|float|null}
     */
    public function etiquetaLote(string $loteId, #[\SensitiveParameter] array $consulta): array
    {
        return $this->http->json(operacao: 'etiquetaLote', metodo: 'GET', caminho: '/v1/lotes/{loteId}/etiqueta', ids: ['loteId' => $loteId], consulta: $consulta);
    }

    /**
     * Registra a impressão da etiqueta do lote
     *
     * @param array{localId: string, copias: int} $dados
     * @return array{ok: bool}
     */
    public function etiquetaLoteImpressa(string $loteId, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'etiquetaLoteImpressa', metodo: 'POST', caminho: '/v1/lotes/{loteId}/etiqueta', ids: ['loteId' => $loteId], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Acha o lote pelo código impresso
     *
     * @param array{ean?: string, referencia?: string, lote: string, validade?: string} $consulta
     * @return list<array{loteId: string, produto: string, unidade: string, lote: string, validade: string|null, motivo: string|null, situacao: 'ATIVO'|'ESGOTADO'|'VENCIDO'|'BLOQUEADO', locais: list<array{localId: string, local: string, saldo: int|float, livre: int|float}>}>
     */
    public function loteBuscar(#[\SensitiveParameter] array $consulta): array
    {
        return $this->http->json(operacao: 'loteBuscar', metodo: 'GET', caminho: '/v1/lotes/busca', consulta: $consulta);
    }

    /**
     * Consulta uma etiqueta
     *
     * @return array{codigo: string, tipo: 'CAIXA'|'UNIDADE', produto: string, lote: string|null, validade: string|null, local: string|null, statusImpressao: 'PENDENTE'|'IMPRESSA'|'CANCELADA', statusEstoque: 'AGUARDANDO'|'EM_ESTOQUE'|'CONSUMIDA'|'DESCARTADA'|'PERDIDA', impressoes: int, paiCodigo: string|null, historico: list<array{sequencia: int, dataHora: string, remessaId: string}>}
     */
    public function etiqueta(string $codigo): array
    {
        return $this->http->json(operacao: 'etiqueta', metodo: 'GET', caminho: '/v1/etiquetas/{codigo}', ids: ['codigo' => $codigo]);
    }

    /**
     * Dá entrada pela etiqueta
     *
     * @param array{localId: string} $dados
     * @return array{unidades: int}
     */
    public function etiquetaReceber(string $codigo, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'etiquetaReceber', metodo: 'POST', caminho: '/v1/etiquetas/{codigo}/recebimento', ids: ['codigo' => $codigo], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Dá baixa pela etiqueta
     *
     * @param array{destino?: 'CONSUMIDA'|'DESCARTADA'|'PERDIDA'} $dados
     * @return array{unidades: int}
     */
    public function etiquetaBaixar(string $codigo, #[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'etiquetaBaixar', metodo: 'POST', caminho: '/v1/etiquetas/{codigo}/baixa', ids: ['codigo' => $codigo], corpo: $dados, chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Cancela uma etiqueta ainda não usada
     *
     * @return array{ok: bool}
     */
    public function etiquetaCancelar(string $id, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'etiquetaCancelar', metodo: 'DELETE', caminho: '/v1/etiquetas/{id}', ids: ['id' => $id], chaveIdempotencia: $chaveIdempotencia);
    }
}
