<?php

namespace Modules\Blog\Hooks;

use Modules\Blog\Listeners\Events\ExplicitEvent;

class ExplicitListener
{
    public static int $handled = 0;

    public function handle(ExplicitEvent $event): void
    {
        self::$handled++;
    }
}
