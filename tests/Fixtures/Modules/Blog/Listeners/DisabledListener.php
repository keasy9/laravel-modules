<?php

namespace Modules\Blog\Listeners;

use Illuminate\Contracts\Events\ShouldBeDiscovered;
use Modules\Blog\Listeners\Events\DisabledEvent;

class DisabledListener implements ShouldBeDiscovered
{
    public static int $handled = 0;

    public static function shouldBeDiscovered(): bool
    {
        return false;
    }

    public function handle(DisabledEvent $event): void
    {
        self::$handled++;
    }
}
