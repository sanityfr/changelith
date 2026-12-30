<?php

use App\Http\Controllers\Comparisons\ComparisonConfigureController;
use App\Http\Controllers\Comparisons\ComparisonController;
use App\Http\Controllers\Comparisons\ComparisonUploadController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route(Auth::check() ? 'dashboard' : 'login');
})->name('home');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::controller(ComparisonUploadController::class)->group(function () {
        Route::get('comparisons/create', 'create')->name('comparisons.create');
        Route::post('comparisons', 'store')->name('comparisons.store');
    });
    Route::controller(ComparisonConfigureController::class)->group(function () {
        Route::get('comparisons/configure', 'show')->name('comparisons.configure');
        Route::post('comparisons/run', 'store')->name('comparisons.run');
    });
    Route::controller(ComparisonController::class)->group(function () {
        Route::get('comparisons', 'index')->name('comparisons.index');
        Route::get('comparisons/{comparison}', 'show')->name('comparisons.show');
        Route::post('comparisons/{comparison}/retry', 'retry')->name('comparisons.retry');
        Route::delete('comparisons/{comparison}', 'destroy')->name('comparisons.destroy');
        Route::get('comparisons/{comparison}/export', 'export')->name('comparisons.export');
    });
});

require __DIR__.'/auth.php';
