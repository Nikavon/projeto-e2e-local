# Reflexão: dificuldades, limitações e conclusões

## O que fizemos, em ordem

1. **Rodar o projeto no Windows.**
   - O projeto foi baixado em zip, que vem sem o histórico do Git, e depois trocado por um `git clone`.
   - Foi preciso ativar extensões do PHP no `php.ini`.
   - O memcached do `.env.example` foi trocado por `file`, porque não existe para PHP no Windows.
   - A suíte original dava **297 de 315** testes aprovados. As 16 falhas vinham de `__('About')`, que no Windows (sistema de arquivos sem diferença entre maiúsculas e minúsculas) carregava `lang/en/about.php` e devolvia um array.
   - O `composer run dev` também caía, porque o Pail exige a extensão `pcntl`. Criamos o comando `app:logs` para substituí-lo.
   - Resultado: **313 aprovados, 0 falhas, 2 pulados**.
2. **Refatorar a suíte de PHPUnit para Pest.**
   - Instalamos o Pest 5 e convertemos os 59 arquivos de teste com o **Pest Drift**.
   - Resultado idêntico ao anterior: 315 testes, 313 aprovados, 2 pulados e **as mesmas 798 asserções**. A refatoração não mudou o comportamento.
3. **Criar os testes E2E** com o plugin de navegador do Pest: 3 testes e 21 asserções (login pela interface, cenário 1 e cenário 2).

## Dificuldades encontradas

1. **O Drift não funcionou de primeira com o Pest 5.**
   - O Pest 5 acrescenta `--no-output --no-progress` aos argumentos, e o Drift recusava a execução com a mensagem "only accepts the directory to convert".
   - Contornamos com um filtro temporário desses argumentos no código do plugin. O Drift foi usado só para a conversão e depois removido.
2. **A conversão automática não é completa.**
   - Os métodos auxiliares das classes PHPUnit viraram funções globais, e havia nomes repetidos em vários arquivos: por exemplo, 9 versões diferentes de `createTransaction()`. Isso gerava o erro "Cannot redeclare function".
   - Solução: cada arquivo com funções auxiliares ganhou o seu próprio `namespace`.
   - Dois testes usavam `$this` dentro de uma função auxiliar, o que não funciona fora de um teste. Foi preciso reescrevê-los à mão.
3. **Todos os passos estouravam o tempo de 5 s.**
   - Com o `composer dev` rodando, o Vite cria o arquivo `public/hot`, e as páginas tentavam carregar os assets do servidor do Vite (`[::1]:5173`), que nunca terminavam de carregar no navegador de teste.
   - Diagnosticamos tirando o arquivo `public/hot`: o teste passou.
   - Solução: os testes de navegador sempre usam o build compilado (`Vite::useHotFile(...)` em `tests/Pest.php`). Por isso é preciso rodar `npm run build` antes.
4. **Seletor ambíguo.**
   - `press('Add Transaction')` clicava no **título** da página, que tem o mesmo texto, e não no botão. O teste "não fazia nada" e falhava por tempo.
   - Solução: adicionamos `data-test="add-transaction-button"` ao botão, seguindo o padrão do botão de login (`@login-button`). Lição: buscar por texto é frágil, e um atributo próprio para testes é mais estável.
5. **Instabilidade (flakiness).**
   - Na primeira execução depois de editar as views, o login estourou os 5 s, por causa da recompilação do Blade numa pasta do OneDrive. Nas execuções seguintes passou em cerca de 3 s.
   - Testes de navegador são mais sensíveis a tempo do que testes de feature.

## Bugs reais encontrados pelos testes E2E

| # | Bug | Como o teste revelou | Situação |
|---|---|---|---|
| 1 | Nos cards de resumo da home e do ano, `:class` foi usado numa `<div>` comum. O Alpine tentava executar `$card['delta']['good']` como JavaScript: dava `ReferenceError: $card is not defined` e a cor verde/vermelha da variação nunca aparecia | `assertNoJavaScriptErrors()` falhou listando os erros do console | **Corrigido** com `@class` do Blade em `⚡home.blade.php` e `⚡year.blade.php` |
| 2 | Abrir `/transactions/add` logo depois do login (por exemplo, por um link salvo) dá **erro 500**: a família atual só é definida numa requisição Livewire seguinte, e `checkAccountsExistence(Family $family)` recebe `null` | O teste ia direto para a URL e recebeu `TypeError ... null given` (ver [bug-500-familia-nula.png](evidencias/screenshots/bug-500-familia-nula.png)) | **Não corrigido** (exige mudar como o app escolhe a família). Os cenários seguem o caminho pelo menu, como uma pessoa usuária faria |

Nenhum dos dois bugs aparecia nos 315 testes de feature, porque eles chamam o Laravel direto, sem navegador e sem JavaScript. Esse é o argumento principal a favor do teste E2E.

## Limitações (do Pest com o plugin de navegador, como o usamos)

- Rodamos o Pest só no Chromium. Não testamos Firefox, Safari nem dispositivos móveis.
- SQLite em memória, no mesmo processo dos testes. O percurso não passa por um servidor web nem por um banco de produção.
- Os testes de navegador do Pest são mais lentos: cerca de 3 s cada, contra milissegundos de um teste de feature.
- O Laravel Dusk não foi instalado. A comparação com ele vem da documentação.

## Conclusões

- O Pest com o plugin de navegador foi **simples de instalar** (dois pacotes e `npx playwright install`) e **não precisou de servidor separado** nem de `.env` próprio. Como o servidor roda no mesmo processo, foi possível usar `RefreshDatabase` com SQLite em memória e conferir o banco (`assertDatabaseHas`) e a autenticação (`assertAuthenticatedAs`) no mesmo teste.
- As mensagens de falha foram úteis: dizem o que era esperado, salvam um screenshot automático, mostram os erros de JavaScript e a exceção do servidor e, com `--trace`, geram um trace navegável.
- A maior parte do esforço não foi escrever os testes, e sim **o ambiente** (Windows, Vite, seletores). Isso é típico de testes E2E.
- O E2E **complementa** e não substitui os testes de feature: ele é mais lento e cobre poucos percursos, mas pegou 2 bugs que a suíte de 315 testes não pegava.
