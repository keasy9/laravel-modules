<?php

namespace Modules\Blog\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

class PrunablePost extends Model
{
    use MassPrunable;

    protected $table = 'prunable_posts';

    public function prunable(): Builder
    {
        return static::query()->where('id', '<', 0);
    }
}
