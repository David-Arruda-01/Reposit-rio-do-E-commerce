const paymentBrick = document.getElementById('mercadoPagoPaymentBrick');

if (paymentBrick) {
    const config = JSON.parse(paymentBrick.dataset.config);
    const errorElement = document.getElementById('mercadoPagoPaymentError');

    const showPaymentError = (message) => {
        errorElement.textContent = message;
        errorElement.classList.remove('hidden');
    };

    const createIdempotencyKey = () => {
        if (window.crypto?.randomUUID) {
            return window.crypto.randomUUID();
        }

        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (character) => {
            const randomValue = Math.floor(Math.random() * 16);
            const value = character === 'x' ? randomValue : (randomValue & 0x3) | 0x8;

            return value.toString(16);
        });
    };

    const initializePaymentBrick = async () => {
        if (!config.publicKey) {
            throw new Error('Configure MERCADO_PAGO_PUBLIC_KEY para carregar o pagamento.');
        }
        if (!window.MercadoPago) {
            throw new Error('Não foi possível carregar o SDK do Mercado Pago. Atualize a página.');
        }

        const mercadoPago = new window.MercadoPago(config.publicKey, { locale: 'pt-BR' });
        const bricksBuilder = mercadoPago.bricks();

        await bricksBuilder.create('payment', 'mercadoPagoPaymentBrick', {
            initialization: {
                amount: Number(config.amount),
            },
            customization: {
                paymentMethods: {
                    creditCard: 'all',
                    debitCard: 'all',
                    prepaidCard: 'all',
                    ticket: 'all',
                    bankTransfer: 'all',
                },
            },
            callbacks: {
                onReady: () => {},
                onSubmit: ({ formData }) => new Promise((resolve, reject) => {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

                    fetch(config.paymentUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-Idempotency-Key': createIdempotencyKey(),
                            ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
                        },
                        body: JSON.stringify(formData),
                    })
                        .then(async (response) => {
                            const result = await response.json().catch(() => ({}));

                            if (!response.ok) {
                                const validationMessage = Object.values(result.errors || {})
                                    .flat()
                                    .find(Boolean);
                                throw new Error(validationMessage || result.message || 'Não foi possível processar o pagamento.');
                            }

                            return result;
                        })
                        .then((result) => {
                            if (typeof result.redirect !== 'string') {
                                throw new Error('O servidor não retornou o resultado do pagamento.');
                            }

                            window.location.assign(result.redirect);
                            resolve();
                        })
                        .catch((error) => {
                            showPaymentError(error.message || 'Não foi possível processar o pagamento.');
                            reject(error);
                        });
                }),
                onError: (error) => {
                    showPaymentError(error?.message || 'O checkout não conseguiu carregar. Atualize a página.');
                },
            },
        });
    };

    initializePaymentBrick().catch((error) => {
        showPaymentError(error.message || 'Não foi possível carregar o pagamento.');
    });
}

const container = document.getElementById('localPaymentSimulator');

if (container) {
    const config = JSON.parse(container.dataset.config);
    const form = document.getElementById('localPaymentSimulationForm');
    const button = document.getElementById('simulateLocalPaymentButton');
    const errorElement = document.getElementById('paymentSimulationError');
    const resultElement = document.getElementById('paymentSimulationResult');
    const defaultButtonText = button.textContent;
    const allowedStatusCodes = new Set(['APRO', 'OTHE', 'CONT', 'CALL', 'FUND', 'SECU', 'EXPI', 'FORM']);

    const showError = (message) => {
        errorElement.textContent = message;
        errorElement.classList.remove('hidden');
    };

    const validateTestCard = () => {
        const cardNumber = document.getElementById('testCardNumber').value.replace(/\D/g, '');
        const expiry = document.getElementById('testCardExpiry').value.trim();
        const securityCode = document.getElementById('testCardCvv').value.trim();
        const cardholderName = document.getElementById('testCardholderName').value.trim();
        const statusCode = cardholderName.split(/\s+/)[0]?.toUpperCase();

        if (!/^\d{13,19}$/.test(cardNumber)) {
            throw new Error('Informe um número de cartão de teste com 13 a 19 dígitos.');
        }
        if (!/^(0[1-9]|1[0-2])\/\d{2,4}$/.test(expiry)) {
            throw new Error('Informe a validade no formato MM/AA ou MM/AAAA.');
        }
        if (!/^\d{3,4}$/.test(securityCode)) {
            throw new Error('O código de segurança deve ter 3 ou 4 dígitos.');
        }
        if (!allowedStatusCodes.has(statusCode)) {
            throw new Error('Use no início do nome um código válido: APRO, OTHE, CONT, CALL, FUND, SECU, EXPI ou FORM.');
        }

        return statusCode;
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        errorElement.classList.add('hidden');
        errorElement.textContent = '';
        resultElement.classList.add('hidden');
        resultElement.textContent = '';

        try {
            const statusCode = validateTestCard();
            button.disabled = true;
            button.textContent = 'Simulando resultado…';

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
            const response = await fetch(config.paymentUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
                },
                // PAN, validade e código de segurança permanecem no navegador.
                body: JSON.stringify({ status_code: statusCode }),
            });

            const result = await response.json().catch(() => ({}));

            if (!response.ok) {
                const firstValidationError = Object.values(result.errors || {})
                    .flat()
                    .find(Boolean);
                throw new Error(firstValidationError || result.message || 'Não foi possível processar a simulação.');
            }

            if (result.simulated !== true || typeof result.status !== 'string') {
                throw new Error('A resposta não corresponde a um resultado de simulação local.');
            }

            if (result.paid === true && result.status === 'approved') {
                window.location.assign(result.redirect || config.successUrl);
                return;
            }

            if (typeof result.redirect === 'string') {
                window.location.assign(result.redirect);
                return;
            }

            resultElement.textContent = `${result.status_code}: ${result.message || 'Pagamento não aprovado.'}`;
            resultElement.className = result.status === 'pending'
                ? 'mt-4 rounded-md border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900'
                : 'mt-4 rounded-md border border-red-300 bg-red-50 p-4 text-sm text-red-800';
        } catch (error) {
            showError(error.message || 'Não foi possível processar a simulação.');
        } finally {
            button.disabled = false;
            button.textContent = defaultButtonText;
        }
    });
}
