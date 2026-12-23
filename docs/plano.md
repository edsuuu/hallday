# hallday: plano

**Objetivo:** o salão controla do orçamento à festa realizada, com a garantia de que o mesmo espaço nunca é reservado duas vezes no mesmo horário, nem com pedidos simultâneos.

**Arquitetura:** monólito Laravel com telas Livewire e SQLite. Regra em `app/Domain` (PHP puro) e `app/Actions` (única porta de escrita de reserva, estado, dinheiro e contrato). Reserva dupla barrada por índice único em `occupancies (space_id, slot)`, com slots de 30 minutos. Dinheiro em centavos inteiros. Contratos, esquema, tokens e decisões em `docs/arquitetura.md`; critérios em `docs/objetivo.md`. Quem executa lê os dois.

**Stack:** PHP 8.4, Laravel 13.49.0, Livewire 4.4.13, Fortify 1.45.0, Pest 5.5.0, Pint 1.33.0, Larastan 3.16.0, Rector, Tailwind 4.3.5, Vite 8.4.5, SQLite em WAL com `synchronous` FULL, Node 24 com npm, Playwright 1.66.1 só no QA. Base copiada de `template-laravel` (somente leitura).

## Fluxo

T1 monta a base e prova a regra central com processos disputando o mesmo horário → T2, T3, T4 e T6 completam em paralelo reserva, orçamento, parcelas, tarefas e acesso, cada um em arquivos seus → T5 fecha contrato e confirmação sobre o que a T2 entregou → T7 dá identidade, calendário completo e acessibilidade a todas as telas → T8 escreve página, README, licença, comunidade e CI → T9 instala do zero, percorre os 22 critérios, grava prints e vídeo e registra tudo em `docs/validacao.md`.

Resultado esperado: os 22 critérios de `docs/objetivo.md` com evidência, `composer ci:check` passando e `site/` com mídia real.

## Regras para todas as tarefas

- Máquina dividida com outros 14 times. `vez` é `python3 ../programa/bin/vez`. Todo comando de prova, `composer install`, `npm ci`, `npm run build`, PHPStan e suíte roda com `vez pesado 3` na frente. Tudo que captura ou grava tela roda com `vez tela 1` e só enxerga a página do produto. Nunca usar `vez` para subir servidor.
- Servidor só em `127.0.0.1`, na primeira porta livre de 4190 a 4199 (`lsof -iTCP:<porta> -sTCP:LISTEN`). Vite em modo dev, se precisar, com `--port` nessa faixa e `--strictPort`. Encerrar pelo PID só o que você subiu.
- Temporários só em pasta criada com `mktemp -d /private/tmp/hallday-XXXXXX`. Escrever só nela e na pasta do projeto.
- Sem `sudo`, sem instalar programa no sistema, sem mexer no macOS. Navegador do Playwright fica dentro do projeto (`PLAYWRIGHT_BROWSERS_PATH=0`).
- Dependência nova só da T1. Se outra tarefa precisar, registra o motivo em `docs/decisoes.md` e a versão exata.
- Código em inglês; rota, tela, mensagem e comentário em português. `declare(strict_types=1)`, classes `final`, early return, sem abreviação. Skills: `ponytail`, `style-edsu`, `clean-code`, `clean-architecture`, `laravel-best-practices`; tela usa também `front-end-design-system` e `design-motion-principles`.
- Livewire como manda o `style-edsu`: `Route::view()` com blade intermediária, `mount()` primeiro e `render()` por último, nada de `@php` no blade, classe de Tailwind nunca sai do PHP, id em propriedade `#[Locked]`.
- Escrita no banco dentro de `try/catch` com log em `Log::channel('daily')`, mensagem fixa com `[ERRO]`, `[INFO]` ou `[WARN]`. Mais de uma linha gravada é `DB::transaction()`.
- Dinheiro só `int` em centavos. Entrada por `Money::parse`, saída por `Money::format`. Nada de `float`, `floatval` ou `round(`.
- Só as actions de `app/Actions/Parties` escrevem em `occupancies`. Período e espaço só mudam por `RescheduleParty`.
- Toda action que escreve relê a situação dentro da transação e segue a tabela "Pré-condições das actions de escrita" de `docs/arquitetura.md`. Parcela paga e contrato assinado nunca são apagados nem sobrescritos.
- Usuário nunca é apagado, só desativado. A v1 não envia e-mail: nenhuma tela promete envio.
- O esquema de `docs/arquitetura.md` é a autorização para as migrations, e os testes listados neste plano são a autorização para os testes unitários. Coluna, regra de negócio ou estado fora do que está escrito entra antes em `docs/decisoes.md`.
- Teste primeiro, com `.env.testing`. Cada tarefa termina com o comando de prova passando e a saída colada em `docs/validacao/T<n>.md`. O que não foi executado vai escrito como não testado.
- Git: tudo na branch `main`, como a T1 criou. `git commit -m "tipo: descrição curta" -- <seus arquivos>`, uma linha. Sem `git push`, sem reescrever histórico. A publicação é do dono.
- Nada de segredo, dado pessoal real ou e-mail do dono em arquivo. Senha de teste é sorteada na hora.
- Tarefas em paralelo não tocam nos mesmos arquivos. A T1 cria todas as rotas, models, migrations, factories e componentes vazios; as outras só preenchem os seus.

## Cenários que o pedido não cita

Cada um tem teste na tarefa dona. É onde a revisão deve olhar primeiro.

1. Dois atendentes reservam o mesmo horário no mesmo instante (T1, T9).
2. Festa que cruza a meia-noite e período encostado em outro (T1, T2).
3. Remarcar para um horário que se sobrepõe ao da própria festa: os slots dela saem antes dos novos entrarem, na mesma transação (T2).
4. Clique duplo em Reservar e ficha aberta em duas abas (T1, T2).
5. Dois orçamentos para a mesma data: os dois aparecem, nenhum bloqueia, o primeiro a reservar leva (T1, T7).
6. Pré-reserva vencida segurando a data (T6).
7. Itens ou convidados alterados depois do plano de parcelas ou depois do contrato gerado, inclusive com o sinal já pago (T4, T5).
8. Cancelar festa com parcelas já pagas (T2).
9. Divisão de parcelas com resto de centavos (T4).
10. Pagar a mesma parcela duas vezes (T4).
11. Preço de pacote ou de espaço alterado com orçamento em aberto (T3).
12. Espaço desativado com festa futura; usuário desativado com tarefa atribuída: a tarefa continua com ele e a lista de responsáveis só oferece ativos (T3, T6).
13. Modelo de contrato com marcador desconhecido ou com HTML (T5).
14. Valor digitado em formato americano, negativo ou com três casas (T1).
15. Plano de parcelas gerado de novo com parcela já paga; pago maior que o novo total (T4).
16. Gerar contrato de festa já assinada (T5).
17. Modelo de contrato sem marcadores de valor e parcela alterada depois do contrato gerado (T5).
18. Festa de vários dias e festa que cruza a virada do mês no calendário; festa em andamento no painel (T1, T6, T7).
19. Usuário desativado com sessão aberta; conta apagada pelo próprio dono; último gerente (T1, T6).
20. Senha esquecida num sistema que não envia e-mail (T1, T6).
21. Período ou espaço enviado para `UpdateQuote` numa pré-reserva; aba velha gravando itens ou parcela depois da confirmação (T3, T4).
22. Pagar parcela que outra aba acabou de cancelar; desfazer pagamento em festa cancelada (T4).
23. Primeiro vencimento no dia 31 (T4).
24. Desconto maior que a soma dos itens (T1, T3).
25. Horário fora da grade de 30 minutos (T1, T2).
26. Queda de energia logo depois de gravar; restauração da cópia do banco (T1, T8, T9).

## Ordem

```
T1 ─┬─ T2 ─┬─ T5 ─┐
    ├─ T3 ─┼──────┤
    ├─ T4 ─┼──────┼─ T7 ─ T8 ─ T9
    └─ T6 ─┴──────┘
```

T2, T3, T4 e T6 rodam em paralelo. T5 começa quando a T2 termina e pode rodar junto com T3, T4 e T6.

## Tarefas

### T1. Fio de ponta a ponta: orçamento, pré-reserva e calendário, com a disputa provada

- **Papel:** staff · **Modelo:** opus · **Effort:** high · **Depende:** nada
- **Arquivos:**
  - Base: cópia do template conforme `docs/arquitetura.md` ("Base"), com o que sai removido, inclusive a senha esquecida por e-mail e o apagar a própria conta; o formulário de login envia para `login.store`. `composer.json`, `composer.lock`, `package.json`, `package-lock.json` com versões exatas da stack, fontes e Playwright; `.env.example`, `.env.testing` (chave de teste feita de zeros), `.gitignore`, `phpstan.neon`, `config/database.php` (SQLite: `journal_mode` WAL, `busy_timeout` 10000, `synchronous` FULL, `transaction_mode` IMMEDIATE, `pragmas` com `fullfsync` 1), `config/app.php`, `config/fortify.php`.
  - Esquema: `database/migrations/2026_12_22_000000_create_hallday_tables.php` com todas as tabelas da arquitetura; a migration de `users` copiada do template ganha `role` e `active` e perde `password_reset_tokens`; referências a usuário com `restrict`; todos os models de `app/Models`; factories de `Space`, `Customer`, `Package`, `Party`, `PartyItem`, `Installment`, `Task`, `TaskTemplate`.
  - Domínio: `app/Domain/{Money,SlotRange,PartyStatus}.php`, `app/Domain/Exceptions/{SpaceUnavailable,InvalidTransition,InvalidPeriod,PlanMismatch}.php`.
  - Actions: `app/Actions/Parties/{CreateQuote,HoldParty,ReleaseHold}.php`; `app/Actions/Tasks/GenerateTasksFromTemplates.php` sem efeito, para a T6 preencher.
  - Console: `app/Console/Commands/{CreateManager,CheckIntegrity}.php`. `CreateManager` com e-mail que já existe pede confirmação e então redefine a senha, reativa e desliga o 2FA. `CheckIntegrity` completo, com as conferências da linha "Estado gravado incoerente" da tabela de falhas da arquitetura.
  - Acesso: Gates em `app/Providers/AppServiceProvider.php`; `routes/web.php` com todas as rotas da arquitetura; uma blade intermediária por rota em `resources/views/`.
  - Tela: `resources/css/{tokens.css,app.css}` com os tokens da arquitetura; `resources/views/components/{status-badge,dialog,money-input}.blade.php`; sidebar com todos os itens; `app/Livewire/Calendar/Month.php` (busca por sobreposição com `Party::overlapping`, festa em todos os dias que toca), `app/Livewire/Parties/{Create,Show}.php` e suas views funcionando no mínimo, com campos de hora em `step="1800"`; todos os outros componentes de `app/Livewire` da arquitetura criados vazios, com a view dizendo "em construção".
  - Dados de demonstração: `database/seeders/DemoSeeder.php` chamando `Demo/{CatalogDemoSeeder,PartiesDemoSeeder,InstallmentsDemoSeeder,ContractDemoSeeder,TasksDemoSeeder}.php`; os dois primeiros com 2 espaços, 3 clientes e 4 festas, os outros vazios.
  - Testes: `tests/TestCase.php` com `withoutVite()`; `tests/Unit/Domain/{MoneyTest,SlotRangeTest,PartyStatusTest}.php`; `tests/Feature/Parties/{CreateQuoteTest,HoldPartyTest,PartyTotalTest}.php`; `tests/Feature/Database/OccupancyIndexTest.php`; `tests/Feature/Concurrency/ConcurrentHoldTest.php` e `tests/Concurrency/race.php`; `tests/Feature/Calendar/MonthTest.php`; `tests/Feature/Console/CheckIntegrityTest.php`; `tests/Feature/AccessTest.php` (rotas de configuração, ausência de cadastro, de senha esquecida e de apagar conta); `tests/Feature/Auth/AuthenticationTest.php` do template, adaptado; `tests/Feature/ArchTest.php`.
  - Git: `git init -b main`, primeiro commit com `docs/`.
- **Produz:** todos os contratos de `Money`, `SlotRange` (com a recusa de horário fora da grade), `PartyStatus`, `Party::totalCents()`, `Party::overlapping()`, `Space::conflictingParty()`, `PartyLog::record()` e das três actions; `users.active`, que a T6 passa a usar; o esquema inteiro; as rotas e os componentes que as outras tarefas preenchem; `composer ci:check` como `lint:check` + `phpstan` + `test`.
- **Resultado:** depois de `composer setup` e `php artisan app:create-manager`, a pessoa entra, cria um orçamento (cliente, título, espaço, data, início, fim, convidados), clica em Reservar, vê a pré-reserva no calendário do mês e o passo no histórico; reservar outro orçamento no mesmo horário mostra a festa em conflito. Não há tela de senha esquecida nem de apagar conta. Critérios 2, 3, 4, 9 e 12; parte de 1, 6, 7, 8 e 19.
- **Prova:** `composer install && npm ci && npm run build && composer ci:check && php artisan migrate:fresh --seed --seeder=DemoSeeder --force && php artisan app:check-integrity`
  - `ConcurrentHoldTest`: 20 processos sobrepostos dão 1 reserva e 19 conflitos; 20 separados dão 20 reservas; nenhum outro código de saída.
  - `HoldPartyTest`: igual, parcial no início, parcial no fim, contido, englobando e encostado.
  - `SlotRangeTest` e `CreateQuoteTest`: 18:15 lança `InvalidPeriod` com aviso de horário inválido, e nenhuma festa é criada.
  - `MonthTest`: festa de sexta 18:00 a domingo 12:00 aparece nos três dias; festa de 31/01 20:00 a 01/02 02:00 aparece em janeiro e em fevereiro; festa que termina à meia-noite não aparece no dia seguinte.
  - `PartyTotalTest`: desconto maior que a soma dos itens é recusado e nada é gravado.
  - `AccessTest`: não existem as rotas `register` e `password.request`; a tela de perfil não tem apagar conta.
  - `tests/Feature/Auth/AuthenticationTest.php`, do template: a tela de login envia para `login.store`, e usuário com 2FA cai no desafio.
  - `ConcurrentHoldTest` roda com `synchronous` FULL, que é a configuração do app.
  - `MoneyTest`: os aceitos e os recusados do critério 12, e `split` com resto.

### T2. Reserva completa: remarcar, cancelar e realizar

- **Papel:** dev-back · **Modelo:** sonnet · **Effort:** high · **Depende:** T1
- **Arquivos:** `app/Actions/Parties/{RescheduleParty,CancelParty,CompleteParty}.php`; `app/Livewire/Parties/Show.php` e `resources/views/livewire/parties/show.blade.php` (ações do cabeçalho: remarcar, cancelar com motivo, realizar); `app/Livewire/Parties/History.php` e view; `tests/Feature/Parties/{RescheduleAndCancelTest,MidnightTest,RandomOperationsTest}.php`.
- **Consome:** `HoldParty`, `SlotRange`, `PartyStatus`, `PartyLog`, Gate `cancel-confirmed`, `app:check-integrity`.
- **Resultado:** remarcar orçamento e pré-reserva (única action que muda período e espaço; valida a grade), cancelar (libera os slots, cancela parcelas em aberto, mantém as pagas, só gerente em festa confirmada) e marcar como realizada depois do início. Histórico legível na ficha. Critérios 5, 6 e 7.
- **Prova:** `php artisan test --filter='RescheduleAndCancelTest|MidnightTest|RandomOperationsTest' && php artisan app:check-integrity`
  - `RandomOperationsTest`: 300 operações sorteadas com semente fixa (reservar, liberar, remarcar, cancelar) em 3 espaços, com horários sempre na grade de 30 minutos; depois de cada uma, compara os períodos ocupados com um conferidor que testa sobreposição par a par.

### T3. Orçamento completo: clientes, espaços, pacotes, itens e impressão

- **Papel:** dev-back · **Modelo:** sonnet · **Effort:** medium · **Depende:** T1
- **Arquivos:** `app/Actions/Parties/UpdateQuote.php`; `app/Livewire/Parties/{Create,Items,Index}.php`; `app/Livewire/Customers/Index.php`; `app/Livewire/Settings/{Spaces,Packages}.php`; as views desses componentes; `resources/views/parties/print-quote.blade.php`; `database/seeders/Demo/CatalogDemoSeeder.php`; `tests/Feature/Quotes/{PriceSnapshotTest,QuoteScreenTest,UpdateQuoteTest}.php`; `tests/Feature/Settings/{SpacesTest,PackagesTest}.php`.
- **Consome:** `CreateQuote`, `Money`, `Party::totalCents()`, `Space::conflictingParty()`, `PartyStatus`.
- **Resultado:** novo orçamento com busca ou cadastro de cliente e aviso de disponibilidade; itens (locação preenchida com o preço do espaço, pacote fixo, pacote por convidado, extra livre), desconto e validade, editáveis só em orçamento e pré-reserva; `UpdateQuote` aceita só título, convidados, desconto, validade, observações e itens, relê a situação dentro da transação e recusa desconto maior que a soma dos itens; lista de festas com busca e filtro por situação; cadastro de clientes, espaços e pacotes com desativar no lugar de apagar; página de impressão do orçamento. Critérios 10 e 11; tela do 9.
- **Prova:** `php artisan test --filter='PriceSnapshotTest|QuoteScreenTest|UpdateQuoteTest|SpacesTest|PackagesTest|PartyTotalTest' && php artisan app:check-integrity`
  - `UpdateQuoteTest`: `starts_at` ou `space_id` no array de uma pré-reserva é recusado, e festa e slots ficam iguais; com a festa confirmada em outra aba, gravar itens é recusado; desconto maior que a soma, ou item removido deixando o total negativo, é recusado e nada muda.

### T4. Parcelas e financeiro

- **Papel:** dev-back · **Modelo:** sonnet · **Effort:** high · **Depende:** T1
- **Arquivos:** `app/Domain/PaymentPlan.php`; `app/Actions/Installments/{GeneratePlan,UpdateInstallment,PayInstallment,UndoPayment}.php`; `app/Livewire/Parties/Installments.php`; `app/Livewire/Finance/Index.php`; as views; `database/seeders/Demo/InstallmentsDemoSeeder.php`; `tests/Unit/Domain/PaymentPlanTest.php`; `tests/Feature/Installments/InstallmentTest.php`; `tests/Feature/Finance/FinanceTest.php`.
- **Consome:** `Money::split`, `Party::totalCents()`, `PartyStatus`, Gate `undo-payment`.
- **Resultado:** gerar plano com sinal e N parcelas mensais somando exatamente o total, só em orçamento e pré-reserva, com vencimentos que não pulam mês; gerar de novo mantém as parcelas pagas e redivide o que falta, e recusa se o pago passa do total; editar vencimento e valor de parcela em aberto enquanto a festa não está confirmada, relendo a situação na transação; aviso na ficha quando a soma difere do total; pagar com data e forma, só parcela em aberto e não cancelada; desfazer só gerente, e em festa cancelada a parcela fica cancelada; tela do financeiro com a receber, atrasadas e recebidas no mês. Critérios 13 e 14.
- **Prova:** `php artisan test --filter='PaymentPlanTest|InstallmentTest|FinanceTest' && php artisan app:check-integrity`
  - `PaymentPlanTest`: o caso do critério 13 e, para totais de 1 a 2000 centavos em 1 a 12 parcelas, soma igual ao total e diferença máxima de 1 centavo; primeiro vencimento em 31/01/2027 dá 28/02, 31/03 e 30/04; com sinal, ele vence no primeiro vencimento e a primeira mensal um mês depois.
  - `InstallmentTest`: gerar de novo com o sinal pago mantém o pagamento (valor, data, forma, usuário e número) e a soma fecha; pago maior que o total é recusado sem apagar nada; gerar plano em festa confirmada é recusado; pagar parcela de festa cancelada em outra aba é recusado e ela não fica paga; desfazer pagamento em festa cancelada deixa a parcela cancelada e fora das atrasadas; editar parcela com a festa confirmada em outra aba é recusado.

### T5. Contrato e confirmação

- **Papel:** dev-back · **Modelo:** sonnet · **Effort:** medium · **Depende:** T1, T2
- **Arquivos:** `app/Domain/ContractRenderer.php`; `app/Actions/Contracts/GenerateContract.php`; `app/Actions/Parties/ConfirmParty.php`; `app/Livewire/Parties/ContractPanel.php`; `app/Livewire/Settings/ContractTemplate.php`; as views; `resources/views/parties/print-contract.blade.php`; `resources/contract-template.txt` (modelo de exemplo); `database/seeders/Demo/ContractDemoSeeder.php`; `tests/Unit/Domain/ContractRendererTest.php`; `tests/Feature/Contracts/ContractTest.php`; `tests/Feature/Parties/LifecycleTest.php`.
- **Consome:** `Party::totalCents()`, models `Installment` e `Setting`, `GenerateTasksFromTemplates`, `CompleteParty` da T2.
- **Resultado:** modelo em texto puro com os marcadores da arquitetura, recusado se tiver marcador desconhecido; contrato gerado só em pré-reserva e com parcelas somando o total, congelado em `contracts.body`; contrato assinado não é gerado de novo; página de impressão; confirmar registra a assinatura depois de quatro conferências: `contracts.total_cents` igual a `Party::totalCents()`, soma das parcelas igual ao total, marca das parcelas (número, vencimento e valor) igual à gravada e texto refeito com a data de geração igual ao gravado (senão "contrato desatualizado, gere de novo"); festa confirmada trava itens, valores, parcelas em aberto e o contrato. Critérios 15 e 17.
- **Prova:** `php artisan test --filter='ContractRendererTest|ContractTest|LifecycleTest' && php artisan app:check-integrity`
  - `ContractTest`: contrato assinado não é gerado de novo e o texto fica igual; gerar fora de pré-reserva é recusado; com modelo sem `{{total}}` e `{{parcelas}}`, alterar uma parcela depois do contrato faz a confirmação ser recusada; mudar convidados depois do contrato também.

### T6. Tarefas, painel Hoje, usuários e login

- **Papel:** dev-back · **Modelo:** sonnet · **Effort:** high · **Depende:** T1
- **Arquivos:** `app/Actions/Tasks/GenerateTasksFromTemplates.php`; `app/Livewire/Parties/Tasks.php`; `app/Livewire/Tasks/Index.php`; `app/Livewire/Dashboard/Today.php`; `app/Livewire/Settings/{TaskTemplates,Users}.php`; as views; `app/Http/Middleware/EnsureUserIsActive.php`; `bootstrap/app.php`; `app/Providers/FortifyServiceProvider.php`; `database/seeders/Demo/TasksDemoSeeder.php`; `tests/Feature/Tasks/TaskTest.php`; `tests/Feature/Dashboard/TodayTest.php`; `tests/Feature/Settings/UsersTest.php`.
- **Consome:** models `Task`, `TaskTemplate`, `Installment`, `Party`, `User` (`active`); `Party::overlapping()`; Gate `manage-settings`.
- **Resultado:** tarefas do modelo criadas na confirmação com prazo calculado; adicionar, atribuir, concluir e reabrir tarefa na ficha; tela de tarefas com atrasadas e próximos 7 dias; lista de responsáveis só com usuários ativos; painel Hoje com as cinco listas do critério 18, incluindo a festa em andamento; gerente cria e edita usuários, define o papel, define nova senha e desativa, nunca apaga; ninguém desativa ou rebaixa a si mesmo nem o último gerente ativo; `Fortify::authenticateUsing` recusa inativo no único caminho de login, que a T1 deixou na rota do Fortify; `EnsureUserIsActive` no grupo `web` encerra a sessão aberta de quem foi desativado. Critérios 16 e 18; o que faltava do 19.
- **Prova:** `php artisan test --filter='TaskTest|TodayTest|UsersTest|AuthenticationTest|TwoFactorChallengeTest'`
  - `UsersTest`: usuário desativado não entra e continua visitante; com sessão aberta, depois de desativado, a próxima página e a próxima chamada do Livewire mandam para o login; usuário inativo com 2FA também não chega ao desafio; o gerente define nova senha e o usuário entra com ela; o último gerente ativo não é desativado nem rebaixado; não existe ação de apagar usuário.
  - `TodayTest`: festa que começou ontem e termina hoje aparece no painel.

### T7. Identidade, calendário completo e acessibilidade

- **Papel:** dev-front · **Modelo:** opus · **Effort:** high · **Depende:** T2, T3, T4, T5, T6
- **Arquivos:** `docs/design/design-system.html`; `docs/design/referencias/README.md`; `resources/css/{tokens.css,app.css}`; `resources/views/components/**`; `resources/views/layouts/**`; `app/Livewire/Calendar/Month.php` e view; marcação e classes de todas as views em `resources/views/livewire/**` e das páginas de impressão, sem mudar regra; `qa/contrast.mjs`; `tests/Feature/Calendar/MonthTest.php`.
- **Resultado:** design system em HTML vivo na direção "livro de reservas", com referências anotadas; todas as telas usando só ele; calendário com filtro por espaço, orçamentos sem bloquear, situação por rótulo e borda, festa de vários dias marcada como continuação nos dias seguintes, lista por dia em 375 px; ciclo inteiro pelo teclado com foco visível; claro e escuro; movimento desligado em `prefers-reduced-motion`. Critérios 8 e 20.
- **Prova:** `node qa/contrast.mjs && npm run build && composer ci:check`
  - `qa/contrast.mjs` lê `resources/css/tokens.css` e falha se algum par da arquitetura ficar abaixo de AA.
  - Prints de calendário, ficha da festa e painel em 1440 px e 375 px, claro e escuro, em `docs/validacao/T7/`, olhados e descritos em `docs/validacao/T7.md`.

### T8. Página, README, licença, comunidade e CI

- **Papel:** dev-front · **Modelo:** sonnet · **Effort:** medium · **Depende:** T7
- **Arquivos:** `site/{index.html,site.css,site.js}`, `site/fonts/` (os dois `.woff2` e a licença OFL), `site/media/.gitkeep`; `README.md`; `README.en.md`; `LICENSE` (MIT); `CONTRIBUTING.md`; `CODE_OF_CONDUCT.md`; `SECURITY.md`; `.github/workflows/ci.yml` no lugar de `lint.yml` e `tests.yml`; `.github/ISSUE_TEMPLATE/{bug.yml,ideia.yml,config.yml}`; `.github/PULL_REQUEST_TEMPLATE.md`; `docs/primeiras-tarefas.md`; `qa/check-site.mjs`.
- **Resultado:** página estática sem build, feita do design system da T7, apontando para `site/media/{calendario,conflito,orcamento,contrato,parcelas,hoje,calendario-375}.png` e `site/media/demo.mp4`; README em português com instalar, usar, copiar e restaurar o banco (parar o servidor, trocar o arquivo, apagar `-wal` e `-shm`), o que fazer quando alguém esquece a senha e limites conhecidos (os de "Fora da v1" e o que não foi testado, incluindo queda de energia), mais versão curta em inglês; CI com PHP 8.4 e Node 24 rodando `npm ci`, `npm run build` e `composer ci:check`; contato de segurança e de conduta pelo GitHub, sem e-mail; pelo menos 8 primeiras tarefas para a comunidade. Critério 22, menos a mídia.
- **Prova:** `composer ci:check && ruby -ryaml -e 'YAML.load_file(".github/workflows/ci.yml")' && node qa/check-site.mjs --sem-midia`
  - `qa/check-site.mjs` falha se `site/index.html` citar arquivo local que não existe; com `--sem-midia` ignora `site/media/`.
  - Não testado nesta tarefa: o workflow rodando no GitHub.

### T9. QA do zero, com prints e vídeo reais

- **Papel:** qa · **Modelo:** sonnet · **Effort:** high · **Depende:** T8
- **Arquivos:** `qa/roteiro.mjs`; `site/media/*.png`, `site/media/demo.mp4`; `docs/validacao.md`; `docs/validacao/T9/`; `docs/checklist-de-teste.html`.
- **Passos:**
  1. `git clone` local da `main` para uma pasta de `mktemp`, e os passos do README ao pé da letra.
  2. `php artisan db:seed --class=DemoSeeder` para a tela ter dados; gerente e atendente criados por comando, com senha sorteada em variável de ambiente.
  3. Servidor com `PHP_CLI_SERVER_WORKERS=4 php artisan serve --host=127.0.0.1 --port=<livre>`.
  4. `PLAYWRIGHT_BROWSERS_PATH=0 npx playwright install chromium` e `vez tela 1 node qa/roteiro.mjs`, sem janela: ciclo completo só com teclado; em 10 datas, dois usuários em contextos separados clicam em Reservar juntos e exatamente um vence; 375 px; tema escuro; `prefers-reduced-motion`; atendente barrado nas configurações.
  5. Cópia e restauração do banco pelos passos do README: copia, cria uma festa, restaura, confere que a festa nova sumiu, que as antigas estão lá e que `app:check-integrity` sai com 0. No roteiro: atendente desativado pelo gerente em outro contexto vai para o login no clique seguinte; a tela de login não oferece senha esquecida; festa de sexta a domingo aparece nos três dias.
  6. Prints nos nomes que a T8 fixou e vídeo do roteiro convertido com `ffmpeg` para `site/media/demo.mp4`.
  7. Os 22 critérios, um a um, em `docs/validacao.md`: comando, saída, veredito. Critério que falha fica escrito como falho.
  8. Defeito pequeno: corrige com teste e registra. Defeito grande: registra e não aprova.
- **Resultado:** `docs/validacao.md` com os 22 critérios; `site/` com 7 prints e 1 vídeo do produto rodando; checklist de teste em HTML. Critérios 1, 20 e 22 e a conferência dos demais.
- **Prova:** `composer ci:check && php artisan app:check-integrity && node qa/check-site.mjs && node qa/contrast.mjs`

## Checklist de pronto

- [ ] Os 22 critérios de `docs/objetivo.md` têm comando, saída e veredito em `docs/validacao.md`.
- [ ] `ConcurrentHoldTest` e o roteiro com dois usuários nunca produziram duas reservas no mesmo horário.
- [ ] `php artisan app:check-integrity` sai com 0 no banco usado pelo QA.
- [ ] `composer ci:check` passa numa pasta clonada do zero.
- [ ] Nenhum `float`, `floatval` ou `round(` em `app/`.
- [ ] `site/index.html` abre do disco com 7 prints e 1 vídeo reais.
- [ ] README lista o que ficou fora e o que não foi testado (PostgreSQL, MySQL, CI no GitHub, queda de energia).
- [ ] Cópia e restauração do banco executadas pelos passos do README.
- [ ] Nenhuma tela promete envio de e-mail; não existe senha esquecida nem apagar usuário.
- [ ] Parcela paga e contrato assinado sobrevivem a gerar de novo (`InstallmentTest`, `ContractTest`).
- [ ] Licença, guia de contribuição, código de conduta, política de segurança, modelos de issue e PR, CI e primeiras tarefas no repositório.
- [ ] Nada de segredo, dado pessoal real ou e-mail em arquivo: `git grep -nE '@(gmail|hotmail|outlook)\.' ` vazio.
- [ ] Nenhum push feito. Publicação e nome definitivo ficam com o dono.
