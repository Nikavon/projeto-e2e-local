# Testes E2E com Pest (browser testing) — Nossas Contas

Atividade avaliativa de Qualidade de Software (IFAL) — testes End-to-End.
Ferramenta usada: **Pest + plugin de navegador** (que controla o navegador via **Playwright**).
Ferramenta comparada: **Laravel Dusk** (só por documentação; ver [comparacao-pest-dusk.md](comparacao-pest-dusk.md)).

| Documento | Conteúdo |
|---|---|
| [cenarios.md](cenarios.md) | Sistema-alvo, os 2 cenários (ação inicial, etapas, resultado esperado) e o escopo |
| [reflexao.md](reflexao.md) | Dificuldades, bugs encontrados pelos testes e conclusões |
| [comparacao-pest-dusk.md](comparacao-pest-dusk.md) | Comparação Pest × Dusk por critérios, com fontes |
| [evidencias/](evidencias/) | Logs de execução, screenshots e trace do Playwright |

## Ferramentas e versões

| Item | Versão usada |
|---|---|
| PHP | 8.5.13 (Windows 11) |
| Laravel / Livewire | 13.43.0 / 4.3.3 |
| Pest | 5.3.7 |
| pestphp/pest-plugin-browser | 5.2.0 |
| pestphp/pest-plugin-laravel | 5.0.1 |
| Playwright (npm) | 1.65.1, navegador Chromium |
| Node.js | 26.13.1 |

## Pré-requisitos

1. **PHP 8.4+** com estas extensões ativas no `php.ini`: `fileinfo`, `pdo_sqlite`, `sqlite3`, `intl`, `zip` e **`sockets`** (exigida pelo plugin de navegador).
2. **Composer** e **Node.js/npm**.
3. Credenciais do **Flux Pro** num `auth.json` na raiz do projeto. O arquivo é pessoal, está no `.gitignore` e **não** faz parte da entrega.

## Configuração (uma vez)

```bash
composer install
npm install
npx playwright install chromium
npm run build
cp .env.example .env        # no Windows, troque SESSION_DRIVER e CACHE_STORE de memcached para file
php artisan key:generate
```

O `npm run build` é obrigatório: os testes de navegador carregam os assets compilados de `public/build` (ver [reflexao.md](reflexao.md), dificuldade 3).

Os testes **não** usam o banco do `.env`. O `phpunit.xml` define SQLite em memória, e cada teste começa com o banco vazio (`RefreshDatabase`). Os dados (usuária "maria@example.com", "Família Teste", "Conta Corrente Teste") são fictícios e criados pelo próprio teste.

## Como executar

```bash
vendor/bin/pest tests/Browser             # só os testes E2E (3 testes)
vendor/bin/pest tests/Browser --headed    # mostra o navegador (para a demonstração)
vendor/bin/pest tests/Browser --debug     # abre o navegador e pausa quando um teste falha
vendor/bin/pest tests/Browser --trace     # grava o trace do Playwright dos testes que falharem
composer test                             # lint + suíte inteira (Feature, Unit e Browser)
```

No Windows (PowerShell), use `vendor\bin\pest` no lugar de `vendor/bin/pest`.

Para abrir um trace: `npx playwright show-trace docs/testes-e2e/evidencias/trace/falha-provocada-trace.zip`.

## Onde estão os testes

- [tests/Browser/LoginTest.php](../../tests/Browser/LoginTest.php): login pela interface.
- [tests/Browser/TransactionsTest.php](../../tests/Browser/TransactionsTest.php): **cenário 1** (criar e consultar uma transação) e **cenário 2** (envio sem campo obrigatório).
- [tests/Pest.php](../../tests/Pest.php): configuração da suíte Browser (`RefreshDatabase` e uso do build compilado).

Os screenshots e traces gerados a cada execução ficam em `tests/Browser/Screenshots` e `tests/Browser/Traces`, que estão no `.gitignore`. Os que entraram na entrega foram copiados para [evidencias/](evidencias/).

## Resultado registrado

- `vendor/bin/pest tests/Browser`: **3 aprovados (21 asserções) em cerca de 8,5 s** com o Pest controlando o Chromium via Playwright. Os 3 testes são: login pela interface (`LoginTest`), cenário 1 e cenário 2 (`TransactionsTest`). Ver [evidencias/01-execucao-testes-navegador.txt](evidencias/01-execucao-testes-navegador.txt).
- `composer test`: **316 aprovados, 2 pulados (819 asserções)**. Ver [evidencias/03-suite-completa.txt](evidencias/03-suite-completa.txt).
- Falha provocada de propósito, com screenshot e trace: [evidencias/02-falha-provocada.txt](evidencias/02-falha-provocada.txt).
