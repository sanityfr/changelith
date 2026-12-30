<?php

use App\Http\Controllers\Comparisons\ComparisonConfigureController;
use App\Http\Controllers\Comparisons\ComparisonController;
use App\Http\Controllers\Comparisons\ComparisonUploadController;
use App\Http\Controllers\Comparisons\SharedComparisonController;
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

/*
 * The public read-only share link (G6). Deliberately outside the `auth` group:
 * anyone holding the unguessable token can view the results and download the
 * CSV without an account. A bad or revoked token is a 404.
 */
Route::controller(SharedComparisonController::class)->group(function () {
    Route::get('share/{token}', 'show')->name('comparisons.shared');
    Route::get('share/{token}/export', 'export')->name('comparisons.shared.export');
});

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
        Route::post('comparisons/{comparison}/share', 'share')->name('comparisons.share');
        Route::delete('comparisons/{comparison}/share', 'unshare')->name('comparisons.unshare');
    });
});

require __DIR__.'/auth.php';
