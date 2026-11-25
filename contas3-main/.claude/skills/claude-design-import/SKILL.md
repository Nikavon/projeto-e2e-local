---
name: claude-design-import
description: How to turn a Claude Design `.dc.html` export into a real Blade page in this app — mapping its placeholder design-system components to Flux UI + Tailwind, and wiring images/copy/routes per repo conventions. Use whenever asked to implement, rebuild, or resync a page from a `.dc.html` mockup (e.g. a landing/marketing page, or a refreshed `resources/views/welcome.blade.php`).
---

### What a `.dc.html` file actually is

Claude Design exports a single self-contained mockup file (`<x-dc>` wrapper, trailing `<script type="text/x-dc" data-dc-script>` block) that renders against a *fictional* design system — `_ds/<uuid>/tokens/*.css` and components like `NossasContasDesignSystem_<hash>.Button`, referenced via `<x-import component-from-global-scope="...">` — plus CSS variables (`--surface-card`, `--text-strong`, `--money-positive`, ...) that don't exist anywhere in this repo. None of it is copy-pasteable. Treat the file purely as a **content and layout spec** — copy, structure, hierarchy, which data points appear where and in what order — never as source to transplant verbatim. Read the whole file including the trailing script block: it holds the demo data (table rows, chart series) the mockup renders, which becomes the static/demo data in the real page.

### Translate mockup components to this app's real stack

This repo uses Flux UI (Livewire) + Tailwind, not the mockup's invented design system. Map on sight, don't build new primitives to match the mockup's names:

| Mockup (`x-import ....X`) | Real equivalent here |
|---|---|
| `Brand` | `<x-app-logo />` (`resources/views/components/app-logo.blade.php`) |
| `Button` | `flux:button` (`variant`, `size`, `icon`, `icon:trailing`, `:href`, `wire:navigate`) |
| `Badge` | `flux:badge` (`color="zinc\|green\|blue\|red\|..."`, `size="sm"`) |
| `Icon` | `flux:icon.<name>` or `flux:icon icon="<name>"` — verify the exact heroicon name exists under `vendor/livewire/flux/stubs/resources/views/flux/icon/` before using it, the mockup's icon names aren't guaranteed to match |
| `Field` + `Input` | `flux:field` + `flux:label` + `flux:input` |
| `Table` (`columns`/`rows` props) | `flux:table` / `flux:table.columns` / `flux:table.column` / `flux:table.rows` / `flux:table.row` / `flux:table.cell` — see `resources/views/pages/transactions/⚡import.blade.php` for the canonical shape |
| `Progress` | `flux:progress` (`value`, `max`, `color`) |
| `Switch` | `flux:switch` (use `checked disabled` for one that's purely illustrative, not backed by `wire:model`) |
| `BalanceChart` / any custom chart | `flux:chart` + `flux:chart.viewport` / `.svg` / `.area` / `.line` / `.axis` — copy the working example in `resources/views/pages/⚡home.blade.php` rather than hand-building an SVG chart |
| `MonthStepper` | no reusable component exists for this; omit it on a static page, or fake it inertly with a `flux:badge` label |

Drop the mockup's own CSS entirely — its custom properties, the `class="dark"` wrapper div, every inline `style="..."`. Restyle with this app's real palette/spacing: `neutral-800/900/950` borders and surfaces, `rounded-xl`, Tailwind text utilities (or `flux:text`), matching whichever existing page is closest in kind. Money coloring follows the app's established convention — `text-green-600 dark:text-green-400` for positive, `text-red-600 dark:text-red-400` for negative (see `⚡home.blade.php`) — not the mockup's `--money-positive`/`--money-negative` tokens.

### Images

Before sourcing or fabricating an image, check whether the mockup's filename hints at an asset that already exists — this repo vendors a handful of Unsplash photos at `resources/images/*.jpg`, declared in `vite.config.js` (`assets: ['resources/images/**']`) and referenced with `Vite::asset('resources/images/<file>.jpg')` (see `⚡home.blade.php`, `administration/users/⚡index.blade.php`, `administration/backup/⚡index.blade.php`). A `.dc.html` produced for this project tends to reuse those same photos under near-identical filenames (e.g. mockup's `photo-cash-omid-armin.jpg` ↔ repo's `resources/images/omid-armin-*-unsplash.jpg`) — match by subject before assuming a new asset is needed, and never invent or download a stock photo for a real page.

### Copy: inline `__()` for short strings, a lang file for long-form prose

In practice, short one-off UI copy (button labels, field labels, badges, a heading) stays inline as `{{ __('The literal string') }}` throughout this app — see `pages/auth/login.blade.php`, `pages/transactions/⚡index.blade.php`, `pages/⚡home.blade.php`. Do the same for a mockup's short strings; don't invent a lang key for every badge and button.

The exception is long structured prose — multi-paragraph explanations, the kind of content `lang/en/about.php` holds (nested `heading`/`paragraphs` arrays per topic). If a `.dc.html` page carries that much explanatory copy (a hero paragraph, feature blurbs, FAQ answers), it's reasonable to externalize it into a matching `lang/en/<page>.php` file — but don't feel obligated to fragment every string on the page into it; `welcome.blade.php` keeps everything inline (including its longer paragraphs) and that's an acceptable, consistent choice too, especially for a page expected to be regenerated wholesale from a new mockup periodically, where a parallel lang file is one more place to keep in sync for no real reuse benefit.

### Demo/illustrative data

Numbers and rows that only exist to make a mockup screenshot look alive (balances, a transactions table, a chart series) stay static PHP arrays in a `@php` block at the top of the Blade file — they are not live queries. Keep them because the page is illustrative by design, and don't wire them to `Contracts`/`Manage*` actions unless the page is actually meant to show a real signed-in user's real data.

### Routing a new/updated page

A `.dc.html` file is typically a full-bleed guest/marketing page, not a `pages::` Livewire component — wire it as a plain `Route::view('/path', 'blade-view-name')` in `routes/web.php` (see the `welcome` route). Before naming the route, check `php artisan route:list` for the name you're about to use — this app's dashboard already owns the `home` name (`Route::livewire('home', 'pages::home')->name('home')`, behind `auth`), so a public landing page needs a different route name (e.g. `welcome`), not `home`.

### Verify before calling it done

1. `php artisan route:list` — confirm no name/path collisions.
2. Render the page for real (`php artisan serve` + `curl`, or a browser) and check for a Laravel/Blade exception, not just an HTTP 200.
3. `./vendor/bin/pint <changed files> --test`.
4. `php artisan test` — an unknown Flux component/prop or a missing icon typically only fails at render time, not statically.
