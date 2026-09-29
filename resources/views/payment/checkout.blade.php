<x-app-layout>
    @php
        $paymentMethods = [
            'pix' => 'Pix',
            'credit_card' => 'Cartão de crédito',
            'debit_card' => 'Cartão de débito',
        ];
        $simulationConfig = [
            'paymentUrl' => route('payment.simulate', $order, false),
            'successUrl' => route('payment.success', $order, false),
        ];
        $paymentBrickConfig = [
            'publicKey' => config('services.mercado_pago.public_key'),
            'amount' => (float) $order->total_amount,
            'paymentUrl' => route('payment.mercado-pago.pay', $order, false),
        ];
    @endphp

    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="rounded-lg bg-white p-6 shadow sm:p-8">
            <h1 class="text-2xl font-bold text-gray-900">Finalizar pagamento — pedido #{{ $order->id }}</h1>
            <p class="mt-2 text-gray-600">Total: R$ {{ number_format((float) $order->total_amount, 2, ',', '.') }}</p>
            <p class="mt-1 text-sm text-gray-600">
                Forma selecionada: {{ $paymentMethods[$order->payment_method] ?? $order->payment_method }}
            </p>

            <div class="mt-6 rounded-md border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900" role="note">
                Pagamento de teste processado pelo Mercado Pago. Nenhuma cobrança real será realizada.
            </div>

            @error('payment')
                <p class="mt-4 rounded-md border border-red-300 bg-red-50 p-4 text-sm text-red-800" role="alert">{{ $message }}</p>
            @enderror

            <div
                id="mercadoPagoPaymentBrick"
                class="mt-6"
                data-config="{{ json_encode($paymentBrickConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
            ></div>
            <p id="mercadoPagoPaymentError" class="mt-4 hidden text-sm text-red-600" role="alert"></p>

            <details class="mt-8 rounded-md border border-gray-200 p-4">
                <summary class="cursor-pointer text-sm font-medium text-gray-800">Abrir simulação local alternativa</summary>
            <div
                id="localPaymentSimulator"
                class="mt-5"
                data-config="{{ json_encode($simulationConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
            >
                <form id="localPaymentSimulationForm" novalidate>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="testCardNumber" class="block text-sm font-medium text-gray-700">Número do cartão fictício</label>
                            <input id="testCardNumber" type="text" inputmode="numeric" autocomplete="off" required
                                placeholder="5480 8328 0103 3311"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <p class="mt-1 text-xs text-gray-500">Exemplos do painel: Mastercard 5480 8328 0103 3311 · Visa 4235 6477 2802 5682</p>
                        </div>

                        <div>
                            <label for="testCardExpiry" class="block text-sm font-medium text-gray-700">Validade</label>
                            <input id="testCardExpiry" type="text" inputmode="numeric" autocomplete="off" required
                                placeholder="11/30" pattern="(0[1-9]|1[0-2])/[0-9]{2,4}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label for="testCardCvv" class="block text-sm font-medium text-gray-700">Código de segurança</label>
                            <input id="testCardCvv" type="password" inputmode="numeric" autocomplete="off" required
                                placeholder="123" pattern="[0-9]{3,4}" maxlength="4"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>

                        <div class="sm:col-span-2">
                            <label for="testCardholderName" class="block text-sm font-medium text-gray-700">Nome do titular</label>
                            <input id="testCardholderName" type="text" autocomplete="off" required
                                placeholder="APRO TESTE"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <p class="mt-1 text-xs text-gray-500">Digite o código desejado no início do nome, por exemplo <strong>APRO</strong> ou <strong>FUND</strong>.</p>
                        </div>
                    </div>

                    <details class="mt-5 rounded-md border border-gray-200 p-4 text-sm text-gray-600">
                        <summary class="cursor-pointer font-medium text-gray-800">Ver cartões fictícios do painel</summary>
                        <div class="mt-3 overflow-x-auto">
                            <table class="min-w-full text-left text-xs">
                                <thead class="text-gray-700">
                                    <tr><th class="px-2 py-1">Cartão</th><th class="px-2 py-1">Número</th><th class="px-2 py-1">CVV</th><th class="px-2 py-1">Validade</th></tr>
                                </thead>
                                <tbody>
                                    <tr><td class="px-2 py-1">Mastercard</td><td class="px-2 py-1">5480 8328 0103 3311</td><td class="px-2 py-1">123</td><td class="px-2 py-1">11/30</td></tr>
                                    <tr><td class="px-2 py-1">Visa</td><td class="px-2 py-1">4235 6477 2802 5682</td><td class="px-2 py-1">123</td><td class="px-2 py-1">11/30</td></tr>
                                    <tr><td class="px-2 py-1">American Express</td><td class="px-2 py-1">3753 651535 56885</td><td class="px-2 py-1">1234</td><td class="px-2 py-1">11/30</td></tr>
                                    <tr><td class="px-2 py-1">Elo Débito</td><td class="px-2 py-1">5067 7667 8388 8311</td><td class="px-2 py-1">123</td><td class="px-2 py-1">11/30</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </details>

                    <div class="mt-6 overflow-x-auto rounded-md border border-gray-200">
                        <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                            <thead class="bg-gray-50 text-gray-700">
                                <tr>
                                    <th class="px-3 py-2 font-semibold">Código</th>
                                    <th class="px-3 py-2 font-semibold">Resultado simulado</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 text-gray-600">
                                <tr><td class="px-3 py-2 font-medium">APRO</td><td class="px-3 py-2">Aprovado; marca o pedido como pago.</td></tr>
                                <tr><td class="px-3 py-2 font-medium">OTHE</td><td class="px-3 py-2">Recusado por erro geral.</td></tr>
                                <tr><td class="px-3 py-2 font-medium">CONT</td><td class="px-3 py-2">Pendente; não marca o pedido como pago.</td></tr>
                                <tr><td class="px-3 py-2 font-medium">CALL</td><td class="px-3 py-2">Recusado; validação necessária para autorizar.</td></tr>
                                <tr><td class="px-3 py-2 font-medium">FUND</td><td class="px-3 py-2">Recusado por quantia insuficiente.</td></tr>
                                <tr><td class="px-3 py-2 font-medium">SECU</td><td class="px-3 py-2">Recusado por código de segurança inválido.</td></tr>
                                <tr><td class="px-3 py-2 font-medium">EXPI</td><td class="px-3 py-2">Recusado por data de vencimento.</td></tr>
                                <tr><td class="px-3 py-2 font-medium">FORM</td><td class="px-3 py-2">Recusado por erro no formulário.</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <button
                        id="simulateLocalPaymentButton"
                        type="submit"
                        class="mt-6 inline-flex items-center justify-center rounded-md bg-emerald-700 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 disabled:cursor-wait disabled:opacity-60"
                    >
                        Simular resultado do pagamento
                    </button>
                </form>
            </div>

            <p id="paymentSimulationResult" class="mt-4 hidden rounded-md border p-4 text-sm" role="status" aria-live="polite"></p>
            <p id="paymentSimulationError" class="mt-4 hidden text-sm text-red-600" role="alert"></p>
            </details>
        </div>
    </div>

    <script src="https://sdk.mercadopago.com/js/v2"></script>
    @vite('resources/js/mercadopago-brick.js')
</x-app-layout>
