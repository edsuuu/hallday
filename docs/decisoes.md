# hallday: decisões

Tomadas no planejamento, sem aprovação prévia. Alternativas e motivos em `docs/arquitetura.md`. O `style-edsu` manda perguntar antes de criar migration, regra de negócio e teste unitário; aqui a resposta fica registrada para o dono rever.

| Data | Decisão |
|---|---|
| 2026-12-22 | Reserva dupla barrada por índice único em `occupancies (space_id, slot)`, slots de 30 min numerados por `intdiv(timestamp, 1800)` |
| 2026-12-22 | SQLite como banco da v1, com WAL, `synchronous` FULL, `fullfsync`, `busy_timeout` de 10 s e `transaction_mode = IMMEDIATE`; PostgreSQL e MySQL não testados |
| 2026-12-22 | Esquema de 12 tabelas novas descrito em `docs/arquitetura.md`; ele autoriza as migrations da T1 |
| 2026-12-22 | Uma instalação, um negócio; dois papéis fixos (`manager`, `attendant`) em coluna, com três Gates |
| 2026-12-22 | Base no `template-laravel`, sem `spatie/laravel-permission`, `owen-it/laravel-auditing`, `opcodesio/log-viewer`, `laravel-debugbar`, `sail`, cadastro público, verificação de e-mail, senha esquecida por e-mail e apagar a própria conta |
| 2026-12-22 | Laravel 13.49.0, Livewire 4.4.13, Pest 5.5.0 (o template está em 13.8, 4.3 e 4.7); npm no lugar de pnpm |
| 2026-12-22 | Estados: `quote`, `held`, `confirmed`, `done`, `cancelled`. Orçamento não bloqueia data. Assinar o contrato confirma a festa |
| 2026-12-22 | Itens e valores travam na confirmação. Remarcar só em orçamento e pré-reserva |
| 2026-12-22 | Cancelar apaga os slots, cancela parcelas em aberto e mantém as pagas; festa confirmada só o gerente cancela |
| 2026-12-22 | Pré-reserva vencida não é liberada sozinha: aparece no painel e alguém libera |
| 2026-12-22 | Dinheiro em `int` de centavos; desconto só em valor; resto da divisão de parcelas vai de 1 em 1 centavo para as primeiras |
| 2026-12-22 | Total da festa calculado dos itens, sem coluna; o contrato guarda o total do momento |
| 2026-12-22 | Limite de 72 horas por festa |
| 2026-12-22 | Contrato em texto puro com marcadores, impresso pelo navegador; sem biblioteca de PDF e sem assinatura eletrônica |
| 2026-12-22 | Histórico em `party_logs`, gravado pelas actions |
| 2026-12-22 | Testes unitários de `app/Domain` listados no plano ficam autorizados |
| 2026-12-22 | `.env.testing` com chave de aplicação feita de zeros: é de teste e não protege nada |
| 2026-12-22 | Uma linha por commit, sem push |
| 2026-12-22 | Licença MIT (SaaS) |
| 2026-12-22 | Direção visual "livro de reservas"; fontes Bricolage Grotesque e Instrument Sans (OFL) servidas pelo app |
| 2026-12-22 | QA com roteiro Playwright em Node, navegador dentro do projeto (`PLAYWRIGHT_BROWSERS_PATH=0`) |
| 2026-12-22 | Início e fim só em hora cheia ou meia hora; horário fora da grade é recusado com `InvalidPeriod` |
| 2026-12-22 | Período e espaço só mudam por `RescheduleParty`; `UpdateQuote` tem lista fechada de campos |
| 2026-12-22 | Gerar plano de novo preserva as parcelas pagas e redivide o que falta; números novos seguem o maior número pago |
| 2026-12-22 | Sinal vence no primeiro vencimento e a primeira mensal um mês depois; meses somados da data original, sem estourar o mês |
| 2026-12-22 | Contrato só é gerado em pré-reserva e nunca depois de assinado; confirmar confere total, soma das parcelas e texto |
| 2026-12-22 | Desconto até a soma dos itens; igual à soma é aceito (cortesia) |
| 2026-12-22 | Coluna nova `users.active`. Usuário não se apaga; referências a usuário com `restrict`; último gerente ativo protegido |
| 2026-12-22 | A v1 não envia e-mail. Senha nova definida pelo gerente; para o gerente, `app:create-manager` |
| 2026-12-22 | Um só caminho de login, a rota do Fortify |
| 2026-12-22 | Calendário e painel Hoje buscam festas por sobreposição com o intervalo, pelo scope `Party::overlapping` |
| 2026-12-22 | Branch `main` no lugar de `feat/v1`, como a T1 pediu |
| 2026-12-22 | Login, desafio de 2FA e confirmação de senha são formulários comuns para as rotas do Fortify |
| 2026-12-22 | Saem também `driftingly/rector-laravel` (o Rector 2.9.7 já traz e conflita com ele), `laravel/pail`, `laravel/pao`, `concurrently`, `autoprefixer` e o pacote `lucascudo` de tradução |
| 2026-12-22 | Entra `pestphp/pest-plugin-phpstan` 5.4.1 em `require-dev`: sem ele o PHPStan no nível máximo não entende os testes do Pest 5 (297 erros) e a saída seria tirar `tests` da análise |
| 2026-12-22 | Saem as tabelas de cache, filas, sessões e a coluna `email_verified_at`: sessão e cache em arquivo, fila `sync` |
| 2026-12-22 | Perfil, aparência e segurança em `/conta/*`, para não se misturar com `/configuracoes/*`, que é só do gerente |
| 2026-12-22 | E-mail guardado em minúsculas. `role` e `active` fora da atribuição em massa: gravar com `forceFill` |
| 2026-12-22 | Espaço desativado não recebe orçamento novo; festa cancelada não aparece no calendário |
| 2026-12-22 | `Money::parse` aceita até 999.999.999,99 |
| 2026-12-22 | Carregamento preguiçoso de relação e atributo descartado em silêncio dão erro fora de produção |
| 2026-12-22 | O Pint não formata `docs/`: o protótipo fica como foi rodado |
| 2026-12-22 | Remarcar para outro espaço exige espaço ativo; a festa que já está num espaço desativado ainda muda de data nele |
| 2026-12-22 | Remarcar não mexe em itens nem valores, mesmo trocando de espaço: o diálogo avisa para conferir a locação |
| 2026-12-22 | Remarcar para o mesmo período e espaço não grava nada no histórico |
| 2026-12-22 | Cancelar exige motivo de até 500 caracteres. Realizar vale a partir do instante do início |
| 2026-12-22 | A permissão de cancelar festa confirmada é conferida dentro de `CancelParty`; `RunsActions` deixa `AuthorizationException` seguir como 403 em vez de virar "Não deu certo" |
| 2026-12-22 | `HoldParty` e `RescheduleParty` ocupam slots e traduzem o conflito pelo mesmo trait, `OccupiesSlots` |

## Para o dono rever

- O template perde três pacotes que são padrão seu. Se quiser de volta, a troca é localizada: papéis em `AppServiceProvider` e histórico em `PartyLog`.
- Remarcar festa confirmada e liberar pré-reserva sozinha ficaram fora da v1.
- A v1 não envia e-mail. Quem esquece a senha pede ao gerente; o gerente usa `php artisan app:create-manager` no servidor.
- O modelo de contrato que acompanha o sistema é um exemplo e precisa de revisão jurídica.

## Para quem pega as próximas tarefas

- Colunas de data no SQLite ficam como `Y-m-d 00:00:00`. Compare com objeto Carbon, nunca com texto `Y-m-d`: o último dia do intervalo some.
- Componente que chama action usa `RunsActions::runAction()`: recusa de regra vira aviso, erro de validação vai para o campo, o resto vai para o log.
- Depois de gravar algo da festa, dispare `party-updated`; `close-dialogs` fecha os diálogos abertos.
- `PartyStatus::isEditable()` responde se itens e valores ainda mudam. `User::isManager()` e `UserRole` cuidam do papel.
- Nos testes de console use `$this->command(...)`, de `tests/TestCase.php`. Teste que cria processo segue `tests/Concurrency/race.php`: a largada é um arquivo que todos esperam, e atraso ou erro sai com código 1.
- O `rector.php` só ignora o `run()` vazio do `DatabaseSeeder`, que é de propósito. As outras exceções para corpo vazio saíram na T6.
- Cancelar não apaga tarefas nem contrato. Lista de tarefas e painel precisam deixar de fora a festa cancelada (T6).
- Ação nova em `PartyLog` ganha rótulo em `History::LABELS`, senão o histórico mostra o nome em inglês.

## Revisão do plano

O plano foi reprovado em 2026-12-22 com 11 pontos. Cada um foi conferido nos documentos, no `template-laravel` e, quando dava, rodando. Os 11 procedem e foram corrigidos em `objetivo.md`, `arquitetura.md` e `plano.md`. Nenhum foi rejeitado.

| Ponto | Como foi conferido | Onde ficou |
|---|---|---|
| 1. Gerar de novo apaga parcela paga ou contrato assinado | `GeneratePlan` e `GenerateContract` não tinham pré-condição escrita | Arquitetura, "Pré-condições" e "Parcelas"; T4 e T5 |
| 2. Calendário mostra livre um dia ocupado | `Calendar\Month` buscava pelo dia de início, com festa de até 72 horas | Critério 6; `Party::overlapping`; T1 e T7 |
| 3. Desativar usuário sem coluna, e conta apagável | A migration do template não tem situação; `Settings/DeleteUserForm` existe e apaga a conta | `users.active`, `EnsureUserIsActive`; T1 e T6 |
| 4. "Esqueci minha senha" sem e-mail | `config/fortify.php` do template liga `resetPasswords()`; `.env.example` usa `MAIL_MAILER=log` | Sai da base na T1; senha pelo gerente na T6 |
| 5. `UpdateQuote` aceita qualquer campo | Assinatura com `array $data` sem lista | Lista fechada e releitura na transação; T3 |
| 6. `ConfirmParty` só compara texto | Marcador ausente no modelo é permitido | Mais duas conferências; T5 |
| 7. Parcela cancelada e paga | `WHERE paid_at IS NULL` não olha `cancelled_at` | `WHERE` com as duas; T4 |
| 8. Vencimento em fim de mês | `php -r` em PHP 8.4.20: 2027-01-31 mais um mês dá 2027-03-03 | Regra dos meses e do sinal; T4 |
| 9. Desconto maior que os itens | Nenhuma regra escrita; SQLite aceita negativo | Recusa em `CreateQuote` e `UpdateQuote`; T1 e T3 |
| 10. Horário fora da grade | 18:15 e 18:15 tocam o slot das 18:00 | Recusa em `SlotRange::slots`; critério 2; T1 |
| 11. `synchronous` NORMAL | `sqlite.org/pragma.html` (`synchronous` e `fullfsync`), lida em 2026-12-22; protótipo rodado de novo com FULL | FULL com `fullfsync`; restauração no README; T1, T8 e T9 |

Onde a correção ficou diferente da sugerida, e por quê:

- Ponto 3, login de inativo. A sugestão era recusar no componente `Login` e no Fortify. Ficou um caminho só, a rota do Fortify, e a recusa num lugar só.
- Ponto 3, usuário apagado. Além de tirar a tela, as referências a usuário passam de `nullOnDelete` para `restrict`: o banco recusa mesmo um `DELETE` direto.
- Ponto 4. Definir senha nova não encerra as sessões abertas daquele usuário. É limite conhecido; desativar encerra. `app:create-manager` também desliga o 2FA, senão o gerente que perdeu o celular continua sem acesso.
- Ponto 5. Chave fora da lista lança erro em vez de ser descartada em silêncio, para o defeito aparecer no teste. `title` entrou na lista: sem ele um erro de digitação no título não tem conserto, e ele não mexe em slot nem em dinheiro.
- Ponto 9. Desconto igual à soma é aceito: festa de cortesia.
- Ponto 10. A validação é `timestamp % 1800 === 0`, que é a condição real do slot. Dá no mesmo que minutos 00 e 30 em qualquer fuso do Brasil.
- Ponto 11. Além de FULL, `fullfsync`: no macOS o `fsync` comum não garante a gravação física. Queda de energia de verdade não foi testada.
- Ponto 2. O painel Hoje tinha o mesmo defeito para festa em andamento e usa o mesmo scope.

## Protótipo

`docs/prototipo/disputa.php`, rodado em 2026-12-22 em pasta temporária. Resultado em `docs/arquitetura.md`. Na revisão ganhou `SINCRONO` e `FULLFSYNC` e foi rodado de novo com `synchronous` FULL: mesmos resultados.

## T3: orçamento completo (2026-12-22)

- `CreateQuote` e `UpdateQuote` dividem campos, itens e a recusa de total negativo em `App\Concerns\WritesQuote`, para a regra não existir em dois lugares.
- `UpdateQuote` muda só as chaves enviadas. `items`, quando vem, substitui a lista inteira.
- Cliente não tem coluna `active` no esquema: não se desativa nem se apaga. Espaço e pacote se desativam.
- A aba Itens grava tudo de uma vez, no botão Salvar. A aba guarda uma marca (hash dos campos editáveis e dos itens) do que leu; o `UpdateQuote` a compara dentro da transação e recusa a gravação de aba velha, sem mesclar: a pessoa recarrega. A marca é do conteúdo porque `updated_at` tem precisão de segundos e trocar só os itens não toca a festa.
- Item por convidado não valida a quantidade (ela não entra na conta) e é gravado com 1.
- O link de impressão fica na aba Itens, que é a aba inicial da ficha. Depois de salvar, a aba pede à ficha que recarregue o total (`$wire.$parent.$refresh()`).
- A impressão é uma página própria, sempre clara, sem o layout com menus. O cabeçalho usa o nome do app; o nome e o documento do negócio entram quando a tela do modelo de contrato os gravar em `settings`.
- A busca usa `LIKE` do SQLite, que só ignora maiúsculas em letras sem acento.
- Os testes novos ficam em `tests/Feature/Quotes` e `tests/Feature/Settings`, como o plano pede.

## T5: contrato e confirmação (2026-12-22)

- "Contrato desatualizado" é uma regra só, `GenerateContract::isOutdated`: total do contrato, soma das parcelas não canceladas, marca das parcelas e texto refeito. A confirmação recusa por ela e a aba e a impressão avisam antes.
- Como o texto é refeito com o modelo e o cadastro atuais, mudar o modelo, os dados do negócio, o cliente ou o nome do espaço depois de gerar também pede "gere de novo" antes de assinar. O texto guardado não muda.
- Correção da revisão: com modelo sem `{{parcelas}}`, passar valor de uma parcela para outra ou mudar um vencimento não era percebido. O contrato passou a guardar `installments_hash` (migration nova, coluna nula). Contrato não assinado gerado antes dela pede "gere de novo"; assinado não é conferido. Rodar `php artisan migrate`.
- Situação de pagamento não entra em `{{parcelas}}`: receber o sinal antes da assinatura não desatualiza o contrato.
- `ConfirmParty::handle` ganhou um quinto argumento opcional, a marca (sha256) do texto que o diálogo mostrou. Se outra aba gerou o contrato de novo, a assinatura não é registrada sobre um texto que ninguém leu.
- Data de assinatura não pode ser futura. Não há outra restrição sobre ela. Observação opcional de até 500 caracteres.
- O modelo e os dados do negócio ficam em `settings` (`contract_template`, `company_name`, `company_document`, `company_address`). Sem modelo salvo vale `resources/contract-template.txt`. Campo vazio sai como "não informado"; sem nome do negócio vale o nome do app.
- Marcador com espaço (`{{ total }}`) ou sem fechar é tratado como desconhecido, porque sairia cru no contrato.
- A impressão do contrato é a própria blade com o componente `Parties\ContractSheet`, como a do orçamento.
- A impressão do orçamento (T3) ainda mostra o nome do app: ler `company_name` de `settings` ficou para a T7.

## T4: parcelas e financeiro (2026-12-22)

- Formas de pagamento em lista fechada em `PayInstallment::METHODS`: Pix, dinheiro, cartão de crédito, cartão de débito, transferência, boleto e cheque.
- O pagamento registra o dia, sem hora. Pode ser de um dia passado, nunca futuro.
- O plano vai até 60 parcelas mensais, fora o sinal. O primeiro vencimento pode ser no passado, para lançar o que já foi combinado.
- Com menos centavos que parcelas saem menos parcelas: não existe parcela de R$ 0,00.
- O aviso de soma diferente do total fica na aba Parcelas, não no cabeçalho da ficha.
- Pagar, editar e desfazer são feitos na ficha. O financeiro lista e leva até lá.
- "A receber" é a parcela em aberto que vence de hoje em diante; "Recebidas no mês" é só o mês corrente. As listas incluem orçamento com plano: o critério 14 não separa por situação, e a linha mostra a situação da festa.
- `Installment::open()` (nem paga nem cancelada) e `isOverdue()` são a regra de "em aberto" e "atrasada". O painel Hoje deve usar os dois.
- `History.php` é dividido com a T5: os dois rótulos de contrato dela entraram no commit `ba3dbff`.

## T6: tarefas, painel Hoje, usuários e login (2026-12-23)

- `Fortify::authenticateUsing` procura só usuário ativo: o desativado recebe a mesma mensagem de senha errada e não chega ao desafio de 2FA. Quem for desativado entre a senha e o código entra e cai na requisição seguinte.
- `EnsureUserIsActive` fica no grupo `web`, que também atende as chamadas do Livewire. O aviso de acesso desativado vai no endereço (`/login?desativado=1`): com mensagem em flash, o `fetch` do Livewire a consumia antes de o navegador abrir o login. Visto no navegador.
- Correção da revisão: o botão manda o estado pedido (`setActive`), não inverte o que está no banco. Numa tela velha, "Desativar" repetido não reativa ninguém. Vale também para espaços, pacotes e modelos de tarefa, que tinham o mesmo `toggle`.
- A edição de usuário é recusada se outra pessoa mudou nome, e-mail ou papel depois que o formulário abriu. Sem isso, corrigir um nome numa aba velha devolvia o papel de gerente a quem tinha sido rebaixado.
- Troca de responsável recusada recria o select (`refusedAssignments` entra na `wire:key`). Com a chave igual, o navegador mantinha a posição escolhida e, com a lista menor, mostrava uma pessoa que ninguém gravou. No formulário de tarefa nova, o responsável recusado volta para "Sem responsável", que é o que a tela já mostrava.
- Ninguém desativa nem rebaixa a si mesmo. A regra do último gerente é conferida depois de gravar, na mesma transação, para dois gerentes não se desativarem um ao outro.
- O gerente não define a própria senha na tela de usuários, que não pede a atual: usa Conta, Segurança.
- Definir senha nova não desliga o 2FA. Atendente que perder o celular e os códigos de recuperação: `php artisan app:create-manager` com o e-mail dele desliga o 2FA e o torna gerente; outro gerente volta o papel na tela.
- O painel Hoje mostra pré-reserva, confirmada e realizada que tocam o intervalo da meia-noite de hoje ao fim do sétimo dia. Orçamento não entra. Pré-reserva vale até o fim do dia marcado.
- "Próximos 7 dias" (festas, parcelas e tarefas) inclui hoje e o sétimo dia.
- Festa cancelada mostra as tarefas na ficha, sem deixar mexer, e fica fora do painel e da tela de tarefas (`Task::pending()`). Festa realizada ainda aceita concluir e adicionar.
- Tarefa nova não aceita prazo no passado. Não há apagar nem editar título e prazo: o pedido é adicionar, atribuir, concluir e reabrir.
- A tela de tarefas lista e leva à ficha, como o financeiro. O que vence depois de 7 dias aparece só na ficha.
- Modelo de tarefa se desativa, não se apaga, com 0 a 365 dias antes.
- `phpunit.xml` passa o limite de memória para 512M: a suíte inteira estourou os 128M padrão do PHP.

## T7: identidade, calendário e acessibilidade (2026-12-23)

- O menu lateral é a capa vermelhão do livro. A página aberta sai dela como orelha de papel. O plano só pedia papel e vermelhão; a capa evita que o vermelhão apareça apenas nos botões.
- Raio de 2 px na folha e 4 px no campo, no lugar de 8 e 12 px: papel não tem canto redondo.
- As peças visuais ficam em `resources/css/livro.css`, CSS puro, sem Tailwind, para o `docs/design/design-system.html` abrir do disco com o mesmo arquivo do produto. O Tailwind continua no arranjo das telas.
- O calendário é uma `<table>` com `display: grid` e `subgrid`. É o que deixa a festa de vários dias na mesma linha em todos os dias. Como `display: grid` apaga a semântica de tabela em alguns navegadores, os `role` estão escritos.
- A continuação diz "continua, até 03:00" ou "continua o dia todo", e a borda fica aberta do lado em que a festa segue. A cor não é o único sinal.
- Abaixo de 43rem de largura do próprio calendário (não da janela) ele vira lista por dia. Dias livres seguidos viram uma linha só, "7 a 11: sem festas"; hoje aparece sempre.
- `--brand`, `--cover` e as cores de situação são conferidas por `qa/contrast.mjs`, que sai com erro se um par cair abaixo de AA ou se faltar token.
- Movimento: o carimbo bate quando a situação muda com a ficha aberta, e a folha vira quando o mês muda. Nada se mexe ao abrir a página nem com movimento reduzido.
- Aviso de recusa fica na tela até ser fechado, porque diz por que nada foi gravado. Dos outros fica só o último, por 6 segundos. Os avisos desceram para o canto de baixo, para não cobrir os botões do cabeçalho.
- `app.js` devolve o foco ao botão ou campo que o perdeu enquanto o Livewire gravava. Sem isso quem usa teclado voltava ao começo da página a cada ação.
- A janela da verificação em duas etapas virou `<dialog>` nativo, e os textos da conta, que estavam em inglês, foram traduzidos.
- A impressão do orçamento passou a mostrar o nome do negócio, pendência deixada pela T3 e pela T5.
- `CalendarDemoSeeder` acrescenta dez festas ao banco de demonstração, pelas mesmas actions das telas, para o mês ter todas as situações. As quatro festas dos outros seeders não mudam.
- Páginas de erro (404, 419, 500) usam a capa do livro, por `errors/minimal.blade.php`, que o Laravel aplica a todos os códigos.
- O componente "em construção" saiu: nenhuma tela o usa mais.

## T8: página, README, comunidade e CI (2026-12-23)

- A primeira dobra é o print do calendário. O movimento da página é a disputa: três pedidos para o mesmo sábado numa faixa de meias horas, com a mesma regra e a mesma mensagem de recusa do produto. Sem JavaScript ela mostra o resultado parado.
- A página tem CSS próprio em `site/`, com os valores de `tokens.css` copiados, porque o GitHub Pages publica só `site/`. Segue o tema do sistema.
- Mídia para a T9: `calendario.png`, `conflito.png`, `orcamento.png` e `hoje.png` em 1440x900; `contrato.png` e `parcelas.png` em 1024x768, para o texto continuar legível; `calendario-375.png` em 375x812 ou mais alto. A página corta pelo topo.
- Os links para README e limites apontam para `github.com/edsuuu/hallday`, que só existe depois da publicação. Conduta e segurança usam o aviso privado do GitHub, que precisa ser ligado no repositório.
- O CI roda também `qa/contrast.mjs` e `qa/check-site.mjs --sem-midia`. Depois que a T9 gravar a mídia, `--sem-midia` pode sair.
- `site/` vai para o GitHub Pages por `.github/workflows/pages.yml`, com envio e publicação em jobs separados.

## T9: QA do zero (2026-12-23)

- O repositório ainda não está no GitHub, então o "clone novo" é `git clone` local da `main`, com os caches do Composer e do npm vazios.
- O roteiro usa o Chrome instalado, sem janela, em vez de baixar o Chromium do Playwright. O vídeo vem da captura de quadros do próprio navegador, montada com o `ffmpeg`.
- As portas vão de 4191 a 4199: o `fetch` recusa a 4190 ("bad port").
- O roteiro apaga o banco do clone que recebe em `QA_APP` e por isso recusa pasta fora de `/private/tmp`. Os prints e o vídeo saem em `site/media/` do repositório onde o script está.
- Gerente e atendente vêm do `DemoSeeder`, que já sorteia a senha. O atendente que é desativado é criado pela tela.
- `parcelas.png` é gravado com zoom de 80% e `orcamento.png` com zoom de 120%, nos tamanhos que a T8 fixou, para a ficha não sair cortada e o orçamento ficar legível na página.
- Defeitos achados não foram corrigidos pelo QA: estão em `docs/validacao.md` para o dev.

## Correções da validação final (2026-12-23)

- Nome e e-mail no menu da conta quebram em linhas em vez de terminar em reticências: a coluna é estreita e o nome é o que diz quem está na conta.
- O roteiro de QA passou a procurar texto cortado nas telas que já percorre, com o menu e a conta abertos.
- Caminhos da máquina nos documentos viraram relativos. O histórico do Git não foi reescrito: é decisão do dono, antes do primeiro push.

## Troca de nome (2026-12-23)

- O produto se chama hallday, sempre em minúsculas. "Festa" continua onde é a festa do cliente: textos, marcadores do contrato, endereço `/festas` e dados de exemplo. Tabela, coluna, regra e rota não mudaram.
- A migration que levava o nome antigo no arquivo foi renomeada. Ela não faz nada se a tabela `parties` já existe, senão quem instalou antes veria erro no próximo `migrate`. O teste é o `RenamedMigrationTest`.
- As contas de demonstração passam a ser `gerente@hallday.test` e `atendente@hallday.test`. Quem já semeou o banco de exemplo e rodar o `DemoSeeder` de novo ganha um segundo conjunto de dados: apague o banco de exemplo antes.
- O nome virou desenho: "hall" é o salão e "day" é a célula de hoje do calendário. No símbolo, o arco do "h" é a porta, com o dia dentro. O livro de reservas em papel e vermelhão fica.
- A primeira dobra da página vira o próprio nome em uso: a pessoa escolhe o salão e vê os dias dele. São prints do produto trocados por `:has()`, sem JavaScript. No tema escuro, o calendário e o painel Hoje aparecem escuros.
- Os prints e registros com o nome antigo saíram do repositório. O roteiro de QA grava os novos em `docs/evidencias/design/`, em três larguras e dois temas.
- O roteiro reaproveita a sessão do gerente no lugar de entrar em cada tela: o limite de tentativas de login do produto o barrava com 429.
- Com movimento reduzido, a página usa `transition: none`. A duração de 0,01 ms em `*` ligava transição em tudo e deixava a orelha errada marcada por um quadro.

## Telas em todas as larguras (2026-12-23)

- `@playwright/test` 1.66.1, em versão exata, entrou no lugar do pacote `playwright`: traz o mesmo navegador e mais o executor de testes. O roteiro de QA usa o mesmo pacote.
- Cada caso abre uma tela e a mede em três larguras (celular: 320, 375 e 768; computador: 1024, 1440 e 1920) e em quatro modos (claro e escuro, com e sem movimento reduzido). Medir sem reabrir a tela mantém a rodada em poucos minutos.
- As conferências são próprias, em `tests/Browser/audit.js`, sem o axe-core: o que faltava era sobreposição, corte e texto encostado, que ele não mede.
- Limites: texto a menos de 8 px de um botão e campo a menos de 4 px de outro reprovam. Alvo menor que 24 px também.
- Exceções, só três: nome com mais de 40 letras em lista fechada termina em reticências; link no meio de uma frase não precisa de 24 px (WCAG 2.5.8); controle desligado não entra no contraste (WCAG 1.4.3).
- O teste se prova: o caso "a conferência reprova página quebrada" injeta um estrago por vez e exige que a conferência certa reclame.
- Os servidores são `php -S` direto, nas portas 4630 e 4631, com bancos descartáveis em `storage/framework/testing/`. O `artisan serve` deixa um processo filho vivo no fim.
- Os dados do teste têm nomes longos, valores de milhões e listas cheias, e o segundo banco é vazio. O `DemoSeeder` tem só nomes curtos e não mostraria quebra ruim.
- No macOS o Firefox só abre se puder criar a pasta dele na casa do usuário. A configuração aponta essa casa para `hallday-firefox`, na pasta temporária do sistema. Dentro do projeto, o macOS criava ali pastas com a regra "não apagar" e o `rm -rf` do projeto falhava. Quem rodou a versão antiga apaga a pasta velha com `chmod -RN storage/framework/testing/firefox && rm -rf storage/framework/testing/firefox`.
- Cada tela de Minha conta diz ao layout qual aba é a dela. O layout perguntava à rota, e numa ação do Livewire a rota é a do Livewire: a aba ativa sumia depois de salvar.
- Três conferências a mais: toda barra de abas tem uma aba ativa, também atrás de uma janela; nenhum controle passa da caixa em que está, fora a margem negativa de propósito; e valor em dinheiro cabe inteiro no campo. Descrição e título longos continuam rolando dentro do campo.
- Em 320 px o preço do item fica com 9rem e a quantidade com o resto. Cabe o maior preço aceito, 999.999.999,99.
- Com movimento reduzido o sistema também passou a usar `transition: none`: com 0,01 ms, a cor do tema anterior ficava presa depois da troca de tema.
- `SITE_URL` aponta o teste da página para o endereço publicado. Pela rede, a imagem da nova largura ou tema chega depois: a conferência se repete por até 5 s enquanto falta imagem, e reprova se ela não vier.
- Falha que só aparece no CI não ganha nova tentativa automática, que a esconderia. O CI guarda o rastro do Playwright por 7 dias.

## O livro de reservas aberto (2026-12-25)

O dono pediu um desenho próprio para cada projeto. A página e o painel deixaram de ser "menu mais conteúdo" e viraram o livro aberto.

- O mês fica na página esquerda em todas as telas do painel. A direita traz o assunto da aba. Só a apresentação mudou: nenhuma rota, coluna, migration ou regra.
- O dia é um link para `/calendario?dia=AAAA-MM-DD`, que abre a ficha do dia na direita. O endereço já existia e o parâmetro só escolhe o que mostrar. Data que não existe conta como nenhuma.
- A festa no quadrado do dia não é link: o alvo é o dia inteiro. O link da festa está na ficha do dia e, no celular, na lista embaixo do mês.
- Abrir uma festa leva o mês para a data dela e marca o dia. Voltar para o mês de hoje é o botão "Hoje".
- Abaixo de 64rem aparece uma página por vez, escolhida pelo servidor: o mês em `/calendario` sem dia, a direita em todo o resto. Sem JavaScript funciona igual.
- A partir de 64rem o livro tem a altura da janela e cada página rola por dentro, para as abas e o mês não saírem da vista.
- O Tab para num dia só do mês e as setas andam pelos outros. Com 35 paradas em toda tela, quem usa teclado não chegaria à ficha.
- No quadrado do dia o título fica em duas linhas e o resto é cortado, com reticências. O nome inteiro está na ficha do dia e no leitor de tela. É a quarta exceção da conferência de telas.
- Cabem três festas por dia e o resto vira "+2", com o total no nome do link para o leitor de tela.
- As telas da direita usam a largura da página, não a da janela (`@container`): a mesma tela tem 590 px num monitor de 1440 e 700 num tablet de 768.
- Financeiro e Clientes são as duas únicas tabelas. O resto continua lista e ficha.
- Entrar, confirmar a senha e erros são o livro fechado, com a etiqueta colada na capa.
- O contorno de foco passou de azul para o vermelhão, e o fundo atrás do livro é um creme mais escuro (`--desk`). Os dois entraram em `qa/contrast.mjs`.
- As fontes ficam: Bricolage Grotesque já era a letra do livro.
- Na página, a primeira dobra é o próprio livro com dezembro de 2026 do `DemoSeeder`, em HTML, sem print. Todas as fichas estão no HTML: sem JavaScript o dia abre por `:target`. As fichas não dizem a data de assinatura, porque no banco de exemplo ela é o dia em que ele foi criado.
- "Marcar outra festa aqui" mostra a recusa do produto, com as mesmas palavras. Em orçamento, diz que a data ainda está aberta.
- Tocar num dia nunca rola a página, com uma exceção: no celular, se o alto da ficha ficou acima da tela, ela volta para o começo da ficha.
- Os prints da página caíram de 18 para 4, um por tamanho e tema, todos da ficha do dia 26. O vídeo mostrava o painel antigo e saiu. `QA_VIDEO=1 node qa/roteiro.mjs` grava outro em `site/media/demo.mp4`.
- A partir de 90rem a mesa em volta do livro tem 1rem em cima e embaixo, para o mês com três festas num dia e a legenda caberem em 1440x900.
- A folga para letra larga foi medida com Verdana no lugar da Instrument Sans. Por isso o preço do item fica com dois terços da linha quando a página é estreita, e "Por convidado" e "Remover" ganharam uma linha própria. Substitui a medida de 9rem de 23/12.
- As abas de índice usam margem e borda físicas (`left`): com a escrita vertical, a margem "do início" é a de cima, e a aba ativa subia sobre a vizinha.
- O nome da festa aparece no mês a partir de 24rem de página, e não de 35rem. Em 1024 e 1280 px as festas eram caixas vazias. A hora saiu da faixa do meio: ela está na ficha do dia.
- Janela de computador com menos de 57rem de altura deixa as semanas mais baixas. Na página, o mês e a legenda cabem em 1280x800. No painel, em 1280x800, cabe o mês de cinco semanas, e a legenda aparece ao rolar a página esquerda, como já era.
- Com o dedo (`pointer: coarse`), botão, campo, link solto e olho da senha têm 44 px de altura. Com o mouse continuam em 40 px. O dia do mês em 320 px tem 41 px de largura, porque sete colunas não cabem com 44, e 60 px de altura.
- Na página, `:target` só vale sem JavaScript. Com ele, o endereço do dia (`#dia-26`) abre a ficha ao carregar, e o dia livre também tem endereço próprio.
- As abas vêm antes das páginas no HTML, para o Tab seguir a tela abaixo de 64rem. No computador elas continuam na borda direita e recebem o foco antes do mês, como na página.
- O roteiro usa o Chromium do Playwright, o mesmo da suíte, e não mais o Chrome instalado. No Linux do GitHub o Chrome partia "Confraternização" sem hífen no quadrado do dia, e o Chromium, na mesma máquina, põe o hífen.
- Os prints de 375 px são gravados com toque, para mostrar os alvos de 44 px. Os de 768 e 1440 px, com mouse.

## Data que já passou (2026-12-26)

A validação achou que dava para reservar e confirmar uma data passada, e o pedido foi barrar isso no pedido feito pelo cliente, sem tirar da gestão o registro de evento retroativo.

- O cliente não tem acesso ao sistema: quem lança o pedido dele é a equipe. Por isso a regra ficou no papel. **Atendente** não orça, reserva nem remarca para um dia que já passou. **Gerente** pode, para registrar o que já aconteceu. Barrar os dois tiraria um uso que existe; barrar só na tela deixaria a action aberta.
- Vale o dia, não a hora: festa de hoje que começou há pouco ainda entra. O dia vira à meia-noite de `APP_TIMEZONE`, que é o fuso de todos os espaços da instalação. Fuso por espaço pediria coluna nova, e uma instalação é um negócio só.
- Conta o início. Festa que começou ontem e segue hoje é do gerente.
- Reservar também confere: um orçamento antigo não vira reserva depois que o dia passou. Confirmar não confere, porque a data já estava segurada e a assinatura pode chegar depois da festa.
- É o quarto Gate, `book-date`, ao lado dos outros três. Nenhuma coluna, migration ou rota.
- Os testes passaram a rodar com o relógio parado em 22/12/2026. As festas deles são de março de 2027, e sem isso a suíte quebraria sozinha quando essa data chegasse.

## Avisos de segurança nas dependências (2026-12-26)

- O `spomky-labs/pki-framework` foi para a 1.6.5, que já corrige o aviso, e não para a 1.7.0. Ele chega pelo Fortify, e o sistema não pede nada da versão nova.
- O CI roda `composer audit --locked` num job à parte. Um aviso publicado hoje deixa o PR vermelho sem que o código tenha mudado, e separado ele não esconde o resultado dos testes.
