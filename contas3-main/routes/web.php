<?php

use App\Http\Middleware\CheckPendingForcedLogout;
use App\Http\Middleware\EnsureIsAdmin;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('welcome');

Route::middleware(['auth', 'verified', CheckPendingForcedLogout::class])->group(function () {
    Route::livewire('home', 'pages::home')->name('home');
    Route::livewire('year', 'pages::year')->name('year');
    Route::livewire('about', 'pages::about')->name('about');
    Route::livewire('transactions', 'pages::transactions')->name('transactions');
    Route::livewire('transactions/add', 'pages::transactions.add')->name('transactions.add');
    Route::livewire('transactions/import', 'pages::transactions.import')->name('transactions.import');
    Route::livewire('transactions/{id}', 'pages::transactions.edit')->name('transactions.edit');
    Route::livewire('accounts', 'pages::accounts')->name('accounts');
    Route::livewire('accounts/add', 'pages::accounts.add')->name('accounts.add');
    Route::livewire('accounts/{id}', 'pages::accounts.edit')->name('accounts.edit');
    Route::livewire('schedulers/add', 'pages::schedulers.add')->name('schedulers.add');
    Route::livewire('schedulers/{signature}/{date}', 'pages::schedulers.edit')->name('schedulers.edit');
    Route::livewire('plannings/add', 'pages::plannings.add')->name('plannings.add');
    Route::livewire('plannings/{signature}/{date}', 'pages::plannings.edit')->name('plannings.edit');
    Route::livewire('families', 'pages::families')->name('families');
    Route::livewire('families/add', 'pages::families.add')->name('families.add');
    Route::livewire('families/{id}', 'pages::families.edit')->name('families.edit');

    Route::middleware([EnsureIsAdmin::class])->group(function () {
        Route::livewire('backup', 'pages::administration.backup')->name('administration.backup');
        Route::livewire('users', 'pages::administration.users')->name('administration.users');
        Route::livewire('users/add', 'pages::administration.users.add')->name('administration.users.add');
        Route::livewire('users/{id}', 'pages::administration.users.edit')->name('administration.users.edit');
    });
});

require __DIR__.'/settings.php';
