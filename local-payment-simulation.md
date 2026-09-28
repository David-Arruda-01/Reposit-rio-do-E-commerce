# Simulação local de pagamento

O checkout usa uma simulação local: não chama o Mercado Pago e não realiza cobrança real. O formulário aceita dados fictícios de cartão, mas eles permanecem no navegador. **Somente o código de status escrito no início do nome do titular é enviado ao servidor local.**

## Fluxo

1. O cliente cria um pedido pelo carrinho. O estoque não é reservado nem baixado nessa etapa.
2. No checkout local, preenche os campos com dados fictícios e coloca um código de status no início do nome do titular, por exemplo `APRO TESTE`.
3. O servidor interpreta o código. Apenas `APRO` marca o pedido como `pago` e baixa o estoque, tudo na mesma transação.
4. Os outros códigos deixam o pedido não pago e não alteram o estoque. `CONT` é exibido como pendente; os demais são exibidos como recusados.
5. Confirmações `APRO` repetidas reutilizam a referência local e não descontam o estoque outra vez.

## Códigos de teste

| Código | Resultado                                     | Efeito no pedido                                                 |
| ------ | --------------------------------------------- | ---------------------------------------------------------------- |
| `APRO` | Aprovado                                      | Marca como pago e baixa o estoque se houver unidades disponíveis |
| `OTHE` | Recusado por erro geral                       | Permanece não pago                                               |
| `CONT` | Pendente                                      | Permanece não pago                                               |
| `CALL` | Recusado; validação necessária para autorizar | Permanece não pago                                               |
| `FUND` | Recusado por quantia insuficiente             | Permanece não pago                                               |
| `SECU` | Recusado por código de segurança inválido     | Permanece não pago                                               |
| `EXPI` | Recusado por problema com a validade          | Permanece não pago                                               |
| `FORM` | Recusado por erro no formulário               | Permanece não pago                                               |

## Rotas internas

- `GET /pagamento/simulacao/{pedido}`: exibe o formulário local.
- `POST /pagamento/simulacao/{pedido}/confirmar`: processa somente o código de status.
- `GET /pagamento/simulacao/{pedido}/sucesso`: mostra o resultado após a aprovação.

O fluxo só é habilitado com `APP_ENV=local` ou `APP_ENV=testing`; em outros ambientes, a criação de pedido pelo checkout e as rotas de simulação retornam 404. A confirmação também exige autenticação e propriedade do pedido.

## link do drive:

https://docs.google.com/spreadsheets/d/1kGOUFJGP3MYCLZxG4wmwbjxwl2hEdutE/edit?usp=sharing&ouid=107542092147104354654&rtpof=true&sd=true dessa dicipliina

## rode o:

npm run build
