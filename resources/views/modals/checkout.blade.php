<div x-show="openCheckoutModal"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-gray-900/60 p-4 backdrop-blur-sm">
    <div @click.away="openCheckoutModal = false" class="relative w-full max-w-md rounded-lg bg-white p-6 shadow-xl dark:bg-gray-800">
        <h3 class="mb-4 text-lg font-bold text-gray-900 dark:text-gray-100">Escolha a Forma de Pagamento</h3>

        <form action="{{ route('checkout.process') }}" method="POST">
            @csrf
            <input type="hidden" name="seller_id" :value="checkoutSellerId">

            <div class="mb-6 space-y-3">
                <label class="flex cursor-pointer items-center rounded-lg border p-3 hover:bg-gray-50 dark:border-gray-600 dark:hover:bg-gray-700">
                    <input type="radio" name="payment_method" value="pix" x-model="paymentMethod" class="text-indigo-600">
                    <span class="ml-3 text-sm font-semibold text-gray-800 dark:text-gray-200">PIX (Aprovação Imediata)</span>
                </label>

                <label class="flex cursor-pointer items-center rounded-lg border p-3 hover:bg-gray-50 dark:border-gray-600 dark:hover:bg-gray-700">
                    <input type="radio" name="payment_method" value="credit_card" x-model="paymentMethod" class="text-indigo-600">
                    <span class="ml-3 text-sm font-semibold text-gray-800 dark:text-gray-200">Cartão de Crédito</span>
                </label>

                <label class="flex cursor-pointer items-center rounded-lg border p-3 hover:bg-gray-50 dark:border-gray-600 dark:hover:bg-gray-700">
                    <input type="radio" name="payment_method" value="debit_card" x-model="paymentMethod" class="text-indigo-600">
                    <span class="ml-3 text-sm font-semibold text-gray-800 dark:text-gray-200">Cartão de Débito</span>
                </label>
            </div>

            <div class="mb-6 flex justify-between border-t pt-3 text-sm font-bold text-gray-700 dark:border-gray-700 dark:text-gray-300">
                <span>Total a Pagar:</span>
                <span class="text-green-600">R$ <span x-text="checkoutTotal"></span></span>
            </div>

            <div class="flex justify-end gap-3">
                <button type="button" @click="openCheckoutModal = false" class="rounded-md bg-gray-300 px-4 py-2 text-xs font-bold uppercase text-gray-700 hover:bg-gray-400">
                    Cancelar
                </button>
                <button type="submit" class="rounded-md bg-green-600 px-4 py-2 text-xs font-bold uppercase text-white hover:bg-green-700">
                    Confirmar Pagamento
                </button>
            </div>
        </form>
    </div>
</div>