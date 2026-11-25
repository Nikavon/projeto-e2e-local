# Cenários E2E e escopo

## Sistema-alvo

O **Nossas Contas** é um app web de finanças familiares de código aberto, feito em Laravel 13, Livewire 4 e Flux UI. Nele, as famílias compartilham contas bancárias e cartões e registram transações.

O app roda **localmente**, então a automação não afeta pessoas nem serviços reais. Todos os dados usados são fictícios e são apagados ao final de cada teste.

## O que "E2E" significa neste trabalho

Um **navegador real (Chromium, controlado pelo Playwright)** abre o app, clica e digita como uma pessoa usuária. Verificamos então o que aparece na tela e, como confirmação, o que ficou gravado no banco.

Componentes que **fazem parte** do percurso testado:

```
Chromium (Playwright) → HTML/CSS/JS das páginas (Blade + Livewire + Alpine/Flux)
                      → servidor HTTP do Pest (Laravel no mesmo processo dos testes)
                      → validação e Actions do Laravel → SQLite em memória
```

## Cenário 1 — fluxo principal: criar uma transação e consultá-la

Teste: `a signed-in user can add a transaction and then see it in the list`, em [tests/Browser/TransactionsTest.php](../../tests/Browser/TransactionsTest.php).

- **Preparação (dados fictícios):** uma usuária (`maria@example.com`), a "Família Teste" e a "Conta Corrente Teste".
- **Ação inicial:** abrir a página `/login`.
- **Etapas:**
  1. Digitar e-mail e senha e clicar em **Log in**. O app vai para `/home`.
  2. Clicar em **Transactions** no menu lateral e depois em **Single Transaction**. Abre o formulário `/transactions/add`.
  3. Preencher a descrição "Mercado do mês" e o valor 150.00, e escolher o tipo **Pix Sent**.
  4. Clicar em **Add Transaction**.
- **Resultado observável esperado:**
  - O app redireciona para `/transactions`.
  - A transação "Mercado do mês" aparece na lista.
  - Não ocorre nenhum erro de JavaScript na página (`assertNoJavaScriptErrors`).
  - No banco, existe a transação com tipo `pix_sent`.
- **Evidência:** [screenshots/cenario-1-transacao-na-lista.png](evidencias/screenshots/cenario-1-transacao-na-lista.png). O app gravou o valor como **R$ -150,00**, porque "Pix enviado" é uma saída.

## Cenário 2 — caso negativo: campo obrigatório vazio

Teste: `a transaction without a description is rejected and nothing is saved`.

- **Ação inicial:** com o mesmo login, abrir o formulário de nova transação.
- **Etapas:** deixar a **descrição** vazia e clicar em **Add Transaction**.
- **Resultado observável esperado:**
  - O app continua em `/transactions/add`.
  - Aparece a mensagem **"The description field is required."**.
  - Não ocorre erro de JavaScript.
  - **Nenhuma** transação é gravada (`assertDatabaseCount('transactions', 0)`).
- **Evidência:** [screenshots/cenario-2-descricao-obrigatoria.png](evidencias/screenshots/cenario-2-descricao-obrigatoria.png).

## Teste extra — login pela interface

Teste: `a user can sign in through the login page`, em [tests/Browser/LoginTest.php](../../tests/Browser/LoginTest.php). Ele digita as credenciais, confere que o app foi para `/home` e confirma no Laravel que a usuária está autenticada (`assertAuthenticatedAs`).

## Delimitação do escopo

**O percurso cobre:**
- A renderização real das páginas no Chromium, incluindo JavaScript (Livewire, Alpine, componentes Flux).
- O formulário de login (Fortify), a navegação pelo menu e o formulário de transação com a validação do servidor.
- A gravação e a leitura no banco **SQLite em memória**.

**O percurso não permite concluir:**
- **Outros navegadores:** só usamos o Chromium. Firefox e Safari são suportados pela ferramenta, mas não foram executados.
- **Banco de produção:** não testamos MySQL nem PostgreSQL, nem o comportamento com dados reais ou em volume.
- **O servidor real:** o app roda dentro do processo do Pest, não em `php artisan serve` nem em Nginx/Apache. Também não exercitamos filas reais, e-mail, importação de arquivos CSV, backups nem as páginas de administração.
- **Outras qualidades:** desempenho, segurança e acessibilidade não foram verificados (exceto pela ausência de erros de JavaScript).
- **Interface em outros tamanhos:** não testamos dispositivos móveis nem layouts responsivos.
- **O resto do app:** um teste verde garante **apenas o percurso testado**.
