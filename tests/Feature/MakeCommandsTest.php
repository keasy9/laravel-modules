<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Tests\Feature;

use Keasy9\LaravelModules\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class MakeCommandsTest extends TestCase
{
    protected function moduleFile(string $path): string
    {
        return self::$tempBasePath . '/modules/Shop/' . ltrim($path, '/');
    }

    protected function assertFileContains(string $path, string $needle): void
    {
        $this->assertFileExists($path);
        $this->assertStringContainsString($needle, file_get_contents($path));
    }

    public function test_make_model_creates_model_in_module_models_directory(): void
    {
        $this->artisan('make:model', ['name' => 'Product', '--module' => 'Shop'])->assertSuccessful();

        $path = $this->moduleFile('Models/Product.php');
        $this->assertFileContains($path, 'namespace Modules\\Shop\\Models;');
        $this->assertFileContains($path, 'class Product extends Model');
    }

    public function test_make_model_without_module_uses_app_when_selected_in_interactive_mode(): void
    {
        $this->artisan('make:model', ['name' => 'StandardModel'])
            ->expectsQuestion('Модуль', 'app')
            ->assertSuccessful();

        $path = self::$tempBasePath . '/app/Models/StandardModel.php';
        $this->assertFileContains($path, 'namespace App\\Models;');
        $this->assertFileContains($path, 'class StandardModel extends Model');
    }

    public function test_make_model_without_module_keeps_standard_behavior_in_non_interactive_mode(): void
    {
        $command = $this->app->make(\Keasy9\LaravelModules\Console\Commands\MakeModelCommand::class);
        $command->setLaravel($this->app);
        $directInput = new \Symfony\Component\Console\Input\ArrayInput(
            ['name' => 'NonInteractiveModel'],
            $command->getDefinition(),
        );
        $directInput->setInteractive(false);
        $this->assertSame(0, $command->run($directInput, new \Symfony\Component\Console\Output\NullOutput()));

        $path = self::$tempBasePath . '/app/Models/NonInteractiveModel.php';
        $this->assertFileContains($path, 'namespace App\\Models;');
    }

    public function test_make_model_with_app_module_keeps_standard_application_behavior(): void
    {
        $this->artisan('make:model', ['name' => 'AppModuleModel', '--module' => 'app'])->assertSuccessful();

        $path = self::$tempBasePath . '/app/Models/AppModuleModel.php';
        $this->assertFileContains($path, 'namespace App\\Models;');
    }

    public function test_make_model_interactively_asks_for_module(): void
    {
        $this->artisan('make:model', ['name' => 'InteractiveModel'])
            ->expectsQuestion('Модуль', 'Shop')
            ->assertSuccessful();

        $this->assertFileExists($this->moduleFile('Models/InteractiveModel.php'));
        $this->assertFileDoesNotExist(self::$tempBasePath . '/app/Models/InteractiveModel.php');
    }

    public function test_make_model_with_factory_creates_factory_in_module(): void
    {
        $this->artisan('make:model', ['name' => 'ArticleItem', '--factory' => true, '--module' => 'Shop'])
            ->assertSuccessful();

        $model = $this->moduleFile('Models/ArticleItem.php');
        $factory = $this->moduleFile('Database/Factories/ArticleItemFactory.php');

        $this->assertFileContains($model, '@use HasFactory<\\Modules\\Shop\\Database\\Factories\\ArticleItemFactory>');
        $this->assertFileContains($model, 'use Illuminate\\Database\\Eloquent\\Factories\\HasFactory;');
        $this->assertFileContains($factory, 'namespace Modules\\Shop\\Database\\Factories;');
        $this->assertFileContains($factory, 'use Modules\\Shop\\Models\\ArticleItem;');
        $this->assertFileContains($factory, 'class ArticleItemFactory extends Factory');
    }

    public function test_make_model_with_migration_creates_migration_in_module(): void
    {
        $this->artisan('make:model', ['name' => 'ShopOrder', '--migration' => true, '--module' => 'Shop'])
            ->assertSuccessful();

        $files = glob($this->moduleFile('Database/Migrations/*_create_shop_orders_table.php'));
        $this->assertCount(1, $files);
        $this->assertFileContains($files[0], "Schema::create('shop_orders'");
    }

    public function test_make_model_with_seed_creates_seeder_in_module(): void
    {
        $this->artisan('make:model', ['name' => 'ShopTag', '--seed' => true, '--module' => 'Shop'])
            ->assertSuccessful();

        $seeder = $this->moduleFile('Database/Seeders/ShopTagSeeder.php');
        $this->assertFileContains($seeder, 'namespace Modules\\Shop\\Database\\Seeders;');
        $this->assertFileContains($seeder, 'class ShopTagSeeder extends Seeder');
    }

    public function test_make_model_with_controller_creates_controller_in_module(): void
    {
        $this->artisan('make:model', ['name' => 'ShopComment', '--controller' => true, '--module' => 'Shop'])
            ->assertSuccessful();

        $controller = $this->moduleFile('Http/Controllers/ShopCommentController.php');
        $this->assertFileContains($controller, 'namespace Modules\\Shop\\Http\\Controllers;');
        $this->assertFileContains($controller, 'class ShopCommentController');
    }

    public function test_make_model_with_policy_creates_policy_in_module(): void
    {
        $this->artisan('make:model', ['name' => 'ShopVote', '--policy' => true, '--module' => 'Shop'])
            ->assertSuccessful();

        $policy = $this->moduleFile('Policies/ShopVotePolicy.php');
        $this->assertFileContains($policy, 'namespace Modules\\Shop\\Policies;');
        $this->assertFileContains($policy, 'use Modules\\Shop\\Models\\ShopVote;');
        $this->assertFileContains($policy, 'class ShopVotePolicy');
    }

    public function test_make_model_with_requests_creates_form_requests_in_module(): void
    {
        $this->artisan('make:model', ['name' => 'ShopRequestModel', '--requests' => true, '--module' => 'Shop'])
            ->assertSuccessful();

        $store = $this->moduleFile('Http/Requests/StoreShopRequestModelRequest.php');
        $update = $this->moduleFile('Http/Requests/UpdateShopRequestModelRequest.php');

        $this->assertFileContains($store, 'namespace Modules\\Shop\\Http\\Requests;');
        $this->assertFileContains($store, 'class StoreShopRequestModelRequest extends FormRequest');
        $this->assertFileContains($update, 'class UpdateShopRequestModelRequest extends FormRequest');
    }

    public function test_make_model_with_all_flag_creates_all_related_files_in_module(): void
    {
        $this->artisan('make:model', ['name' => 'ShopPost', '--all' => true, '--module' => 'Shop'])
            ->assertSuccessful();

        $model = $this->moduleFile('Models/ShopPost.php');
        $factory = $this->moduleFile('Database/Factories/ShopPostFactory.php');
        $migration = glob($this->moduleFile('Database/Migrations/*_create_shop_posts_table.php'));
        $seeder = $this->moduleFile('Database/Seeders/ShopPostSeeder.php');
        $controller = $this->moduleFile('Http/Controllers/ShopPostController.php');
        $policy = $this->moduleFile('Policies/ShopPostPolicy.php');
        $store = $this->moduleFile('Http/Requests/StoreShopPostRequest.php');
        $update = $this->moduleFile('Http/Requests/UpdateShopPostRequest.php');

        $this->assertFileContains($model, 'namespace Modules\\Shop\\Models;');
        $this->assertFileContains($model, '@use HasFactory<\\Modules\\Shop\\Database\\Factories\\ShopPostFactory>');
        $this->assertFileContains($factory, 'namespace Modules\\Shop\\Database\\Factories;');
        $this->assertCount(1, $migration);
        $this->assertFileContains($migration[0], "Schema::create('shop_posts'");
        $this->assertFileContains($seeder, 'namespace Modules\\Shop\\Database\\Seeders;');
        $this->assertFileContains($controller, 'namespace Modules\\Shop\\Http\\Controllers;');
        $this->assertFileContains($controller, 'use Modules\\Shop\\Models\\ShopPost;');
        $this->assertFileContains($controller, 'use Modules\\Shop\\Http\\Requests\\StoreShopPostRequest;');
        $this->assertFileContains($controller, 'use Modules\\Shop\\Http\\Requests\\UpdateShopPostRequest;');
        $this->assertFileContains($policy, 'namespace Modules\\Shop\\Policies;');
        $this->assertFileContains($policy, 'use Modules\\Shop\\Models\\ShopPost;');
        $this->assertFileContains($store, 'namespace Modules\\Shop\\Http\\Requests;');
        $this->assertFileContains($update, 'namespace Modules\\Shop\\Http\\Requests;');
    }

    public function test_make_component_creates_class_and_view_in_module(): void
    {
        $this->artisan('make:component', ['name' => 'AlertBox', '--module' => 'Shop'])->assertSuccessful();

        $class = $this->moduleFile('View/Components/AlertBox.php');
        $view = $this->moduleFile('resources/views/components/alert-box.blade.php');

        $this->assertFileContains($class, 'namespace Modules\\Shop\\View\\Components;');
        $this->assertFileContains($class, "view('shop::components.alert-box')");
        $this->assertFileExists($view);
    }

    public function test_make_component_inline_does_not_create_view(): void
    {
        $this->artisan('make:component', ['name' => 'InlineBadge', '--inline' => true, '--module' => 'Shop'])
            ->assertSuccessful();

        $class = $this->moduleFile('View/Components/InlineBadge.php');
        $this->assertFileContains($class, 'namespace Modules\\Shop\\View\\Components;');
        $this->assertFileDoesNotExist($this->moduleFile('resources/views/components/inline-badge.blade.php'));
    }

    public function test_make_component_view_only_creates_anonymous_view(): void
    {
        $this->artisan('make:component', ['name' => 'PlainBadge', '--view' => true, '--module' => 'Shop'])
            ->assertSuccessful();

        $this->assertFileDoesNotExist($this->moduleFile('View/Components/PlainBadge.php'));
        $this->assertFileExists($this->moduleFile('resources/views/components/plain-badge.blade.php'));
    }

    public function test_make_console_command_creates_command_in_module(): void
    {
        $this->artisan('make:command', [
            'name' => 'SyncShop',
            '--command' => 'shop:sync',
            '--module' => 'Shop',
        ])->assertSuccessful();

        $path = $this->moduleFile('Console/Commands/SyncShop.php');
        $this->assertFileContains($path, 'namespace Modules\\Shop\\Console\\Commands;');
        $this->assertFileContains($path, "#[Signature('shop:sync')]");
    }

    public function test_make_controller_creates_controller_and_requests_in_module(): void
    {
        $this->artisan('make:model', ['name' => 'ShopProduct', '--module' => 'Shop'])->assertSuccessful();

        $this->artisan('make:controller', [
            'name' => 'ShopProductController',
            '--model' => 'ShopProduct',
            '--resource' => true,
            '--requests' => true,
            '--module' => 'Shop',
        ])->assertSuccessful();

        $controller = $this->moduleFile('Http/Controllers/ShopProductController.php');
        $store = $this->moduleFile('Http/Requests/StoreShopProductRequest.php');
        $update = $this->moduleFile('Http/Requests/UpdateShopProductRequest.php');

        $this->assertFileContains($controller, 'namespace Modules\\Shop\\Http\\Controllers;');
        $this->assertFileContains($controller, 'use Modules\\Shop\\Models\\ShopProduct;');
        $this->assertFileContains($controller, 'use Modules\\Shop\\Http\\Requests\\StoreShopProductRequest;');
        $this->assertFileContains($controller, 'use Modules\\Shop\\Http\\Requests\\UpdateShopProductRequest;');
        $this->assertFileExists($store);
        $this->assertFileExists($update);
    }

    public function test_make_factory_creates_factory_in_module(): void
    {
        $this->artisan('make:factory', [
            'name' => 'ShopProductFactory',
            '--model' => 'ShopProduct',
            '--module' => 'Shop',
        ])->assertSuccessful();

        $path = $this->moduleFile('Database/Factories/ShopProductFactory.php');
        $this->assertFileContains($path, 'namespace Modules\\Shop\\Database\\Factories;');
        $this->assertFileContains($path, 'use Modules\\Shop\\Models\\ShopProduct;');
        $this->assertFileContains($path, 'class ShopProductFactory extends Factory');
    }

    public function test_make_job_creates_job_in_module(): void
    {
        $this->artisan('make:job', ['name' => 'ProcessShopOrder', '--module' => 'Shop'])->assertSuccessful();

        $path = $this->moduleFile('Jobs/ProcessShopOrder.php');
        $this->assertFileContains($path, 'namespace Modules\\Shop\\Jobs;');
        $this->assertFileContains($path, 'class ProcessShopOrder');
    }

    public function test_make_listener_creates_listener_in_module(): void
    {
        $this->artisan('make:listener', [
            'name' => 'SendShopNotification',
            '--event' => '\\Modules\\Shop\\Events\\ShopOrderPlaced',
            '--module' => 'Shop',
        ])->assertSuccessful();

        $path = $this->moduleFile('Listeners/SendShopNotification.php');
        $this->assertFileContains($path, 'namespace Modules\\Shop\\Listeners;');
        $this->assertFileContains($path, 'use Modules\\Shop\\Events\\ShopOrderPlaced;');
        $this->assertFileContains($path, 'class SendShopNotification');
    }

    #[DataProvider('mailModes')]
    public function test_make_mail_creates_mailable_and_view_in_module(string $name, string $option, string $view): void
    {
        $arguments = ['name' => $name, '--module' => 'Shop', '--' . $option => $view];

        $this->artisan('make:mail', $arguments)->assertSuccessful();

        $class = $this->moduleFile("Mail/{$name}.php");
        $viewPath = $this->moduleFile('resources/views/' . str_replace('.', '/', $view) . '.blade.php');

        $this->assertFileContains($class, 'namespace Modules\\Shop\\Mail;');
        $this->assertFileContains($class, 'shop::' . $view);
        $this->assertFileExists($viewPath);
    }

    public static function mailModes(): array
    {
        return [
            'view' => ['ShopWelcomeMail', 'view', 'emails.welcome'],
            'markdown' => ['ShopDigestMail', 'markdown', 'emails.digest'],
        ];
    }

    public function test_make_middleware_creates_middleware_in_module(): void
    {
        $this->artisan('make:middleware', ['name' => 'CheckShopAccess', '--module' => 'Shop'])->assertSuccessful();

        $path = $this->moduleFile('Http/Middleware/CheckShopAccess.php');
        $this->assertFileContains($path, 'namespace Modules\\Shop\\Http\\Middleware;');
        $this->assertFileContains($path, 'class CheckShopAccess');
    }

    public function test_make_migration_creates_migration_in_module(): void
    {
        $this->artisan('make:migration', [
            'name' => 'create_shop_categories_table',
            '--create' => 'shop_categories',
            '--module' => 'Shop',
        ])->assertSuccessful();

        $files = glob($this->moduleFile('Database/Migrations/*_create_shop_categories_table.php'));
        $this->assertCount(1, $files);
        $this->assertFileContains($files[0], "Schema::create('shop_categories'");
    }

    public function test_make_migration_respects_explicit_path_option_over_module(): void
    {
        $this->artisan('make:migration', [
            'name' => 'create_custom_table',
            '--create' => 'custom_table',
            '--path' => 'database/migrations',
            '--module' => 'Shop',
        ])->assertSuccessful();

        $files = glob(self::$tempBasePath . '/database/migrations/*_create_custom_table.php');
        $this->assertCount(1, $files);
        $this->assertSame([], glob($this->moduleFile('Database/Migrations/*_create_custom_table.php')));
    }

    public function test_make_policy_creates_policy_in_module(): void
    {
        $this->artisan('make:policy', [
            'name' => 'ShopItemPolicy',
            '--model' => 'ShopItem',
            '--module' => 'Shop',
        ])->assertSuccessful();

        $path = $this->moduleFile('Policies/ShopItemPolicy.php');
        $this->assertFileContains($path, 'namespace Modules\\Shop\\Policies;');
        $this->assertFileContains($path, 'use Modules\\Shop\\Models\\ShopItem;');
        $this->assertFileContains($path, 'class ShopItemPolicy');
    }

    public function test_make_request_creates_request_in_module(): void
    {
        $this->artisan('make:request', ['name' => 'StoreShopOrderRequest', '--module' => 'Shop'])
            ->assertSuccessful();

        $path = $this->moduleFile('Http/Requests/StoreShopOrderRequest.php');
        $this->assertFileContains($path, 'namespace Modules\\Shop\\Http\\Requests;');
        $this->assertFileContains($path, 'class StoreShopOrderRequest extends FormRequest');
    }

    public function test_make_resource_creates_resource_in_module(): void
    {
        $this->artisan('make:resource', ['name' => 'ShopOrderResource', '--module' => 'Shop'])
            ->assertSuccessful();

        $path = $this->moduleFile('Http/Resources/ShopOrderResource.php');
        $this->assertFileContains($path, 'namespace Modules\\Shop\\Http\\Resources;');
        $this->assertFileContains($path, 'class ShopOrderResource extends JsonResource');
    }

    public function test_make_resource_collection_creates_collection_in_module(): void
    {
        $this->artisan('make:resource', [
            'name' => 'ShopOrderCollection',
            '--collection' => true,
            '--module' => 'Shop',
        ])->assertSuccessful();

        $path = $this->moduleFile('Http/Resources/ShopOrderCollection.php');
        $this->assertFileContains($path, 'namespace Modules\\Shop\\Http\\Resources;');
        $this->assertFileContains($path, 'class ShopOrderCollection extends ResourceCollection');
    }

    public function test_make_seeder_creates_seeder_in_module(): void
    {
        $this->artisan('make:seeder', ['name' => 'ShopSeeder', '--module' => 'Shop'])->assertSuccessful();

        $path = $this->moduleFile('Database/Seeders/ShopSeeder.php');
        $this->assertFileContains($path, 'namespace Modules\\Shop\\Database\\Seeders;');
        $this->assertFileContains($path, 'class ShopSeeder extends Seeder');
    }

    public function test_make_command_rejects_unknown_module(): void
    {
        $this->artisan('make:model', ['name' => 'UnknownModuleModel', '--module' => 'Unknown'])
            ->assertFailed();

        $this->assertFileDoesNotExist($this->moduleFile('Models/UnknownModuleModel.php'));
        $this->assertFileDoesNotExist(self::$tempBasePath . '/app/Models/UnknownModuleModel.php');
    }
}
