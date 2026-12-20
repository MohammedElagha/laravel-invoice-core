<?php

use Illuminate\Support\Facades\Route;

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

// Health check (used by CI/CD after deploy and by uptime monitors)
Route::get('/health', \App\Http\Controllers\HealthController::class)->name('health');

// Ops monitoring (public, no login)
Route::prefix('monitor')->group(function () {
    Route::redirect('/', '/monitor/app');
    Route::get('/app', [\App\Http\Controllers\Monitor\AppMonitorController::class, 'index'])->name('monitor.app');
    Route::get('/app/data', [\App\Http\Controllers\Monitor\AppMonitorController::class, 'data'])->name('monitor.app.data');
    Route::get('/server', [\App\Http\Controllers\Monitor\ServerMonitorController::class, 'index'])->name('monitor.server');
    Route::get('/aiops', [\App\Http\Controllers\Monitor\AiOpsController::class, 'index'])->name('monitor.aiops');
    Route::get('/aiops/data', [\App\Http\Controllers\Monitor\AiOpsController::class, 'data'])->name('monitor.aiops.data');
    Route::get('/server/data', [\App\Http\Controllers\Monitor\ServerMonitorController::class, 'data'])->name('monitor.server.data');
});

// Get all items
Route::post('/items', [
    \App\Http\Controllers\ItemController::class,
    "store"
])->name("items.store");

Route::get('/items', [
    \App\Http\Controllers\ItemController::class,
    "index"
])->name("items.index");

Route::get('/items/create', [
    \App\Http\Controllers\ItemController::class,
    "create"
])->name("items.create");

Route::get('/items/{id}', [
    \App\Http\Controllers\ItemController::class,
    "show"
])->name("items.show");

Route::post('/items/{id}', [
    \App\Http\Controllers\ItemController::class,
    "save"
])->name("items.save");

Route::delete('/items/{id}', [
    \App\Http\Controllers\ItemController::class,
    "destroy"
])->name("items.destroy");

Route::get('/items/{id}/edit', [
    \App\Http\Controllers\ItemController::class,
    "edit"
])->name("items.edit");


Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

Auth::routes();
