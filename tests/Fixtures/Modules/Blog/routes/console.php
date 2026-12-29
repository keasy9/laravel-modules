<?php

use Illuminate\Support\Facades\Artisan;

$GLOBALS['blog_console_route_loaded'] = true;

Artisan::command('blog:route-command', function (): void {
    $this->line('Console route command');
});
