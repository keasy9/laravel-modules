<?php

namespace Modules\Blog\Hooks;

use Modules\Blog\Listeners\Events\ExplicitEventTwo;

class ExplicitListenerTwo
{
    public static int $handled = 0;

    public function handle(ExplicitEventTwo $event): void
    {
        self::$handled++;
    }
}
