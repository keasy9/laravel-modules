<?php

use Illuminate\Support\Facades\Route;

Route::get('/blog-api', static fn (): string => 'api')->name('blog.api');
