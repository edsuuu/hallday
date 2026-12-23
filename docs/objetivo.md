# Festa: objetivo

Nome provisório. Slug `festa`. Licença MIT.

## Para quem

Dono, gerente e atendente de um salão de festas ou buffet com um ou mais espaços. Hoje controlam datas em agenda de papel ou planilha, orçamento em mensagem, contrato em Word e parcelas de cabeça. O erro que mais custa é prometer a mesma data para dois clientes.

Uma instalação atende um negócio. Quem usa é a equipe do salão; o cliente final não entra no sistema.

## O que a pessoa consegue

1. Ver num calendário o que está livre, orçado, pré-reservado e confirmado em cada espaço.
2. Montar um orçamento com locação, pacotes e extras e imprimir para o cliente.
3. Segurar a data (pré-reserva) com a garantia de que ninguém mais consegue reservar o mesmo espaço no mesmo horário, nem por engano, nem por dois atendentes clicando ao mesmo tempo.
4. Gerar o contrato a partir de um modelo, imprimir e registrar a assinatura, o que confirma a festa.
5. Dividir o valor em sinal e parcelas, marcar o que foi pago e ver o que está atrasado.
6. Acompanhar as tarefas de cada festa até o dia e marcar a festa como realizada.

## Critérios de aceite

Cada um se confere com sim ou não. O comando ou a evidência vai para `docs/validacao.md`.

### Instalação

1. Numa pasta limpa, com PHP 8.4, Composer 2 e Node 24, os passos do README (`composer setup`, `php artisan app:create-manager`, `php artisan serve`) terminam com login funcionando e o calendário aberto. Os passos de cópia e de restauração do banco, também do README, trazem de volta as festas do momento da cópia. Confere: QA executa a partir de um clone novo em pasta temporária.

### Reserva sem duplicidade (regra central)

2. Reservar um espaço num período que se sobrepõe a outra festa pré-reservada, confirmada ou realizada falha, não grava nada e a mensagem cita a festa em conflito. Vale para período igual, sobreposição parcial no início, parcial no fim, contido e englobando. Períodos encostados (um termina às 18:00, o outro começa às 18:00) passam. Início e fim só em hora cheia ou meia hora: 18:15 é recusado com aviso de horário inválido, não de conflito. Confere: `php artisan test --filter=HoldPartyTest`.
3. Com 20 processos disputando ao mesmo tempo períodos sobrepostos do mesmo espaço, exatamente 1 reserva, 19 recebem conflito e nenhum recebe outro erro. Com 20 processos em períodos separados, os 20 reservam. Confere: `php artisan test --filter=ConcurrentHoldTest`.
4. O banco recusa sozinho: um `INSERT` direto em `occupancies` repetindo `(space_id, slot)` falha pelo índice único, sem passar pelo código da aplicação. Confere: `php artisan test --filter=OccupancyIndexTest`.
5. Liberar a pré-reserva ou cancelar a festa libera o período: outra festa reserva o mesmo horário em seguida. Remarcar troca o período de uma vez; se o novo período conflita, a festa continua com o antigo. Confere: `php artisan test --filter=RescheduleAndCancelTest`.
6. Uma festa das 20:00 às 02:00 bloqueia a madrugada do dia seguinte. No calendário a festa aparece em todos os dias que toca: no dia em que começa e, nos seguintes, como continuação ("continua, até 02:00"). Uma festa de sexta 18:00 a domingo 12:00 aparece nos três dias, e uma de 31/01 20:00 a 01/02 02:00 aparece em janeiro e em fevereiro. Confere: `php artisan test --filter='MidnightTest|MonthTest'`.
7. Depois de qualquer sequência de operações, `php artisan app:check-integrity` sai com código 0: toda festa pré-reservada, confirmada ou realizada tem exatamente os slots do seu período, nenhuma festa em orçamento ou cancelada ocupa slot. Um teste com 300 operações sorteadas compara o resultado com um conferidor independente. Confere: `php artisan test --filter=RandomOperationsTest`.

### Calendário

8. A visão mensal mostra, por dia, as festas de todos os espaços com horário, título e situação. A situação se distingue por texto e por tipo de borda, não só por cor. Há filtro por espaço e navegação entre meses. Orçamentos aparecem e não bloqueiam. Em 375 px a visão vira lista por dia, sem rolagem horizontal. Confere: `php artisan test --filter=MonthTest` e prints do QA.

### Orçamento e pacotes

9. Um orçamento com locação de R$ 2.500,00, pacote por convidado de R$ 89,90 para 120 convidados, 3 unidades de um extra de R$ 33,33 e desconto de R$ 150,00 mostra total de R$ 13.237,99. Mudar para 121 convidados muda o total para R$ 13.327,89. Desconto maior que a soma dos itens é recusado, ao criar e ao editar: o total nunca fica negativo. Confere: `php artisan test --filter=PartyTotalTest`.
10. Alterar o preço de um pacote ou do espaço não altera orçamentos já criados. Confere: `php artisan test --filter=PriceSnapshotTest`.
11. O orçamento tem página de impressão sem menus, com itens, total e validade. Confere: print do QA da visualização de impressão.

### Dinheiro

12. Todo valor é inteiro em centavos, da tela ao banco. `Money::parse` aceita `1.234,56`, `1234,5` e `1234`; recusa `1,234.56`, `12,345`, `-5`, `abc` e vazio. Não há `float`, `floatval` nem `round(` em `app/`. Nenhuma coluna `*_cents` guarda valor não inteiro. Confere: `php artisan test --filter=MoneyTest` e `php artisan app:check-integrity`.

### Parcelas

13. R$ 10.000,00 com sinal de R$ 1.000,00 e 7 parcelas gera 3 parcelas de R$ 1.285,72 e 4 de R$ 1.285,71. A soma do plano é sempre igual ao total e a diferença entre parcelas é de no máximo 1 centavo. Editar uma parcela deixando a soma diferente do total é recusado ao gerar o contrato. Os vencimentos são mensais e não pulam mês: com o primeiro em 31/01/2027, os seguintes caem em 28/02, 31/03 e 30/04. Gerar o plano de novo com parcela já paga mantém o pagamento (valor, data, forma, usuário e número) e redivide só o que falta; se o que foi pago passa do total, é recusado. Confere: `php artisan test --filter='PaymentPlanTest|InstallmentTest'`.
14. Marcar uma parcela como paga registra data, forma de pagamento e usuário. Pagar duas vezes a mesma parcela, ou pagar parcela cancelada, é recusado. Parcela vencida, não paga e não cancelada aparece como atrasada no financeiro e no painel. Só gerente desfaz pagamento; em festa cancelada a parcela desfeita fica cancelada, não atrasada. Confere: `php artisan test --filter=InstallmentTest`.

### Contrato

15. O contrato sai do modelo com cliente, espaço, data, horário, itens, total e parcelas reais. O texto fica congelado: mudar o modelo depois não muda contrato já gerado. Tem página de impressão. Só é gerado em pré-reserva e se as parcelas somam o total. Contrato assinado não é gerado de novo. Marcar como assinado só passa se o total e as parcelas ainda são os do contrato gerado; muda a festa para confirmada e trava itens, valores, parcelas em aberto e o próprio contrato. Confere: `php artisan test --filter=ContractTest`.

### Tarefas

16. Ao confirmar, a festa recebe as tarefas do modelo com prazo igual à data da festa menos os dias configurados (nunca antes de hoje). Dá para adicionar, atribuir e concluir tarefa. A tela de tarefas mostra atrasadas e as dos próximos 7 dias. Confere: `php artisan test --filter=TaskTest`.

### Ciclo e acesso

17. Uma festa percorre orçamento, pré-reserva, contrato, confirmada e realizada, e o histórico mostra quem fez cada passo e quando. Passos inválidos são recusados: realizar antes do início da festa, confirmar sem contrato, reservar festa cancelada, reservar duas vezes (clique duplo). Confere: `php artisan test --filter=LifecycleTest`.
18. O painel "Hoje" mostra festas em andamento e dos próximos 7 dias, parcelas atrasadas, parcelas que vencem em 7 dias, pré-reservas vencidas e tarefas atrasadas, com link para cada uma. Confere: `php artisan test --filter=TodayTest`.
19. Não existe cadastro público nem redefinição de senha por e-mail: o gerente define a nova senha na tela de usuários. Usuário não é apagado, nem por ele mesmo: é desativado. O desativado não entra, e a sessão que ele tinha aberta cai na requisição seguinte. O último gerente ativo não pode ser desativado nem rebaixado. Atendente não abre as telas de configuração (espaços, pacotes, modelos, usuários), não cancela festa confirmada e não desfaz pagamento; a tentativa direta é recusada (403 nas rotas). Confere: `php artisan test --filter='AccessTest|UsersTest'`, mais os casos de papel em `RescheduleAndCancelTest` e `InstallmentTest`.

### Tela

20. O ciclo do critério 17 se completa só com teclado, com foco sempre visível. Os pares de cor dos tokens passam em AA (`node qa/contrast.mjs` sai com 0). Com `prefers-reduced-motion` nenhuma animação roda. Tema claro e escuro. Confere: roteiro do QA.

### Entrega

21. `composer ci:check` passa: Pint, Rector em modo de conferência, PHPStan e toda a suíte.
22. `site/index.html` abre direto do disco, sem build, com 7 prints e 1 vídeo gravados do produto rodando. O repositório tem `LICENSE`, `CONTRIBUTING.md`, `CODE_OF_CONDUCT.md`, `SECURITY.md`, modelos de issue e de PR, workflow de CI e `docs/primeiras-tarefas.md`.

## Fora da v1

- Vários negócios na mesma instalação (multi-tenant).
- Cobrança online: Pix automático, boleto, cartão, conciliação.
- Assinatura eletrônica e upload do contrato assinado.
- Avisos por e-mail ou WhatsApp, redefinição de senha por e-mail, portal do cliente e link público do orçamento. A v1 não envia e-mail nenhum.
- Encerrar as sessões abertas de um usuário quando a senha dele é trocada. Na v1 quem encerra sessão é desativar o usuário.
- Festa com início ou fim fora de hora cheia ou meia hora.
- Liberação automática de pré-reserva vencida. Na v1 ela aparece como vencida no painel e alguém libera.
- Remarcar festa já confirmada (exige aditivo de contrato). Na v1 remarca-se orçamento e pré-reserva.
- Pagamento parcial de parcela, estorno e multa de cancelamento calculados. Na v1 o cancelamento cancela as parcelas em aberto e mantém as pagas no histórico.
- Preço por dia da semana ou temporada, uma festa em mais de um espaço, intervalo de limpeza automático entre festas.
- Fornecedores, estoque, escala de equipe, nota fiscal, relatórios e exportações.
- Visão semanal do calendário, aplicativo de celular, outros idiomas.
- PostgreSQL e MySQL: o desenho funciona neles, mas a v1 só é testada em SQLite.

## Depende do dono

- Publicar em `edsuuu/festa` e ligar o GitHub Pages. O CI só roda de verdade depois disso.
- Nome definitivo.
- Revisão jurídica do modelo de contrato. O que vem no sistema é um exemplo, não aconselhamento.
- Teste de queda de energia na máquina do salão. Aqui só se prova a configuração do banco (`synchronous` FULL) e a restauração da cópia.
