<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Tests\Feature;

use Illuminate\Support\Facades\Route;
use Keasy9\LaravelModules\Tests\TestCase;

class RouteCacheTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        $app->instance('routes.cached', true);
    }

    public function test_module_routes_are_not_loaded_when_routes_are_cached_but_channels_are_loaded(): void
    {
        $this->assertFalse(Route::has('blog.web'));
        $this->assertFalse(Route::has('blog.api'));
        $this->assertTrue($GLOBALS['blog_channels_loaded'] ?? false);
    }
}
