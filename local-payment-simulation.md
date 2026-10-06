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
TESTUSER3422842295324959056

senha
1GeQ2Tf61w

https://auth.mercadopago.com/authorization?client_id=1331231469600671&response_type=code&platform_id=mp&scope=offline_access&redirect_uri=https%3A%2F%2Fparagraph-disposal-ground.ngrok-free.dev%2Fseller%2Fmercado-pago%2Fcallback&state=kUlpwsCru3v6gCNpap6YrlghNrMq5pPotHMr0P6D&code_challenge=gU-UBa3eDdbvt2yQ8lfm6RDfTkzpXnW9BVdPxjKL3jY&code_challenge_method=S256

Atualização para amanhã:

colocar um botão de desconectar conta, similar a esse:

<div x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="transition ease-in duration-75" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95" class="absolute z-50 mt-2 w-48 rounded-md shadow-lg ltr:origin-top-right rtl:origin-top-left end-0" @click="open = false">

<div class="rounded-md ring-1 ring-black ring-opacity-5 py-1 bg-white">
<a class="block w-full px-4 py-2 text-start text-sm leading-5 text-gray-700 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 transition duration-150 ease-in-out" href="http://e-commerce.test/profile">Profile</a>
<!-- Meus Pedidos (Comprador) -->
<a class="block w-full px-4 py-2 text-start text-sm leading-5 text-gray-700 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 transition duration-150 ease-in-out" href="http://e-commerce.test/meus-pedidos">Meus Pedidos</a>

                        <!-- Minhas Entregas (Vendedor) -->
                        <a class="block w-full px-4 py-2 text-start text-sm leading-5 text-gray-700 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 transition duration-150 ease-in-out" href="http://e-commerce.test/minhas-entregas">Minhas Entregas</a>

                        <!-- Authentication -->
                        <form method="POST" action="http://e-commerce.test/logout">
                            <input type="hidden" name="_token" value="qxppOxKCIkGsKh2lloINvydraoolGiFaaiAg98pl" autocomplete="off">
                            <a class="block w-full px-4 py-2 text-start text-sm leading-5 text-gray-700 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 transition duration-150 ease-in-out" href="http://e-commerce.test/logout" onclick="event.preventDefault();
                                                this.closest('form').submit();">Log Out</a>
                        </form>
        </div>
    </div>
