<?php

namespace Modules\Blog\Hooks;

use Illuminate\Events\Dispatcher;
use Modules\Blog\Listeners\Events\SubscriberEvent;

class BlogSubscriber
{
    public static int $handled = 0;

    public function subscribe(Dispatcher $events): array
    {
        $events->listen(SubscriberEvent::class, [$this, 'handle']);

        return [];
    }

    public function handle(SubscriberEvent $event): void
    {
        self::$handled++;
    }
}
