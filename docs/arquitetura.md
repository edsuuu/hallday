# hallday: arquitetura

Critérios em `docs/objetivo.md`. Tarefas em `docs/plano.md`. Decisões tomadas sem o dono em `docs/decisoes.md`.

## Visão

Monólito Laravel com telas em Livewire e um arquivo SQLite. Três camadas, nenhuma de passagem:

```
Livewire (tela)  ──►  Actions (casos de uso com regra)  ──►  Models (Eloquent)  ──►  SQLite
       │                        │
       └── CRUD simples vai direto ao Model          Domain (PHP puro: dinheiro, slots, estados, plano, contrato)
```

- `app/Domain` não importa nada de `Illuminate`. É onde mora a regra que se testa sem banco.
- `app/Actions` é a única porta de escrita para reserva, estado, dinheiro e contrato. Cada action abre a transação, grava o histórico e devolve o model.
- CRUD sem regra (espaços, pacotes, clientes, modelos de tarefa) é feito no próprio componente Livewire com Eloquent. Não existe service de passagem.

## Stack

Versões conferidas em 2026-12-22 no Packagist e no npm.

| Peça | Versão | Observação |
|---|---|---|
| PHP | 8.4 (local 8.4.20) | Pest 5 exige 8.4 |
| Laravel | 13.49.0 | o template está em 13.8 |
| Livewire | 4.4.13 | o template está em 4.3 |
| Fortify | 1.45.0 | login, troca de senha, 2FA já prontos no template |
| Pest | 5.5.0, plugin Laravel 5.0.1 | o template está em 4.7 |
| Pint, Larastan, Rector | 1.33.0, 3.16.0, a do template atualizada | padrão do template |
| Tailwind, Vite, laravel-vite-plugin | 4.3.5, 8.4.5, 3.2.2 | |
| Fontes | `@fontsource-variable/bricolage-grotesque` 5.3.2, `@fontsource-variable/instrument-sans` 5.3.1 | OFL, servidas pelo próprio app |
| Playwright | 1.66.1 | só no QA: telas e prints |
| SQLite | 3.x com WAL e `synchronous` FULL | local 3.54 |
| Node | 24 | npm, não pnpm |

Todas travadas: versão exata no `composer.json` e no `package.json`, com `composer.lock` e `package-lock.json` no repositório.

## Base: `template-laravel`

Copiar a árvore de trabalho de `template-laravel` (somente leitura), sem `.git`, `.idea`, `.env`, `vendor`, `node_modules`, `database/database.sqlite`, `create-project.sh` e `pnpm-lock.yaml`.

Fica: Fortify, com login, desafio de 2FA e confirmação de senha em formulário comum que envia para as rotas dele, e troca da própria senha e 2FA em Livewire; layout, sidebar, `x-forms.*`, `x-toast`, `x-icon`; Pint, Rector, Larastan, Pest; `lang/pt_BR`.

Sai, com o motivo:

| O que | Motivo |
|---|---|
| `spatie/laravel-permission` e a migration | dois papéis fixos cabem numa coluna e quatro Gates |
| `owen-it/laravel-auditing` e a migration | o histórico da festa é função do produto e cabe numa tabela (`party_logs`) |
| `opcodesio/log-viewer` | expõe log pela web sem necessidade |
| `barryvdh/laravel-debugbar`, `laravel/sail` | sem uso |
| Cadastro público e verificação de e-mail (`Features::registration()`, `emailVerification()`, telas, testes, middleware `verified`) | quem cria usuário é o gerente |
| Senha esquecida por e-mail: `Features::resetPasswords()`, `Auth/ForgotPassword`, `Auth/ResetPassword`, as views e blades intermediárias, `Actions/Fortify/ResetUserPassword`, as linhas dele no `FortifyServiceProvider`, o link na tela de login, `PasswordResetTest` e a tabela `password_reset_tokens` | a v1 não envia e-mail. Com `MAIL_MAILER=log` a tela diz que enviou, nada chega e o link de redefinição fica em `storage/logs`. Quem define senha nova é o gerente |
| Apagar a própria conta: `Settings/DeleteUserForm`, a view, o bloco em `profile.blade.php`, `showDeleteUser` e os casos dele em `ProfileUpdateTest` | usuário só se desativa. Apagar levaria junto quem recebeu cada parcela e quem fez cada passo, e o único gerente poderia se apagar |
| `Seeder001Roles`, `Seeder002AdminUser` | senha fixa `123` em arquivo |
| `optionalDependencies` de Linux e `packageManager` do `package.json` | npm puro |

Ajustes: `phpstan.neon` com `tmpDir: storage/phpstan` (o `/tmp/phpstan` do template é dividido com outros projetos); `composer ci:check` passa a ser `lint:check` + `phpstan` + `test`; `.env.example` com SQLite, sessão e cache em arquivo, fila `sync`, `APP_TIMEZONE=America/Sao_Paulo`; `config/database.php` (SQLite) com `journal_mode` WAL, `synchronous` FULL, `busy_timeout` 10000, `transaction_mode` IMMEDIATE e `pragmas` com `fullfsync` 1.

## Módulos

```
app/
  Domain/
    Money.php               parse, format, split em centavos inteiros
    SlotRange.php           período → índices de slot de 30 min
    PartyStatus.php         enum com as transições permitidas
    PaymentPlan.php         sinal + N parcelas somando exatamente o total
    ContractRenderer.php    modelo com marcadores → texto
    Exceptions/             SpaceUnavailable, InvalidTransition, InvalidPeriod, PlanMismatch
  Actions/
    Fortify/                do template
    Parties/                CreateQuote, UpdateQuote, HoldParty, ReleaseHold, RescheduleParty,
                            CancelParty, CompleteParty, ConfirmParty
    Contracts/              GenerateContract
    Installments/           GeneratePlan, UpdateInstallment, PayInstallment, UndoPayment
    Tasks/                  GenerateTasksFromTemplates
  Models/                   User, Space, Customer, Package, Party, PartyItem, Occupancy, Contract,
                            Installment, Task, TaskTemplate, Setting, PartyLog
  Livewire/
    Calendar/{Month,Day}    a página esquerda (o mês, em todas as telas) e a ficha do dia
    Dashboard/Today
    Parties/                Index, Create, Show, Items, ContractPanel, Installments, Tasks, History
    Finance/Index
    Tasks/Index
    Customers/Index
    Settings/               Spaces, Packages, ContractTemplate, TaskTemplates, Users (+ os do template)
  Http/Middleware/          EnsureUserIsActive (encerra a sessão de usuário desativado)
  Console/Commands/         CreateManager (app:create-manager), CheckIntegrity (app:check-integrity)
```

Código em inglês; rota, tela e comentário em português. Rotas de tela são `Route::view()` para uma blade que importa o layout e o componente (`style-edsu`).

| Rota | Tela |
|---|---|
| `/hoje` | painel do dia (página inicial depois do login) |
| `/calendario` | mês |
| `/festas`, `/festas/nova`, `/festas/{party}` | lista, novo orçamento, ficha da festa com abas Itens, Contrato, Parcelas, Tarefas, Histórico |
| `/festas/{party}/orcamento/imprimir`, `/festas/{party}/contrato/imprimir` | páginas de impressão |
| `/financeiro` | parcelas a receber, atrasadas e recebidas |
| `/tarefas` | tarefas de todas as festas |
| `/clientes` | clientes |
| `/configuracoes/{espacos,pacotes,contrato,tarefas,usuarios}` | só gerente |

## Dados

Dinheiro sempre em coluna `*_cents`, inteira e sem sinal. Datas e horas no fuso de `APP_TIMEZONE`.

| Tabela | Colunas além de `id` e timestamps |
|---|---|
| `users` | do template + `role` (`manager`, `attendant`) e `active` (padrão verdadeiro) |
| `spaces` | `name`, `capacity`, `base_price_cents`, `active` |
| `customers` | `name`, `phone`, `email`, `document`, `notes` |
| `packages` | `name`, `description`, `price_cents`, `per_guest`, `active` |
| `parties` | `customer_id`, `space_id`, `title`, `status`, `starts_at`, `ends_at`, `guests`, `discount_cents`, `quote_valid_until`, `hold_until`, `cancelled_at`, `cancel_reason`, `notes`, `created_by` |
| `party_items` | `party_id`, `description`, `quantity`, `unit_price_cents`, `per_guest`, `position` |
| `occupancies` | `space_id`, `party_id`, `slot`; **único em `(space_id, slot)`** |
| `contracts` | `party_id` (único), `body`, `total_cents`, `installments_hash`, `generated_at`, `generated_by`, `signed_at`, `signed_note` |
| `installments` | `party_id`, `number`, `due_date`, `amount_cents`, `paid_at`, `payment_method`, `paid_by`, `cancelled_at`; único em `(party_id, number)` |
| `tasks` | `party_id`, `title`, `due_date`, `assignee_id`, `done_at`, `done_by` |
| `task_templates` | `title`, `days_before`, `active` |
| `settings` | `key` (primária), `value`: nome, documento e endereço do negócio, modelo do contrato |
| `party_logs` | `party_id`, `user_id`, `action`, `details` (JSON), `created_at` |

Chaves estrangeiras ligadas. `parties` → `spaces` e `customers` com `restrict`: espaço com festa não se apaga, se desativa. Filhos de `parties` com `cascade`. Referências a usuário (`created_by`, `generated_by`, `paid_by`, `assignee_id`, `done_by`, `party_logs.user_id`) com `restrict`: usuário não se apaga, se desativa em `users.active`, e o banco recusa apagar quem já recebeu parcela ou fez um passo.

Item é cópia: descrição e preço são gravados no item na hora em que entram no orçamento. Item `per_guest` usa `parties.guests` como quantidade. Total = soma dos itens − `discount_cents`, calculado em `Party::totalCents()`; não há coluna de total em `parties`. O contrato guarda o total do momento em `contracts.total_cents`.

`contracts` tem uma linha por festa. Enquanto `signed_at` é nulo, gerar de novo substitui `body`, `total_cents` e `installments_hash`. Com `signed_at` preenchido a linha não muda mais.

`installments.number` identifica a parcela dentro da festa e não muda depois de paga. Gerar o plano de novo apaga só as parcelas em aberto e numera as novas a partir do maior número pago mais 1; a tela e o contrato listam por vencimento.

## A regra central: um espaço, um slot, uma festa

O tempo é fatiado em slots de 30 minutos numerados pelo relógio do mundo: `slot = intdiv(timestamp, 1800)`. Um período ocupa do slot `intdiv(início, 1800)` ao slot `intdiv(fim − 1, 1800)`. Reservar é inserir uma linha em `occupancies` por slot. O índice único em `(space_id, slot)` faz o banco recusar a segunda festa, não importa quantas requisições cheguem juntas nem que caminho de código as tenha gerado.

Consequências do desenho:

- Slot é número inteiro. Não existe slot desalinhado que escape do índice.
- Início e fim só na grade. `SlotRange::slots` exige `timestamp % 1800 === 0` nos dois e lança `InvalidPeriod` ("use hora cheia ou meia hora") fora disso; os campos de hora usam `step="1800"`. Se horário quebrado fosse aceito, uma festa até 18:15 e outra a partir de 18:15 tocariam o mesmo slot e a segunda receberia aviso de um conflito que não existe.
- `InvalidPeriod` cobre também fim igual ou anterior ao início e período acima do limite. `CreateQuote` e `RescheduleParty` validam o período por `SlotRange::slots` mesmo em orçamento, que não ocupa slot.
- Períodos encostados não colidem: fim às 18:00 ocupa até o slot das 17:30.
- Meia-noite e virada de mês não são casos especiais.
- Por ser numerado em tempo absoluto, horário de verão não cria nem repete slot.
- A conta supõe fuso com diferença de hora cheia ou meia hora para o UTC, caso de todo o Brasil. Em fuso de 45 minutos nenhum horário cai na grade: limite conhecido, no README.
- Limite de 144 slots (72 horas) por festa, para um erro de digitação não gerar milhares de linhas.

Quem escreve em `occupancies`: só `HoldParty`, `ReleaseHold`, `RescheduleParty` e `CancelParty`, sempre na mesma transação que muda o estado da festa. Um teste de arquitetura impede que outra classe use o model `Occupancy` para escrita, e `app:check-integrity` confere o estado gravado.

```
HoldParty::handle($party, $actor, $holdUntil)
  DB::transaction:
    relê a festa                      (estado pode ter mudado em outra aba)
    PartyStatus::canBecome(Held)?     senão InvalidTransition
    SlotRange::slots(início, fim)     senão InvalidPeriod
    insere as linhas em occupancies   ← o índice único decide
    status = held, hold_until
    PartyLog::record(...)
  captura UniqueConstraintViolationException fora da transação (já desfeita):
    procura a festa dona de um dos slots e lança SpaceUnavailable com ela
```

`RescheduleParty` apaga os slots da própria festa e insere os novos na mesma transação; se o índice recusar, a transação inteira volta e a festa fica com o período antigo. É a única action que muda período e espaço: `UpdateQuote` não aceita `starts_at`, `ends_at` nem `space_id`, porque uma pré-reserva mudaria de data com os slots presos na data antiga. A consulta de disponibilidade que a tela faz antes ("livre" ou "ocupado por..."), por `Space::conflictingParty`, é só aviso; a garantia é o índice.

### Protótipo que derrubou o risco

`docs/prototipo/disputa.php`, com `illuminate/database` 13.49.0 e SQLite em WAL, `busy_timeout` de 5 s. Processos criados com `pcntl_fork`, largada no mesmo instante. No espaço 1 todos os pedidos se sobrepõem; no espaço 2 nenhum.

| Proteção | Modo da transação | Processos | Espaço 1 (esperado 1) | Espaço 2 (esperado todos) | Erros `database is locked` |
|---|---|---|---|---|---|
| consulta antes de inserir, sem índice | `DEFERRED` | 24 | 1 | 2 a 3 de 24 | 27 a 35 |
| consulta antes de inserir, sem índice | `IMMEDIATE` | 24 | 1 | 24 | 0 |
| índice único | `DEFERRED`, sem leitura antes | 24 | 1 | 24 | 0 |
| índice único | `IMMEDIATE`, sem leitura antes | 24 | 1 | 24 | 0 |
| índice único | `DEFERRED`, com leitura antes | 24 | 1 | 3 de 24 | 43 |
| índice único | `IMMEDIATE`, com leitura antes | 24 | 1 | 24 | 0 |
| índice único | `IMMEDIATE`, com leitura antes | 60 | 1 | 60 | 2 |
| índice único, `synchronous` FULL | `IMMEDIATE`, com leitura antes | 24 | 1 | 24 | 0 |
| índice único, `synchronous` FULL e `fullfsync` | `IMMEDIATE`, com leitura antes | 24 | 1 | 24 | 0 |
| índice único, `synchronous` FULL | `IMMEDIATE`, com leitura antes | 60 | 1 | 60 | 3 |
| índice único, `synchronous` FULL e `fullfsync` | `IMMEDIATE`, com leitura antes | 60 | 1 | 60 | 3 a 4 |

As sete primeiras linhas rodaram com `synchronous` NORMAL: três rodadas para as quatro primeiras, duas para a quinta e a sexta, uma para a sétima. As quatro últimas são da revisão do plano, com `SINCRONO=FULL` e `FULLFSYNC=1`: três rodadas para cada uma de 24 processos, duas para FULL com 60 e três para FULL com `fullfsync` e 60. Na mesma sessão, NORMAL com 60 deu 3 erros nas duas rodadas. Comandos no cabeçalho do arquivo. Em nenhuma houve slot em dobro, par de festas sobreposto ou festa com slots pela metade.

O que isso decidiu:

1. Índice único é a garantia. A consulta antes de inserir não reservou em dobro neste teste, porque o SQLite deixa um só processo escrever por vez, mas só vale enquanto todo caminho de código fizer a consulta e o banco for SQLite em `IMMEDIATE`. O índice vale para qualquer caminho e qualquer banco.
2. `transaction_mode` tem de ser `IMMEDIATE`. A action lê antes de escrever; em `DEFERRED` o SQLite recusa a promoção de leitura para escrita e reservas legítimas falham com `database is locked`.
3. Com 60 processos na mesma fração de segundo, 2 estouraram o `busy_timeout` na abertura da transação. Não gravou nada errado, só pediu nova tentativa. O Laravel não repete transação que falha no `BEGIN`, então: `busy_timeout` de 10 s e mensagem "sistema ocupado, tente de novo". O critério de aceite usa 20 processos, bem acima do uso real de um salão.

4. `synchronous` fica em FULL, com `fullfsync` ligado. Em NORMAL com WAL o banco não corrompe, mas uma queda de energia pode desfazer as últimas transações já confirmadas, e a tela já teria dito "Reservado" ou "Pago". FULL não mudou a disputa: mesmos resultados com 24 processos e a mesma ordem de erros com 60. `fullfsync` só tem efeito no macOS, onde o `fsync` comum não garante a gravação física.

Não testado: PostgreSQL e MySQL (o índice único existe nos dois, mas a v1 não prova) e queda de energia de verdade.

## Estados da festa

```
quote ──HoldParty──► held ──ConfirmParty──► confirmed ──CompleteParty──► done
  ▲                    │                         │
  └───ReleaseHold──────┘                         │
quote, held, confirmed ──CancelParty──► cancelled
```

| Estado | Na tela | Ocupa o espaço | Pode editar itens e valores |
|---|---|---|---|
| `quote` | Orçamento | não | sim |
| `held` | Pré-reserva | sim | sim |
| `confirmed` | Confirmada | sim | não |
| `done` | Realizada | sim | não |
| `cancelled` | Cancelada | não | não |

- `GenerateContract` vale só em `held`, exige parcelas somando o total e é recusado quando `signed_at` não é nulo. Depois de assinado, itens, desconto, convidados, parcelas em aberto e o próprio contrato ficam travados.
- `ConfirmParty` vale só em `held`, com contrato gerado e ainda não assinado. Antes de registrar a assinatura confere quatro coisas: `contracts.total_cents === Party::totalCents()`; soma das parcelas não canceladas igual ao total; `contracts.installments_hash` igual ao sha256 de número, vencimento e valor das parcelas não canceladas, sem situação de pagamento; texto refeito com a data de geração igual ao gravado. Qualquer diferença é `PlanMismatch` com "contrato desatualizado, gere de novo". Só comparar o texto não basta: um modelo sem `{{total}}` e `{{parcelas}}` sai igual mesmo depois de uma parcela alterada, e a soma não muda quando um valor passa de uma parcela para outra ou quando só o vencimento muda.
- `GeneratePlan` vale só em `quote` e `held` e nunca toca em parcela paga ("Parcelas", abaixo).
- `CompleteParty` exige que a festa já tenha começado.
- `CancelParty` apaga os slots, marca `cancelled_at` nas parcelas em aberto e mantém as pagas. Festa confirmada só o gerente cancela.
- `RescheduleParty` vale para `quote` (só muda os campos) e `held` (troca os slots). Período e espaço só mudam por ela.
- `CreateQuote`, `HoldParty` e `RescheduleParty` recusam com `InvalidPeriod` a festa que começa antes de hoje, no fuso de `APP_TIMEZONE`. A exceção é o gerente, pelo Gate `book-date`, para registrar o que já aconteceu.
- Orçamento vencido (`quote_valid_until`) e pré-reserva vencida (`hold_until`) não são estado: são avisos calculados na consulta.

Toda action que escreve relê a festa (e a parcela, quando é o caso) dentro da transação e confere a situação ali: as transições e também `UpdateQuote`, `GeneratePlan`, `UpdateInstallment`, `PayInstallment`, `UndoPayment` e `GenerateContract`. Clique duplo e aba velha caem em `InvalidTransition`, inclusive a aba que tenta gravar itens ou parcela depois da confirmação.

### Pré-condições das actions de escrita

| Action | Festa em | Outras condições | Se falha |
|---|---|---|---|
| `CreateQuote` | (cria em `quote`) | período na grade; início de hoje em diante, ou Gate `book-date` do gerente; desconto até a soma dos itens | `InvalidPeriod`; erro de validação no campo do desconto |
| `UpdateQuote` | `quote`, `held` | só as chaves `title`, `guests`, `discount_cents`, `quote_valid_until`, `notes` e `items`; desconto até a soma dos itens | `InvalidTransition`; chave fora da lista é `InvalidArgumentException` e nada é gravado; erro de validação no desconto |
| `GeneratePlan` | `quote`, `held` | pago até o total; sinal até o que falta | `InvalidTransition`; `PlanMismatch` |
| `UpdateInstallment` | `quote`, `held` | parcela em aberto (sem `paid_at` e sem `cancelled_at`); valor maior que zero | `InvalidTransition` |
| `PayInstallment` | qualquer | `UPDATE ... WHERE paid_at IS NULL AND cancelled_at IS NULL` afeta 1 linha | `InvalidTransition` ("parcela já paga ou cancelada") |
| `UndoPayment` | qualquer | Gate `undo-payment`; parcela paga | 403; `InvalidTransition` |
| `GenerateContract` | `held` | `signed_at` nulo; parcelas não canceladas somam o total | `InvalidTransition`; `PlanMismatch` |
| `ConfirmParty` | `held` | contrato gerado e não assinado; as quatro conferências acima | `InvalidTransition`; `PlanMismatch` |

## Dinheiro

- Tipo `int` em centavos em todo o caminho. Models com cast `integer`, arquivos com `declare(strict_types=1)`.
- `Money::parse(string): int` aceita só o formato brasileiro: dígitos, ponto de milhar opcional, vírgula com até duas casas. O resto lança erro de validação. Conversão por expressão regular e `intdiv`, sem passar por `float`.
- `Money::format(int): string` devolve `R$ 1.234,56`.
- `Money::split(int $cents, int $parts): list<int>` reparte com `intdiv` e distribui o resto de 1 em 1 centavo nas primeiras partes.
- Desconto na v1 é valor absoluto. Não há percentual, logo não há regra de arredondamento além da divisão de parcelas.
- Desconto nunca passa da soma dos itens. `CreateQuote` e `UpdateQuote` gravam itens, convidados e desconto e, na mesma transação, desfazem tudo com erro de validação no campo do desconto se `Party::totalCents()` ficou negativo. Pega o desconto digitado a mais, o item removido e os convidados reduzidos. Desconto igual à soma é aceito: festa de cortesia, total zero, plano sem parcelas.
- O SQLite guarda número com casas numa coluna inteira se receber um. `app:check-integrity` confere `typeof(coluna) = 'integer'` em todas as `*_cents`.
- O SQLite também não impõe "sem sinal". Valor negativo é barrado por `Money::parse` e pelas actions, e `app:check-integrity` confere: nenhuma `*_cents` negativa e nenhuma festa com total negativo.

### Parcelas

- `PaymentPlan::build` devolve as parcelas em ordem. A de posição `i`, a partir de 0, vence em `$firstDueDate` mais `i` meses. O sinal, quando maior que zero, é a posição 0: vence em `$firstDueDate`, e a primeira mensal um mês depois. Sem sinal, a primeira mensal vence em `$firstDueDate`.
- Somar meses parte sempre da data original e não estoura o mês: o dia é o menor entre o dia original e o último dia do mês de destino. De 31/01/2027 saem 28/02, 31/03 e 30/04. `modify('+1 month')` não serve: em PHP 8.4, 31/01 mais um mês dá 03/03, fevereiro fica sem parcela e março com duas.
- `build` lança `PlanMismatch` quando a soma não fecha: sinal maior que o total, ou nenhuma parcela com sinal menor que o total.
- Atrasada é a parcela com `paid_at` nulo, `cancelled_at` nulo e `due_date` anterior a hoje. Parcela cancelada nunca é atrasada.
- `UndoPayment` limpa `paid_at`, `payment_method` e `paid_by`. Se a festa está cancelada, grava `cancelled_at` junto, como `CancelParty` teria feito: a parcela não volta como atrasada.

```
GeneratePlan::handle($party, $actor, $downPaymentCents, $installments, $firstDueDate)
  DB::transaction:
    relê a festa; só quote e held        senão InvalidTransition
    pago     = soma das parcelas com paid_at
    restante = Party::totalCents() − pago  negativo: PlanMismatch ("já foi pago mais que o total")
    apaga só as parcelas em aberto        (as pagas ficam como estão: valor, data, forma, usuário, número)
    PaymentPlan::build(restante, sinal, parcelas, primeiro vencimento, maior número pago + 1)
    insere as novas; PartyLog::record(...)
```

Depois de gerar, pagas mais novas somam o total. A tela mostra "já pago" e "a dividir" antes de confirmar.

## Contratos entre módulos

```php
// app/Domain
Money::parse(string $input): int                      // @throws InvalidArgumentException
Money::format(int $cents): string
Money::split(int $cents, int $parts): array           // list<int>
SlotRange::slots(DateTimeInterface $startsAt, DateTimeInterface $endsAt): array   // list<int>
        // @throws InvalidPeriod: fora da grade de 30 min, fim <= início ou mais de 144 slots
PartyStatus::canBecome(PartyStatus $next): bool
PartyStatus::occupiesSpace(): bool
PaymentPlan::build(int $totalCents, int $downPaymentCents, int $installments, DateTimeImmutable $firstDueDate, int $firstNumber = 1): array
        // list<array{number:int, due_date:string, amount_cents:int}>; o sinal é a primeira quando > 0;
        // vencimentos mensais sem estourar o mês; @throws PlanMismatch
ContractRenderer::render(string $template, array $values): string
ContractRenderer::unknownPlaceholders(string $template): array   // list<string>

// app/Actions: um método handle por classe
CreateQuote::handle(User $actor, array $data): Party
        // $data: customer_id, space_id, title, starts_at, ends_at, guests e, opcionais, as chaves de UpdateQuote
UpdateQuote::handle(Party $party, User $actor, array $data): Party
        // $data: só title, guests, discount_cents, quote_valid_until, notes, items; outra chave lança InvalidArgumentException
HoldParty::handle(Party $party, User $actor, ?DateTimeInterface $holdUntil): Party      // @throws SpaceUnavailable
ReleaseHold::handle(Party $party, User $actor): Party
RescheduleParty::handle(Party $party, User $actor, int $spaceId, DateTimeInterface $startsAt, DateTimeInterface $endsAt): Party
CancelParty::handle(Party $party, User $actor, string $reason): Party
CompleteParty::handle(Party $party, User $actor): Party
GenerateContract::handle(Party $party, User $actor): Contract                           // @throws PlanMismatch, InvalidTransition
ConfirmParty::handle(Party $party, User $actor, DateTimeInterface $signedAt, ?string $note): Party   // @throws PlanMismatch, InvalidTransition
GeneratePlan::handle(Party $party, User $actor, int $downPaymentCents, int $installments, DateTimeInterface $firstDueDate): void
        // @throws PlanMismatch, InvalidTransition; preserva as parcelas pagas
UpdateInstallment::handle(Installment $installment, User $actor, DateTimeInterface $dueDate, int $amountCents): Installment
PayInstallment::handle(Installment $installment, User $actor, DateTimeInterface $paidAt, string $method): Installment
UndoPayment::handle(Installment $installment, User $actor): Installment
GenerateTasksFromTemplates::handle(Party $party): void

// app/Models
Party::totalCents(): int
Party::overlapping(DateTimeInterface $from, DateTimeInterface $to)     // scope: starts_at < $to AND ends_at > $from
        // toda tela que pergunta "que festas há neste intervalo" usa este scope: calendário e painel Hoje
Space::conflictingParty(DateTimeInterface $startsAt, DateTimeInterface $endsAt, ?int $exceptPartyId = null): ?Party
        // leitura de occupancies para o aviso da tela e para a mensagem de conflito; nunca decide a reserva
PartyLog::record(Party $party, ?User $user, string $action, array $details = []): void
```

As exceções de `app/Domain/Exceptions` estendem `DomainException` e trazem a mensagem em português pronta para a tela.

Marcadores do contrato: `{{empresa.nome}}`, `{{empresa.documento}}`, `{{empresa.endereco}}`, `{{cliente.nome}}`, `{{cliente.documento}}`, `{{cliente.telefone}}`, `{{cliente.email}}`, `{{festa.titulo}}`, `{{festa.data}}`, `{{festa.inicio}}`, `{{festa.fim}}`, `{{festa.convidados}}`, `{{espaco.nome}}`, `{{itens}}`, `{{desconto}}`, `{{total}}`, `{{parcelas}}`, `{{hoje}}`. Marcador desconhecido impede salvar o modelo.

## Fluxo de dados

Reservar, do clique ao banco:

1. `Parties\Show` recebe `hold` pelo Livewire. O `id` da festa é propriedade travada (`#[Locked]`).
2. O componente autoriza, valida `holdUntil` e chama `HoldParty::handle`.
3. A action roda a transação descrita acima.
4. Sucesso: toast, a ficha recarrega e o calendário mostra a pré-reserva. `SpaceUnavailable` ou `InvalidTransition`: toast com a mensagem da exceção. Qualquer outro erro: log no canal `daily` com mensagem fixa e a exceção no contexto, toast genérico.

Ler o calendário: `Calendar\Month` busca as festas que tocam o intervalo visível da grade, do primeiro ao último dia mostrado, incluindo os dias de outro mês, por sobreposição: `Party::overlapping($início, $fim)`, com `space` e `customer`. Entrega ao blade uma lista pronta por dia, com uma entrada em cada dia que a festa toca: no primeiro, o horário de início; nos seguintes, "continua, até 02:00" no último e "continua o dia todo" nos do meio. Festa que termina à meia-noite em ponto não entra no dia seguinte. Buscar só pelo dia de início deixava vazio o sábado de uma festa de sexta a domingo, e fevereiro sem a festa que começou em 31/01. Não lê `occupancies`, porque orçamento também aparece. O painel Hoje usa o mesmo scope, para a festa em andamento não sumir.

## Decisões

| Decisão | Alternativa | Motivo |
|---|---|---|
| Slots de 30 min com índice único | `EXCLUDE USING gist` do PostgreSQL com `tstzrange` | Garantia igual, dentro do banco, sem exigir PostgreSQL de quem instala. Não há PostgreSQL nesta máquina e o README precisa funcionar com PHP e Node |
| Slots de 30 min com índice único | Trava (`lockForUpdate`, `Cache::lock`) e consulta de sobreposição | Depende de todo caminho de código lembrar da trava e do banco usado. No protótipo, em `DEFERRED`, a consulta derruba reservas legítimas com `database is locked` |
| Slots de 30 min com índice único | Turnos fixos (manhã, tarde, noite) com índice em `(space, date, shift)` | Festa que cruza a meia-noite e horários fora do turno são comuns |
| SQLite como banco da v1 | MySQL (padrão do template) ou PostgreSQL | Um arquivo, sem serviço para instalar; volume de um salão é baixo. Sem SQL específico fora do `app:check-integrity` |
| `transaction_mode = IMMEDIATE`, WAL, `busy_timeout` 10 s | Padrão do Laravel (`DEFERRED`) | Protótipo, linhas 5 e 6 da tabela |
| Uma entidade `Party` do orçamento à realização | `Quote`, `Booking` e `Event` separados | Um histórico, uma ficha, menos cópia de dados entre tabelas |
| Nome `Party` | `Event` | `Event` colide com a facade do Laravel |
| Total calculado, não gravado | Coluna `total_cents` em `parties` | Uma fonte só; o congelamento que importa fica no contrato |
| Papéis em coluna `role` com Gates | `spatie/laravel-permission` | Dois papéis fixos |
| Histórico em `party_logs` gravado pelas actions | `owen-it/laravel-auditing` | Linha do tempo legível é função do produto |
| Impressão pelo navegador com CSS `@media print` | Biblioteca de PDF | "Salvar como PDF" já existe em todo navegador |
| Modelo de contrato em texto puro com marcadores | Editor rico ou Markdown | Sem HTML do usuário não há XSS; `white-space: pre-wrap` resolve a quebra de linha |
| `<dialog>` nativo para confirmações | Componente de modal em JS | Foco preso e Esc de graça |
| Sessão e cache em arquivo, fila `sync` | Tudo no banco (padrão do template) | Tira escrita concorrente desnecessária do SQLite; a v1 não tem job |
| QA com um roteiro Playwright em Node | `pestphp/pest-plugin-browser` | Precisa gravar vídeo; um roteiro só faz prints e vídeo |
| npm | pnpm (template) | Quem segue o README tem npm |
| Pré-reserva vencida liberada à mão | Comando agendado | Evita exigir o agendador rodando na v1; fica visível no painel |
| `synchronous` FULL com `fullfsync` | NORMAL | Em NORMAL com WAL uma queda de energia desfaz transação que a tela já deu como gravada. O protótipo não mostrou diferença na disputa |
| Horário fora da grade de 30 min recusado | Aceitar e ocupar o slot inteiro | Aceitar recusa festa encostada com aviso de conflito que não existe |
| Festa no calendário em todos os dias que toca | Só no dia em que começa | O dia do meio de uma festa longa aparecia livre |
| Usuário desativado, nunca apagado | Apagar com `nullOnDelete` | Histórico e financeiro precisam de quem fez |
| Um só caminho de login, pela rota do Fortify | Autenticar também no componente Livewire | Com um caminho, limite de tentativas, 2FA e recusa de inativo ficam num lugar só |
| Senha nova definida pelo gerente | Link de redefinição por e-mail | A v1 não envia e-mail |
| Gerar plano de novo preservando as parcelas pagas | Apagar e recriar tudo | O pagamento registrado sumiria junto |

## Segurança

- Tudo atrás de login. Sem cadastro público e sem redefinição de senha por e-mail. Um só caminho de login, a rota `login.store` do Fortify, com o limite de tentativas e o desafio de 2FA dele; o formulário Livewire envia para ela.
- Usuário desativado não entra: `Fortify::authenticateUsing` confere e-mail, senha e `active`, e vale também para quem tem 2FA. O middleware `EnsureUserIsActive`, no grupo `web`, encerra a sessão de quem foi desativado na requisição seguinte, seja página ou chamada do Livewire, e manda para o login com aviso. Cobre também o cookie de "lembrar de mim".
- Ninguém apaga usuário, nem o próprio. O gerente não desativa nem rebaixa a si mesmo, e o último gerente ativo não pode ser desativado nem rebaixado.
- Senha: cada um troca a sua. A de outro usuário é definida pelo gerente na tela de usuários, digitada duas vezes e nunca mostrada depois. Gerente sem acesso: `php artisan app:create-manager` com o e-mail dele, depois de confirmar no terminal, redefine a senha, reativa e desliga o 2FA. Limite conhecido, no README: definir senha nova não encerra as sessões abertas daquele usuário; para tirar alguém do sistema, desativar. Caminho de melhoria: o middleware `AuthenticateSession` do Laravel.
- Gates em `AppServiceProvider`: `manage-settings`, `cancel-confirmed`, `undo-payment`, `book-date`. Rotas de configuração com `can:manage-settings`; as actions conferem de novo.
- Propriedade pública de Livewire é entrada não confiável: ids travados com `#[Locked]`, model recarregado e autorizado em cada ação, valor monetário sempre reprocessado por `Money::parse` no servidor.
- `$fillable` explícito em todos os models.
- Texto do usuário sai sempre escapado. O contrato é texto puro.
- Usuários de demonstração só fora de produção, com senha sorteada e mostrada no terminal. `app:create-manager` pede a senha na hora. Nenhuma senha em arquivo.
- Dados de clientes são pessoais: ficam só no banco, não vão para log, e os seeders usam dados inventados. Exportar e anonimizar cliente fica fora da v1 e está nos limites conhecidos do README.
- `.env` fora do Git. Debug desligado no exemplo de produção.
- Cópia de segurança: `sqlite3 database/database.sqlite ".backup 'copia.sqlite'"`. Restauração: parar o servidor, trocar `database/database.sqlite` pela cópia e apagar `database.sqlite-wal` e `database.sqlite-shm`; se os dois ficarem, o SQLite aplica sobre a cópia o WAL do banco antigo. As duas no README, e o QA executa.

## Falhas

| Falha | O que acontece |
|---|---|
| Dois pedidos para o mesmo espaço e horário | O índice recusa o segundo; a transação volta inteira; a tela mostra a festa em conflito |
| `database is locked` depois de 10 s | Nada gravado; "sistema ocupado, tente de novo"; log |
| Clique duplo ou aba desatualizada | `InvalidTransition`; a tela recarrega a ficha |
| Pagar a mesma parcela duas vezes, ou pagar parcela que outra aba cancelou | `UPDATE ... WHERE paid_at IS NULL AND cancelled_at IS NULL` afeta 0 linhas; recusado |
| Desfazer pagamento em festa cancelada | A parcela fica cancelada, não atrasada |
| Itens ou convidados mudam depois do plano de parcelas | A ficha mostra "parcelas somam X, total é Y"; contrato bloqueado até acertar. Gerar o plano de novo mantém as parcelas pagas e redivide o que falta |
| Já foi pago mais que o novo total | `GeneratePlan` recusa com `PlanMismatch`; nada é apagado |
| Itens, total ou parcelas mudam depois do contrato gerado | `ConfirmParty` recusa: "contrato desatualizado, gere de novo" |
| Gerar contrato de festa já assinada | Recusado; o texto assinado não muda |
| Aba velha grava itens ou parcela depois da confirmação | A action relê a situação na transação; `InvalidTransition` |
| Período ou espaço enviado para `UpdateQuote` | `InvalidArgumentException`; nada gravado, slots intactos |
| Horário fora da grade de 30 min | `InvalidPeriod` com aviso de horário inválido; nada gravado |
| Desconto maior que a soma dos itens | Erro de validação no campo; nada gravado |
| Processo cai no meio | Transação do SQLite desfeita na próxima abertura |
| Queda de energia logo depois de "Reservado" ou "Pago" | Com `synchronous` FULL a transação confirmada já está no disco. Não testado com queda real |
| Banco perdido ou estragado | Restaurar a cópia pelos passos do README, apagando `-wal` e `-shm` |
| Remarcação em conflito | Festa mantém o período antigo |
| Apagar espaço, cliente ou pacote em uso | Bloqueado pela chave estrangeira; a tela oferece desativar |
| Usuário desativado | Não entra; a sessão aberta cai na requisição seguinte; tarefas, pagamentos e histórico continuam com o nome dele |
| Alguém esquece a senha | O gerente define outra na tela de usuários; para o gerente, `app:create-manager` |
| Estado gravado incoerente por bug | `app:check-integrity` lista a festa e o que falta ou sobra; código de saída 1. Confere slots e situação, início e fim na grade, soma das parcelas das confirmadas, `*_cents` inteiras e não negativas, total não negativo, parcela paga e cancelada ao mesmo tempo, contrato assinado em festa que não foi confirmada |

## Direção visual

O desenho atual é o livro aberto, de 25/12/2026. Onde esta seção for diferente, valem `resources/css/tokens.css` e `docs/design/design-system.html`.

Nome da direção: **livro de reservas**. A referência é a agenda grande de balcão do salão: papel quente, tinta escura, datas enormes e carimbo. É ferramenta de trabalho, densa e legível, com identidade própria.

- O que marca: numerais de data monumentais no cabeçalho do calendário e da ficha da festa (`clamp(3rem, 8vw, 7rem)` em Bricolage Grotesque, peso 800, largura condensada), e o carimbo: ao confirmar, a etiqueta "Confirmada" entra girada em −6° com 240 ms.
- A situação é a cor do sistema. Cada situação tem cor, rótulo e borda própria: orçamento tracejada, pré-reserva pontilhada, confirmada sólida, realizada sólida sem preenchimento, cancelada riscada.
- Sem gradiente roxo, sem serifada itálica, sem cartões iguais em grade, sem emoji, sem bolinha decorativa.
- Antes de mexer nas telas, o front monta `docs/design/design-system.html` pela skill `front-end-design-system`, com 2 a 4 referências reais anotadas em `docs/design/referencias/README.md`.

### Tokens

Em `resources/css/tokens.css`, como variáveis CSS, ligadas ao Tailwind por `@theme`. Contraste calculado pela fórmula da WCAG 2.1.

| Token | Claro | Escuro | Uso |
|---|---|---|---|
| `--paper` | `#FAF6EF` | `#171215` | fundo da página |
| `--surface` | `#FFFFFF` | `#211A1E` | cartões, tabelas, campos |
| `--surface-2` | `#F1EADF` | `#2C2428` | cabeçalhos de tabela, dia fora do mês |
| `--ink` | `#211A1D` | `#F4EEE6` | texto (15,9:1 e 16,1:1 sobre `--paper`) |
| `--ink-2` | `#5B5056` | `#B9ADA6` | texto secundário (6,5:1 e 6,9:1 no pior fundo) |
| `--line` | `#DDD2C2` | `#3A3035` | divisórias decorativas |
| `--line-strong` | `#8C7F73` | `#8D8087` | borda de campo (3,3:1 e 4,0:1 no pior fundo) |
| `--brand` | `#C8321F` | `#FF7A5C` | ação principal, dia de hoje |
| `--brand-ink` | `#FFFFFF` | `#1B0F0B` | texto sobre `--brand` (5,3:1 e 7,3:1) |
| `--focus` | `#1D4ED8` | `#8FB4FF` | anel de foco (5,6:1 e 7,3:1 no pior fundo) |

| Situação | Claro: texto sobre fundo | Escuro: texto sobre fundo | Borda |
|---|---|---|---|
| `quote` Orçamento | `#8A4B00` sobre `#FCEFD0` (6,0:1) | `#F6C566` sobre `#3A2A0C` (8,6:1) | tracejada |
| `held` Pré-reserva | `#1E4FA3` sobre `#DCE8FB` (6,3:1) | `#9CC0FF` sobre `#14274A` (8,0:1) | pontilhada |
| `confirmed` Confirmada | `#17603A` sobre `#D9F2E3` (6,4:1) | `#86DDA8` sobre `#0F3220` (8,6:1) | sólida |
| `done` Realizada | `#4A4246` sobre `#E9E3DC` (7,6:1) | `#CFC6BF` sobre `#322A2E` (8,3:1) | sólida, sem preenchimento |
| `cancelled` Cancelada | `#6A6166` sobre `#F0ECE7` (5,1:1) | `#A89D97` sobre `#2A2327` (5,8:1) | sólida, texto riscado |
| `danger` Atrasado, erro | `#A3231B` sobre `#FBE1DD` (6,0:1) | `#FF9C92` sobre `#45160F` (7,6:1) | sólida |

Três regras que saíram da conta:

- O fundo das etiquetas quase não contrasta com `--surface` (1,1:1 a 1,3:1). Toda etiqueta leva borda de 1 px na cor do próprio texto.
- `--focus` sobre `--brand` dá 1,25:1. O anel de foco é sempre `outline: 2px solid var(--focus); outline-offset: 2px`, para encostar no fundo da página e não no botão.
- `--brand` como cor de texto ou ícone só sobre `--paper` e `--surface` (5,0:1 e 5,3:1 no claro). Sobre `--surface-2` dá 4,47:1 no claro e não passa.

| Grupo | Valores |
|---|---|
| Tipografia | títulos e numerais: `Bricolage Grotesque Variable`; texto: `Instrument Sans Variable`; dinheiro e horário com `font-variant-numeric: tabular-nums` |
| Escala | 12, 14, 16, 20, 28, 40 px e o numeral monumental |
| Espaço | 4, 8, 12, 16, 24, 32, 48 px |
| Raio | 4 px etiqueta, 8 px campo e botão, 12 px cartão |
| Sombra | uma só: `0 1px 2px rgb(33 26 29 / .08), 0 8px 24px rgb(33 26 29 / .06)` |
| Movimento | `--dur-1: 120ms`, `--dur-2: 240ms`, `--dur-3: 480ms`; curva `cubic-bezier(.2, .8, .2, 1)` |

### Acessibilidade

- Calendário em `<table>` com `<caption>`, cabeçalhos de dia da semana e cada festa como link; em 375 px, lista com `<h3>` por dia.
- Todo campo com `<label>`; erro ligado por `aria-describedby`; toast com `role="status"`; confirmação em `<dialog>`.
- `@media (prefers-reduced-motion: reduce)`: durações em 0,01 ms e carimbo sem giro animado.
- Alvo de clique de pelo menos 24 px, e 44 px de altura com o dedo (`pointer: coarse`). Botão e campo têm 40 px com o mouse. `tests/Browser/audit.js` confere.

## Testes

- `tests/Unit/Domain`: `Money`, `SlotRange`, `PartyStatus`, `PaymentPlan`, `ContractRenderer`, sem banco.
- `tests/Feature`: actions e componentes Livewire com SQLite em memória e `.env.testing`. `TestCase` chama `withoutVite()`.
- `tests/Feature/Concurrency/ConcurrentHoldTest.php`: cria um arquivo SQLite temporário, 20 festas em orçamento, e solta 20 processos (`tests/Concurrency/race.php <banco> <party>`) com largada no mesmo instante. Código de saída 0 reservou, 3 conflito, outro é erro. Usa a configuração do app, portanto roda com `synchronous` FULL.
- `tests/Feature/ArchTest.php`: `App\Domain` não usa `Illuminate`; `App\Models\Occupancy` só é usado em `App\Actions\Parties`, `App\Models` e `App\Console`; sem `float`, `floatval`, `round(` em `app/`.
- QA: `qa/roteiro.mjs` em Playwright contra o servidor real em `127.0.0.1`, com dois usuários clicando em Reservar ao mesmo tempo, prints e vídeo.
