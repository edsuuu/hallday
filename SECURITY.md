# Segurança

## Avisar uma falha

Não abra issue pública. Use [Report a vulnerability](https://github.com/edsuuu/hallday/security/advisories/new), na aba Security do repositório. Diga o que acontece, como repetir e o que alguém conseguiria fazer. Não inclua dados de clientes reais.

A resposta vem por ali. O projeto é mantido em tempo livre e não promete prazo.

## Versões

Só a versão mais nova da branch `main` recebe correção.

## O que já se sabe

- Definir senha nova para um usuário não encerra as sessões abertas dele. Desativar o usuário encerra.
- O `.env` de exemplo vem com `APP_DEBUG=true`. Em uso real, `APP_DEBUG=false`.
- O banco não é cifrado: quem lê o arquivo ou uma cópia lê os dados dos clientes.
