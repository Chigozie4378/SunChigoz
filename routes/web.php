<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::domain(config('sunchigoz.storefront_host'))->group(function (): void {
    Route::get('/', fn () => view('foundation', ['entry' => 'Storefront']))->name('storefront.home');
});

Route::domain(config('sunchigoz.inventory_host'))->group(function (): void {
    Route::get('/', fn () => view('foundation', ['entry' => 'Management portal']))->name('management.home');
});
