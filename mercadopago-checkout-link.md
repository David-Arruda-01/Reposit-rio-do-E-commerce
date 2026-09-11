<a
href="{{ route('mercadopago.checkout', $order->id) }}"
class="px-6 py-3 bg-blue-600 text-white rounded-lg">
Pagar com Mercado Pago
</a>

comando quecria o tunel no ngork para o mercado pago:
ngrok http 8000 --host-header=e-commerce.test

Comando que limpa os logs:Clear-Content storage\logs\laravel.log

para outros testes: php artisan serve
INFO Server running on [http://127.0.0.1:8000].

Comando que busca os pedidos 'nao_pago'.
App\Models\Order::where('status', 'nao_pago')->get();

Id do pedido:

$order = Illuminate\Database\Eloquent\Collection {#8182
    all:[
        App\Models\Order {#8185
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
        },
    ],
}


Comando que busca os items de um pedido: id do pedido é 7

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
