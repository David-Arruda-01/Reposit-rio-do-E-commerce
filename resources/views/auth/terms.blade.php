<x-guest-layout>
    <div class="pt-4 bg-gray-100 dark:bg-gray-900 min-h-screen flex flex-col justify-center items-center">
        <!-- Logo do E-commerce -->
        <div class="mb-4">
            <a href="/">
                <x-application-logo class="w-20 h-20 fill-current text-gray-500" />
            </a>
        </div>

        <!-- Cartão de Conteúdo dos Termos -->
        <div class="w-full sm:max-w-2xl px-6 py-8 bg-white dark:bg-gray-800 shadow-md overflow-hidden sm:rounded-lg prose dark:prose-invert">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100 mb-6 text-center">
                Termos e Condições de Uso
            </h1>

            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                Última atualização: {{ date('d/m/Y') }}
            </p>

            <div class="space-y-6 text-gray-700 dark:text-gray-300 text-sm leading-relaxed">
                <section>
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-2">1. Aceitação dos Termos</h2>
                    <p>
                        Ao se cadastrar e utilizar nossa plataforma de e-commerce, você concorda em cumprir e se submeter a estes Termos e Condições. Caso não concorde com qualquer trecho, você não deve prosseguir com o cadastro.
                    </p>
                </section>

                <section>
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-2">2. Cadastro de Usuários e Perfil</h2>
                    <p>
                        O usuário é responsável por manter a confidencialidade de suas credenciais de acesso (e-mail e senha). Vendedores cadastrados na plataforma são os únicos responsáveis pela veracidade e entrega dos produtos e serviços anunciados.
                    </p>
                </section>

                <section>
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-2">3. Compras, Pagamentos e Carrinho</h2>
                    <p>
                        A inclusão de um produto ou serviço no carrinho de compras não garante a reserva do estoque ou do valor até que o pagamento seja finalizado com sucesso na tela de checkout.
                    </p>
                </section>

                <section>
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-2">4. Serviços de Destaque para Vendedores</h2>
                    <p>
                        Vendedores que optarem por pagar a taxa de destaque reconhecem que o benefício se limita a posicionar seus produtos e serviços no topo da Dashboard pelo período contratado.
                    </p>
                </section>

                <section>
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-2">5. Privacidade e Proteção de Dados</h2>
                    <p>
                        Seus dados pessoais serão armazenados com segurança e utilizados estritamente para o processamento de pedidos, navegação e autenticação dentro da aplicação.
                    </p>
                </section>

                <section>
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-2">6. Conexão com o Mercado Pago</h2>
                    <p>
                        Ao conectar sua conta Mercado Pago à plataforma, você autoriza o uso dos dados necessários para processar pagamentos relacionados às suas vendas. A opção “Desconectar conta” no painel do vendedor remove desta loja o identificador da conta, a chave pública e os tokens armazenados, mas não revoga a autorização concedida diretamente ao aplicativo no Mercado Pago.
                    </p>
                    <p class="mt-2">
                        Para revogar essa autorização, acesse a conta Mercado Pago que foi conectada, abra a área de <strong>Aplicativos autorizados</strong> nas configurações da conta, localize o aplicativo desta loja e selecione a opção para revogar ou remover o acesso. A nomenclatura e a localização dessas opções podem variar conforme a conta e a versão do Mercado Pago.
                    </p>
                </section>
            </div>

            <!-- Botão de Voltar ao Cadastro/Login -->
            <div class="mt-8 pt-4 border-t border-gray-200 dark:border-gray-700 text-center">
                <a href="{{ route('register') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 transition ease-in-out duration-150">
                    Voltar para o Cadastro
                </a>
            </div>
        </div>
    </div>
</x-guest-layout>