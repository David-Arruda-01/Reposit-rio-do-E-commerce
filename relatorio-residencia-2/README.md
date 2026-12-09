# Relatório técnico — Plataforma de comércio eletrônico

**David Arruda de Souza — Plataforma de comércio eletrônico — Versão final**

## 1. Apresentação

Este relatório descreve o sistema de comércio eletrônico desenvolvido neste projeto, incluindo sua interface, seus processos de negócio e sua implementação no servidor. A aplicação aproxima compradores e vendedores em um catálogo que reúne produtos e serviços. Além da navegação e da compra, contempla gestão de anúncios, acompanhamento de pedidos, pagamentos, ferramentas administrativas e comunicação por WhatsApp.

O documento foi elaborado a partir da estrutura e do comportamento encontrados no código-fonte. Informações institucionais, como nome do estudante, curso, instituição e orientação, não foram incluídas porque não estão especificadas no projeto.

## 2. Objetivo e escopo

O objetivo do sistema é oferecer uma plataforma web na qual:

- compradores possam consultar e filtrar ofertas, adicionar itens ao carrinho, realizar pedidos e acompanhar entregas;
- vendedores possam cadastrar e administrar produtos e serviços, acompanhar pedidos e conectar sua conta de pagamentos;
- administradores possam moderar contas e anúncios, administrar banners e consultar registros de auditoria e aplicação.

O catálogo reúne dois tipos de anúncio. Produtos possuem controle de estoque e informações físicas (dimensões e peso); serviços possuem informações de duração e modalidade de atendimento. O checkout agrupa a compra por vendedor, e o pagamento pode seguir os fluxos de simulação local ou de integração com o Mercado Pago conforme as configurações e o ambiente em execução.

## 3. Tecnologias e arquitetura

O projeto utiliza:

- PHP 8.3 e Laravel 13 no servidor (versão instalada no lockfile: 13.23.0);
- Blade para renderização das páginas HTML;
- Eloquent ORM e migrations para acesso e evolução do banco de dados;
- MySQL na configuração de exemplo; os testes usam SQLite em memória;
- Vite, Tailwind CSS e Alpine.js para compilar os assets e implementar interações na interface;
- PHPUnit 12.5 para testes automatizados;
- Mercado Pago para pagamentos e conexão de contas de vendedores;
- WAHA como serviço de envio de mensagens pelo WhatsApp.

A aplicação segue a organização convencional do Laravel: rotas recebem as requisições, controladores conduzem os fluxos, modelos representam os dados e serviços encapsulam regras de negócio e integrações. Middleware protege áreas que exigem autenticação, autorização administrativa ou controle de contas suspensas. Um job de fila executa notificações relacionadas a pedidos pagos.

## 4. Frontend

### 4.1 Estrutura visual

As telas são implementadas principalmente com templates Blade em `resources/views`. O projeto utiliza um layout para visitantes, um layout autenticado e componentes reutilizáveis de navegação, formulário, botões, menus, modais e identidade visual. Há também componentes e parciais específicos, como o link de contato por WhatsApp e elementos reutilizados nas páginas de administração.

O CSS de `resources/css/app.css` é processado com Tailwind CSS. O JavaScript de `resources/js/app.js` inicializa Alpine.js, usado em interações como menu responsivo, dropdowns e modais. O Vite compila e disponibiliza os assets do projeto, incluindo o script dedicado à experiência de pagamento.

### 4.2 Páginas e experiência do comprador

- **Entrada e autenticação:** a página inicial apresenta o acesso ao sistema. As telas de autenticação incluem login, cadastro, recuperação e redefinição de senha, confirmação e verificação de e-mail. No cadastro, o aceite dos termos é solicitado antes do envio.

  *Imagem 1 — Tela de login*

- **Vitrine:** o dashboard autenticado mostra produtos e serviços, com busca, filtro por categoria, paginação e cartões de anúncio. Pode exibir banners laterais associados a categorias. Os cartões permitem consultar os detalhes e iniciar a inclusão do item no carrinho.

  *Imagem 2 — Vitrine do comprador*

  *Imagem 3 — Detalhes do produto*

- **Carrinho:** lista os itens e os organiza por vendedor. É possível ajustar a quantidade de produtos e remover itens. Serviços são apresentados sem a edição de quantidade disponível para produtos.

  *Imagem 4 — Carrinho de compras*

- **Checkout:** um modal permite escolher entre Pix, cartão de crédito e cartão de débito e iniciar o pedido para o vendedor selecionado.

  *Imagem 5 — Modal de escolha do meio de pagamento*

- **Pagamento:** a página de checkout pode apresentar o Payment Brick do Mercado Pago e, quando a configuração local permite, a opção de simulação. O JavaScript específico trata o envio da solicitação e as respostas do fluxo de pagamento.

  *Imagem 6 — Payment Brick do Mercado Pago*

- **Pedidos e entregas:** páginas autenticadas exibem pedidos e permitem ao vendedor atualizar o estado de entrega e a previsão correspondente.

  *Imagem 7 — Meus pedidos*

  *Imagem 8 — Minhas entregas*

- **Perfil:** reúne edição de dados pessoais, atualização de senha e ações relacionadas à conta.

  *Imagem 9 — Edição dos dados do perfil*

### 4.3 Área do vendedor

A área do vendedor permite consultar os próprios anúncios e separa produtos de serviços. Inclui telas para criação e edição dos anúncios, conexão da conta Mercado Pago e gerenciamento de anúncios em destaque. No formulário de cadastro, o vendedor pode optar por seguir diretamente às opções de destaque do anúncio recém-criado. Os planos são escolhidos por anúncio e oferecem períodos de um dia, uma semana, um mês ou um ano. No código atual, o checkout de destaque é uma simulação local, sem cobrança real nem renovação automática; portanto, o plano mensal não constitui uma assinatura recorrente.

*Imagem 10 — Área do vendedor*

*Imagem 11 — Cadastro de produto*

*Imagem 12 — Cadastro de serviço*

### 4.4 Área administrativa

As páginas administrativas incluem painel, moderação de anúncios, gerenciamento de banners, consulta de usuários, visualização de detalhes de conta e consulta de logs. Os formulários e ações da interface correspondem a operações protegidas no servidor, como suspender ou restaurar usuários e anúncios.

*Imagem 13 — Painel administrativo*

*Imagem 14 — Moderação de anúncios*

*Imagem 15 — Gerenciamento de banners*

*Imagem 16 — Usuários*

*Imagem 17 — Logs do sistema*

## 5. Backend

### 5.1 Rotas e controladores

As rotas são organizadas por contexto em arquivos dedicados: rotas web e de autenticação, além dos grupos de carrinho, pagamento, vendedor, entregas, perfil e administração. As páginas administrativas exigem autenticação e autorização específica. As operações de vendedor verificam a propriedade dos anúncios ou itens antes de permitir alterações.

Entre os componentes centrais estão os controladores de checkout, pagamento, administração e conexão de vendedores ao Mercado Pago. Serviços de domínio, como o cálculo de comissão, a leitura de logs administrativos e a gestão de entregas, isolam responsabilidades que não pertencem à apresentação das páginas.

### 5.2 Modelos e persistência

As principais entidades do domínio são:

- **User:** conta de comprador, vendedor ou administrador;
- **Seller:** perfil comercial associado a um usuário;
- **Category:** categoria de produto ou serviço;
- **Product:** anúncio com preço, categoria, estoque, dimensões, peso, imagens e dados de cupom;
- **Service:** anúncio de serviço com preço, categoria, duração e modalidade de atendimento;
- **CartItem:** item de carrinho vinculado ao comprador e a um anúncio;
- **Order:** pedido do comprador, com valores, meio e estado do pagamento;
- **OrderItem:** linha do pedido com anúncio, vendedor, quantidade, preço e dados de entrega;
- **FeaturedAnnouncementPayment:** registro de pagamento e período de destaque de um anúncio;
- **DashboardBanner:** banner associado a uma categoria e a uma posição da página;
- **AdminActionLog:** registro de auditoria de ações administrativas.

Carrinhos e itens de pedido podem referenciar produtos ou serviços por meio de campos polimórficos. As migrations descrevem tabelas, colunas, índices e chaves estrangeiras. Os modelos Eloquent fornecem os relacionamentos e casts utilizados pelos fluxos da aplicação.

### 5.3 Cadastro, autenticação e autorização

O cadastro valida os dados recebidos e exige confirmação da senha e aceite dos termos. O login utiliza os mecanismos de autenticação do Laravel e limitação de tentativas. O acesso administrativo é atribuído com base nos e-mails definidos na configuração do sistema, e não por um campo livre enviado no formulário público.

O modelo de usuário oculta senha e token de sessão. A senha é armazenada com hash, enquanto CPF, telefone e endereço são protegidos por casts criptográficos. Tokens de acesso e atualização da conta Mercado Pago do vendedor também são criptografados pelo modelo. Middleware restringe páginas administrativas e controla o acesso de usuários suspensos.

*Imagem 18 — Cadastro de usuário*

### 5.4 Carrinho, checkout e comissão

O checkout valida o vendedor e o método de pagamento e considera apenas os itens do vendedor escolhido. A criação do pedido e de suas linhas ocorre em transação. Após registrar os itens, o sistema calcula e persiste a comissão e remove do carrinho somente os itens incluídos naquele pedido. A baixa do estoque fica associada à confirmação do pagamento, e não simplesmente à criação do checkout.

O serviço `MarketplaceCommissionService` calcula a comissão da plataforma sobre o subtotal dos itens e persiste o resultado no pedido. Nos testes do projeto, a comissão exercitada é de 2%.

### 5.5 Pagamentos e Mercado Pago

O backend suporta uma simulação local e uma integração com o Mercado Pago. Na integração, o servidor valida a solicitação, associa o pagamento ao pedido e usa uma chave de idempotência para evitar duplicidade. O fluxo de webhook verifica a assinatura e consulta os dados do pagamento antes de sincronizar o estado do pedido. A conexão de uma conta de vendedor utiliza OAuth com `state` e PKCE.

Na confirmação, os dados do pagamento são comparados com o pedido, incluindo moeda e valor. A atualização do pedido e do estoque é protegida por transação e bloqueio dos registros pertinentes. Também existe fluxo de estorno para pedidos elegíveis, com controle de estado e idempotência.

**Limite de ambiente:** há dois limites distintos no código atual. O checkout do pedido e a simulação local de pagamento são restritos aos ambientes `local` e `testing`. A integração com o Mercado Pago, incluindo criação de pagamento, webhook e estorno, também exige o modo sandbox; portanto, o fluxo atual não aceita pagamentos reais em produção. O destaque de anúncios também funciona apenas por simulação local, sem cobrança real nem renovação automática. Os planos de um dia, uma semana, um mês ou um ano são períodos de destaque, não assinaturas recorrentes.

### 5.6 Pedidos, entrega e WhatsApp

Cada item de pedido mantém seu estado de entrega e a previsão correspondente. O vendedor pode atualizar o andamento, e a aplicação valida os estados permitidos. Após a confirmação de pagamento, notificações são agendadas em fila para comunicar o comprador e os vendedores envolvidos.

O job `SendOrderPaidWhatsAppMessage` integra-se ao WAHA para conferir a existência do contato e enviar a mensagem. Credenciais, sessão, endpoint e timeout são definidos pela configuração da aplicação, normalmente via variáveis de ambiente.

### 5.7 Administração e auditoria

O painel administrativo agrega informações de usuários, anúncios e atividade do sistema. Administradores podem suspender e restaurar contas e anúncios, administrar os banners e consultar logs. As ações de moderação relevantes são registradas em `admin_action_logs`. A leitura de logs da aplicação inclui tratamento para ocultar valores sensíveis.

## 6. Perspectivas de implantação e abrangência regional

A perspectiva é levar o software à produção em uma etapa futura, depois de concluir as validações funcionais e técnicas, preparar os requisitos de segurança e configurar credenciais, integrações, monitoramento e suporte para o ambiente de produção. No estado atual, o checkout e a simulação local funcionam apenas nos ambientes `local` e `testing`, enquanto a integração com o Mercado Pago está limitada ao modo sandbox. Ainda há trabalho necessário antes de uma implantação comercial.

A ideia inicial é desenvolver uma solução de alcance regional, voltada a atender demandas de Porto Nacional, Palmas e Paraíso do Tocantins, aproximando compradores e vendedores locais. Essa abrangência representa o objetivo futuro do projeto, e não uma operação já implantada ou disponível comercialmente nessas cidades.

## 7. Testes automatizados

Os testes de funcionalidade existentes cobrem fluxos como:

- cadastro, login, senha e verificação de e-mail;
- autorização administrativa, suspensão/restauração e auditoria;
- banners do dashboard e filtro do catálogo por categoria;
- checkout e simulação local de pagamento, incluindo estoque e carrinho;
- integração de pagamento Mercado Pago e validações relacionadas;
- cadastro de anúncio com encaminhamento para destaque, simulação e cancelamento da promoção;
- atualização do estado de entrega;
- envio de notificações pelo WhatsApp e apresentação do link de contato.

Na validação realizada para esta revisão, `php artisan test` executou 92 testes: 91 passaram e 1 falhou. A falha ocorreu em `DeliveryStatusUpdateTest`: o teste cria um usuário com `is_seller`, mas as migrations atuais não definem essa coluna na tabela `users`. O teste e o schema precisam ser alinhados antes de considerar a suíte aprovada. Os testes de integração simulam respostas de serviços externos com ferramentas do Laravel, sem depender de chamadas reais nos cenários cobertos.

Para executar os testes:

```powershell
php artisan test
```

## 8. Configuração e execução local

O projeto requer PHP na versão indicada pelo `composer.json`, Composer, Node.js/npm e um banco de dados compatível com a configuração Laravel. Um fluxo comum de preparação é:

```powershell
composer install
npm install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
```

Em seguida, configure no `.env` o banco de dados e as integrações que serão utilizadas, rode as migrations e compile os assets:

```powershell
php artisan migrate
npm run build
```

Para desenvolvimento, o script `dev` do Composer inicializa os processos definidos pelo projeto, incluindo servidor web, fila, logs e Vite:

```powershell
composer run dev
```

As credenciais e endpoints de Mercado Pago e WAHA devem ser definidos por configuração segura no ambiente; não devem ser incluídos no código-fonte.

## 9. Pontos de atenção e evolução

- Antes de habilitar pagamentos reais, revisar e configurar os ambientes, credenciais, URLs de retorno e webhooks de produção.
- O relacionamento `User::services()` utiliza `user_id`, em alinhamento com a migration da tabela de serviços.
- Recomenda-se executar a suíte de testes e os builds do frontend antes de publicar mudanças.

## 10. Considerações finais

O projeto reúne em uma única aplicação catálogo de produtos e serviços, ferramentas de compra, áreas específicas para vendedores e administração, processamento de pedidos, pagamentos, gestão de entrega e notificações. A combinação de Blade, Laravel e Eloquent mantém a interface integrada ao backend, enquanto serviços, middleware, transações e filas ajudam a organizar regras, controlar acesso e executar tarefas externas. Os testes existentes registram os principais fluxos e oferecem uma base para evoluir a plataforma com segurança.
