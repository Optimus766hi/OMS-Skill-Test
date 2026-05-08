<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\OrderWebController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return redirect()->route('orders.index');
});

Route::prefix('orders')->name('orders.')->group(function () {
    Route::get('/', [OrderWebController::class, 'index'])->name('index');
    Route::get('/{id}', [OrderWebController::class, 'show'])->name('show');
    Route::put('/{id}/status', [OrderWebController::class, 'updateStatus'])->name('updateStatus');
    Route::delete('/{id}', [OrderWebController::class, 'destroy'])->name('destroy');
});
