<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Console\Commands;

use Illuminate\Routing\Console\ControllerMakeCommand;
use Keasy9\LaravelModules\Console\Commands\Traits\OverrideMakeCommandTrait;

/**
 * Команда make:controller с выбором модуля.
 */
class MakeControllerCommand extends ControllerMakeCommand
{
    use OverrideMakeCommandTrait;

    /**
     * Генерирует form request'ы для контроллера в выбранном модуле.
     *
     * @param string $modelClass
     * @param string $storeRequestClass
     * @param string $updateRequestClass
     * @return array{0: string, 1: string}
     */
    protected function generateFormRequests($modelClass, $storeRequestClass, $updateRequestClass): array
    {
        $storeRequestClass = 'Store' . class_basename($modelClass) . 'Request';

        $this->call('make:request', [
            'name' => $storeRequestClass,
            '--module' => $this->moduleForSubcommand(),
        ]);

        $updateRequestClass = 'Update' . class_basename($modelClass) . 'Request';

        $this->call('make:request', [
            'name' => $updateRequestClass,
            '--module' => $this->moduleForSubcommand(),
        ]);

        return [$storeRequestClass, $updateRequestClass];
    }

    /**
     * Подставляет namespace form request'ов выбранного модуля в заглушку контроллера.
     *
     * @param array<string, string> $replace
     * @param string $modelClass
     * @return array<string, string>
     */
    protected function buildFormRequestReplacements(array $replace, $modelClass): array
    {
        $replace = parent::buildFormRequestReplacements($replace, $modelClass);

        if (!$this->module) {
            return $replace;
        }

        $moduleRequestsNamespace = trim($this->rootNamespace(), '\\') . '\\Http\\Requests';

        return array_map(
            static fn (mixed $value): mixed => is_string($value)
                ? str_replace('App\\Http\\Requests', $moduleRequestsNamespace, $value)
                : $value,
            $replace,
        );
    }
}
