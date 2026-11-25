---
name: livewire-pages
description: Conventions for Livewire Blaze single-file pages/components in this repo — routing, family-scoping, contextual help buttons, and where UI copy lives. Use when creating or editing a page under resources/views/pages or a reusable component under resources/views/components.
---

### Livewire single-file components ("Blaze")

This app uses `livewire/blaze` (Livewire 4) single-file components: files prefixed with `⚡` under `resources/views/pages/**` and `resources/views/components/**` contain both the PHP component class and the Blade template in one file, e.g. `resources/views/pages/transactions/⚡add.blade.php`:

```php
<?php
use ...;
new #[Title('Add Transaction')] class extends Component {
    // properties, mount(), actions...
};
?>
<main> ...blade markup... </main>
```

Routes reference these by dotted path with a `pages::` view namespace, via the `Route::livewire()` macro (see `routes/web.php`, `routes/settings.php`), e.g. `Route::livewire('transactions/add', 'pages::transactions.add')`. When adding a page, create the `⚡*.blade.php` file under `resources/views/pages/...` and add a matching `Route::livewire()` entry — there are no separate Livewire component classes under `app/Livewire` for pages (that directory only holds the stock `Logout` action class).

`Blaze::optimize()->in(resource_path('views/components'))` is registered in `AppServiceProvider::optimizeBladeComponentRendering()` for reusable Blaze components (not full pages) under `resources/views/components`.

### Family-scoped pages

The "current family" a user is operating on is tracked per-session by the `WithCurrentFamily` trait (persists the active family in session via `#[Session]`, exposes a `#[Computed(persist: true)]` `currentFamily()`, and listens for an `update-current-family` event to switch families) — not a route parameter. Any new family-scoped page should `use WithCurrentFamily` and read `$this->current_family`; don't assume a family from a route parameter.

### New user-facing copy goes in lang files

Page text, headings, and help copy belong in `lang/en/*.php`, referenced via `__('file.key')` — not written inline in Blade templates. This keeps Blade files readable and copy in one place (see `lang/en/about.php` for the established shape).

### Reuse the about-page help button for in-context help

For "what is this?" help UI anywhere in the app, reuse `<x-about.help topic="..." />` (`resources/views/components/about/help.blade.php`) plus a matching `about.for_users.<topic>` entry in `lang/en/about.php`, rather than building a bespoke tooltip/popover. This component is the intended vehicle for rolling contextual help out across every page section (balance, schedulers, accounts, etc.).
