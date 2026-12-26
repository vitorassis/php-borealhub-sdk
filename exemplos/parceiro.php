<?php

declare(strict_types=1);

// Fluxo do README. Roda só no servidor: o token de conta e o de usuário não podem ir ao navegador.
// O autoload do Composer já deve estar carregado.
// Regra das chaves de idempotência: cada chamada pede a chave ao RegistroDeChaves com chavePara().
// Ele devolve sempre a mesma chave para a mesma operação e referência, mesmo depois de uma falha.
// Por isso, repetir a chamada não gera uma chave nova e não cobra duas vezes.

use Boreal\BorealDispara;
use Boreal\BorealHub;
use Boreal\BorealVazei;
use Boreal\BorealWebhookErro;
use Boreal\Webhook;

/**
 * Devolve a chave de idempotência de uma operação. A chave é gravada na primeira vez e
 * devolvida igual nas próximas, para a mesma operação e a mesma referência.
 */
interface RegistroDeChaves
{
    /** Devolve a chave já gravada para esta operação e referência; se não houver, gera um UUID, grava e devolve. */
    public function chavePara(string $operacao, string $referencia): string;
}

/**
 * Registro em banco com PDO. Exemplo com SQLite: a tabela tem chave primária em (operacao, referencia),
 * então duas gravações concorrentes da mesma operação não criam duas chaves.
 * Em MySQL, troque INSERT OR IGNORE por INSERT IGNORE e TEXT por VARCHAR(190). Em PostgreSQL, use ON CONFLICT DO NOTHING.
 */
final class RegistroDeChavesPdo implements RegistroDeChaves
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** Cria a tabela uma vez, na instalação da aplicação. */
    public static function criarTabela(\PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS chaves_idempotencia (
                operacao TEXT NOT NULL,
                referencia TEXT NOT NULL,
                chave TEXT NOT NULL,
                PRIMARY KEY (operacao, referencia)
            )',
        );
    }

    public function chavePara(string $operacao, string $referencia): string
    {
        // Gera um UUID mesmo quando a linha já existe: o INSERT ignora a duplicata e o SELECT lê a chave gravada.
        $this->pdo->prepare('INSERT OR IGNORE INTO chaves_idempotencia (operacao, referencia, chave) VALUES (?, ?, ?)')
            ->execute([$operacao, $referencia, novoUuid()]);

        $consulta = $this->pdo->prepare('SELECT chave FROM chaves_idempotencia WHERE operacao = ? AND referencia = ?');
        $consulta->execute([$operacao, $referencia]);
        $chave = $consulta->fetchColumn();
        if (!is_string($chave)) {
            throw new \RuntimeException("Chave não encontrada para {$operacao}");
        }

        return $chave;
    }
}

/** Gera um UUID versão 4, para as chaves de idempotência. */
function novoUuid(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
}

function exigir(string $nome): string
{
    $valor = getenv($nome);
    if (!is_string($valor) || $valor === '') {
        throw new \RuntimeException("Defina a variável {$nome}");
    }

    return $valor;
}

/**
 * Licença, plano, acesso e token do usuário, pela API do Hub.
 *
 * @return array{licencaId: string, tokenDoUsuario: string}
 */
function criarAcessoDoUsuario(string $emailUsuario): array
{
    $hub = new BorealHub(token: exigir('BOREAL_TOKEN_CONTA'), ambiente: 'homologacao');

    $licenca = $hub->criarLicenca(['referencia_externa' => 'cliente-42', 'rotulo' => 'Loja Centro']);
    // preco_id vem de listarPlanosDoSistema.
    $hub->contratarPlanoDaLicenca($licenca['id'], ['preco_id' => exigir('BOREAL_PRECO_ID')]);

    // convidar: false cria a conta sem e-mail de convite.
    $acesso = $hub->concederAcessoDaLicenca($licenca['id'], [
        'sistema' => 'dispara',
        'email' => $emailUsuario,
        'perfil' => 'Usuário',
        'convidar' => false,
        'nome' => 'Maria Souza',
    ]);

    $token = $hub->emitirTokenDoUsuarioDaLicenca($licenca['id'], $acesso['permissao_id'], [
        'sistema' => 'dispara',
        'rotulo' => 'Painel do vendedor',
        'validade' => true,
        'escopo' => ['dispara_gerir_campanhas', 'dispara_autorizar_disparos', 'dispara_ver_respostas'],
    ]);

    // O segredo aparece só nesta resposta: grave-o no cofre da sua aplicação.
    return ['licencaId' => $licenca['id'], 'tokenDoUsuario' => $token['segredo']];
}

/**
 * Registra a URL e o segredo do webhook. O segredo é gerado uma vez e guardado no cofre do parceiro.
 *
 * @return array{url: string, atualizado_em: string}
 */
function registrarWebhook(string $tokenDoUsuario, string $url, string $segredo): array
{
    $dispara = new BorealDispara(token: $tokenDoUsuario, ambiente: 'homologacao');

    return $dispara->definirWebhook(['url' => $url, 'segredo' => $segredo]);
}

/**
 * Envio de boas-vindas. $pedidoId identifica o pedido: todo reenvio do mesmo pedido usa a mesma chave.
 * Um segundo envio diferente para o mesmo pedido precisa de outra referência, senão a API responde 409.
 *
 * @return array{id: string}
 */
function enviarBoasVindas(BorealDispara $dispara, RegistroDeChaves $registro, string $pedidoId, string $contatoId): array
{
    $chave = $registro->chavePara('solicitarEnvio', $pedidoId);

    return $dispara->solicitarEnvio(
        ['canais' => ['whatsapp'], 'mensagem' => 'boas-vindas', 'contatos' => [$contatoId]],
        chaveIdempotencia: $chave,
    );
}

/**
 * Responde o código HTTP do webhook. O corpo é o texto bruto, sem json_decode antes da verificação.
 */
function receberWebhook(string $corpoBruto, ?string $assinatura, string $segredo): int
{
    try {
        // O evento verificado é $evento: a chamada abaixo é só a verificação, o processamento vem depois.
        $evento = Webhook::verificar($corpoBruto, $assinatura, $segredo);
    } catch (BorealWebhookErro) {
        return 401;
    }

    // Aqui entra o seu processamento. O Dispara reenvia o mesmo evento em falhas: guarde $evento['id']
    // e descarte os repetidos. Evento de tipo novo, com assinatura válida, segue como está:
    // confira $evento['evento'] antes de ler outros campos.
    // Em canal_em_espera, proximo_canal nulo quer dizer que não há próximo canal.
    return 200;
}

/**
 * Abre a comanda com o código do QR. $referenciaComanda é o id da comanda no seu sistema.
 */
function abrirComanda(BorealVazei $vazei, RegistroDeChaves $registro, string $referenciaComanda, string $codigoDoQr): string
{
    $chave = $registro->chavePara('comandaAbrir', $referenciaComanda);

    return $vazei->comandaAbrir(['codigo' => $codigoDoQr], chaveIdempotencia: $chave)['id'];
}

/**
 * $referenciaItem tem de identificar o item (por exemplo, o id do item no seu sistema), não a comanda nem a mesa.
 * Dois itens diferentes precisam de referências diferentes, senão o segundo recebe a chave do primeiro.
 *
 * @param array{descricao: string, quantidade: int, valorUnitarioCentavos: int} $item
 *
 * @return array{id: string}
 */
function lancarItem(BorealVazei $vazei, RegistroDeChaves $registro, string $referenciaItem, string $comandaId, array $item): array
{
    $chave = $registro->chavePara('lancamentoCriar', $referenciaItem);

    return $vazei->lancamentoCriar($comandaId, [...$item, 'compartilhar' => false], chaveIdempotencia: $chave);
}

/**
 * Fechar cobra o cartão salvo do cliente.
 *
 * @return array{id: string, cobrancaId: string}
 */
// Fechar comanda cobra o cartão salvo do cliente no ambiente do vazei recebido. Confirme com a Boreal a homologação do Vazei antes de testar.
function fecharComanda(BorealVazei $vazei, RegistroDeChaves $registro, string $referenciaComanda, string $comandaId): array
{
    $chave = $registro->chavePara('comandaFechar', $referenciaComanda);

    return $vazei->comandaFechar($comandaId, chaveIdempotencia: $chave);
}
