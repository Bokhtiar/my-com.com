<?php

use Illuminate\Support\Facades\Route;

/*
| Main platform site (e.g. lavirax.com). Loaded in bootstrap/app.php with:
|   domain config('lavirax.domain'), name "platform.", middleware "web".
| Landing, signup and the super admin panel come here in later steps.
*/

Route::view('/', 'platform.home')->name('home');
