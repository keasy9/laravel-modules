<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Keasy9\LaravelModules\Tests\TestCase;
use Modules\Blog\Listeners\DiscoveredHandleListener;
use Modules\Blog\Listeners\DiscoveredInvokableListener;
use Modules\Blog\Listeners\DisabledListener;
use Modules\Blog\Listeners\Events\AbstractEvent;
use Modules\Blog\Listeners\Events\DisabledEvent;
use Modules\Blog\Listeners\Events\IgnoredMethodEvent;
use Modules\Blog\Listeners\Events\InvokableEvent;
use Modules\Blog\Listeners\Events\UserRegistered;
use Modules\Blog\Models\Post;
use Modules\Blog\Observers\PostObserver;
use Modules\Blog\Providers\ModuleServiceProvider;

class BaseModuleProviderTest extends TestCase
{
    public function test_module_configs_are_merged_under_file_names(): void
    {
        $this->assertSame('Blog Config', config('blog.name'));
        $this->assertTrue(config('blog.nested.enabled'));
        $this->assertSame('bar', config('extra.foo'));
    }

    public function test_module_migrations_are_loaded_and_runnable(): void
    {
        $expectedPath = self::$tempBasePath . '/modules/Blog/Database/Migrations';

        $this->assertContains($expectedPath, $this->app['migrator']->paths());

        $this->artisan('migrate')->assertSuccessful();
        $this->assertTrue(Schema::hasTable('blog_posts'));
    }

    public function test_module_views_are_registered_with_kebab_namespace(): void
    {
        $this->assertTrue(View::exists('blog::index'));
        $this->assertSame(
            'Blog index World',
            trim(view('blog::index', ['name' => 'World'])->render()),
        );
    }

    public function test_module_php_translations_are_registered_with_kebab_namespace(): void
    {
        $this->app->setLocale('en');

        $this->assertSame('Hello from Blog', __('blog::messages.hello'));
    }

    public function test_module_json_translations_are_registered(): void
    {
        $this->app->setLocale('en');

        $this->assertSame('Blog JSON', __('Hello JSON'));
    }

    public function test_class_and_anonymous_blade_components_are_registered(): void
    {
        $classComponent = Blade::render('<x-blog::alert message="Hi there" />');
        $this->assertStringContainsString('<div class="alert">Hi there</div>', $classComponent);

        $anonymousComponent = Blade::render('<x-blog::button>Click me</x-blog::button>');
        $this->assertStringContainsString('<button>Click me</button>', $anonymousComponent);
    }

    public function test_discovered_handle_and_invokable_listeners_are_registered(): void
    {
        Event::dispatch(new UserRegistered());
        Event::dispatch(new InvokableEvent());

        $this->assertSame(1, DiscoveredHandleListener::$handled);
        $this->assertSame(1, DiscoveredHandleListener::$handledAgain);
        $this->assertSame(1, DiscoveredInvokableListener::$handled);
    }

    public function test_disabled_abstract_and_invalid_listeners_are_skipped(): void
    {
        Event::dispatch(new DisabledEvent());

        $this->assertSame(0, DisabledListener::$handled);
        $this->assertFalse(Event::hasListeners(DisabledEvent::class));
        $this->assertFalse(Event::hasListeners(AbstractEvent::class));
        $this->assertFalse(Event::hasListeners(IgnoredMethodEvent::class));
    }

    public function test_convention_observers_are_discovered_for_models(): void
    {
        $event = 'eloquent.created: ' . Post::class;

        $this->assertTrue(Event::hasListeners($event));

        Event::dispatch($event, [new Post()]);

        $this->assertSame(1, PostObserver::$created);
    }

    public function test_web_and_api_routes_are_loaded_with_standard_middleware_and_prefix(): void
    {
        $routes = $this->app['router']->getRoutes();

        $web = $routes->getByName('blog.web');
        $this->assertNotNull($web);
        $this->assertSame('blog-web', $web->uri());
        $this->assertContains('web', $web->gatherMiddleware());

        $api = $routes->getByName('blog.api');
        $this->assertNotNull($api);
        $this->assertSame('api/blog-api', $api->uri());
        $this->assertContains('api', $api->gatherMiddleware());

        $this->get('/blog-web')->assertOk()->assertSee('web');
        $this->get('/api/blog-api')->assertOk()->assertSee('api');
    }

    public function test_channels_file_is_loaded(): void
    {
        $this->assertTrue($GLOBALS['blog_channels_loaded'] ?? false);
    }

    public function test_console_commands_are_discovered_and_registered_in_console(): void
    {
        $this->artisan('blog:hello', ['name' => 'Tester'])
            ->expectsOutput('Hello Tester')
            ->assertSuccessful();
    }

    public function test_console_route_file_is_loaded_and_registers_command(): void
    {
        $this->assertTrue($GLOBALS['blog_console_route_loaded'] ?? false);

        $this->artisan('blog:route-command')
            ->expectsOutput('Console route command')
            ->assertSuccessful();
    }
}
