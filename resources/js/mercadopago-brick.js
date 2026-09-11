import { loadMercadoPago } from '@mercadopago/sdk-js';

const container = document.getElementById('paymentBrick_container');
const config = JSON.parse(container.dataset.config);
const errorElement = document.getElementById('paymentBrick_error');

const showError = (message) => {
    errorElement.textContent = message;
    errorElement.classList.remove('hidden');
};

const renderPaymentBrick = async () => {
    try {
        await loadMercadoPago();
        const mercadoPago = new window.MercadoPago(config.publicKey, {
            locale: 'pt-BR',
        });
        const bricksBuilder = mercadoPago.bricks();

        await bricksBuilder.create('payment', 'paymentBrick_container', {
            initialization: {
                amount: config.amount,
                payer: {
                    email: config.payerEmail,
                },
            },
            customization: {
                visual: {
                    style: {
                        theme: 'default',
                    },
                },
                paymentMethods: {
                    creditCard: 'all',
                    debitCard: 'all',
                    ticket: 'all',
                    bankTransfer: 'all',
                },
            },
            callbacks: {
                onReady: () => {},
                onSubmit: async ({ selectedPaymentMethod, formData }) => {
                    const response = await fetch(config.paymentUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify(formData),
                    });
                    const result = await response.json();

                    if (!response.ok) {
                        throw new Error(result.message || 'Nao foi possivel processar o pagamento.');
                    }

                    const query = new URLSearchParams({
                        payment_id: String(result.id || ''),
                        external_reference: config.orderReference,
                    });
                    const destination = result.status === 'approved'
                        ? config.successUrl
                        : result.status === 'pending' || result.status === 'in_process'
                            ? config.pendingUrl
                            : config.failureUrl;

                    window.location.assign(`${destination}?${query.toString()}`);
                },
                onError: (error) => {
                    console.error('Erro no Payment Brick', error);
                    showError('Nao foi possivel carregar ou enviar o pagamento. Tente novamente.');
                },
            },
        });
    } catch (error) {
        console.error('Erro ao inicializar o Payment Brick', error);
        showError('Nao foi possivel carregar o checkout. Verifique a configuracao do Mercado Pago.');
    }
};

if (config?.publicKey) {
    renderPaymentBrick();
} else {
    showError('A Public Key do Mercado Pago nao esta configurada.');
}
