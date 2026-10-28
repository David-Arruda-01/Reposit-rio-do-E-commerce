# Executar o Payment Brick em outra máquina

Este guia prepara o projeto Laravel, o Payment Brick em sandbox e o ngrok em uma máquina Windows. O Payment Brick usa uma chave pública `TEST-...` no navegador e um Access Token de teste no servidor. Os dados de cartão são tokenizados pelo SDK do Mercado Pago; PAN e CVV não passam pelo Laravel.

## Pré-requisitos

- PHP 8.3 ou superior, Composer e extensões Laravel necessárias, incluindo `pdo_mysql`.
- MySQL ou MariaDB iniciado.
- Node.js/npm compatíveis com o Vite do projeto.
- ngrok instalado e autenticado (`ngrok config add-authtoken ...`). Digite o token diretamente no terminal; não o coloque neste arquivo nem no `.env`.

Confira as versões no PowerShell:

```powershell
php -v
composer --version
node --version
npm --version
ngrok version
```

## Instalação

No PowerShell, clone o repositório e entre na pasta do projeto:

```powershell
git clone <url-do-repositorio> ecommerce-app
Set-Location ecommerce-app
if (!(Test-Path .env)) { Copy-Item .env.example .env }
composer install
npm ci
```

Crie o banco MySQL `ecommerce_db` (ou outro nome e atualize `DB_DATABASE` no `.env`). Com o cliente MySQL disponível no PATH:

```powershell
mysql -u root -p -e "CREATE DATABASE ecommerce_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Edite o `.env` local. Não substitua nem publique segredos com valores de exemplo:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ecommerce_db
DB_USERNAME=root
DB_PASSWORD=<senha-do-mysql>

MERCADO_PAGO_MODE=sandbox
MERCADO_PAGO_PUBLIC_KEY=TEST-<chave-publica>
MERCADO_PAGO_ACCESS_TOKEN=TEST-<access-token>
MERCADO_PAGO_WEBHOOK_KEY=<chave-secreta-do-webhook>
MERCADO_PAGO_PUBLIC_URL=https://<dominio-https-do-ngrok>
```

Gere a chave Laravel, crie as tabelas e compile os assets:

```powershell
php artisan key:generate
php artisan migrate
npm run build
php artisan config:clear
```

Não é necessário rodar `php artisan db:seed` para o pagamento. Crie uma conta de cliente pela tela `/register`.

## SQLite para testes

O PHPUnit está configurado para usar SQLite em memória, mesmo quando o app usa MySQL. Confirme que o PHP CLI carregou o driver:

```powershell
php --ini
php -m | Select-String 'pdo_sqlite|sqlite3'
```

Se não aparecer `pdo_sqlite`, abra o `php.ini` indicado por `php --ini`, habilite as DLLs que acompanham essa instalação do PHP e reinicie o terminal:

```ini
extension=pdo_sqlite
extension=sqlite3
```

Depois, rode os testes do fluxo de pagamento:

```powershell
php artisan test --filter='LocalPaymentSimulationTest|MercadoPagoCheckoutTest'
```

Os testes de pagamento usam HTTP fake e não criam cobranças. No estado atual do projeto, a suíte feature completa tem uma falha preexistente em `DeliveryStatusUpdateTest`: ela tenta gravar `is_seller` em `users`, coluna ausente no esquema.

## Iniciar aplicação e ngrok

Abra um PowerShell na raiz do projeto e mantenha o servidor rodando:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Em outro PowerShell, mantenha o túnel rodando:

```powershell
ngrok http 8000
```

Copie a URL HTTPS mostrada pelo ngrok, por exemplo `https://abc123.ngrok-free.app`, e coloque-a em `MERCADO_PAGO_PUBLIC_URL` no `.env`, sem barra final. Em seguida limpe o cache:

```powershell
php artisan config:clear
```

Se o domínio ngrok mudar, atualize essa variável e execute `php artisan config:clear` novamente. A URL pública é usada pelo servidor para configurar `notification_url`; o `APP_URL` pode continuar como endereço local.

Teste o túnel acessando `https://<dominio-https-do-ngrok>/up`; a resposta esperada é `200`. A rota de webhook é `POST /api/mercado-pago/webhook`.

## Compra de teste

1. Abra a URL HTTPS do ngrok, registre ou autentique um cliente e crie um pedido com estoque suficiente.
2. No Payment Brick, use os cartões e os nomes de titular indicados pela documentação de teste do Mercado Pago. Use um e-mail de pagador diferente do e-mail da sua conta Mercado Pago.
3. Deixe o terminal do ngrok e o servidor Laravel em execução até o retorno e a notificação do pagamento.
4. Confirme no pedido que o status mudou somente após a API/webhook informar aprovação.

Use exclusivamente credenciais `TEST-...` enquanto `MERCADO_PAGO_MODE=sandbox`. A chave pública pode ser enviada ao navegador; Access Token e chave do webhook são segredos: mantenha-os apenas no `.env`, não os envie em mensagens, nem faça commit desse arquivo. Se forem expostos, revogue-os e gere novos no painel Mercado Pago.

O formulário de simulação local permanece disponível como alternativa de desenvolvimento. Ele não chama o Mercado Pago nem realiza cobranças.

### Destaque pago de anúncios em desenvolvimento

No painel do seller, use **Destacar** ou **Renovar destaque** ao lado de cada produto ou serviço. Cada anúncio tem seu próprio período: 1 dia por R$ 0,25, 1 semana por R$ 0,50, 1 mês por R$ 1,00 ou 1 ano por R$ 10,00. A renovação é manual; uma aprovação simulada ativa o destaque e uma renovação antecipada começa após o vencimento atual.

O checkout de destaque existe apenas nos ambientes `local` e `testing` e não realiza cobrança real. O anúncio só aparece em destaque depois de `APRO` e enquanto o período estiver vigente. Para criar a tabela dessa funcionalidade, execute `php artisan migrate`.

Enquanto houver destaque ativo, o seller pode usar **Cancelar promoção** na listagem. O cancelamento encerra imediatamente o destaque atual e períodos pagos futuros do mesmo anúncio, preserva o histórico e não gera reembolso.

## Documentação

- [Payment Brick: renderização](https://www.mercadopago.com.br/developers/pt/docs/checkout-bricks/payment-brick/default-rendering)
- [Payment Brick: envio de pagamentos com cartão](https://www.mercadopago.com.br/developers/pt/docs/checkout-bricks/payment-brick/payment-submission/cards)
- [Webhooks](https://www.mercadopago.com.br/developers/pt/docs/checkout-bricks/additional-content/your-integrations/notifications/webhooks)
- [Compras de teste](https://www.mercadopago.com.br/developers/pt/docs/checkout-bricks/integration-test/test-payment-flow)
- [Material da disciplina](https://docs.google.com/spreadsheets/d/1kGOUFJGP3MYCLZxG4wmwbjxwl2hEdutE/edit?usp=sharing&ouid=107542092147104354654&rtpof=true&sd=true)

## No terminal do vscode

ngrok http 8000 --host-header=e-commerce.test

php artisan serve

usuario teste vendedor 1
TESTUSER8926403246867502392

senha
4VkzR8toVB

usuario teste vendedor 2
TESTUSER5368253801788435242

senha
NgCAQiQaop

usuario teste comprador
TESTUSER2713917460267079696

o email dele
test_user_3422842295324959056@testuser.com

senha
OH0K263qm4

O marketplace
TESTUSER5063456593349370826

a senha
9Jr9ecjQCx

## Notificações de pagamento pelo WAHA

Abra no navegador: http://127.0.0.1:3000/dashboard

Se pedir usuário e senha, consulte WAHA_DASHBOARD_USERNAME e WAHA_DASHBOARD_PASSWORD no arquivo local docker\waha.env.
Não compartilhe esses valores.

## Configuração local do WAHA

O arquivo `docker/docker-compose.yml` define o container WAHA e mantém os dados da sessão no volume persistente `waha_sessions`. A configuração local com credenciais fica em `docker/waha.env`, ignorada pelo Git. Para preparar uma nova instalação, copie `docker/waha.env.example` para `docker/waha.env` e defina chaves longas e aleatórias. O `WAHA_API_KEY` deve ser igual ao `WAHA_API_KEY` do `.env` do Laravel.

Na raiz do projeto, inicie o WAHA com:

```powershell
docker compose -f docker\docker-compose.yml up -d
```

Se o container `waha-local` já tiver sido criado manualmente, remova somente o container antes da primeira inicialização pelo Compose. A sessão continua no volume `waha_sessions`:

```powershell
docker rm -f waha-local
docker compose -f docker\docker-compose.yml up -d
```

Para parar o serviço sem apagar os dados da sessão:

```powershell
docker compose -f docker\docker-compose.yml stop
```

O worker das notificações Laravel é um processo separado e deve continuar em execução:

```powershell
php artisan queue:work --tries=5 --timeout=15
```

Quando um pedido muda de `nao_pago` para `pago`, a aplicação enfileira uma mensagem para o comprador e outra para o vendedor: `pagamento do pedido {id} realizado com sucesso`. O envio acontece depois da confirmação do pagamento, tanto no fluxo do Mercado Pago quanto na simulação local. Reprocessar uma confirmação já aplicada não cria novas mensagens.

O WAHA deve estar em execução, com uma sessão do WhatsApp autenticada pelo QR code. Configure no `.env`:

```dotenv
WAHA_BASE_URL=http://127.0.0.1:3000
WAHA_API_KEY=<chave-configurada-no-waha>
WAHA_SESSION=default
WAHA_TIMEOUT=10
```

Se a autenticação por API key estiver habilitada no WAHA, `WAHA_API_KEY` deve conter a mesma chave no `.env` do Laravel e em `docker/waha.env`. Esses arquivos são locais e não devem ser adicionados ao repositório. Depois de alterar as variáveis do Laravel, atualize a configuração e mantenha um worker ativo:

```powershell
php artisan config:clear
php artisan queue:work --tries=5 --timeout=15
```

O comprador e o vendedor precisam ter números brasileiros válidos cadastrados no campo **Telefone / WhatsApp** do perfil. O campo já aceita números com DDD; a aplicação os converte para o formato internacional usado pelo WAHA. Sem telefone válido, o envio é ignorado e registrado no log da aplicação. Falhas de comunicação com o WAHA são registradas e a fila tenta novamente.

O envio usa o endpoint [`POST /api/sendText` da API do WAHA](https://waha.devlike.pro/docs/how-to/send-messages/).

## Painel administrativo

O painel `/admin` é restrito a usuários com `is_admin`. Para promover uma conta existente, defina seu endereço em `ADMIN_EMAILS` no `.env` e execute `php artisan db:seed --class=AdminUserSeeder`. Essa permissão não é aceita pelo cadastro público. Suspensões administrativas são registradas em `admin_action_logs`; os logs técnicos exibidos no painel são paginados e têm dados sensíveis redigidos.

ADMIN_EMAILS só promove contas existentes; não cria o usuário nem define a senha.

Se ainda não existe, abra /register e crie uma conta com admin@example.com e a senha password.
Na raiz do projeto, rode:

php artisan config:clear
php artisan db:seed --class=AdminUserSeeder

## Nota

Ao criar um pedido ele não está sendo criado com o seller_id, checkout_group, platform_fee, seller_amount, payment_reference, mercado_pago_preference_id, mercado_pago_idempotency_key, refund_reference, refund_idempotency_key, refunded_at,para registrar a preferencia de pagamento.
