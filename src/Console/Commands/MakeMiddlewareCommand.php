<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Console\Commands;

use Keasy9\LaravelModules\Console\Commands\Traits\OverrideMakeCommandTrait;
use Illuminate\Routing\Console\MiddlewareMakeCommand;

/**
 * Команда make:middleware с выбором модуля.
 */
class MakeMiddlewareCommand extends MiddlewareMakeCommand
{
    use OverrideMakeCommandTrait;
}
