# Primeiras tarefas

Tarefas pequenas e independentes, boas para conhecer o projeto. Abra uma issue dizendo qual vai pegar.

| # | Tarefa | Por onde começar | Pronto quando |
|---|---|---|---|
| 1 | Busca que ignora acento ("conceicao" acha "Conceição") em festas e clientes | `app/Livewire/Parties/Index.php`, `app/Livewire/Customers/Index.php` | teste com nome acentuado passa nas duas telas |
| 2 | Conferir o sistema no Safari e no Firefox e corrigir o que quebrar, a começar pelo calendário (`subgrid`) | `resources/css/livro.css` | prints em 375 e 1440 px nos dois navegadores, sem rolagem horizontal |
| 3 | Passar um leitor de tela pelo ciclo orçamento, reserva e assinatura e corrigir o que ele não disser | `resources/views/livewire/parties/` | roteiro do que foi ouvido anexado ao PR |
| 4 | Imprimir orçamento e contrato em papel e ajustar quebras de página, margens e cores | `resources/views/parties/print-*.blade.php` | foto ou PDF de um contrato de duas páginas sem linha cortada |
| 5 | Encerrar as outras sessões quando a senha de um usuário muda (middleware `AuthenticateSession` do Laravel) | `bootstrap/app.php`, `app/Livewire/Settings/Users.php` | teste: a sessão antiga cai na requisição seguinte |
| 6 | Instalar em Linux e em Windows seguindo o README e anotar o que faltou | `README.md` | passos corrigidos e versão do sistema registrada |
| 7 | Rodar a suíte com PostgreSQL e dizer o que falha, sem mudar o SQLite como padrão | `config/database.php`, `tests/Feature/Concurrency/` | lista de falhas na issue, ou CI extra passando |
| 8 | Comando que faz a cópia do banco com data no nome e apaga as antigas | `app/Console/Commands/` | teste: a cópia abre e tem as mesmas festas |
| 9 | Exportar os dados de um cliente num arquivo, para atender pedido do titular | `app/Livewire/Customers/Index.php` | só gerente exporta; teste cobre o conteúdo |
| 10 | Atalhos de teclado no calendário para mês anterior, próximo e hoje | `app/Livewire/Calendar/Month.php` e view | funciona sem atrapalhar campo em foco e está escrito na tela |
