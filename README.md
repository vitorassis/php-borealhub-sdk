# SDK PHP das APIs Boreal

SDK PHP das APIs da Boreal Sistemas: Hub, Dispara, Gostei, Vazei, Armazém e Chama. Use-o no seu sistema em PHP para enviar mensagens, receber respostas por webhook, operar comandas do Vazei, dar baixa no estoque do Armazém e criar negócios no Chama. Clientes usam o token gerado no Hub. Parceiros usam o token de conta e criam licenças para os seus clientes. Tem integração com o Laravel.

## Requisitos

- PHP 8.3 ou superior, com as extensões `curl` e `json`.
- Laravel 12 ou 13, só se você usar a integração (seção Laravel).
- Só no servidor. O token nunca pode ir ao navegador nem a um aplicativo instalado no celular.
- Sem dependências de produção além do PHP e dessas extensões.

## Instalação

```bash
composer require boreal-hub/sdk
```

## Seis clientes, um por API

| Classe | API | Token de cliente (Hub, Tokens de API) | Token de parceiro |
|---|---|---|---|
| `BorealHub` | Hub: licenças, planos, acessos, tokens | Não aceita | Token de conta (fornecido no programa de parceria) |
| `BorealDispara` | Dispara: envios, contatos, respostas, webhook | Aceita, com o Dispara marcado | Token emitido para o usuário da licença |
| `BorealGostei` | Gostei: unidades e clientes (`listarUnidades`, `exportarClientes`, `importarClientes`) | Aceita, com o Gostei marcado; o plano precisa incluir CRM | Token emitido no Hub para a licença |
| `BorealVazei` | Vazei: loja, comandas, lançamentos, cobranças | Aceita, com o Vazei marcado | Token da loja, emitido pelo Hub |
| `BorealArmazem` | Armazém: produtos, saldos, baixas, entradas de nota, ajustes, inventários | Aceita, com o Armazém marcado e as capacidades da operação (veja [Armazém](#armazém)) | Token emitido no Hub para a licença |
| `BorealChama` | Chama: contatos, empresas, fluxos e negócios | Aceita, com o Chama marcado, só no plano Integrador (veja [Chama](#chama)) | Token emitido no Hub para a licença |

O token de conta vale para todas as licenças da conta. Os tokens do usuário (Dispara), da licença (Gostei) e da loja (Vazei) valem para uma licença ou uma loja só. Por isso, com várias licenças ou lojas, crie um cliente por token.

```php
use Boreal\BorealHub;

$hub = new BorealHub(token: $tokenConta, ambiente: 'homologacao');
```

Opções, nesta ordem: `token` (formato `boreal_` seguido de 96 caracteres hexadecimais), `ambiente` (`'producao'` ou `'homologacao'`), `urlBase` (só HTTPS, ou `localhost` em testes; sem consulta, fragmento, usuário ou senha), `tempoLimiteMs` (padrão 30000 ms, por tentativa) e `transporte` (troca o envio HTTP; use em testes).

**Atenção:** o `ambiente` padrão é `'producao'`. Passe `'homologacao'` só com um token gerado no Hub de homologação.

Os métodos devolvem arrays com os nomes de campos da API. Os tipos e os campos de cada operação estão no docblock do método. A entrada do Vazei usa camelCase (`valorUnitarioCentavos`), e `comandaFechar` devolve `cobrancaId`. Os outros campos seguem snake_case.

## Começo rápido para clientes

1. No Hub, abra **Acessos e perfis** e depois **Tokens de API**. Escolha a licença, dê um nome ao token e marque o sistema. Para gerar o token, você precisa da autenticação em dois fatores e da permissão de gerir equipe em cada sistema marcado. Para o exemplo abaixo, a sua conta também precisa, no Dispara, de permissão para ver respostas e para autorizar disparos (o perfil `Usuário` tem as duas).
2. O token vale 90 dias, ou sem validade se você marcar essa opção. O segredo aparece uma vez: guarde-o no cofre da sua aplicação. Você pode revogá-lo ou rotacioná-lo na mesma tela.
3. Instale o pacote, como mostrado em Instalação.
4. Ambiente. O padrão é produção: não passe `ambiente`. O token vale só no ambiente em que foi gerado. Um token de produção com `ambiente: 'homologacao'` recebe `401`. Homologação só aceita um token gerado no Hub de homologação, e o Hub de homologação ainda não está publicado: confirme antes de testar.
5. Faça a primeira chamada, uma leitura. Ela não altera nada:

```php
use Boreal\BorealDispara;

$dispara = new BorealDispara(token: $tokenDoUsuario);
$respostas = $dispara->listarRespostas(['limite' => 5]);
```

6. Faça a primeira escrita, um envio com chave. **Este envio vai de verdade para o WhatsApp em produção.** Use `$contatoId` de um contato seu, não de cliente. A mensagem `boas-vindas` precisa existir no Dispara.
   - De onde vem a mensagem: crie-a na tela **Mensagens** do Dispara ou com `POST /v1/mensagens`. Pela API, o token precisa da permissão `dispara_autorizar_disparos`, que o perfil `Usuário` tem.
   - De onde vem o contato: importe-o na tela **Contatos** ou com `POST /v1/contatos`. Pela API e pela tela, é preciso `dispara_gerir_contatos`. O perfil `Usuário` não gerencia contatos: peça o id a quem tem a permissão, ou use um contato que já esteja cadastrado.
   - `$registro` é o da seção [Chaves de idempotência](#chaves-de-idempotência):

```php
$chave = $registro->chavePara('solicitarEnvio', 'teste-inicial');
$dispara->solicitarEnvio(
    ['canais' => ['whatsapp'], 'mensagem' => 'boas-vindas', 'contatos' => [$contatoId]],
    chaveIdempotencia: $chave,
);
```

6. No Laravel, o container monta o mesmo cliente com a configuração do `.env`:

```php
use Boreal\Laravel\Boreal;

$dispara = app(Boreal::class)->dispara($tokenDoUsuario);
$respostas = $dispara->listarRespostas(['limite' => 5]);
```

Se a conta não tiver a permissão, a API responde `403`. Veja [Erros](#erros).

A conta de quem gerou o token é quem decide o que ele faz. O token é checado a cada chamada: se essa pessoa perder o acesso ao sistema, o token deixa de funcionar. A licença precisa estar ativa e o sistema precisa estar contratado.

## Para parceiros: licença até envio

Use o token de conta para criar a licença, contratar o plano e dar acesso ao usuário final. Depois, use o token que a API emite para esse usuário.

```php
use Boreal\BorealDispara;
use Boreal\BorealHub;

$hub = new BorealHub(token: $tokenConta, ambiente: 'homologacao');

// 1. Licença e plano do Dispara.
$licenca = $hub->criarLicenca(['referencia_externa' => 'cliente-42', 'rotulo' => 'Loja Centro']);
$hub->contratarPlanoDaLicenca($licenca['id'], ['preco_id' => '<id do plano>']); // ids em listarPlanosDoSistema

// 2. Acesso do usuário final e token próprio dele.
$acesso = $hub->concederAcessoDaLicenca($licenca['id'], [
    'sistema' => 'dispara',
    'email' => 'usuario@exemplo.test',
    'perfil' => 'Usuário',
]);
$token = $hub->emitirTokenDoUsuarioDaLicenca($licenca['id'], $acesso['permissao_id'], [
    'sistema' => 'dispara',
    'rotulo' => 'Painel do vendedor',
    'validade' => true,
    'escopo' => ['dispara_gerir_campanhas', 'dispara_autorizar_disparos', 'dispara_ver_respostas'],
]);
// $token['segredo'] aparece só nesta resposta. Guarde-o no cofre da sua aplicação.

// 3. Envio com o token do usuário. A chave vem do registro: a mesma para o mesmo pedido, mesmo depois de falha.
$pedidoId = '123';
$chaveEnvio = $registro->chavePara('solicitarEnvio', $pedidoId);
$dispara = new BorealDispara(token: $token['segredo'], ambiente: 'homologacao');
$dispara->solicitarEnvio(
    ['canais' => ['whatsapp'], 'mensagem' => 'boas-vindas', 'contatos' => ['<id do contato>']],
    chaveIdempotencia: $chaveEnvio,
);
```

`$registro` é um objeto que implementa `RegistroDeChaves`. A implementação de exemplo, com PDO, está em [Chaves de idempotência](#chaves-de-idempotência).

Use `'convidar' => false` em `concederAcessoDaLicenca` quando não quiser que a API mande convite por e-mail. Sem convite, a conta é criada sem e-mail e a resposta traz `convite: "nao_enviado"`.

`dados` é opcional em `solicitarEnvio`. Informe-o só para dados extras, como `template` dentro de `dados`. `mensagem` é o nome de uma mensagem já criada na API. Um mapa vazio, como `'dados' => []`, vai como objeto vazio (`{}`), que é o formato que a API espera.

## Cadastro do webhook do Dispara

O webhook é cadastrado por licença, com o token do usuário (ele precisa da permissão `dispara_ver_respostas`). Vale para o token de cliente e para o de parceiro:

```php
use Boreal\BorealDispara;

// Gere o segredo uma vez e guarde-o no cofre. Este exemplo gera 64 caracteres.
$segredoDoWebhook = bin2hex(random_bytes(32));

$dispara = new BorealDispara(token: $token['segredo'], ambiente: 'homologacao');
// A URL é a da sua rota. No Laravel, a rota de exemplo fica em /api/boreal/webhook (veja Laravel).
$dispara->definirWebhook(['url' => 'https://seu-dominio.exemplo.com/api/boreal/webhook', 'segredo' => $segredoDoWebhook]);
```

- `url`: HTTPS, com nome de domínio público. Endereço IP e `localhost` são recusados.
- `segredo`: de 32 a 256 caracteres. É o mesmo que você usa para conferir a assinatura do webhook.
- `consultarWebhook()` mostra a configuração e os eventos pendentes ou descartados nos últimos 7 dias.
- `removerWebhook()` remove o cadastro e apaga a fila de eventos.

## Laravel

A integração funciona com Laravel 12 e 13. O pacote registra o provedor sozinho (descoberta automática do Laravel).

Não há facade, migrations nem comandos. Você usa o container:

```php
use Boreal\Laravel\Boreal;

$boreal = app(Boreal::class);

$hub = $boreal->hub();                      // usa BOREAL_TOKEN_CONTA
$dispara = $boreal->dispara($tokenDoUsuario);
$vazei = $boreal->vazei($tokenDaLoja);
$armazem = $boreal->armazem($tokenArmazem);
$chama = $boreal->chama($tokenChama);
$gostei = $boreal->gostei($tokenDaLicenca);
```

Configuração, no `.env`:

```bash
BOREAL_AMBIENTE=producao
BOREAL_TOKEN_CONTA=
BOREAL_WEBHOOK_SEGREDO=
```

- `BOREAL_AMBIENTE` vem como `producao` se não estiver definida. Defina `homologacao` só com um token gerado no Hub de homologação.
- Sem `BOREAL_TOKEN_CONTA`, `hub()` lança `LogicException`.
- Sem `BOREAL_WEBHOOK_SEGREDO`, o middleware do webhook lança erro e não confere nada. Nenhuma assinatura passa, e a resposta é erro de servidor, não 401.
- Não chame `env()` fora do arquivo de configuração. Com `php artisan config:cache`, essa chamada devolve `null`. Use `config()`.
- `php artisan config:cache` grava os valores do `.env`, inclusive `BOREAL_TOKEN_CONTA`, em `bootstrap/cache/config.php`. Mantenha `bootstrap/cache/` fora do repositório e de backups que outras pessoas leem; gere o cache só no servidor.
- Para publicar a configuração, rode `php artisan vendor:publish --tag=boreal-config`.

Token da loja do Vazei: guarde-o no banco com o cast `encrypted`, para que fique cifrado com a `APP_KEY`:

```php
use Illuminate\Database\Eloquent\Model;

class LojaVazei extends Model
{
    protected function casts(): array
    {
        return ['token_loja' => 'encrypted'];
    }
}
```

Envios podem demorar ou precisar de repetição. Ponha-os em fila. A chave fica gravada no pedido antes do despacho, e o job recebe a chave já pronta:

```php
use Exemplos\Laravel\EnviarBoasVindas;

// Lê a chave já gravada no pedido; se não houver, cria e grava. Repetir o despacho usa a mesma chave.
$pedido->chave_envio ??= 'pedido-' . $pedido->id;
$pedido->save();

EnviarBoasVindas::dispatch((string) $pedido->id, (string) $pedido->contato_id, (string) $pedido->chave_envio);
```

A chave gravada no pedido e o `RegistroDeChaves` fazem a mesma coisa: a primeira vez, criam e gravam a chave; as repetições leem a chave gravada, nunca geram outra. Com o pedido, a chave fica na coluna `chave_envio`; com o registro, fica na tabela do `RegistroDeChavesPdo`. As duas formas são válidas. Use uma ou outra, não as duas para a mesma operação.

O job de exemplo (`EnviarBoasVindas`), o pedido e o controller estão em `exemplos/laravel.php`, com o namespace `Exemplos\Laravel`. Ajuste o namespace para o do seu projeto.

O controller de exemplo grava a marca do evento, despacha o job `ProcessarEventoBoreal` e só então responde 200. Se o despacho falhar, a marca é apagada e a exceção é relançada: a resposta de erro faz o Dispara reenviar o evento. O processamento fica no job, onde entra o código do parceiro.

Os iteradores podem esperar 60 segundos em resposta 429 (veja Listas). Use-os em job ou comando, não em requisição web.

Rota do webhook, em `routes/api.php`. Não use `routes/web.php`: ela aplica verificação de CSRF, e o Dispara não envia token CSRF. Nas aplicações Laravel 11 em diante, o arquivo `routes/api.php` só existe depois de `php artisan install:api`. Por padrão, o Laravel põe o prefixo `/api` nas rotas desse arquivo: a rota abaixo é `/api/boreal/webhook`, e essa é a URL que você cadastra em `definirWebhook`.

```php
use Exemplos\Laravel\ControladorWebhookBoreal;
use Illuminate\Support\Facades\Route;

Route::post('/boreal/webhook', ControladorWebhookBoreal::class)->middleware('boreal.webhook');
```

O middleware `boreal.webhook` confere a assinatura sobre o corpo bruto e deixa o evento em `$request->attributes->get('boreal_evento')`. Em falha, responde 401.

## Webhook do Dispara

O Dispara envia um POST por evento (`mensagem_recebida` ou `canal_em_espera`). Confira a assinatura antes de usar o evento:

```php
use Boreal\BorealWebhookErro;
use Boreal\Webhook;

// Corpo bruto da requisição, como chegou. Não faça json_decode antes.
$corpo = file_get_contents('php://input');

try {
    $evento = Webhook::verificar(
        corpo: $corpo,
        assinatura: $_SERVER['HTTP_BOREAL_ASSINATURA'] ?? null,
        segredo: $segredoDoWebhook,
    );
} catch (BorealWebhookErro $erro) {
    http_response_code(401);
    exit;
}

if ($evento['evento'] === 'mensagem_recebida') {
    // Guarde $evento['id']: o Dispara reenvia o mesmo evento em falhas; descarte os repetidos.
}
```

- Lança `BorealWebhookErro` com `motivo`: `assinatura_ausente`, `assinatura_invalida`, `horario_vencido` ou `corpo_invalido`. `corpo_invalido` vale para corpo que não é um objeto JSON, como `[]`.
- Segredo vazio ou só com espaços: `Webhook::verificar` lança `\InvalidArgumentException` e não confere nada. Isso é erro de configuração.
- Recomendação: responda 401 quando a verificação falhar. Qualquer resposta que não seja 2xx faz o Dispara reenviar o evento.
- A assinatura é calculada sobre os bytes recebidos. JSON lido e reescrito invalida a assinatura.
- Recusa diferença de relógio maior que 5 minutos.
- Responda 2xx em até 10 segundos. Redirecionamento conta como falha.
- Responda 2xx só depois de guardar o evento. Em produção, guarde o `id` e o evento juntos, numa transação, em tabela com chave única no `id`, e só depois responda 200. Um worker processa a tabela. Não marque o `id` antes de guardar o evento: se o servidor cair no meio, o reenvio vira repetido e o evento se perde.
- O `exemplos/parceiro.php` só verifica e responde 200, sem guardar. Não use esse trecho em produção sem a etapa de guardar.
- O Dispara reenvia o mesmo evento em falhas, com intervalos crescentes, e descarta o evento na 10ª falha. Descarte os repetidos pelo `id` do evento. O SDK não guarda estado.
- Evento de tipo novo, com assinatura válida, segue como está. Confira `$evento['evento']` antes de acessar os campos.
- `midia.url` vale 24 horas.

### `canal_em_espera`

Chega quando as entregas de uma solicitação entram em espera, por falta de número com respostas suficientes. O corpo traz `solicitacao` e `proximo_canal`: o próximo canal da ordem, ou `null` se não há mais. Para passar ao próximo canal, chame `passarProximoCanal` com o id da solicitação:

```php
if ($evento['evento'] === 'canal_em_espera' && $evento['proximo_canal'] !== null) {
    $dispara->passarProximoCanal($evento['solicitacao']);
}
```

Sem próximo canal (`proximo_canal` nulo), não há o que passar: decida o que fazer com o pedido.

## Setores do Dispara

Um número de WhatsApp pode estar em um ou mais setores, como Comercial e Suporte. Sem informar setor, vale o Comercial, então o código que já existe não muda. Outros setores dependem de liberação pela Boreal: sem ela, a API responde `400`.

Os métodos de setor e os campos `setor` e `setores` existem a partir da versão 0.4.0 do SDK.

```php
$setores = $dispara->listarSetores()['setores']; // o Comercial vem primeiro
$dispara->solicitarEnvio(
    ['canais' => ['whatsapp'], 'mensagem' => 'pedido-pronto', 'contatos' => [$contatoId], 'setor' => 'suporte'],
    'suporte:pedido-123',
);
```

- `setor` é o código (`suporte`), não o nome exibido. Sem ele, o envio sai pelo Comercial.
- Trocar os setores de um número é `definirSetoresConexao($id, ['setores' => ['comercial', 'suporte']])`. Se o setor já tem outro número geral, a API responde `409` com `codigo` `setor_ocupado`, e o conjunto anterior fica como estava: `catch (BorealErro $erro) { if ($erro->codigo === 'setor_ocupado') { ... } }`.
- `definirWebhook` sem `setores` mantém a lista atual. O SDK não manda o campo quando você não o informa.
- Os eventos trazem `setores`: `$evento['mensagem']['setores']` em `mensagem_recebida` e `$evento['setores']` em `canal_em_espera`. A API sempre envia a chave, então leia direto. Só um evento gravado antes de a API enviar setores chega sem ela: nesse caso confira com `array_key_exists` antes de ler.

## Comanda do Vazei

Cada operação pede uma permissão do perfil de quem gerou o token. Sem ela, a API responde `403`:

| Permissão (nome na API) | Nome no Hub | O que libera |
|---|---|---|
| `vazei_ver` | Ver loja e comandas | Ler a loja, as comandas e o extrato |
| `vazei_lancar` | Abrir comandas pelo QR e lançar pedidos | Abrir comanda, lançar itens, juntar e separar mesas, dividir lançamento |
| `vazei_caixa` | Marcar saída e cancelar lançamentos | Cancelar lançamento, fechar comanda, pedir estorno |
| `vazei_configurar` | Configurar loja | Editar a loja (inclusive o limite sem histórico), pedir saque |

**Atenção: este exemplo roda em produção por padrão. `comandaFechar` cobra de verdade o cartão salvo do cliente.** Para testar, use o ambiente de homologação e confirme antes com a Boreal que a cobrança dele está em modo de teste.

```php
use Boreal\BorealVazei;

$vazei = new BorealVazei(token: $tokenLoja);

// Cada chamada pede a chave ao registro. A mesma operação e a mesma referência devolvem a mesma chave.
$chaveAbrir = $registro->chavePara('comandaAbrir', $referenciaComanda);
$comanda = $vazei->comandaAbrir(['codigo' => $codigoDoQr, 'rotulo' => 'camisa azul'], chaveIdempotencia: $chaveAbrir);

$chaveLancar = $registro->chavePara('lancamentoCriar', $referenciaItem);
$vazei->lancamentoCriar(
    $comanda['id'],
    ['descricao' => 'Café', 'quantidade' => 2, 'valorUnitarioCentavos' => 450, 'compartilhar' => false],
    chaveIdempotencia: $chaveLancar,
);

$chaveFechar = $registro->chavePara('comandaFechar', $referenciaComanda);
$vazei->comandaFechar($comanda['id'], chaveIdempotencia: $chaveFechar);
```

`$referenciaItem` tem de identificar o item (por exemplo, o id do item no seu sistema), não a comanda nem a mesa. Dois itens diferentes precisam de referências diferentes, senão o segundo recebe a chave do primeiro e a API o trata como repetição.

O arquivo `exemplos/parceiro.php` tem as mesmas chamadas como funções. Elas pedem a chave ao `RegistroDeChaves`, que a devolve igual para a mesma operação e referência.

- `comandaAbrir` usa o código do QR que o cliente mostra. Ele vale uma vez, por 10 minutos. `rotulo` é opcional: um texto livre para a equipe achar a comanda. O cliente não vê.
- `comandaFechar` cobra o cartão salvo do cliente. Antes de fechar comandas em homologação, confirme com a Boreal que a cobrança está em modo de teste.
- `cliente_nome` pode ser o e-mail, quando a pessoa não informou nome. Trate como dado pessoal.
- `comandas` não pagina: devolve o histórico inteiro da loja. Filtre por `status`.

Sem o QR, peça a autorização pelo CPF. O cliente responde no site do Vazei em até 3 minutos:

```php
$chaveSolicitar = $registro->chavePara('solicitacaoCriar', $referenciaComanda);
$solicitacao = $vazei->solicitacaoCriar(['cpf' => $cpfDoCliente, 'rotulo' => 'camisa azul'], chaveIdempotencia: $chaveSolicitar);
while ($solicitacao['status'] === 'pendente') {
    sleep(3);
    $solicitacao = $vazei->solicitacao($solicitacao['id']);
}
if ($solicitacao['status'] !== 'autorizada') {
    throw new RuntimeException('Não autorizado: peça o QR ou cobre agora');
}

$abertas = $vazei->comandaBuscar(['cpf' => $cpfDoCliente, 'status' => 'aberta']);
```

- Só `autorizada` libera o consumo. A resposta é a mesma para CPF sem cadastro, e a solicitação expira.
- Repetir `solicitacaoCriar` para o mesmo CPF, com outra chave, cancela a anterior. `solicitacaoCancelar` desiste.
- Limites: 5 solicitações por CPF e 60 por loja a cada 10 minutos; `comandaBuscar`, 120 por loja a cada 10 minutos. Acima disso, 429.
- `comandaBuscar` só acha quem cadastrou o CPF no Vazei. O CPF vai no corpo, nunca na URL.

## Armazém

O Armazém controla o estoque. Cada operação exige uma capacidade do token, marcada no Hub em **Tokens de API**, no sistema Armazém:

| Capacidade (nome no Hub) | Nome na API | O que libera |
|---|---|---|
| Ver estoque | `armazem_ver` | Lojas, locais, fornecedores, produtos (inclusive a ficha, grupos, motivos e busca de lote), saldo, movimentos, entradas, etiquetas e sincronização de saldos |
| Movimentar estoque | `armazem_movimentar` | Baixas e estornos, ajustes, transferências, inventários e produções (inclusive a leitura deles), bloqueio e liberação de lote, e entrada e baixa pela etiqueta |
| Gerir catálogo | `armazem_gerir_catalogo` | Produtos, receitas e cadastros (fornecedores e as outras entidades) |
| Gerir notas fiscais | `armazem_gerir_notas` | Entradas de nota (salvar, integrar, desfazer, ignorar, excluir, transferir) e geração de etiquetas |
| Imprimir etiquetas | `armazem_imprimir_etiquetas` | Remessas e etiquetas |

Sem a capacidade, a API responde `403`.

```php
use Boreal\BorealArmazem;

$armazem = new BorealArmazem(token: $tokenArmazem);

// Produtos, 100 por página: pare quando já passou do total.
$produtos = [];
for ($pagina = 1; ; $pagina++) {
    $r = $armazem->produtos(['pagina' => $pagina]);
    array_push($produtos, ...$r['itens']);
    if ($pagina * 100 >= $r['total']) {
        break;
    }
}

// Baixa de 1,5 unidade. O identificador é o seu número de pedido. A chave é gerada uma vez e guardada com o pedido.
$baixa = $armazem->baixaRegistrar([
    'identificador' => 'pedido-1234',
    'localId' => '<id do local>',
    'itens' => [['produtoId' => $produtos[0]['id'], 'quantidade' => 1.5]],
], novoUuid());
echo $baixa['baixaId'] . ' ' . $baixa['identificador'];

// Saldos alterados desde o último cursor. Guarde o cursor no seu banco a cada página.
$cursor = 0; // na primeira vez; depois, o último cursor guardado
do {
    $pagina = $armazem->sincronizacaoSaldos(['estabelecimentoId' => '<id do estabelecimento>', 'cursor' => $cursor, 'limite' => 100]);
    // aplique $pagina['itens'] ao seu estoque
    $cursor = $pagina['cursor'];
} while ($pagina['temMais']);
```

`novoUuid()` é a função de [Chaves de idempotência](#chaves-de-idempotência).

Regras que você precisa conhecer:

- A chave de idempotência precisa ser UUID, como `novoUuid()`. Sem UUID, a API responde `400` (`Informe Idempotency-Key no formato UUID.`). O SDK não confere o formato; ele só recusa chave vazia, só com espaços ou fora do ASCII visível.
- Mesma chave com o mesmo corpo: a API devolve o resultado da primeira vez e não repete o efeito. Mesma chave com outro corpo: `409` (`A chave de idempotência já foi usada com outro conteúdo`).
- Páginas: lojas, locais, fornecedores e produtos têm 100 por página; saldo, saldo por lote, movimentos e entradas têm 50; baixas têm até 50 (menos de 50 é a última). O tamanho da página depende da lista. Pare quando `pagina * tamanho >= total`, com o tamanho da lista. Inventários mostram só os 50 mais recentes, e produções só as 30 mais recentes, sem paginação.
- Sincronização de saldos: `limite` de 1 a 100 (padrão 100). Avance com o `cursor` devolvido até `temMais` ser falso, e guarde o último cursor.
- Quantidades aceitam fração (`1.5`): precisam ser positivas.
- Salvar substitui o que você omitir. Em `produtoSalvar`, `lojas` é obrigatório, com ao menos uma loja: na alteração, só as lojas enviadas mudam, e as embalagens omitidas são apagadas. Em `cadastroSalvar`, o campo omitido fica vazio; em fornecedor, `tipos` omitido vira só FORNECEDOR, e quem também era cliente perde CLIENTE: envie `tipos` para manter. Em `entradaSalvar`, o campo omitido volta ao vazio e os itens omitidos são removidos. Para mudar um campo, leia antes e reenvie o resto.

## Chama

O Chama é o CRM: contatos, empresas, fluxos e negócios. A API do Chama só funciona com o **plano Integrador** (e com a licença de sócio). Em outro plano, cada chamada responde `403`, mesmo com o token certo e as capacidades marcadas.

As capacidades do token, no sistema Chama:

| Capacidade (nome no Hub) | Nome na API | O que libera |
|---|---|---|
| Ver atendimentos | `chama_ver` | Leitura de contatos, empresas, fluxos e negócios |
| Gerir contatos | `chama_gerir_contatos` | Criar e editar contatos e empresas |
| Gerir negócios | `chama_gerir_negocios` | Criar negócios, mudar de etapa e marcar como ganho ou perdido |

```php
use Boreal\BorealChama;

$chama = new BorealChama(token: $tokenChama);

// Procura pelo nome; se não achar, cadastra.
$busca = $chama->contatos(['busca' => 'Maria Souza']);
$contatoId = $busca['itens'][0]['id'] ?? null;
if ($contatoId === null) {
    $contatoId = $chama->contatoCriar(['nome' => 'Maria Souza'], novoUuid())['id'];
}

// Negócio na primeira etapa do primeiro fluxo.
$fluxo = $chama->fluxos()['fluxos'][0];
$negocio = $chama->negocioCriar([
    'nome' => 'Plano anual',
    'fluxoId' => $fluxo['id'],
    'etapaId' => $fluxo['etapas'][0]['id'],
    'contatoId' => $contatoId,
], novoUuid());
echo $negocio['id'];
```

Regras que você precisa conhecer:

- A chave de idempotência segue as mesmas regras do Armazém: UUID, e a mesma chave com outro corpo responde `409`.
- Contatos e empresas têm 100 por página, com `total`. `busca` aceita até 100 caracteres.
- `contatoEditar` substitui o cadastro: campo omitido fica vazio.

## Chaves de idempotência

Armazém e Chama exigem UUID (veja as regras em [Armazém](#armazém) e [Chama](#chama)). Nas outras APIs, a chave é um texto livre dentro das regras abaixo.

A chave de idempotência precisa ser ASCII imprimível (de 0x20 a 0x7E) e ter ao menos um caractere que não seja espaço. Chave vazia, só com espaços, com acento ou com controle é recusada antes de qualquer envio.

Os métodos de escrita com chave recebem a chave como argumento obrigatório, do tipo `string`. A posição varia: é o último argumento em cada método (o primeiro em `saquePedir`, o segundo em `solicitarEnvio`, o terceiro em `lancamentoCriar`). Por isso, passe a chave pelo nome, `chaveIdempotencia:`, como nos exemplos.

A chave precisa ser estável: a mesma operação sobre o mesmo objeto usa sempre a mesma chave, inclusive depois de uma falha. A regra é pedi-la a um registro que grava a chave na primeira vez e a devolve nas próximas. Assim, uma repetição não gera uma chave nova.

```php
interface RegistroDeChaves
{
    /** Devolve a chave já gravada para esta operação e referência; se não houver, gera um UUID, grava e devolve. */
    public function chavePara(string $operacao, string $referencia): string;
}
```

Um UUID vale para o Dispara, para o Gostei e para o Vazei. Para envios do Dispara, a chave pode ser o próprio UUID do registro, como abaixo, ou uma chave derivada do id do pedido (`pedido-<id>`), desde que seja sempre a mesma para o mesmo pedido.

```php
/** UUID versão 4. Só o registro chama esta função: a chave é gravada antes de qualquer chamada à API. */
function novoUuid(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
}

/**
 * Registro com PDO, em SQLite. A chave primária em (operacao, referencia) faz duas gravações
 * concorrentes da mesma operação ficarem com uma só chave: o INSERT ignora a duplicata e o SELECT lê a gravada.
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
```

Como usar:

1. Peça a chave ao registro, antes da primeira chamada: `$chave = $registro->chavePara('lancamentoCriar', $referenciaItem);`.
2. Chame a API com essa chave.
3. Se a chamada falhar ou a resposta se perder, faça a mesma chamada de novo. O registro devolve a mesma chave.

A referência identifica o objeto: o pedido, a comanda ou o item. Dois objetos diferentes precisam de referências diferentes.

Não gere a chave dentro da chamada, como em `comandaAbrir([...], chaveIdempotencia: novoUuid())`. Cada repetição geraria uma chave nova, e a API trataria a repetição como outra operação. Mesmo com `novoUuid()` no registro, a chave tem de ser lida do registro e não gerada na chamada.

- Dispara: de 1 a 160 caracteres, com letras ASCII, números, sublinhado, ponto, dois-pontos e hífen. A documentação diz que a mesma chave com o mesmo conteúdo devolve a mesma resposta, e que conteúdo diferente devolve 409. Em `solicitarEnvio`, a repetição devolve a mesma solicitação. Um segundo envio diferente para o mesmo pedido precisa de outra referência (por exemplo, o pedido mais o número do envio), senão a API responde 409.
- Gostei: UUID, exigido em `importarClientes`. Reenvie a mesma chave para repetir uma tentativa. Com outro conteúdo sob a mesma chave, a API responde 409 (`A chave de idempotência já foi usada com outro conteúdo.`).
- Vazei: UUID. A mesma operação sobre o mesmo objeto usa a mesma chave, pedida ao registro. A chave vale por token. Com a mesma chave e o mesmo corpo, a API devolve a mesma resposta; com outro corpo, responde 409.

## Erros

Erros da API lançam `Boreal\BorealErro`, com `status`, `codigo`, `detalhe`, `operacao` e `tentarDeNovoEm` (em segundos, quando a API informa). O token não aparece na mensagem nem no rastreamento. O SDK não encadeia a exceção anterior, para que o cabeçalho `Authorization` não chegue ao rastreamento.

```php
use Boreal\BorealErro;

try {
    $dispara->solicitarEnvio($dados, chaveIdempotencia: $chaveEnvio);
} catch (BorealErro $erro) {
    // Registre só o status e o código: a mensagem vem da API.
    error_log("Boreal {$erro->operacao}: {$erro->status} {$erro->codigo}");

    if ($erro->status === 429) {
        // Espere $erro->tentarDeNovoEm segundos. Se for null, espere 60, como os iteradores fazem.
    }
}
```

- 503: o SDK repete até duas vezes, mas só leituras e escritas com chave de idempotência.
- Falha de rede, sem resposta (`codigo` `falha_de_rede`, `status` 0): vale a mesma regra do 503.
- Tempo esgotado (`tempoLimiteMs`, `codigo` `tempo_esgotado`, `status` 0): não é repetido. O prazo vale por tentativa.
- 429: o SDK não repete. Espere o tempo indicado em `tentarDeNovoEm`. Se ele vier nulo, espere 60 segundos, como os iteradores fazem.
- Resposta 200 que não é JSON lança `BorealErro` com `codigo` `resposta_invalida`.
- Redirecionamento não é seguido. `baixarMidiaResposta` devolve a URL do `Location` em `['url' => ...]`.

## Listas

Em 429, o iterador espera o `Retry-After` (ou 60 s, se a API não informar) e pede a mesma página de novo, até duas vezes seguidas. Se a API pedir mais de 600 s (10 minutos), o iterador não espera nem repete: lança o erro 429 com `tentarDeNovoEm` preenchido, e você decide quando tentar.

- `listarLicencasDaConta` devolve 50 licenças por padrão, no máximo 100, e não tem cursor. Uma conta com mais de 100 licenças não tem como listar todas pelo SDK.
- `percorrerContatos`, `percorrerRespostas` e `percorrerClientes` são geradores. Seguem o cursor até o fim:

```php
foreach ($dispara->percorrerRespostas(['limite' => 100]) as $resposta) {
    // Um item por vez. A API é consultada de novo quando a página acaba.
}
```

- Em 429, os iteradores esperam o tempo que a API pede em `Retry-After` (`tentarDeNovoEm`), ou 60 segundos quando ela não informa, e pedem a mesma página de novo, até duas vezes seguidas. Use-os em job ou comando, não em requisição web.

Armazém e Chama têm páginas por número e `total`, sem iterador. Armazém: 100 por página em lojas, locais, fornecedores e produtos; 50 em saldo, saldo por lote, movimentos e entradas; baixas até 50 (menos de 50 é a última). O tamanho da página depende da lista. Chama: 100 por página em contatos e empresas. Sincronização de saldos avança por `cursor` até `temMais` ser falso.

## Ambiente

- O padrão é `'producao'`. Use `ambiente: 'homologacao'` só com um token gerado no Hub de homologação, nunca com token de produção.
- Em produção, envio e escrita valem de verdade: envio por WhatsApp vai ao número real.
- Confirme com a Boreal os endereços de produção antes de ir ao ar.
- A API do Hub em homologação ainda não está publicada. Confirme antes de testar a integração completa.
- Nenhum número de WhatsApp está conectado em homologação. Solicitações por WhatsApp ficam pendentes; nada é entregue.
- Não use o canal `email` do Dispara em homologação.
- Use números de teste que você controla.

## Dados pessoais

Este pacote recebe e envia nomes, telefones, e-mails e mensagens de pessoas. Trate esses dados como dados pessoais.

## Licença

MIT. Veja o arquivo `LICENSE`.
