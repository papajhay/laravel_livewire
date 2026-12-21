<?php

use App\Livewire\TaskList;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/tasks', TaskList::class);
Route::get('/todo', TaskList::class);
