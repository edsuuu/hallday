# hallday

Sistema para salão de festas e buffet: calendário, orçamento, contrato, parcelas e tarefas, do primeiro contato à festa realizada. O mesmo espaço nunca é reservado duas vezes no mesmo horário: cada meia hora ocupada é uma linha com índice único no banco, então nem dois atendentes clicando juntos passam.

[English version](README.en.md) · [Página do projeto](https://edsuuu.github.io/hallday/) · Licença [MIT](LICENSE)

Uma instalação atende um negócio, e quem usa é a equipe do salão.

![Painel aberto na ficha de uma festa: o mês na página esquerda, a ficha na direita e as abas de índice na borda](site/media/painel.png)

O sistema é um livro de reservas aberto. O mês fica sempre na página esquerda; tocar num dia abre a ficha dele na direita. No celular aparece uma página por vez.

| Ficha no celular | [Página do projeto](https://edsuuu.github.io/hallday/) |
|---|---|
| <img src="site/media/painel-375.png" width="240" alt="Ficha de uma festa em 375 px, com as abas em etiquetas no alto"> | <img src="docs/evidencias/design/pagina-topo-1440-claro.jpg" width="560" alt="Página do projeto: o livro aberto em dezembro de 2026, com a ficha do dia 12"> |

## Instalar

Precisa de PHP 8.4 (com `pdo_sqlite`), Composer 2 e Node 24. O banco é um arquivo SQLite, sem serviço para configurar.

```bash
git clone https://github.com/edsuuu/hallday.git
cd hallday
composer setup
php artisan app:create-manager
php artisan serve
```

Abra `http://127.0.0.1:8000` e entre com o e-mail e a senha que o `app:create-manager` pediu. O `composer setup` instala as dependências, cria o `.env` e o banco, roda as migrations e gera o CSS e o JavaScript.

O `.env` nasce para desenvolvimento. Para usar com clientes de verdade, troque para `APP_ENV=production` e `APP_DEBUG=false`.

Para conhecer o sistema com dados inventados (só fora de produção; a senha sorteada aparece no terminal):

```bash
php artisan db:seed --class=DemoSeeder
```

## Usar

1. Em **Configurações**, o gerente cadastra espaços, pacotes, o modelo de contrato, os modelos de tarefa e os usuários.
2. Em **Novo orçamento**, escolha cliente, espaço, data, horário e convidados. Ajuste os itens e imprima. Orçamento não segura a data.
3. **Reservar** transforma o orçamento em pré-reserva e segura a data. Se o horário estiver ocupado, o sistema mostra qual festa está lá.
4. Na aba **Parcelas**, gere o sinal e as mensais. Na aba **Contrato**, gere o texto, imprima e registre a assinatura: a festa fica confirmada e os valores travam.
5. **Hoje** mostra o que pede atenção; **Calendário**, o que está livre e a ficha de cada dia; **Financeiro** e **Tarefas**, o que falta receber e fazer.
6. Depois que a festa começa, marque como realizada.

Início e fim são sempre em hora cheia ou meia hora, e uma festa dura no máximo 72 horas.

O atendente só marca de hoje em diante: orçar, reservar ou remarcar para um dia que já passou é recusado. Quem registra festa que já aconteceu é o gerente. O dia vira à meia-noite do fuso em `APP_TIMEZONE`.

`php artisan app:check-integrity` confere se o que está gravado é coerente e sai com código 1 se não for.

## Cópia do banco

Tudo o que o sistema grava está em `database/database.sqlite`. A cópia pode ser feita com o sistema no ar (precisa do programa `sqlite3`):

```bash
sqlite3 database/database.sqlite ".backup 'database/copia.sqlite'"
```

Leve a cópia para outro lugar (outro disco, outro computador): no mesmo disco ela não protege de nada. Ela tem dados de clientes, então cuide dela como do original. Guarde também o `.env`: sem a mesma `APP_KEY`, quem usa verificação em duas etapas não consegue entrar.

## Restaurar o banco

1. Pare o servidor (`Ctrl+C` no `php artisan serve`).
2. Traga a cópia de volta para `database/copia.sqlite` (ou troque esse caminho no comando pelo de onde ela está). Depois troque o banco pela cópia e apague os dois arquivos auxiliares do banco antigo:

```bash
cp database/copia.sqlite database/database.sqlite &&
  rm -f database/database.sqlite-wal database/database.sqlite-shm
```

3. Suba o servidor e confira com `php artisan app:check-integrity`.

Se o `cp` falhar, nada é apagado: corrija o caminho e rode o bloco de novo. Não pule o `rm`: se o `-wal` e o `-shm` ficarem, o SQLite aplica sobre a cópia o que sobrou do banco antigo.

## Esqueci a senha

O sistema não envia e-mail.

- **Atendente ou outro gerente:** um gerente define a senha nova em **Configurações > Usuários**.
- **O único gerente:** no computador onde o sistema está, rode `php artisan app:create-manager` com o e-mail dele. Depois de confirmar no terminal, a senha é redefinida, o acesso é reativado e a verificação em duas etapas é desligada.

Trocar a senha de alguém não encerra as sessões já abertas. Para tirar uma pessoa do sistema, desative o usuário.

## Limites conhecidos

O que a v1 não faz:

- Um negócio por instalação.
- Nenhuma cobrança online (Pix, boleto, cartão, conciliação), pagamento parcial de parcela, estorno ou multa de cancelamento calculada.
- Nenhum envio de e-mail ou WhatsApp, nenhum portal do cliente e nenhum link público de orçamento.
- Sem assinatura eletrônica nem envio do contrato assinado.
- Pré-reserva vencida não é liberada sozinha: aparece no painel **Hoje** para alguém liberar.
- Festa confirmada não é remarcada (pediria um aditivo de contrato).
- Sem preço por dia da semana ou temporada, festa em vários espaços ou intervalo automático de limpeza.
- Sem fornecedores, estoque, escala de equipe, nota fiscal, relatórios ou exportações.
- Sem visão semanal, aplicativo de celular ou outros idiomas.
- Sem exportar ou anonimizar os dados de um cliente, e cliente não se apaga nem se desativa.
- A busca só ignora maiúsculas em letras sem acento.
- Fusos com diferença de 45 minutos para o UTC não funcionam (nenhum no Brasil).
- O modelo de contrato que vem no sistema é um exemplo. Ele precisa de revisão jurídica e não é aconselhamento.

O que não foi testado:

- PostgreSQL e MySQL. A v1 só é testada em SQLite.
- Queda de energia de verdade. O banco grava com `synchronous` FULL, e o que se prova é a configuração e a restauração da cópia.
- Uso no Windows, e no Linux fora do CI do GitHub. Também não o uso em servidor web de produção ou em rede. Foi desenvolvido em macOS com `php artisan serve`.
- Safari e celular de verdade, leitor de tela e impressão em papel. As telas foram testadas no Chromium, no Firefox e no WebKit do Playwright, de 320 a 1920 px.

## Desenvolver

```bash
composer ci:check                     # Pint, Rector, PHPStan e testes
node qa/contrast.mjs                  # contraste AA dos tokens de cor
node qa/check-site.mjs --sem-midia    # arquivos citados pela página em site/
npx playwright install chromium firefox webkit   # só na primeira vez
npx playwright test                   # telas e página em sete larguras, dois temas e três motores
```

Arquitetura em [`docs/arquitetura.md`](docs/arquitetura.md), decisões em [`docs/decisoes.md`](docs/decisoes.md). Antes de mandar um PR, leia o [guia de contribuição](CONTRIBUTING.md). Há [primeiras tarefas](docs/primeiras-tarefas.md) para quem está chegando. Falha de segurança: veja [`SECURITY.md`](SECURITY.md).

## Licença

[MIT](LICENSE). Componentes de terceiros mantêm a licença deles:

- Fontes [Bricolage Grotesque](https://github.com/ateliertriay/bricolage) e [Instrument Sans](https://github.com/Instrument/instrument-sans), SIL OFL 1.1 (textos em [`site/fonts/`](site/fonts/)).
- Desenhos de ícone de [Heroicons](https://github.com/tailwindlabs/heroicons) (MIT) e [Lucide](https://github.com/lucide-icons/lucide) (ISC).
