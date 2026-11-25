# Comparação: Pest (browser testing) × Laravel Dusk

**Origem das informações.** O Pest foi **usado de fato** neste trabalho (marcado **[E]**, de experiência). O Dusk **não foi instalado**, o que o enunciado permite. As informações sobre ele vêm da documentação oficial (marcado **[D]**, com a fonte ao lado). Também há afirmações sobre o Pest tiradas da documentação, marcadas com [D].

## Tabela comparativa

| Critério | Pest + plugin browser | Laravel Dusk |
|---|---|---|
| **Linguagem e conhecimento prévio** | PHP, sintaxe de funções do Pest (`test()`, `expect()`). Quem conhece PHPUnit/Laravel aprende rápido [E] | PHP, classes PHPUnit ou Pest, API `$this->browse(fn (Browser $b) => ...)` [D1] |
| **Configuração e execução local** | `composer require pestphp/pest-plugin-browser`, `npm install playwright`, `npx playwright install`. **Não precisa subir o app**: o Pest serve o Laravel sozinho [E] | `composer require laravel/dusk`, `php artisan dusk:install`, ChromeDriver na versão do Chrome (`dusk:chrome-driver`), `APP_URL` correto e `.env.dusk.local`. O app precisa estar acessível nessa URL [D1] |
| **Navegadores e plataformas** | Chromium (usado), Firefox e Safari/WebKit via Playwright (`--browser firefox\|safari`), além de emulação de dispositivos (`->on()->mobile()`) [D2] | Google Chrome via ChromeDriver por padrão. Outros navegadores exigem um servidor Selenium configurado à mão [D1] |
| **Banco de dados e isolamento** | `RefreshDatabase` + SQLite em memória funcionaram, porque o servidor roda no mesmo processo. Conferimos o banco e a autenticação no próprio teste [E] | Não pode usar `RefreshDatabase` (as transações não atravessam requisições HTTP) nem SQLite em memória. Usa `DatabaseMigrations` (mais lento) ou `DatabaseTruncation` [D1] |
| **Depuração** | `--headed`, `--debug` (pausa na falha), `debug()`, `tinker()`. Screenshot automático na falha, lista dos erros de JS, exceção do servidor e **trace do Playwright** navegável (`--trace`) [E][D2] | Screenshot automático na falha (`tests/Browser/screenshots`), `storeConsoleLog`, `storeSource`, `pause()` [D1] |
| **Relatórios e CI** | Saída do Pest/PHPUnit (JUnit possível), `--ci --parallel --trace`, traces de falhas para baixar no CI [D2] | Saída do PHPUnit. No CI, é preciso subir o ChromeDriver e `php artisan serve` [D1] |
| **Recursos extras** | `assertNoJavaScriptErrors`, `assertNoConsoleLogs`, `assertNoAccessibilityIssues`, `assertScreenshotMatches` (regressão visual), `assertNoSmoke` [D2] | Page Objects, Components, `loginAs()`, vários navegadores no mesmo teste, `waitFor*` maduros [D1] |
| **Viabilidade dos cenários deste app** | Os 2 cenários foram automatizados e passam. Também revelaram 2 bugs [E] | Viáveis em tese (login, formulário, validação), mas exigiriam um banco em arquivo e o servidor rodando à parte [D1] |
| **Licença e custo** | MIT, gratuito. Precisa de Node.js e dos navegadores do Playwright (cerca de 150 MB) [E] | MIT, gratuito. Precisa do Chrome e do ChromeDriver [D1] |
| **Situação atual** | É a opção que o Laravel recomenda hoje para testes de navegador [D1] | Continua mantido. A documentação do Laravel 13 diz que, **para projetos novos, recomenda Pest** [D1] |

## Vantagens e limitações

**Pest + browser**
- **Vantagens:** a configuração é mínima; o banco em memória fica isolado em cada teste; suporta vários navegadores; tem o trace do Playwright; o código de teste é o mesmo estilo dos testes de feature; e o `assertNoJavaScriptErrors` encontrou um bug que ninguém tinha percebido.
- **Limitações que sentimos:**
  - Depende de Node.js e do Playwright, mesmo num projeto PHP.
  - Tem detalhes de ambiente: o `public/hot` do Vite e a extensão `sockets` do PHP.
  - O `press()` busca por texto e pode clicar no elemento errado.
  - Como o app roda no mesmo processo, o teste não exercita um servidor web real.
  - O ecossistema é mais novo: a documentação ainda não cobre tudo, por exemplo a ausência de notas para Windows.

**Laravel Dusk** (pela documentação)
- **Vantagens:** é maduro e muito usado. Tem Page Objects para suítes grandes, `loginAs()` pronto, e o app roda num servidor de verdade, mais próximo da produção.
- **Limitações:**
  - Precisa do ChromeDriver na mesma versão do Chrome.
  - O app tem que estar rodando à parte, com um `.env` próprio.
  - Não aceita banco em memória.
  - Usa só o Chrome por padrão.
  - Para depurar, oferece só screenshots e logs.

## Quando recomendar cada um

- **Pest + browser:** projetos Laravel **novos** ou que já usam Pest; equipes que querem rodar E2E junto com os testes de feature, com pouca configuração; e quando é preciso testar **mais de um navegador** ou procurar erros de JavaScript e de acessibilidade. Foi a escolha adequada para o Nossas Contas.
- **Laravel Dusk:** projetos que **já têm uma suíte Dusk** grande; equipes que dependem de Page Objects e Components; ou quando é importante testar contra o app num servidor real, com ChromeDriver/Selenium já disponíveis na infraestrutura.

## Fontes

- [D1] Laravel 13.x — Laravel Dusk: https://laravel.com/docs/dusk
- [D2] Pest — Browser Testing: https://pestphp.com/docs/browser-testing
- [D3] Pest — Migrating from PHPUnit (Drift): https://pestphp.com/docs/migrating-from-phpunit-guide
- [D4] Pest — Installation: https://pestphp.com/docs/installation
- [D5] Playwright — documentação: https://playwright.dev/docs/intro

Documentação consultada em 20/11/2026.
