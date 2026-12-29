<?php

namespace Modules\Blog\Observers;

use Modules\Blog\Models\Post;

class PostObserver
{
    public static int $created = 0;

    public function created(Post $post): void
    {
        self::$created++;
    }
}
