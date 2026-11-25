<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Every test inside the Feature and Unit folders runs on top of the
| application's base TestCase, so Laravel helpers ($this->get(),
| $this->actingAs(), ...) and the custom skipUnlessFortifyHas() helper are
| available as $this inside each test closure.
|
*/

pest()->extend(TestCase::class)->in('Feature', 'Unit');

/*
|--------------------------------------------------------------------------
| Browser (E2E) tests
|--------------------------------------------------------------------------
|
| Tests in tests/Browser drive a real Chromium through Playwright
| (pestphp/pest-plugin-browser). Pest serves the Laravel app itself, in the
| same PHP process, so RefreshDatabase + the in-memory SQLite from
| phpunit.xml give every browser test a clean database.
|
| The pages always load the compiled assets from public/build (run
| `npm run build` first). While `composer dev` is running, Vite writes
| public/hot and the pages would try to load assets from the Vite dev server
| instead, which never finishes loading in the test browser and makes every
| step time out.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => Vite::useHotFile(storage_path('framework/vite.hot.disabled')))
    ->in('Browser');
