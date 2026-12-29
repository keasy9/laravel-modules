# keasy9/laravel-modules

[Русский](README_RU.md) | English

[![Tests](https://github.com/keasy9/laravel-modules/actions/workflows/tests.yml/badge.svg)](https://github.com/keasy9/laravel-modules/actions/workflows/tests.yml)

A package for organizing a modular structure in Laravel applications: automatic module discovery, a base provider that loads standard Laravel resources, and generator commands with module selection.

## Requirements

- PHP `^8.5`
- Laravel `^13.0`

## Installation

```bash
composer require keasy9/laravel-modules
```

The package provider is registered automatically (Laravel package discovery). If auto-discovery is disabled, register it manually in `bootstrap/providers.php`:

```php
return [
    // ...
    Keasy9\LaravelModules\Providers\ModulesServiceProvider::class,
];
```

Add a PSR-4 mapping for the modules namespace to the application's `composer.json` and run `composer dump-autoload`:

```json
{
    "autoload": {
        "psr-4": {
            "Modules\\": "modules/"
        }
    }
}
```

If needed, publish the package config:

```bash
php artisan vendor:publish --tag=laravel-modules-config
```

The modules path (`path`) and root namespace (`namespace`, `Modules` by default) can be overridden in the package config. If you change either value, remember to sync the PSR-4 mapping in `composer.json` and run `composer dump-autoload`.

## Quick Start

Create a module with the command:

```bash
php artisan make:module Blog
```

The command creates the following structure:

```text
modules/Blog/
├── Providers/
│   └── ModuleServiceProvider.php
└── routes/
    └── web.php
```

The module provider extends `Keasy9\LaravelModules\Providers\BaseModuleProvider`:

```php
<?php

namespace Modules\Blog\Providers; // considering the configured root namespace

use Keasy9\LaravelModules\Providers\BaseModuleProvider;

class ModuleServiceProvider extends BaseModuleProvider
{
}
```

A module is connected automatically as soon as `modules/<Module>/Providers/ModuleServiceProvider.php` exists. There is no need to register providers manually.

## Configuration

`config/laravel-modules.php`:

```php
return [
    'path' => 'modules',
    'namespace' => 'Modules',
    'cache_version' => '2026-12-30T21:15:18',
];
```

- `path` — the modules directory relative to the application root.
- `namespace` — the modules root namespace without leading or trailing `\`. It must match the PSR-4 mapping in the application's `composer.json`. For example, with `namespace => 'App\\Modules'`, the mapping must be `"App\\Modules\\": "modules/"`, and the `Blog` module provider will be located at `App\Modules\Blog\Providers\ModuleServiceProvider`.
- `cache_version` — a date-time string in `YYYY-MM-DDTHH:MM:SS` format that participates in the manifest cache fingerprint. Change it when the manifest format changes to reset the cache.
- The list of modules and providers is cached in `bootstrap/cache/modules.php`. The cache is rebuilt automatically when the module structure, provider file, or `path`/`namespace`/`cache_version` settings change, so a manual reset is usually not required.

## Module Structure

The module provider `ModuleServiceProvider` automatically loads everything listed below if the corresponding files or directories exist.

### Routes

- `routes/web.php` — loaded with the `web` middleware.
- `routes/api.php` — loaded with the `api` middleware and the `/api` prefix (similar to Laravel's built-in `withRouting()`).
- `routes/channels.php` — broadcasting channel registration file; loaded regardless of route caching.
- `routes/console.php` — console commands file; loaded only in console mode.

When routes are cached (`php artisan route:cache`), module `web.php`/`api.php` files are not loaded again.

### Console Commands

- `Console/Commands/*` — command classes extending `Illuminate\Console\Command` are registered automatically only in console mode.
- `routes/console.php` — loaded via `addCommandRoutePaths()`.

### Views, Translations, and Components

- `resources/views` — the view namespace equals the kebab-case module name (`<kebab-module>::view`).
- `resources/lang` — PHP and JSON translations; the translation namespace equals the kebab-case module name.
- `View/Components` — class-based Blade components; the component namespace equals the kebab-case module name (`<kebab-module>::component`).
- `resources/views/components` — anonymous Blade components loaded via `Blade::anonymousComponentPath()`.

### Configs

- `config/<name>.php` — loaded via `mergeConfigFrom()` under the `<name>` key (`config('<name>.*')`).

### Migrations

- `Database/Migrations` — loaded via `loadMigrationsFrom()`.

### Models, Factories, and Seeders

- Models are located in `Models`. `make:model --module=X` creates a model in the module's `Models` directory.
- The factory for model `Modules\X\Models\Foo` is looked up in `Modules\X\Database\Factories\FooFactory` (the `Factory::guessFactoryNamesUsing()` resolver is configured by the package). The standard application factory resolution is preserved.
- Seeders are located in `Database/Seeders`; the list of classes is available via `ModuleManifest::seeders()`.

### Events and Observers

Registration is performed automatically by convention:

- `Listeners/*` — listeners are discovered automatically: the type of the first parameter of `handle*` or `__invoke` methods determines the event.
- `Observers/FooObserver` — automatically bound to the `Models/Foo` model.

### Policies

No separate registration is needed: Laravel automatically finds the `Modules\X\Policies\FooPolicy` policy for the `Modules\X\Models\Foo` model.

## Base Provider

`Keasy9\LaravelModules\Providers\BaseModuleProvider` determines the module name from the provider class namespace. You do not need to override the module name — the property is private and populated automatically.

If you need to register something manually (middleware aliases and groups, event listeners, subscribers, observers, etc.), override the `register()` and/or `boot()` methods in the module provider. Be sure to call `parent::register()` and `parent::boot()` to preserve the loading of configs, migrations, resources, commands, routes, and convention-based events:

```php
<?php

namespace Modules\Blog\Providers;

use Illuminate\Support\Facades\Event;
use Keasy9\LaravelModules\Providers\BaseModuleProvider;
use Modules\Blog\Http\Middleware\BlogMiddleware;
use Modules\Blog\Listeners\Events\PostPublished;
use Modules\Blog\Listeners\PostPublishedListener;

class ModuleServiceProvider extends BaseModuleProvider
{
    public function register(): void
    {
        parent::register();

        // Manual container registration, etc.
    }

    public function boot(): void
    {
        parent::boot();

        $this->app['router']->aliasMiddleware('blog', BlogMiddleware::class);
        $this->app['router']->middlewareGroup('blog', [BlogMiddleware::class]);

        Event::listen(PostPublished::class, PostPublishedListener::class);
    }
}
```

## Module Manifest

The `Keasy9\LaravelModules\Support\ModuleManifest` service is available from the container and provides an API for utilities and generators:

- `namespace(): string` — the modules root namespace from the config;
- `modules(bool $addApp = false): array` — all modules in the modules directory (including modules without a provider), an array of `Keasy9\LaravelModules\Dto\Module` DTOs keyed by name; with `$addApp = true`, an `app` pseudo-module is added as the first element;
- `providers(): array` — provider classes for registration;
- `modulePath(Module|string $module, string ...$path): string` — the absolute path of a module or a nested path inside it;
- `modelPaths(?string $moduleName = null, bool $addApp = false): array` — existing `Models` directories; with `$addApp = true`, the application is included as well;
- `models(?string $moduleName = null, bool $addApp = false): array` — module Eloquent model classes (and application models when `$addApp = true`);
- `modelsInPaths(array $paths): array` — Eloquent model classes from arbitrary directories within `base_path()`;
- `seeders(?string $moduleName = null): array` — seeder classes from `Database/Seeders`;
- `clear(): void` — force delete the manifest cache.

The `Module` DTO contains:

- `name` — the module name;
- `path` — the path relative to the application root without a leading `/` (for example, `modules/Blog`);
- `namespace` — the module root namespace considering the configured root namespace (for example, `Modules\Blog\` or `App\Modules\Blog\`).

## Package Commands

- `make:module {moduleName}` — creates a new module with a provider and routes/web.php
- Overridden `make:*` commands with module selection via `OverrideMakeCommandTrait`:
  - `make:model` (including `-a`, `-f`, `-m`, `-s`, `-c`, `--policy`, `--requests` — companion files are created in the same module)
  - `make:component`
  - `make:console`
  - `make:controller`
  - `make:factory`
  - `make:job`
  - `make:listener`
  - `make:mail`
  - `make:middleware`
  - `make:migration`
  - `make:policy`
  - `make:request`
  - `make:resource`
  - `make:seeder`
- `model:prune` — `PruneCommand` with support for module models and the `--model`, `--except`, `--path` options.

When launched interactively, make commands ask which module to generate the file in. For non-interactive use (CI, scripts), pass the module explicitly:

```bash
php artisan make:model Post --module=Blog
```

Without `--module`, command behavior fully matches standard Laravel.

## Testing

Install dependencies and run the tests:

```bash
composer install
composer test
```

Tests use PHPUnit and Orchestra Testbench. Automated test runs are configured in GitHub Actions (`.github/workflows/tests.yml`) on push and pull request.

## License

The package is distributed under the [MIT](LICENSE) license.
