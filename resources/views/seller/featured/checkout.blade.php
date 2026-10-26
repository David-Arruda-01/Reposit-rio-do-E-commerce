<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Simulação do destaque</h2>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-2xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                <p class="text-xs font-semibold uppercase text-yellow-700">{{ $payment->announcement_type === 'product' ? 'Produto' : 'Serviço' }}</p>
                <h1 class="mt-1 text-2xl font-bold text-gray-900">{{ $announcement->name }}</h1>
                <dl class="mt-6 grid grid-cols-2 gap-4 border-t border-gray-200 pt-5 text-sm">
                    <div>
                        <dt class="text-gray-500">Período</dt>
                        <dd class="mt-1 font-semibold text-gray-900">{{ $plan['label'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Valor simulado</dt>
                        <dd class="mt-1 font-semibold text-gray-900">R$ {{ number_format((float) $payment->amount, 2, ',', '.') }}</dd>
                    </div>
                </dl>

                <p class="mt-5 rounded-md border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">
                    Ambiente de desenvolvimento: nenhum valor real será cobrado. O destaque só ativa com o resultado APRO.
                </p>

                @if (session('status'))
                <p class="mt-4 rounded-md border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900" role="status">{{ session('status') }}</p>
                @endif
                @if (session('error'))
                <p class="mt-4 rounded-md border border-red-300 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ session('error') }}</p>
                @endif
                @error('status_code')
                <p class="mt-4 text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror

                @if ($payment->status === 'pending')
                <form method="POST" action="{{ route('seller.featured.simulate', $payment) }}" class="mt-6">
                    @csrf
                    <label for="status_code" class="block text-sm font-semibold text-gray-800">Resultado de teste</label>
                    <select id="status_code" name="status_code" required class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="APRO">APRO — aprovado</option>
                        <option value="CONT">CONT — pendente</option>
                        <option value="OTHE">OTHE — recusado</option>
                        <option value="CALL">CALL — autorização necessária</option>
                        <option value="FUND">FUND — saldo insuficiente</option>
                        <option value="SECU">SECU — código de segurança inválido</option>
                        <option value="EXPI">EXPI — validade vencida</option>
                        <option value="FORM">FORM — erro de formulário</option>
                    </select>
                    <div class="mt-6 flex justify-end gap-3 border-t border-gray-200 pt-5">
                        <a href="{{ route('seller.index') }}" class="rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Cancelar</a>
                        <button type="submit" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Simular pagamento</button>
                    </div>
                </form>
                @else
                <p class="mt-6 text-sm text-gray-700">Status deste pagamento: <strong>{{ $payment->status }}</strong></p>
                <div class="mt-5 flex justify-end">
                    <a href="{{ route('seller.index') }}" class="rounded-md bg-gray-700 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800">Voltar aos anúncios</a>
                </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>