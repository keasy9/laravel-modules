<?php

namespace Modules\Blog\Listeners;

use Modules\Blog\Listeners\Events\AbstractEvent;

abstract class AbstractListener
{
    public function handle(AbstractEvent $event): void
    {
    }
}
