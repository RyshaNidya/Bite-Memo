<?php

use App\Http\Controllers\ExportController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');
    
    Route::livewire('restaurants', 'pages::restaurants.index')->name('restaurants.index');
    Route::livewire('restaurants/create', 'pages::restaurants.form')->name('restaurants.create');
    Route::livewire('restaurants/{restaurant}', 'pages::restaurants.show')->name('restaurants.show');
    Route::livewire('restaurants/{restaurant}/edit', 'pages::restaurants.form')->name('restaurants.edit');
    
    Route::livewire('visits', 'pages::visits.index')->name('visits.index');
    Route::livewire('visits/create', 'pages::visits.form')->name('visits.create');
    Route::livewire('visits/{visit}', 'pages::visits.show')->name('visits.show');
    Route::livewire('visits/{visit}/edit', 'pages::visits.form')->name('visits.edit');
    
    Route::livewire('quick-log', 'pages::visits.quick')->name('visits.quick');
    Route::livewire('wishlist', 'pages::wishlist.index')->name('wishlist.index');

    Route::livewire('randomizer', 'pages::randomizer')->name('randomizer');

    Route::livewire('menus/favorites', 'pages::menus.favorites')->name('menus.favorites');

    Route::get('export/{type}', ExportController::class)->name('export');
    Route::livewire('data', 'pages::data.index')->name('data.index');
});

require __DIR__.'/settings.php';
