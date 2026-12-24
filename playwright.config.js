// Telas do sistema e página de site/ no Chromium, no Firefox e no WebKit.
// Uma vez: npx playwright install chromium firefox webkit. Depois: npm run build && npx playwright test
// O banco é descartável, em storage/framework/testing/. O banco do projeto não é tocado.
import { mkdirSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { defineConfig } from '@playwright/test';

// No macOS o Firefox só abre se puder criar a pasta dele na casa do usuário: aqui a casa é uma pasta temporária.
// Fora do projeto, porque o sistema põe nela pastas que o `rm -rf` não consegue apagar.
const firefoxHome = `${tmpdir()}/hallday-firefox`;
mkdirSync(firefoxHome, { recursive: true });

const serve = (port, seeder) => {
    const database = `${import.meta.dirname}/storage/framework/testing/telas-${port}.sqlite`;

    return {
        // `php -S` direto, sem `artisan serve`: um processo só, que o Playwright consegue encerrar no fim.
        command: `rm -f "${database}" && touch "${database}" && php artisan migrate --force && php artisan db:seed --force --class='${seeder}' && cd public && exec php -S 127.0.0.1:${port} ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`,
        url: `http://127.0.0.1:${port}/login`,
        timeout: 120_000,
        // O .env.testing guarda a sessão na memória, e o navegador precisa dela entre uma página e outra.
        env: { APP_ENV: 'testing', APP_URL: `http://127.0.0.1:${port}`, DB_DATABASE: database, SESSION_DRIVER: 'file' },
    };
};

export default defineConfig({
    testDir: 'tests/Browser',
    outputDir: 'storage/framework/testing/playwright',
    workers: 2,
    fullyParallel: true,
    forbidOnly: Boolean(process.env.CI),
    timeout: 90_000,
    reporter: 'list',
    use: { baseURL: 'http://127.0.0.1:4630', locale: 'pt-BR', timezoneId: 'America/Sao_Paulo', trace: 'retain-on-failure' },
    webServer: [serve(4630, 'Tests\\Browser\\ScreensSeeder'), serve(4631, 'Tests\\Browser\\EmptySeeder')],
    projects: [
        // Com --lang, os campos de data do Chromium saem no formato brasileiro.
        { name: 'chromium', use: { browserName: 'chromium', channel: 'chromium', launchOptions: { args: ['--lang=pt-BR'] } } },
        { name: 'firefox', use: { browserName: 'firefox', launchOptions: { env: { ...process.env, CFFIXED_USER_HOME: firefoxHome } } } },
        { name: 'webkit', use: { browserName: 'webkit' } },
    ],
});
