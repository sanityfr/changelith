<?php

use App\Http\Controllers\Comparisons\ComparisonConfigureController;
use App\Http\Controllers\Comparisons\ComparisonExportController;
use App\Http\Controllers\Comparisons\ComparisonShowController;
use App\Http\Controllers\Comparisons\ComparisonUploadController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Changelith sends visitors straight to the product: authenticated users land
| on the dashboard, everyone else is sent to the login screen.
|
*/

Route::get('/', function () {
    return redirect()->route(Auth::check() ? 'dashboard' : 'login');
})->name('home');

Route::middleware('auth')->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    // The comparison wizard. Step 1 stages two uploads (no database row yet);
    // step 2 configures the staged pair; step 3 runs it and shows the result.
    Route::controller(ComparisonUploadController::class)->group(function () {
        Route::get('comparisons/create', 'create')->name('comparisons.create');
        Route::post('comparisons', 'store')->name('comparisons.store');
    });

    Route::controller(ComparisonConfigureController::class)->group(function () {
        Route::get('comparisons/configure', 'show')->name('comparisons.configure');
        Route::post('comparisons/run', 'store')->name('comparisons.run');
    });

    // Static "comparisons/..." routes are declared above so the {comparison}
    // binding below never swallows them.
    Route::get('comparisons/{comparison}', ComparisonShowController::class)->name('comparisons.show');
    Route::get('comparisons/{comparison}/export', ComparisonExportController::class)->name('comparisons.export');
});

require __DIR__.'/auth.php';
