# hallday: validação da v1

Validação final em 2026-12-23, das 04h52 às 05h10, por um QA que não escreveu o código nem o roteiro. macOS ARM64, PHP 8.4.20, Composer 2.9.7, Node 24.15.0, Chrome sem janela. Clone novo da `main` (commit `5d15d80`, já com a correção do B2) em pasta temporária, com os caches do Composer e do npm vazios. Tudo abaixo foi executado de novo.

**Atualização de 2026-12-23, 16h41:** o produto trocou de nome e o roteiro, a suíte e as mídias foram refeitos. Ver [Troca de nome](#troca-de-nome).

**Atualização de 2026-12-23, 20h40:** telas e página testadas em seis larguras e três motores. Ver [Telas em todas as larguras](#telas-em-todas-as-larguras).

**Atualização de 2026-12-25:** a página e o painel viraram o livro aberto, e tudo foi conferido de novo. Ver [O livro aberto](#o-livro-aberto).

**Atualização de 2026-12-26:** o atendente não reserva mais para um dia que já passou. Ver [Data que já passou](#data-que-já-passou).

**Resultado: os 22 critérios passaram.** O B2 foi conferido por outra pessoa e está resolvido. O B1 também: a publicação parte de um histórico novo. Ver [Defeitos](#defeitos).

## Passos do README

| Passo | Saída observada | Veredito |
|---|---|---|
| `git clone` | Feito da pasta local: o repositório ainda não foi publicado | passou com desvio |
| `composer setup` | migrations `DONE`, `found 0 vulnerabilities`, `✓ built`, saída 0 | passou |
| `php artisan app:create-manager` | pediu e-mail, nome, senha e repetição; `Gerente gerente@salao.test pronto para entrar.` | passou |
| `php artisan serve` | usada a porta 4194 no lugar da 8000; o login levou a `/hoje`, o calendário abriu e as outras 10 telas do menu e da conta responderam 200, ainda sem dados | passou com desvio de porta |
| `php artisan db:seed --class=DemoSeeder` | 14 festas e a senha sorteada no terminal; `app:check-integrity` saiu 0 | passou |
| `app:create-manager` com o e-mail de um gerente desativado e com 2FA | pediu confirmação; ficou ativo, gerente, sem 2FA, e a senha nova confere com a gravada | passou |
| `APP_ENV=production`, `APP_DEBUG=false` | login levou a `/hoje`; festa inexistente dá a página 404 do produto, sem detalhe de erro; o `DemoSeeder` com `--force` respondeu `Dados de demonstração não entram em produção.` e o banco seguiu com 14 festas | passou |
| Cópia e restauração do banco | blocos lidos do README e executados pelo roteiro (critério 1) | passou |

## Como repetir

```bash
git clone <repositório> /private/tmp/hallday-qa && (cd /private/tmp/hallday-qa && composer setup)
npm ci && npx playwright install chromium
QA_APP=/private/tmp/hallday-qa node qa/roteiro.mjs   # apaga o banco do clone e regrava site/media/ e docs/evidencias/design/
```

Nesta rodada: `86 de 86 conferências passaram.`, saída 0. O roteiro foi rodado de dentro do clone, para não trocar as mídias versionadas. As saídas guardadas são as da troca de nome, com 87 conferências e a suíte inteira: [`roteiro.log`](validacao/T9/roteiro.log) e [`testes.log`](validacao/T9/testes.log).

## Os 22 critérios

"Roteiro" é `node qa/roteiro.mjs`; "teste" é `php artisan test --filter=<nome>`, todos com saída 0.

| # | Critério | Comando e saída | Veredito |
|---|---|---|---|
| 1 | Instalação, cópia e restauração | Passos acima. Roteiro: cópia com 44 festas, mais uma criada (45), restauração; busca na tela: festa nova 0, antiga 1; 44 festas; calendário abre; `Tudo certo em 44 festa(s).` | passou |
| 2 | Sobreposição recusada citando a festa | teste `HoldPartyTest`: 14 passed. Roteiro: `Espaço ocupado por "Aniversário de 15 anos", de 26/12/2026 20:00 a 27/12/2026 02:00.`, nada gravado; encostado passa; 18:15 barrado pelo campo ("os dois valores válidos mais próximos são 18:00 e 18:30") | passou |
| 3 | 20 processos na disputa | teste `ConcurrentHoldTest`: 2 passed (51 assertions). Roteiro, além do pedido: dois usuários em navegadores separados clicam juntos em 10 datas, 10 vezes `1 reservou, 1 recusado` | passou |
| 4 | O banco recusa sozinho | teste `OccupancyIndexTest`: 4 passed. `INSERT` direto por `sqlite3`: `UNIQUE constraint failed: occupancies.space_id, occupancies.slot` | passou |
| 5 | Liberar, cancelar e remarcar | teste `RescheduleAndCancelTest`: 23 passed. Roteiro: liberar e cancelar zeram as ocupações; remarcar sobre outra festa mostra o conflito no diálogo e mantém o período antigo | passou |
| 6 | Meia-noite, vários dias, virada de mês | teste `MidnightTest\|MonthTest`: 18 passed. Roteiro: 20:00 às 02:00 bloqueia a madrugada; sexta a domingo nos três dias; 31/01 a 01/02 em janeiro e fevereiro | passou |
| 7 | Integridade depois de qualquer sequência | teste `RandomOperationsTest`: 1 passed (5972 assertions). `php artisan app:check-integrity` depois do roteiro: `Tudo certo em 44 festa(s).` | passou |
| 8 | Visão mensal | teste `MonthTest`: 11 passed. Roteiro: situação em texto nas 16 entradas; borda tracejada no orçamento e pontilhada na pré-reserva; filtro e troca de mês; em 375 px vira lista sem rolagem lateral. Prints [calendário](evidencias/design/calendario-1440-claro.jpg) e [celular](evidencias/design/calendario-375-claro.jpg) | passou |
| 9 | Total do orçamento | teste `PartyTotalTest`: 4 passed. Pela tela: R$ 13.237,99 com 120 convidados, R$ 13.327,89 com 121; desconto maior que os itens recusado ao criar e ao editar | passou |
| 10 | Preço congelado | teste `PriceSnapshotTest`: 1 passed. Pela tela: mudar o preço do pacote e o do espaço não mudou o total | passou |
| 11 | Impressão do orçamento | Roteiro em modo de impressão: sem menus nem botões, com itens, total e validade. [Print](evidencias/design/papel-orcamento.jpg) | passou |
| 12 | Dinheiro em centavos inteiros | teste `MoneyTest`: 31 passed. `grep -rnE '\bfloatval\b\|\bround\(\|\bfloat\b' app/`: nada. As seis colunas `*_cents` só têm inteiros | passou |
| 13 | Plano de parcelas | teste `PaymentPlanTest\|InstallmentTest`: 38 passed. Pela tela: 100000, três de 128572 e quatro de 128571 centavos; 31/01, 28/02, 31/03, 30/04 | passou |
| 14 | Pagamento | teste `InstallmentTest`: 25 passed. Pela tela: data, forma e usuário gravados; atrasada aparece; pagar de novo em aba velha: `Parcela já paga ou cancelada, ou o plano foi gerado de novo. Nada foi registrado.` | passou |
| 15 | Contrato | teste `ContractTest`: 26 passed. Pela tela: texto com os dados reais, confirma a festa, assinado não oferece gerar de novo. [Impressão](evidencias/design/papel-contrato.jpg) | passou |
| 16 | Tarefas | teste `TaskTest`: 17 passed. Pela tela: 4 tarefas na confirmação, concluir, adicionar e atribuir | passou |
| 17 | Ciclo e histórico | teste `LifecycleTest`: 5 passed. Roteiro: orçamento a realizada, com autor e hora no histórico; clique duplo em Reservar grava uma vez (`quote_created,held`) | passou |
| 18 | Painel Hoje | teste `TodayTest`: 6 passed. Pela tela: as cinco listas e link em cada item. [Print](evidencias/design/hoje-1440-claro.jpg) | passou |
| 19 | Acesso | teste `AccessTest\|UsersTest`: 33 passed. Pela tela: `/register` e `/forgot-password` 404; atendente recebe 403 nas cinco telas de configuração; desativado vai para `/login?desativado=1` no clique seguinte, inclusive na chamada do Livewire, e não entra de novo. [Print](evidencias/design/estado-desativado.jpg) | passou |
| 20 | Teclado, contraste, movimento, temas | Roteiro: ciclo só com teclado, 223 paradas de foco, todas com contorno; quadros com animação: 24 normal, 0 com movimento reduzido; fundo escuro 21/255; 15 telas em 375 px sem rolagem lateral; console sem erro. `node qa/contrast.mjs`: `86 pares passam em AA.` | passou |
| 21 | `composer ci:check` | Pint `passed`, Rector e PHPStan sem erro, `339 passed (7284 assertions)`, saída 0 | passou |
| 22 | Página e arquivos do repositório | `node qa/check-site.mjs`: `16 arquivos locais conferidos.` Roteiro: `site/index.html` aberto do disco com 7 imagens e vídeo de 24,8 s, que toca, em 375, 768 e 1440 px, claro e escuro. `LICENSE`, `CONTRIBUTING.md`, `CODE_OF_CONDUCT.md`, `SECURITY.md`, modelos, CI e primeiras tarefas presentes | passou |

## Mídia da página

Na validação da v1, os 7 prints e o vídeo versionados eram do produto da época, com dados fictícios, e apareciam em `site/index.html`. O roteiro os regravou no clone para comparar: `calendario.png`, `calendario-375.png`, `conflito.png`, `hoje.png` e `parcelas.png` saíram idênticos, byte a byte. `contrato.png` muda só na linha com a hora em que o contrato foi gerado, `orcamento.png` só no serrilhado das letras, e o vídeo mostra o mesmo ciclo. Por isso não foram trocados. Os prints, os quadros do vídeo e a página em 1440 e 375 px foram olhados, não só conferidos pelo roteiro.

## Troca de nome

O produto passou a se chamar hallday em 2026-12-23. Regra, tabela, coluna e rota não mudaram. Rodado de novo: o roteiro contra um clone novo da `main` com `composer setup`, a suíte na pasta do projeto:

| Conferência | Obtido |
|---|---|
| `node qa/roteiro.mjs` | `87 de 87 conferências passaram.`, saída 0: 86 de antes e uma nova, que abre 21 telas em 375, 768 e 1440 px, claro e escuro (126 prints), sem rolagem lateral |
| `npm run build && composer ci:check` | `340 passed (7287 assertions)`, saída 0. O teste a mais cobre quem instalou com o nome antigo e roda `migrate` |
| `node qa/contrast.mjs` | `86 pares passam em AA.` |
| `node qa/check-site.mjs` | `28 arquivos locais conferidos.` |
| Página aberta do disco | 9 imagens e vídeo de 24,0 s em 375, 768 e 1440 px, claro e escuro, sem rolagem lateral e sem erro no console |
| Calendário da primeira dobra | setas do teclado trocam o salão, com foco visível; sem JavaScript também troca |

Os 18 prints de `site/media/`, os quadros do vídeo de segundo em segundo e as telas de [`evidencias/design/`](evidencias/design/) foram olhados: todos com a assinatura nova. Os prints de antes da troca saíram do repositório.

"Festa" continua nos textos, nos marcadores do contrato (`{{festa.titulo}}`) e no endereço `/festas`: é a festa do cliente, não o nome do produto.

## Telas em todas as larguras

`npx playwright test`, em 2026-12-23, macOS, `@playwright/test` 1.66.1, sem janela: **489 de 489 casos passaram**, em 9,6 minutos com 2 processos e o computador dividido com outros trabalhos.

| Motor | Casos | Passaram |
|---|---|---|
| Chromium | 163 | 163 |
| Firefox | 163 | 163 |
| WebKit | 163 | 163 |

São as telas do sistema com seus estados (vazio, erro, cheio, janelas, menus, impressão, 403 e 404) e a página de `site/`, com e sem JavaScript. Cada uma é medida em 320, 375, 768, 1024, 1440 e 1920 px, claro e escuro, com e sem movimento reduzido. Reprova: rolagem lateral, texto cortado, sobreposto ou encostado, campo colado no vizinho, alvo menor que 24 px, menu ou janela fora do alcance, imagem quebrada, controle fora da caixa dele, valor em dinheiro cortado, aba ativa apagada, erro no console e contraste abaixo de AA.

**O teste reprova quando deve.** Numa cópia do projeto, o CSS foi estragado de propósito. Na página, acusou rolagem de 423 px em 320, texto fora da tela e a mensagem encostada nos botões. No Financeiro, acusou texto cortado e título sobreposto. Um caso da própria suíte repete isso com 15 estragos, um por vez.

**O que ele achou, já corrigido:**

- Página: a mensagem da disputa encostava nos botões em 320 e 375 px ([antes e depois](evidencias/design/disputa-antes-depois-375.jpg)); links do "Instalar" com menos de 24 px; linha da disputa espremida em 320.
- Troca de tema com movimento reduzido: a cor do tema anterior ficava presa e o texto sumia no fundo.
- Aviso de recusa em cima do botão "Salvar orçamento".
- Campos de data vazando da coluna e colados em Remarcar e em Tarefas; abas passando da margem em 320.
- Minha conta: a aba ativa apagava depois de qualquer ação (salvar com erro, ligar duas etapas).
- Calendário em 320 px: o botão do mês seguinte passava da margem, 1,5 px em janeiro e 7,8 px em outubro.
- Orçamento em 320 px: o último algarismo de um preço de R$ 1.234.567,89 saía cortado. Agora cabe o maior preço aceito.
- "R$" separado do valor no Financeiro, nos itens e no orçamento impresso, e colunas do orçamento impresso sem respiro.

As correções de Minha conta, do calendário e do orçamento foram vistas reprovando antes e passando depois. A conferência de alcance também foi corrigida: no Firefox ela não acusava controle fixo abaixo da tela.

O roteiro foi refeito num clone novo antes dessas três correções: `87 de 87 conferências passaram.` Os prints e o vídeo de `site/media/` e as telas de `evidencias/design/` são dessa rodada.

Os prints foram olhados em 320, 375, 768 e 1440 px, nos dois temas. Em 320 px, já no desenho do livro aberto: [claro](evidencias/design/telas-320-claro.jpg) e [escuro](evidencias/design/telas-320-escuro.jpg).

**No GitHub, em 2026-12-24:**

| Conferência | Obtido |
|---|---|
| CI no Linux, commit `d71a370`, três rodadas | `489 passed` nas três |
| CI no Linux, commit `c6086d8` | `488 passed`, `1 failed`: no WebKit, um clique em "Entrar" não enviou o formulário de login |
| Página publicada, `SITE_URL=https://edsuuu.github.io/hallday/ npx playwright test -g "página"` | `42 passed`, 14 por motor |
| Arquivos publicados comparados com `site/` | 28 de 28 iguais, byte a byte |

A falha do login não se repetiu em 240 logins seguidos no WebKit do macOS nem nas três rodadas seguintes do CI. A causa não foi achada. O CI agora guarda o rastro do caso que falhar.

## O livro aberto

Refeito em 2026-12-25, no macOS. Só a apresentação mudou: nenhuma rota, migration, coluna ou regra.

| Conferência | Obtido |
|---|---|
| `composer ci:check` | `345 passed (7311 assertions)`, saída 0. Os 5 testes a mais são da ficha do dia |
| `node qa/roteiro.mjs` num clone novo | `87 de 87 conferências passaram.`, com 132 prints |
| `npx playwright test --workers=1` | `504 passed`, 168 por motor: Chromium, Firefox e WebKit. Depois disso mudou só a grade dos itens do orçamento, e as telas de orçamento, itens e a página rodaram de novo nos três: `54 passed` |
| Cópia temporária com Verdana no lugar da Instrument Sans, só no Chromium | `168 passed`. Antes da correção, 1 falha: o maior preço aceito não cabia em 320 px |
| `node qa/contrast.mjs` | `88 pares passam em AA.` |
| `node qa/check-site.mjs` | `9 arquivos locais conferidos.` |

As telas foram olhadas em 320, 375, 768, 1024, 1440 e 1920 px. O que o olho achou e o teste não acusava: em 1440x900 a legenda do mês encostava na capa, o nome da festa que vem da véspera encostava no contorno do dia escolhido, e "Cancelar festa" sozinho ficava recuado.

Não testado nesta rodada: a página publicada, porque o desenho novo ainda não foi para a `main`.

### Correções depois da revisão

Em 2026-12-25: aba ativa encostada na folha, nome da festa no mês desde 1024 px e alvos de 44 px no toque. A suíte passou a medir também 1280 px, a sétima largura.

| Conferência | Obtido |
|---|---|
| CI no Linux, commit `e6ffc65` ([execução](https://github.com/edsuuu/hallday/actions/runs/51819842049)) | `513 passed` no Playwright, nos três motores; `345 passed (7311 assertions)` no PHP; `88 pares passam em AA.`; `9 arquivos locais conferidos.` |
| `node qa/roteiro.mjs` no Linux do GitHub, num clone novo ([execução](https://github.com/edsuuu/hallday/actions/runs/51823694354)) | `87 de 87 conferências passaram.` |

As imagens anteriores eram de antes dessas correções. As de `site/media/` e de `evidencias/design/` foram regravadas nessa execução do roteiro, com o Chromium do Playwright, e olhadas uma a uma. As de 375 px saem de um contexto com toque, onde valem os 44 px. As folhas de 320 px vêm dos prints da suíte, da mesma execução. Só [antes e depois da disputa](evidencias/design/disputa-antes-depois-375.jpg) ficou como estava: é o registro de um defeito antigo.

## Além do roteiro

| Conferência | Obtido |
|---|---|
| Título de 101 caracteres com palavra enorme e `<img src=x onerror=alert(1)>` | aparece como texto, nenhum script roda, sem rolagem lateral na ficha, no calendário e na lista em 1440, 768 e 375 px |
| Disputa interativa em `site/` | reservar "15 anos do Caio" e depois "Casamento da Marina" recusa o segundo e cita o primeiro; "Os três clicam juntos" deixa no livro só festas que não se cruzam |
| Vídeo da página | toca no navegador |
| Parcela editada para a soma passar do total | a tela avisa `As parcelas somam R$ 1.900,00 e o total é R$ 1.800,00.`; gerar o contrato é recusado e nenhum contrato é gravado |
| Nome de usuário com 90 caracteres e palavra enorme | aparece inteiro no menu e na conta em 1440, 768 e 375 px, sem rolagem lateral |
| Log do sistema depois de tudo | nenhum erro; só avisos de ação recusada |

## Data que já passou

O cliente não entra no sistema: a equipe lança o pedido dele. Por isso a regra ficou no papel de quem lança. As opções estão em [decisoes.md](decisoes.md), "Data que já passou".

| Quem e o quê | Resultado |
|---|---|
| Atendente orça, reserva ou remarca para um dia passado | recusado: "O dia 24/12/2026 já passou. Escolha de hoje em diante. Festa que já aconteceu, só o gerente registra." |
| Atendente, na virada do dia | vale a meia-noite de São Paulo, o fuso do espaço, e não a de UTC |
| Gerente, nos mesmos três caminhos | registra |
| Tela de orçamento e ficha da festa | mostram a recusa e não gravam nada; no orçamento, antes de enviar |

Os casos estão em `tests/Feature/Parties/PastDateTest.php`. CI no commit `36a9b22` ([execução](https://github.com/edsuuu/hallday/actions/runs/51971355480)): PHPStan sem erro, `356 passed` na suíte e `513 passed` no Playwright, nos três motores.

**Cada regra tirada faz um teste falhar.** Numa cópia, com `php artisan test --filter=PastDateTest` (11 testes):

| O que foi tirado | Falharam |
|---|---|
| nada | 0 |
| a recusa ao orçar | 3 |
| a recusa ao reservar | 3 |
| a recusa ao remarcar | 3 |
| o aviso na tela de orçamento | 1 |
| o fuso do espaço, trocado por UTC | 3 |
| a exceção do gerente | 3 |

**Não testado:** a mensagem nova olhada em print, no celular ou no computador; o roteiro `qa/roteiro.mjs` não foi repetido.

## Prova final

```text
composer ci:check; php artisan app:check-integrity; node qa/check-site.mjs; node qa/contrast.mjs

composer ci:check: saida=0          Tests: 339 passed (7284 assertions)
app:check-integrity: saida=0        Tudo certo em 44 festa(s).
check-site: saida=0                 16 arquivos locais conferidos.
contrast: saida=0                   86 pares passam em AA.
```

## Defeitos

### B1. Caminho de máquina em arquivo versionado (corrigido)

- `docs/arquitetura.md` e `docs/plano.md` não trazem mais o caminho, e o repositório público começa de um commit novo, sem o histórico que o guardava.

### B2. Nome do usuário cortado no menu (corrigido e conferido)

- **Causa:** o nome e o e-mail do menu da conta tinham reticências forçadas numa coluna de 240 px.
- **Correção:** quebram em quantas linhas precisar, inclusive palavra sem espaço.
- **Prova:** o roteiro ganhou a conferência `nenhum texto cortado, com o menu e a conta abertos`, em 15 telas de 375 px e 4 de 1440 px. Antes da correção ela falhou com `Gerente de demonstração` (85 de 86); depois, `86 de 86 conferências passaram.`
- **Telas:** [375 px](evidencias/design/menu-375-claro.jpg), [1440 px escuro](evidencias/design/menu-1440-escuro.jpg) e nome de 83 letras em [375](evidencias/design/menu-nome-longo-375.jpg), [768](evidencias/design/menu-nome-longo-768.jpg) e [1440 px](evidencias/design/menu-nome-longo-1440.jpg). Os prints e o vídeo de `site/media/` foram regravados.
- **Conferência do QA:** `86 de 86` no clone novo, mais um nome de 90 caracteres digitado no `app:create-manager`, visto inteiro nas três larguras.

## Para o dono decidir

- **Data que já passou: resolvido em 26/12.** Em 23/12, o orçamento de 17/12 foi reservado e assinado. Agora o atendente é barrado e só o gerente registra o que já aconteceu. Ver [Data que já passou](#data-que-já-passou).
- `git grep -nE '@(gmail|hotmail|outlook)\.'` não sai vazio: são 58 linhas de e-mails públicos dos autores dos pacotes no `composer.lock`. Exceção registrada.

## Não testado

- Safari e celular de verdade, leitor de tela e impressão em papel. O WebKit do Playwright é o motor do Safari, não o Safari.
- PostgreSQL, MySQL, Windows, Linux fora do CI do GitHub, servidor web de produção e acesso pela rede. O modo de produção foi testado só com `php artisan serve`.
- Queda de energia de verdade.
- O ciclo por teclado foi feito com o Chrome em português. A ordem de digitação de data muda com o idioma do navegador.
