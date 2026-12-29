<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Dto;

/**
 * Описание модуля: имя, относительный путь и namespace.
 */
final readonly class Module
{
    /**
     * Создаёт DTO модуля.
     */
    public function __construct(
        /**
         * Название модуля.
         */
        public string $name,
        /**
         * Относительный путь к модулю от корня приложения.
         */
        public string $path,
        /**
         * Корневой namespace модуля.
         */
        public string $namespace,
    ) {
    }

    /**
     * Создаёт псевдомодуль приложения.
     *
     * Путь и namespace берутся из фактических настроек приложения, поэтому
     * DTO корректен и для приложений с нестандартным app-путём/namespace.
     */
    public static function app(): self
    {
        $basePath = rtrim(str_replace('\\', '/', (string) base_path()), '/');
        $appPath = str_replace('\\', '/', (string) app()->path());

        $path = str_starts_with($appPath, $basePath . '/')
            ? trim(substr($appPath, strlen($basePath) + 1), '/')
            : 'app';

        return new self(
            name: 'app',
            path: $path === '' ? 'app' : $path,
            namespace: rtrim((string) app()->getNamespace(), '\\') . '\\',
        );
    }
}
