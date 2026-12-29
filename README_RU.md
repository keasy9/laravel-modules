# keasy9/laravel-modules

Русский | [English](README.md)

[![Tests](https://github.com/keasy9/laravel-modules/actions/workflows/tests.yml/badge.svg)](https://github.com/keasy9/laravel-modules/actions/workflows/tests.yml)

Пакет для организации модульной структуры Laravel-приложений: автоматическое обнаружение модулей, базовый провайдер с подключением стандартных ресурсов Laravel и команды-генераторы с выбором модуля.

## Требования

- PHP `^8.5`
- Laravel `^13.0`

## Установка

```bash
composer require keasy9/laravel-modules
```

Провайдер пакета регистрируется автоматически (Laravel package discovery). Если автообнаружение отключено, зарегистрируйте его вручную в `bootstrap/providers.php`:

```php
return [
    // ...
    Keasy9\LaravelModules\Providers\ModulesServiceProvider::class,
];
```

Добавьте PSR-4-маппинг для пространства имён модулей в `composer.json` приложения и выполните `composer dump-autoload`:

```json
{
    "autoload": {
        "psr-4": {
            "Modules\\": "modules/"
        }
    }
}
```

При необходимости опубликуйте конфиг пакета:

```bash
php artisan vendor:publish --tag=laravel-modules-config
```

Путь к модулям (`path`) и корневой namespace (`namespace`, по умолчанию `Modules`) можно переопределить в конфиге пакета. При изменении любого из этих значений не забудьте синхронизировать PSR-4-маппинг в `composer.json` и выполнить `composer dump-autoload`.

## Быстрый старт

Создайте модуль командой:

```bash
php artisan make:module Blog
```

Команда создаст структуру:

```text
modules/Blog/
├── Providers/
│   └── ModuleServiceProvider.php
└── routes/
    └── web.php
```

Провайдер модуля наследуется от `Keasy9\LaravelModules\Providers\BaseModuleProvider`:

```php
<?php

namespace Modules\Blog\Providers; // с учётом настроенного корневого namespace

use Keasy9\LaravelModules\Providers\BaseModuleProvider;

class ModuleServiceProvider extends BaseModuleProvider
{
}
```

Модуль подключается автоматически, как только существует файл `modules/<Module>/Providers/ModuleServiceProvider.php`. Регистрировать провайдеры вручную не нужно.

## Конфигурация

`config/laravel-modules.php`:

```php
return [
    'path' => 'modules',
    'namespace' => 'Modules',
    'cache_version' => '2026-12-30T21:15:18',
];
```

- `path` — директория модулей относительно корня приложения.
- `namespace` — корневой namespace модулей без ведущего и конечного `\`. Должен соответствовать PSR-4-маппингу в `composer.json` приложения. Например, для `namespace => 'App\\Modules'` маппинг должен быть `"App\\Modules\\": "modules/"`, а провайдер модуля `Blog` будет находиться в `App\Modules\Blog\Providers\ModuleServiceProvider`.
- `cache_version` — строка даты-времени в формате `YYYY-MM-DDTHH:MM:SS`, участвующая в fingerprint кэша манифеста. Измените её при изменении формата манифеста, чтобы сбросить кэш.
- Список модулей и провайдеров кэшируется в `bootstrap/cache/modules.php`. Кэш автоматически пересобирается при изменении структуры модулей, файла провайдера или настроек `path`/`namespace`/`cache_version`, поэтому ручной сброс обычно не требуется.

## Структура модуля

Провайдер модуля `ModuleServiceProvider` автоматически подключает всё перечисленное, если соответствующие файлы или директории существуют.

### Маршруты

- `routes/web.php` — подключается с middleware `web`.
- `routes/api.php` — подключается с middleware `api` и префиксом `/api` (аналогично штатному `withRouting()` Laravel).
- `routes/channels.php` — файл регистрации broadcasting-каналов; подключается независимо от кэша маршрутов.
- `routes/console.php` — файл консольных команд; подключается только в консольном режиме.

При закэшированных маршрутах (`php artisan route:cache`) файлы `web.php`/`api.php` модулей не подключаются повторно.

### Консольные команды

- `Console/Commands/*` — классы команд, наследующие `Illuminate\Console\Command`, регистрируются автоматически только в консольном режиме.
- `routes/console.php` — подключение через `addCommandRoutePaths()`.

### Представления, переводы и компоненты

- `resources/views` — namespace представлений равен kebab-case имени модуля (`<kebab-module>::view`).
- `resources/lang` — PHP- и JSON-переводы; namespace переводов равен kebab-case имени модуля.
- `View/Components` — классовые Blade-компоненты; namespace компонентов равен kebab-case имени модуля (`<kebab-module>::component`).
- `resources/views/components` — анонимные Blade-компоненты, подключаемые через `Blade::anonymousComponentPath()`.

### Конфиги

- `config/<name>.php` — подключаются через `mergeConfigFrom()` под ключом `<name>` (`config('<name>.*')`).

### Миграции

- `Database/Migrations` — подключаются через `loadMigrationsFrom()`.

### Модели, фабрики и сидеры

- Модели располагаются в `Models`. `make:model --module=X` создаёт модель в `Models` модуля.
- Фабрика модели `Modules\X\Models\Foo` ищется в `Modules\X\Database\Factories\FooFactory` (резолвер `Factory::guessFactoryNamesUsing()` настроен пакетом). Стандартное разрешение фабрик приложения сохраняется.
- Сидеры располагаются в `Database/Seeders`; список классов доступен через `ModuleManifest::seeders()`.

### События и observer'ы

Регистрация выполняется автоматически по конвенциям:

- `Listeners/*` — слушатели обнаруживаются автоматически: тип первого параметра методов `handle*` или `__invoke` определяет событие.
- `Observers/FooObserver` — автоматически привязывается к модели `Models/Foo`.

### Политики

Отдельная регистрация не нужна: Laravel автоматически находит политику `Modules\X\Policies\FooPolicy` для модели `Modules\X\Models\Foo`.

## Базовый провайдер

`Keasy9\LaravelModules\Providers\BaseModuleProvider` вычисляет имя модуля из namespace класса провайдера. Переопределять имя модуля не требуется — свойство приватное и заполняется автоматически.

Если нужно зарегистрировать что-либо вручную (middleware-алиасы и группы, слушатели событий, подписчики, observer'ы и т. п.), переопределите в провайдере модуля методы `register()` и/или `boot()`. При этом обязательно вызывайте `parent::register()` и `parent::boot()`, чтобы сохранить подключение конфигов, миграций, ресурсов, команд, роутов и конвенционных событий:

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

        // Ручная регистрация в контейнере и т. п.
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

## Манифест модулей

Сервис `Keasy9\LaravelModules\Support\ModuleManifest` доступен из контейнера и предоставляет API для утилит и генераторов:

- `namespace(): string` — корневой namespace модулей из конфига;
- `modules(bool $addApp = false): array` — все модули в директории модулей (включая модули без провайдера), массив DTO `Keasy9\LaravelModules\Dto\Module` с ключом по имени; при `$addApp = true` первым элементом добавляется псевдомодуль `app`;
- `providers(): array` — классы провайдеров для регистрации;
- `modulePath(Module|string $module, string ...$path): string` — абсолютный путь модуля или вложенный путь внутри него;
- `modelPaths(?string $moduleName = null, bool $addApp = false): array` — существующие директории `Models`; при `$addApp = true` учитывается и приложение;
- `models(?string $moduleName = null, bool $addApp = false): array` — классы Eloquent-моделей модулей (и приложения при `$addApp = true`);
- `modelsInPaths(array $paths): array` — классы Eloquent-моделей из произвольных директорий внутри `base_path()`;
- `seeders(?string $moduleName = null): array` — классы сидеров из `Database/Seeders`;
- `clear(): void` — принудительно удалить кэш манифеста.

DTO `Module` содержит:

- `name` — имя модуля;
- `path` — относительный путь от корня приложения без ведущего `/` (например, `modules/Blog`);
- `namespace` — корневой namespace модуля с учётом настроенного корневого namespace (например, `Modules\Blog\` или `App\Modules\Blog\`).

## Команды пакета

- `make:module {moduleName}` — создаёт новый модуль с провайдером и routes/web.php
- Переопределённые `make:*` команды с выбором модуля через `OverrideMakeCommandTrait`:
  - `make:model` (включая `-a`, `-f`, `-m`, `-s`, `-c`, `--policy`, `--requests` — сопутствующие файлы создаются в том же модуле)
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
- `model:prune` — `PruneCommand` с поддержкой моделей модулей и опций `--model`, `--except`, `--path`.

При интерактивном запуске make-команды спросят, в какой модуль генерировать файл. Для неинтерактивного использования (CI, скрипты) передайте модуль явно:

```bash
php artisan make:model Post --module=Blog
```

Без `--module` поведение команд полностью совпадает со штатным Laravel.

## Тестирование

Установите зависимости и запустите тесты:

```bash
composer install
composer test
```

Тесты используют PHPUnit и Orchestra Testbench. Автоматический запуск тестов настроен в GitHub Actions (`.github/workflows/tests.yml`) при push и pull request.

## Лицензия

Пакет распространяется под лицензией [MIT](LICENSE).
