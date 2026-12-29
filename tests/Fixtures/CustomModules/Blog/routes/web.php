<?php

use Illuminate\Support\Facades\Route;

Route::get('/custom-blog', static fn (): string => 'custom')->name('custom.blog');
