<?php

namespace Modules\Blog\Console\Commands;

use Illuminate\Console\Command;

class BlogCommand extends Command
{
    protected $signature = 'blog:hello {name=World}';

    protected $description = 'Blog greeting command';

    public function handle(): int
    {
        $this->line('Hello ' . $this->argument('name'));

        return self::SUCCESS;
    }
}
