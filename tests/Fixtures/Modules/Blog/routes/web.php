<?php

use Illuminate\Support\Facades\Route;

Route::get('/blog-web', static fn (): string => 'web')->name('blog.web');
