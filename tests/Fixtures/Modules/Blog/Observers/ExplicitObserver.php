<?php

namespace Modules\Blog\Observers;

use Modules\Blog\Models\ExplicitObservedModel;

class ExplicitObserver
{
    public static int $created = 0;

    public function created(ExplicitObservedModel $model): void
    {
        self::$created++;
    }
}
