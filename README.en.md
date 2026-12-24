# hallday

Booking system for party venues and caterers: calendar, quotes, contracts, instalments and event tasks. The same room can never be booked twice for the same time: each occupied half hour is a row under a unique index in the database. The interface and documentation are in Brazilian Portuguese.

[Versão em português](README.md) · [Project page](https://edsuuu.github.io/hallday/) · [MIT license](LICENSE)

## Install

Requires PHP 8.4 (with `pdo_sqlite`), Composer 2 and Node 24.

```bash
git clone https://github.com/edsuuu/hallday.git
cd hallday
composer setup
php artisan app:create-manager   # prompts for e-mail (E-mail), name (Nome) and password (Senha)
php artisan serve
```

Open `http://127.0.0.1:8000`. For real use set `APP_ENV=production` and `APP_DEBUG=false` in `.env`.

## Backup and restore

```bash
sqlite3 database/database.sqlite ".backup 'database/copia.sqlite'"
```

Keep the copy elsewhere, together with `.env`. To restore, stop the server, bring the copy back to `database/copia.sqlite` (or change that path in the command), then:

```bash
cp database/copia.sqlite database/database.sqlite &&
  rm -f database/database.sqlite-wal database/database.sqlite-shm
```

If `cp` fails, nothing is deleted: fix the path and run the block again.

## Known limits

One business per installation, no online payments, no e-mail (a manager resets passwords), SQLite only, pt-BR only. Not tested: PostgreSQL, MySQL, Windows, Linux, production web servers, real power loss, Safari, real phones, screen readers, paper printing and the Playwright step of the CI workflow on GitHub. Screens are tested from 320 to 1920 px in Playwright's Chromium, Firefox and WebKit. The full list is in the [Portuguese README](README.md#limites-conhecidos).
