<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Tests\Feature;

use Illuminate\Database\Eloquent\Factories\Factory;
use Keasy9\LaravelModules\Tests\TestCase;
use Modules\Blog\Database\Factories\PostFactory;
use Modules\Blog\Models\Post;
use Modules\Blog\Models\PrunablePost;

class FactoryResolverTest extends TestCase
{
    public function test_module_model_factory_is_resolved_in_module_database_factories(): void
    {
        $this->assertSame(PostFactory::class, Factory::resolveFactoryName(Post::class));
        $this->assertInstanceOf(PostFactory::class, Post::factory());
    }

    public function test_nested_module_model_factory_is_resolved_preserving_subnamespace(): void
    {
        $this->assertSame(
            'Modules\\Blog\\Database\\Factories\\Nested\\NestedModelFactory',
            Factory::resolveFactoryName('Modules\\Blog\\Models\\Nested\\NestedModel'),
        );
    }

    public function test_module_model_without_models_segment_is_resolved(): void
    {
        $this->assertSame(
            'Modules\\Blog\\Database\\Factories\\SomethingFactory',
            Factory::resolveFactoryName('Modules\\Blog\\Something'),
        );
    }

    public function test_application_models_keep_standard_factory_resolution(): void
    {
        $this->assertSame(
            'Database\\Factories\\ArticleFactory',
            Factory::resolveFactoryName(\App\Models\Article::class),
        );
        $this->assertSame(
            'Database\\Factories\\ArticleFactory',
            Factory::resolveFactoryName('App\\Article'),
        );
    }

    public function test_non_module_model_factory_can_be_resolved_for_module_namespace_prefix_only(): void
    {
        // A model whose name merely starts with the module namespace string but is not a module class
        // still goes through the module branch by design.
        $this->assertSame(
            'Modules\\Blog\\Database\\Factories\\PrunablePostFactory',
            Factory::resolveFactoryName(PrunablePost::class),
        );
    }
}
