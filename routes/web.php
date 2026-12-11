<?php

use App\Http\Controllers as C;
use App\Http\Middleware\NoCache;
use App\Http\Middleware\OwnsEvent;
use Illuminate\Support\Facades\Route;

Route::get('/', [C\AuthController::class, 'form'])->middleware('guest')->name('login');
Route::post('/login', [C\AuthController::class, 'login'])->middleware('throttle:20,1');

Route::middleware(['auth', NoCache::class, OwnsEvent::class])->group(function () {
    Route::post('/logout', [C\AuthController::class, 'logout'])->name('logout');
    Route::resource('events', C\EventController::class)->except('destroy');
    foreach (['tickets' => C\TicketController::class, 'sessions' => C\SessionController::class,
        'channels' => C\ChannelController::class, 'rooms' => C\RoomController::class] as $name => $controller) {
        Route::resource("events.$name", $controller)->only('create', 'store', 'edit', 'update');
    }
    Route::get('events/{event}/reports', C\ReportController::class)->name('events.reports');
});
