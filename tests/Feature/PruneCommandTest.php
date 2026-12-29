<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Tests\Feature;

use Illuminate\Support\Collection;
use InvalidArgumentException;
use Keasy9\LaravelModules\Console\Commands\PruneCommand;
use Keasy9\LaravelModules\Tests\TestCase;
use Modules\Blog\Models\Post;
use Modules\Blog\Models\PrunablePost;
use Symfony\Component\Console\Input\ArrayInput;

class PruneCommandProbe extends PruneCommand
{
    /**
     * @return Collection<int, class-string<\Illuminate\Database\Eloquent\Model>>
     */
    public function collectModels(array $options = []): Collection
    {
        $this->laravel = app();
        $this->input = new ArrayInput($options, $this->getDefinition());

        return $this->models();
    }
}

class PruneCommandTest extends TestCase
{
    public function test_it_finds_prunable_models_from_modules(): void
    {
        $models = (new PruneCommandProbe())->collectModels();

        $this->assertSame([PrunablePost::class], $models->all());
    }

    public function test_it_excludes_models_with_except_option(): void
    {
        $models = (new PruneCommandProbe())->collectModels([
            '--except' => [PrunablePost::class],
        ]);

        $this->assertSame([], $models->all());
    }

    public function test_it_uses_explicit_model_option_and_filters_unknown_classes(): void
    {
        $models = (new PruneCommandProbe())->collectModels([
            '--model' => [Post::class, PrunablePost::class, 'Modules\\Blog\\Models\\Unknown'],
        ]);

        $this->assertSame([Post::class, PrunablePost::class], $models->all());
    }

    public function test_it_throws_when_model_and_except_are_combined(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The --model and --except options cannot be combined.');

        (new PruneCommandProbe())->collectModels([
            '--model' => [Post::class],
            '--except' => [PrunablePost::class],
        ]);
    }

    public function test_it_discovers_models_from_path_option(): void
    {
        $models = (new PruneCommandProbe())->collectModels([
            '--path' => ['modules/Blog/Models'],
        ]);

        $this->assertSame([PrunablePost::class], $models->all());
    }

    public function test_it_returns_empty_collection_for_path_without_prunable_models(): void
    {
        $models = (new PruneCommandProbe())->collectModels([
            '--path' => ['app/Models'],
        ]);

        $this->assertSame([], $models->all());
    }

    public function test_model_prune_command_runs_with_module_model_option(): void
    {
        $this->artisan('model:prune', ['--model' => [Post::class]])
            ->expectsOutputToContain('No prunable [Modules\\Blog\\Models\\Post] records found.')
            ->assertSuccessful();
    }
}
