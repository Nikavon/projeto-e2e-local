---
name: service-providers-and-event-wiring
description: How service providers, container bindings, and model lifecycle events are wired in this repo, and that queued jobs/mail/notifications/observers aren't used. Use when running php artisan make:provider, make:event, make:listener, make:observer, make:job, make:mail, make:notification, or make:channel.
---

### Providers hold bindings, don't multiply them

Only two providers exist: `AppServiceProvider` (all `Contracts → Manage*`
bindings, plus app-wide boot config) and `FortifyServiceProvider` (auth
scaffolding from the starter kit). A new Contract→Action binding is a new
entry in `AppServiceProvider::$bindings` — running `make:provider` to hold
one or two bindings is not the pattern here; only add a new provider for a
genuinely separate concern (the way Fortify's is split out).

### Events use one subscriber, not a $listen array

There is no `EventServiceProvider`/`$listen` array. `User` dispatches
`UserSaved`/`UserDeleted` (`app/Events`), both handled by the single
`app/Listeners/ModelEventSubscriber.php`, registered via
`Event::subscribe(ModelEventSubscriber::class)` in
`AppServiceProvider::registerEventSubscribers()`. A new model-lifecycle event
should be added as a method on that same subscriber and mapped in its
`subscribe()` method, not as a standalone `make:listener` class wired
individually — unless the new listener is unrelated to model lifecycle
events, in which case a dedicated listener + `Event::listen()` call in
`registerEventSubscribers()` is reasonable.

### Not used: observers, jobs, mail, notifications, broadcast channels

- Model observers (`make:observer`) are deliberately not used — `User` uses
  events instead (see [[model-and-enum-conventions]]). Don't add an observer
  for model lifecycle hooks; extend `ModelEventSubscriber` as above.
- No `app/Jobs`, `app/Mail`, `app/Notifications`, or broadcast channels exist
  yet, even though `queue:listen` runs in `composer dev`. If a task genuinely
  needs one of these, there's no established project-specific shape to
  follow — use Laravel's default `make:job`/`make:mail`/`make:notification`
  output and still route any business logic it needs through the existing
  `Contracts`/`Manage*` action layer rather than putting logic in the
  job/mail/notification class itself.
