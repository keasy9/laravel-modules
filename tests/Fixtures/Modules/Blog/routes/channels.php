<?php

use Illuminate\Support\Facades\Broadcast;

$GLOBALS['blog_channels_loaded'] = true;

Broadcast::channel('blog.{id}', static fn ($user, $id): bool => true);
