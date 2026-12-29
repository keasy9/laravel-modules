<?php

namespace Modules\Blog\Listeners;

use Modules\Blog\Listeners\Events\IgnoredMethodEvent;

class IgnoredMethodListener
{
    public function someOtherMethod(IgnoredMethodEvent $event): void
    {
    }
}
