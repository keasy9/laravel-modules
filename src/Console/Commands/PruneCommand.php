<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Console\Commands;

use Illuminate\Database\Console\PruneCommand as BasePruneCommand;
use Illuminate\Support\Collection;
use Keasy9\LaravelModules\Support\ModuleManifest;

/**
 * Перекрывает команду model:prune, добавляя поддержку моделей из модулей.
 */
class PruneCommand extends BasePruneCommand
{
    /**
     * Возвращает список моделей, подлежащих очистке.
     *
     * @return Collection<int, class-string<\Illuminate\Database\Eloquent\Model>>
     */
    protected function models(): Collection
    {
        $models = (array) $this->option('model');
        $except = (array) $this->option('except');

        if (!empty($models) && !empty($except)) {
            throw new \InvalidArgumentException('The --model and --except options cannot be combined.');
        }

        if (!empty($models)) {
            return collect($models)
                ->filter(fn (mixed $model): bool => is_string($model) && class_exists($model))
                ->values();
        }

        $manifest = app(ModuleManifest::class);
        $paths = (array) $this->option('path');

        $classes = !empty($paths)
            ? $manifest->modelsInPaths(array_map(fn (string $path): string => base_path($path), $paths))
            : $manifest->models(addApp: true);

        return collect($classes)
            ->when(
                !empty($except),
                fn (Collection $models): Collection => $models->reject(
                    fn (string $model): bool => in_array($model, $except)
                )
            )
            ->filter(fn (string $model): bool => $this->isPrunable($model))
            ->values();
    }
}
