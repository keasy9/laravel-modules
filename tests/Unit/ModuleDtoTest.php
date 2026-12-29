<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Tests\Unit;

use Keasy9\LaravelModules\Dto\Module;
use Keasy9\LaravelModules\Tests\TestCase;

class ModuleDtoTest extends TestCase
{
    public function test_it_stores_module_data(): void
    {
        $module = new Module('Blog', 'modules/Blog', 'Modules\\Blog\\');

        $this->assertSame('Blog', $module->name);
        $this->assertSame('modules/Blog', $module->path);
        $this->assertSame('Modules\\Blog\\', $module->namespace);
    }

    public function test_it_builds_app_pseudo_module_from_application_settings(): void
    {
        $module = Module::app();

        $this->assertSame('app', $module->name);
        $this->assertSame('app', $module->path);
        $this->assertSame('App\\', $module->namespace);
    }
}
