# Roteiro da apresentação — Testes E2E com Pest (15 min + 5 de perguntas)

Cada bloco corresponde a um slide e traz o tempo, o que mostrar e **o que falar**. A linha "Quem fala" é para o grupo dividir os blocos entre os integrantes. O professor pode fazer perguntas a qualquer pessoa, então todos devem ler o roteiro inteiro.

Antes de começar:
- deixar um terminal aberto na pasta `contas3`, já depois de rodar `npm run build`;
- testar `vendor/bin/pest tests/Browser --headed` uma vez;
- ter o vídeo de reserva à mão.

---

## Slide 1 — Abertura e contexto · 1min30
**Quem fala:** ______ · **Tela:** título + screenshot do app

- "Nosso grupo testou o **Nossas Contas**, um app de finanças familiares feito em **Laravel 13 com Livewire**. Nele, as famílias compartilham contas bancárias e cartões e registram transações."
- "Escolhemos esse sistema porque ele é de **código aberto**, roda **localmente** (não afetamos ninguém) e tem fluxos reais de formulário: login, cadastro de transação e validação."
- "A ferramenta foi o **Pest**, com o plugin de **testes de navegador**. Para comparar, escolhemos o **Laravel Dusk**, a outra opção do ecossistema Laravel."

## Slide 2 — O que é E2E para nós (escopo) · 1min
**Quem fala:** ______ · **Tela:** diagrama do percurso

- "Aqui, E2E significa que um **navegador de verdade, o Chromium**, abre o app, clica e digita como uma pessoa, e nós verificamos o que aparece na tela."
- "O percurso passa pelo navegador, pelas páginas Blade/Livewire com JavaScript, pelo Laravel e por um **banco SQLite em memória**."
- "Ficam **de fora**: outros navegadores, o banco de produção, um servidor web real, filas, e-mail e desempenho. Então um teste verde não prova que essas partes funcionam."

## Slide 3 — Preparação: fazer o projeto rodar · 2min
**Quem fala:** ______ · **Tela:** lista de problemas → solução

- "Primeiro baixamos o projeto em **zip** e descobrimos que assim ele vem **sem o histórico do Git**. Trocamos por `git clone`."
- "No Windows, o `composer install` falhou por falta de extensões do PHP. Ativamos no `php.ini` as extensões **fileinfo, pdo_sqlite, sqlite3, intl e zip**. Mais tarde, o plugin de navegador também pediu a **sockets**."
- "O `.env` de exemplo usava **memcached**, que não existe para PHP no Windows. Trocamos por **file**."
- "Nos testes que já existiam, **297 de 315 passavam**. As 16 falhas tinham uma causa só: `__('About')` devolvia um **array**, porque o Windows não diferencia maiúsculas de minúsculas e achava o arquivo `lang/en/about.php`. No Linux isso não acontece."
- "O `composer run dev` caía porque o **Pail** precisa da extensão `pcntl`, que não existe no Windows. Criamos um comando `app:logs` para substituí-lo."
- "Resultado: **313 aprovados, nenhuma falha**. Essas correções foram para o repositório."
- **Mensagem:** "Isso já é leitura de resultados: os testes mostraram um bug que dependia do sistema operacional."

## Slide 4 — Pest e a refatoração PHPUnit → Pest · 2min
**Quem fala:** ______ · **Tela:** antes/depois do `AuthenticationTest`

- "O Pest é um framework de testes em PHP **construído sobre o PHPUnit**, com uma sintaxe de funções, mais curta."
- Mostrar o antes:
  ```php
  class AuthenticationTest extends TestCase {
      use RefreshDatabase;
      public function test_login_screen_can_be_rendered(): void {
          $response = $this->get(route('login'));
          $response->assertOk();
      }
  }
  ```
  e o depois:
  ```php
  uses(RefreshDatabase::class);
  test('login screen can be rendered', function () {
      $response = $this->get(route('login'));
      $response->assertOk();
  });
  ```
- "Para converter os 59 arquivos, usamos o **Pest Drift**. Ele não funcionou de primeira com o Pest 5, e tivemos que contornar."
- "Também precisamos de ajustes manuais. Os métodos auxiliares viraram funções globais com nomes repetidos (havia **9 versões de `createTransaction()`**). Resolvemos dando a cada arquivo o seu próprio namespace."
- "No final: **315 testes, 313 aprovados, 2 pulados e as mesmas 798 asserções** de antes. A refatoração não mudou nada no comportamento."

## Slide 5 — Instalação e anatomia de um teste de navegador · 1min30
**Quem fala:** ______ · **Tela:** comandos + trecho de código

- "Instalação:"
  ```bash
  composer require pestphp/pest-plugin-browser --dev
  npm install -D playwright
  npx playwright install chromium
  ```
- "Por baixo, o plugin usa o **Playwright** para controlar o navegador. Não precisamos subir o servidor: **o Pest serve o Laravel sozinho, no mesmo processo**. Por isso dá para usar banco em memória e conferir o banco no próprio teste."
- "Um teste tem esta cara: `visit('/login')`, depois `type`, `click` e `press`, e por fim asserções como `assertSee`, `assertPathIs` e `assertNoJavaScriptErrors`."
- "Para rodar: `vendor/bin/pest tests/Browser`. Com `--headed`, o navegador aparece na tela."

## Slide 6 — Cenário 1: criar e consultar uma transação · 1min30
**Quem fala:** ______ · **Tela:** passos + screenshot `cenario-1-transacao-na-lista.png`

- "**Ação inicial:** a usuária abre a tela de login. Os dados são fictícios: a maria@example.com, a 'Família Teste' e uma conta de teste, criados pelo próprio teste."
- "**Etapas:** faz login; clica em **Transactions** e depois em **Single Transaction**; preenche 'Mercado do mês', valor 150 e tipo **Pix Sent**; e salva."
- "**Resultado esperado:** volta para a lista de transações e 'Mercado do mês' aparece lá. Na tela aparece **R$ -150,00**, porque um Pix enviado é uma saída. Também conferimos que **não houve nenhum erro de JavaScript** e que a transação está no banco."

## Slide 7 — Cenário 2: campo obrigatório vazio · 1min
**Quem fala:** ______ · **Tela:** screenshot `cenario-2-descricao-obrigatoria.png`

- "**Ação inicial:** com a usuária logada, abre o formulário de nova transação."
- "**Etapa:** clica em salvar **sem descrição**."
- "**Resultado esperado:** continua em `/transactions/add`, aparece 'The description field is required.' e **nada é gravado no banco**."
- "Temos também um teste extra de login, que confirma que a usuária ficou autenticada."

## Slide 8 — Demonstração · 2min
**Quem fala:** ______ · **Tela:** terminal

- Rodar `vendor/bin/pest tests/Browser --headed` e narrar: "ele está digitando o e-mail… entrou… foi em Transactions… preencheu… salvou… a transação apareceu."
- Explicar quais são os 3 testes do Pest em `tests/Browser`:
  1. **Login pela interface** (`LoginTest`): um teste extra que confirma, pelo próprio Laravel, que a usuária ficou autenticada.
  2. **Cenário 1**: criar e consultar uma transação (`TransactionsTest`).
  3. **Cenário 2**: descrição vazia é rejeitada (`TransactionsTest`).
- Mostrar o resultado: **3 de 3 aprovados, 21 asserções, cerca de 8 segundos no total com o Pest controlando o Chromium via Playwright** (uns 3 s por teste).
- Se algo der errado: "Vamos mostrar a gravação de uma execução feita antes." Dizer claramente que é uma gravação.

## Slide 9 — Lendo os resultados: falhas, trace e bugs encontrados · 2min
**Quem fala:** ______ · **Tela:** saída de `02-falha-provocada.txt` + screenshots dos bugs

- "Provocamos uma falha de propósito: esperar um texto que não existe. O Pest diz **qual asserção falhou**, em que URL, salva um **screenshot automático** e, com `--trace`, um **trace do Playwright** que mostra cada passo e o estado da página."
- "Dificuldades reais que tivemos:"
  - "Com o `composer dev` rodando, todos os passos estouravam o tempo, porque as páginas tentavam carregar assets do servidor do Vite. A solução foi usar sempre o build compilado."
  - "O `press('Add Transaction')` clicava no **título** da página, que tem o mesmo texto. Resolvemos com um atributo `data-test` no botão."
- "E o melhor: **os testes E2E encontraram 2 bugs** que os 315 testes de feature não pegavam:"
  - "erros de JavaScript na home: `$card is not defined`. O `assertNoJavaScriptErrors` apontou, e nós **corrigimos**;"
  - "abrir `/transactions/add` logo depois do login dá **erro 500**, porque a família ainda não foi escolhida. **Registramos** esse bug, sem corrigir."

## Slide 10 — Comparação Pest × Laravel Dusk · 2min
**Quem fala:** ______ · **Tela:** tabela

- "O Pest nós usamos. O Dusk comparamos pela **documentação oficial**, e isso está marcado na tabela."
- **Configuração:** "O Dusk precisa do ChromeDriver na versão do Chrome, do app rodando à parte e de um `.env.dusk.local`. O Pest sobe o app sozinho."
- **Navegadores:** "O Dusk usa o Chrome por padrão. O Pest, via Playwright, roda Chromium, Firefox e Safari."
- **Banco:** "O Dusk **não pode** usar `RefreshDatabase` nem SQLite em memória. No Pest isso funcionou."
- **Depuração:** "Os dois salvam screenshot na falha. O Pest também tem trace navegável, `--debug` e a lista de erros de JS."
- **Pontos fortes do Dusk:** "Page Objects, `loginAs()`, maturidade, e o app roda num servidor real."
- **Custo:** "Os dois são gratuitos (MIT)."
- "A documentação do Laravel 13 diz que, **para projetos novos, recomenda Pest**."

## Slide 11 — Conclusão · 1min
**Quem fala:** ______ · **Tela:** "quando usar cada um" + limitações

- "Recomendamos o **Pest** para projetos Laravel novos ou que já usam Pest, e para quem quer vários navegadores com pouca configuração."
- "O **Dusk** é indicado para quem já tem uma suíte Dusk grande ou depende de Page Objects e de um servidor real."
- "Limitações do **Pest com o plugin de navegador**, na nossa experiência: só rodamos no Chromium com SQLite; os testes de navegador do Pest são mais lentos (cerca de 3 s cada, contra milissegundos num teste de feature); a maior parte do esforço foi no **ambiente**, não no teste; e um teste verde só garante o percurso testado."
- "O E2E **complementa** os testes de feature, não substitui: são poucos percursos, mas pegaram bugs que os outros não pegavam."

## Slide 12 — Referências e perguntas
pestphp.com/docs/browser-testing · pestphp.com/docs/migrating-from-phpunit-guide · laravel.com/docs/dusk · playwright.dev

---

## Perguntas prováveis

- **Por que não ficar só no teste de feature?** "O teste de feature chama o Laravel direto, sem navegador e sem JavaScript. O erro `$card is not defined` só aparece num navegador. O E2E pegou esse erro; os 315 testes de feature não."
- **Por que Pest e não Dusk?** "A configuração é mais simples, o banco em memória funciona, ele roda em mais navegadores, tem o trace e é a recomendação atual do Laravel."
- **O teste usa o servidor de verdade?** "Não. O Pest serve o app no mesmo processo. É mais rápido e simples, mas não exercita Nginx nem `php artisan serve`. Está na delimitação do escopo."
- **Por que não corrigiram o bug do erro 500?** "Ele exige mudar como o app escolhe a família atual, o que vai além da atividade. Ficou registrado na reflexão, com o screenshot."
- **Rodaria em CI?** "Sim: `vendor/bin/pest --ci --parallel --trace`, instalando antes o Playwright com `npx playwright install --with-deps`."
- **Os dados são reais?** "Não. São fictícios, criados pelo próprio teste num banco em memória que é apagado ao final."
- **O que é o Drift?** "Um plugin do Pest que converte testes PHPUnit para a sintaxe do Pest. Ele faz a maior parte do trabalho, mas precisamos de ajustes manuais."
