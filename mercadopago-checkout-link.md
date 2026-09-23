# Botão que direciona para o mercado pagoo:

<a
href="{{ route('mercadopago.checkout', $order->id) }}"
class="px-6 py-3 bg-blue-600 text-white rounded-lg">
Pagar com Mercado Pago
</a>

## comando quecria o tunel no ngork para o mercado pago:

ngrok http 8000 --host-header=e-commerce.test

## para outros testes:

php artisan serve
INFO Server running on [http://127.0.0.1:8000].

## Comando que limpa os logs:

Clear-Content storage\logs\laravel.log

## Comando que busca os pedidos 'nao_pago'.

App\Models\Order::where('status', 'nao_pago')->get();

## Comando que busca os items de um pedido: id do pedido é 7 (exemplo)

$order = App\Models\Order::with('items')->find(7);

    = App\Models\Order {#7485
    id: 7,
    user_id: 3,
    total_amount: "19.99",
    payment_method: "pix",
    mercado_pago_payment_id: null,
    status: "nao_pago",
    shipped_at: null,
    estimated_delivery_at: null,
    created_at: "2026-08-30 17:13:00",
    updated_at: "2026-08-30 17:13:00",
    items: Illuminate\Database\Eloquent\Collection {#8714
        all: [
            App\Models\OrderItem {#8713
                id: 8,
                order_id: 7,
                product_id: 3,
                service_id: null,
                seller_id: 3,
                quantity: 1,
                unit_price: "19.99",
                itemable_type: "Product",
                itemable_id: 3,
                status_delivery: "processing",
                shipped_at: null,
                estimated_delivery_at: null,
                created_at: "2026-08-30 17:13:00",
                updated_at: "2026-08-30 17:13:00",
            },
        ],
    },

}

## API do Mercado Pago

Endpoint do webhook que recebe as notificacoes de pagamento:

`POST https://paragraph-disposal-ground.ngrok-free.dev/api/mercadopago/webhook`

php artisan optimize:clear

## Conexao OAuth dos vendedores

Para que um vendedor receba os pagamentos da propria conta Mercado Pago, crie uma aplicacao no painel de desenvolvedores do Mercado Pago e configure o redirect URI exatamente como:

`https://seu-dominio.com/seller/mercado-pago/callback`

Adicione ao `.env` da aplicacao:

```env
MERCADO_PAGO_CLIENT_ID=seu_client_id
MERCADO_PAGO_CLIENT_SECRET=seu_client_secret
MERCADO_PAGO_OAUTH_REDIRECT_URI=https://seu-dominio.com/seller/mercado-pago/callback
```

O vendedor autenticado acessa a area de vendedor e seleciona **Conectar Mercado Pago**. Depois da autorizacao, a aplicacao troca o `code` por tokens OAuth e armazena os tokens criptografados no registro do vendedor.

Antes de usar o fluxo, aplique a migration:

```bash
php artisan migrate
php artisan optimize:clear
```

Em ambiente local com ngrok, o redirect URI deve usar a URL publica atual do tunel, por exemplo:

`https://seu-tunel.ngrok-free.dev/seller/mercado-pago/callback`

## Usuários teste vendedores:

(primeiro)TESTUSER8926403246867502392

e senha:

4VkzR8toVB

(segundo)TESTUSER5368253801788435242

e senha:

NgCAQiQaop

## Usuário comprador:

TESTUSER3422842295324959056

e senha:

1GeQ2Tf61w

## conta da plataforma:

TESTUSER5063456593349370826

senha:

9Jr9ecjQCx
