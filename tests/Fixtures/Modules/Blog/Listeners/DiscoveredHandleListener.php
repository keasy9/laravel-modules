<?php

namespace Modules\Blog\Listeners;

use Modules\Blog\Listeners\Events\UserRegistered;

class DiscoveredHandleListener
{
    public static int $handled = 0;

    public static int $handledAgain = 0;

    public function handle(UserRegistered $event): void
    {
        self::$handled++;
    }

    public function handleAgain(UserRegistered $event): void
    {
        self::$handledAgain++;
    }
}
