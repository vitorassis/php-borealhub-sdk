<?php

declare(strict_types=1);

// Gerado por npm run sdk:tipos a partir dos contratos. Não editar.

namespace Boreal\Gerado;

use Boreal\Http;

/**
 * @internal Use Boreal\BorealDispara.
 * @phpstan-type Contato array{id: string, nome: string, email: string|null, telefone: string|null, referencia_externa: string|null, origem: 'dispara'|'gostei', unidade: array{id: string, nome: string}|null, consentimentos: array<string, bool>}
 * @phpstan-type RespostaRecebida array{id: string, tipo: 'texto'|'imagem'|'video'|'audio'|'figurinha'|'documento', canal: string, recebida_em: string, remetente: string, texto: string|null, nome_arquivo: string|null, texto_editado: string|null, editada_em: string|null, apagada_em: string|null, midia: array{tipo_mime: string}|null, citacao: array{id: string, origem: 'enviada'|'recebida'}|null, setores: list<string>, contato: array{id: string, referencia_externa: string|null, nome: string, telefone: string|null, email: string|null}|null, conexao: array{id: string, vendedor_externo_id: string|null}|null, solicitacao_id: string|null, seq: int, contato_id: string|null, entrega_id: string|null, conteudo: string}
 * @phpstan-type EventoDispara array{id: string, evento: 'canal_em_espera', criado_em: string, licenca_id: string, solicitacao: string, setores: list<string>, proximo_canal: string|null}|array{id: string, evento: 'mensagem_recebida', criado_em: string, licenca_id: string, mensagem: array{id: string, tipo: 'texto'|'imagem'|'video'|'audio'|'figurinha'|'documento', canal: string, recebida_em: string, remetente: string, texto: string|null, nome_arquivo: string|null, texto_editado: string|null, editada_em: string|null, apagada_em: string|null, midia: array{tipo_mime: string, url: string, expira_em: string}|null, citacao: array{id: string, origem: 'enviada'|'recebida'}|null, setores: list<string>, contato: array{id: string, referencia_externa: string|null, nome: string, telefone: string|null, email: string|null}|null, conexao: array{id: string, vendedor_externo_id: string|null}|null, solicitacao_id: string|null}|array{id: string, tipo: 'reacao', canal: 'whatsapp', recebida_em: string, emoji: string|null, alvo: array{id: string, origem: 'enviada'|'recebida'}, setores: list<string>, contato: array{id: string, referencia_externa: string|null, nome: string, telefone: string|null, email: string|null}|null, conexao: array{id: string, vendedor_externo_id: string|null}|null, solicitacao_id: string|null}|array{id: string, tipo: 'edicao'|'apagada', canal: string, recebida_em: string, texto: string|null, alvo: array{id: string, origem: 'enviada'|'recebida'}, setores: list<string>, contato: array{id: string, referencia_externa: string|null, nome: string, telefone: string|null, email: string|null}|null, conexao: array{id: string, vendedor_externo_id: string|null}|null, solicitacao_id: string|null}}
 */
abstract class OperacoesDispara
{
    protected function __construct(protected readonly Http $http)
    {
    }

    /**
     * Listar mensagens e a situação do template do WhatsApp
     *
     * @return array{mensagens: list<array{id: string, nome: string, versao: int, assunto: string|null, corpo: string, canais: list<string>, criada_em: string, whatsapp: array{situacao: string, motivo: string|null}|null}>}
     */
    public function listarMensagens(): array
    {
        return $this->http->json(operacao: 'listarMensagens', metodo: 'GET', caminho: '/v1/mensagens');
    }

    /**
     * Criar uma mensagem (nova versão) e, opcionalmente, o template do WhatsApp
     *
     * @param array{nome: string, assunto?: string, corpo: string, canais: list<'email'|'whatsapp'>, template_whatsapp?: array{categoria: 'utility'|'marketing', idioma?: string}} $dados
     * @return array{id: string, nome: string, versao: int}
     */
    public function salvarMensagem(#[\SensitiveParameter] array $dados): array
    {
        return $this->http->json(operacao: 'salvarMensagem', metodo: 'POST', caminho: '/v1/mensagens', corpo: $dados);
    }

    /**
     * Listar os setores que a licença usa
     *
     * @return array{setores: list<array{codigo: string, nome: string}>}
     */
    public function listarSetores(): array
    {
        return $this->http->json(operacao: 'listarSetores', metodo: 'GET', caminho: '/v1/setores');
    }

    /**
     * Solicitar envio a contatos da licença
     *
     * @param array{canais: list<string>, mensagem?: string, contatos: list<string>, agendar_para?: string, setor?: string, dados?: array<string, mixed>} $dados
     * @return array{id: string}
     */
    public function solicitarEnvio(#[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'solicitarEnvio', metodo: 'POST', caminho: '/v1/solicitacoes', corpo: $dados, mapas: ['dados'], chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Consultar solicitação e contagem de entregas por situação
     *
     * @return array{id: string, situacao: 'pendente'|'processando'|'concluida'|'falhou'|'cancelada', canal: string, motivo: string|null, agendar_para: string|null, criada_em: string, cancelada_em: string|null, setor: string, aguardando_saude: bool, proximo_canal: string|null, entregas: array<string, int>}
     */
    public function consultarSolicitacao(string $id): array
    {
        return $this->http->json(operacao: 'consultarSolicitacao', metodo: 'GET', caminho: '/v1/solicitacoes/{id}', ids: ['id' => $id]);
    }

    /**
     * Passar as entregas em espera para o próximo canal
     *
     * @return array{id: string, entregas_movidas: int}
     */
    public function passarProximoCanal(string $id): array
    {
        return $this->http->json(operacao: 'passarProximoCanal', metodo: 'POST', caminho: '/v1/solicitacoes/{id}/proximo-canal', ids: ['id' => $id]);
    }

    /**
     * Cancelar solicitação pendente ou em processamento
     *
     * @return array{cancelada: bool}
     */
    public function cancelarSolicitacao(string $id): array
    {
        return $this->http->json(operacao: 'cancelarSolicitacao', metodo: 'POST', caminho: '/v1/solicitacoes/{id}/cancelar', ids: ['id' => $id]);
    }

    /**
     * Devolver à fila as entregas que falharam
     *
     * @return array{reenfileiradas: int}
     */
    public function reprocessarSolicitacao(string $id): array
    {
        return $this->http->json(operacao: 'reprocessarSolicitacao', metodo: 'POST', caminho: '/v1/solicitacoes/{id}/reprocessar', ids: ['id' => $id]);
    }

    /**
     * Conectar número de WhatsApp por QR Code
     *
     * @param array{setor?: string, aceito: bool, idade_meses: int} $dados
     * @return array{id: string, qr: string|null}
     */
    public function conectarWhatsapp(#[\SensitiveParameter] array $dados): array
    {
        return $this->http->json(operacao: 'conectarWhatsapp', metodo: 'POST', caminho: '/v1/conexao/whatsapp', corpo: $dados);
    }

    /**
     * Status da conexão: sucesso, falha, QR atualizado ou aguardando
     *
     * @return array{id: string, resultado: 'sucesso'|'falha'|'qr'|'aguardando', qr: string|null, setores: list<string>}
     */
    public function consultarConexaoWhatsapp(string $id): array
    {
        return $this->http->json(operacao: 'consultarConexaoWhatsapp', metodo: 'GET', caminho: '/v1/conexao/whatsapp/{id}', ids: ['id' => $id]);
    }

    /**
     * Verificar se a conexão segue ativa
     *
     * @return array{ativa: bool}
     */
    public function verificarConexaoWhatsapp(string $id): array
    {
        return $this->http->json(operacao: 'verificarConexaoWhatsapp', metodo: 'GET', caminho: '/v1/conexao/whatsapp/{id}/ativa', ids: ['id' => $id]);
    }

    /**
     * Desconectar o WhatsApp e desativar a conexão
     *
     * @return array{id: string}
     */
    public function desconectarWhatsapp(string $id): array
    {
        return $this->http->json(operacao: 'desconectarWhatsapp', metodo: 'POST', caminho: '/v1/conexao/whatsapp/{id}/desconectar', ids: ['id' => $id]);
    }

    /**
     * Trocar os setores do número
     *
     * @param array{setores: list<string>} $dados
     * @return array{id: string, setores: list<string>}
     */
    public function definirSetoresConexao(string $id, #[\SensitiveParameter] array $dados): array
    {
        return $this->http->json(operacao: 'definirSetoresConexao', metodo: 'PUT', caminho: '/v1/conexao/whatsapp/{id}/setores', ids: ['id' => $id], corpo: $dados);
    }

    /**
     * Liberar o envio do número por 24 horas, no vermelho
     *
     * @param array{confirmo_risco_de_restricao: bool} $dados
     * @return array{id: string, liberado_ate: string}
     */
    public function liberarWhatsapp(string $id, #[\SensitiveParameter] array $dados): array
    {
        return $this->http->json(operacao: 'liberarWhatsapp', metodo: 'POST', caminho: '/v1/conexao/whatsapp/{id}/liberar', ids: ['id' => $id], corpo: $dados);
    }

    /**
     * Cota diária de envio por número
     *
     * @param array{setor?: string} $consulta
     * @return array{hoje: string, conexoes: list<array{id: string, setores: list<string>, tipo: 'master'|'proprio', estado: 'aguardando'|'conectada'|'desconectada', idade_numero: 'ate_3_meses'|'ate_1_ano'|'ate_3_anos'|'mais_3_anos'|null, teto_diario: int, teto_maximo: int, enviadas_hoje: int, restantes_hoje: int, saude: array{faixa: 'verde'|'amarelo'|'vermelho', sem_resposta: int, limite_sem_resposta: int, taxa_resposta: int|float|null, liberado_ate: string|null, freio_ativo: bool}}>}
     */
    public function consultarCotaDiaria(#[\SensitiveParameter] array $consulta = []): array
    {
        return $this->http->json(operacao: 'consultarCotaDiaria', metodo: 'GET', caminho: '/v1/cota/diaria', consulta: $consulta);
    }

    /**
     * Registrar evento para as automações da licença
     *
     * @param array{operacao: string, versao?: int, dados: array<string, mixed>} $dados
     * @return array{id: string}
     */
    public function registrarEvento(#[\SensitiveParameter] array $dados, string $chaveIdempotencia): array
    {
        return $this->http->json(operacao: 'registrarEvento', metodo: 'POST', caminho: '/v1/eventos', corpo: $dados, mapas: ['dados'], chaveIdempotencia: $chaveIdempotencia);
    }

    /**
     * Exportar contatos da licença
     *
     * @param array{cursor?: string, origem?: 'dispara'|'gostei', unidade?: string, limite?: int} $consulta
     * @return array{contatos: list<Contato>, proximo_cursor: string|null}
     */
    public function exportarContatos(#[\SensitiveParameter] array $consulta = []): array
    {
        return $this->http->json(operacao: 'exportarContatos', metodo: 'GET', caminho: '/v1/contatos', consulta: $consulta);
    }

    /**
     * Importar contatos
     *
     * @param array{contatos: list<array{nome: string, email?: string|null, telefone?: string|null, referencia_externa?: string}>} $dados
     * @return array{inseridos: int, existentes: int, contatos: list<array{id: string, referencia_externa: string|null}>}
     */
    public function importarContatos(#[\SensitiveParameter] array $dados): array
    {
        return $this->http->json(operacao: 'importarContatos', metodo: 'POST', caminho: '/v1/contatos', corpo: $dados);
    }

    /**
     * Conceder ou revogar consentimento de um contato em um canal
     *
     * @param array{concedido: bool} $dados
     * @return array{canal: string, concedido: bool}
     */
    public function definirConsentimento(string $id, string $canal, #[\SensitiveParameter] array $dados): array
    {
        return $this->http->json(operacao: 'definirConsentimento', metodo: 'PUT', caminho: '/v1/contatos/{id}/consentimentos/{canal}', ids: ['id' => $id, 'canal' => $canal], corpo: $dados);
    }

    /**
     * Listar respostas recebidas dos clientes
     *
     * @param array{apos?: int, limite?: int, setor?: string} $consulta
     * @return array{respostas: list<RespostaRecebida>, proximo_cursor: int|null}
     */
    public function listarRespostas(#[\SensitiveParameter] array $consulta = []): array
    {
        return $this->http->json(operacao: 'listarRespostas', metodo: 'GET', caminho: '/v1/respostas', consulta: $consulta);
    }

    /**
     * Baixar o arquivo de uma resposta
     *
     * @return array{url: string}
     */
    public function baixarMidiaResposta(string $id): array
    {
        return ['url' => $this->http->redirecionamento(operacao: 'baixarMidiaResposta', metodo: 'GET', caminho: '/v1/respostas/{id}/midia', ids: ['id' => $id])];
    }

    /**
     * Definir a URL do webhook mensagem_recebida da licença
     *
     * @param array{setores?: list<string>, url: string, segredo: string} $dados
     * @return array{url: string, atualizado_em: string, setores: list<string>}
     */
    public function definirWebhook(#[\SensitiveParameter] array $dados): array
    {
        return $this->http->json(operacao: 'definirWebhook', metodo: 'PUT', caminho: '/v1/webhook', corpo: $dados);
    }

    /**
     * Consultar o webhook da licença
     *
     * @return array{url: string, atualizado_em: string, setores: list<string>, pendentes: int, descartados_7d: int}
     */
    public function consultarWebhook(): array
    {
        return $this->http->json(operacao: 'consultarWebhook', metodo: 'GET', caminho: '/v1/webhook');
    }

    /**
     * Remover o webhook da licença
     *
     * @return array{}
     */
    public function removerWebhook(): array
    {
        return $this->http->json(operacao: 'removerWebhook', metodo: 'DELETE', caminho: '/v1/webhook');
    }
}
