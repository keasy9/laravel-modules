<?php

namespace Modules\Blog\Listeners;

use Modules\Blog\Listeners\Events\InvokableEvent;

class DiscoveredInvokableListener
{
    public static int $handled = 0;

    public function __invoke(InvokableEvent $event): void
    {
        self::$handled++;
    }
}
