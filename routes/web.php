<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');

    Route::livewire('courses', 'pages::courses.index')->name('courses.index');
    Route::livewire('courses/{course}', 'pages::courses.show')->name('courses.show');
    Route::livewire('courses/{course}/lessons/{lesson}', 'pages::courses.lessons.show')->name('lessons.show');

    Route::livewire('my-learning', 'pages::learning.index')->name('learning.index');

    Route::livewire('teach/courses', 'pages::teach.courses.index')->name('teach.courses.index');
    Route::livewire('teach/courses/create', 'pages::teach.courses.create')->name('teach.courses.create');
    Route::livewire('teach/courses/{course}/edit', 'pages::teach.courses.edit')->name('teach.courses.edit');
    Route::livewire('teach/courses/{course}/lessons', 'pages::teach.courses.lessons.index')->name('teach.courses.lessons.index');
    Route::livewire('teach/courses/{course}/lessons/create', 'pages::teach.courses.lessons.create')->name('teach.courses.lessons.create');

    Route::livewire('admin', 'pages::admin.index')->name('admin.index');
    Route::livewire('admin/users', 'pages::admin.users.index')->name('admin.users.index');
    Route::livewire('admin/courses', 'pages::admin.courses.index')->name('admin.courses.index');
});

require __DIR__.'/settings.php';
