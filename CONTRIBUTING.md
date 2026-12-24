# Como contribuir

Obrigado por ajudar. Para mudança grande (tela nova, regra nova, coluna no banco), abra uma issue antes, para combinar o caminho.

## Preparar

Siga o "Instalar" do [README](README.md) e rode `php artisan db:seed --class=DemoSeeder` para ter dados na tela. Com `npm run dev` o CSS atualiza enquanto você edita.

## Regras do código

- Código em inglês; rota, tela, mensagem e comentário em português.
- `declare(strict_types=1)`, classes `final`, retorno antecipado, nomes sem abreviação.
- Reserva, estado, dinheiro e contrato só se gravam por `app/Actions`. Só as actions de `app/Actions/Parties` escrevem em `occupancies`.
- Dinheiro é `int` em centavos. Nada de `float`, `floatval` ou `round(` em `app/`.
- Regra que não precisa de banco mora em `app/Domain`, sem nada de `Illuminate`.
- Parcela paga e contrato assinado nunca são apagados nem sobrescritos.
- A aparência usa os tokens de `resources/css/tokens.css` e as peças de `resources/css/livro.css` (veja `docs/design/design-system.html`). Teclado, foco visível, contraste AA e movimento reduzido são obrigatórios.
- A menor mudança que resolve. Dependência nova precisa de motivo.

## Antes do pull request

```bash
composer ci:check
node qa/contrast.mjs
node qa/check-site.mjs --sem-midia
npx playwright install chromium firefox webkit   # só na primeira vez
npx playwright test
```

`composer lint` corrige o formato. O Playwright usa o CSS gerado: rode `npm run build` antes. Para conferir a página publicada: `SITE_URL=https://edsuuu.github.io/hallday/ npx playwright test -g "página"`. Mudança de comportamento leva teste. Tela nova entra na lista de `tests/Browser/screens.spec.js`. Mudança de tela leva print em 375 e 1440 px, claro e escuro, sem dados de clientes reais.

Commits curtos, um assunto cada: `tipo: descrição` (`feat`, `fix`, `docs`, `test`, `style`).

Ao contribuir você concorda em publicar sua parte sob a [licença MIT](LICENSE) e em seguir o [código de conduta](CODE_OF_CONDUCT.md).
