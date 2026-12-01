<?php

use App\Http\Controllers\Admin\GroupController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CourseController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RoomController;



Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/rooms/closed', [RoomController::class, 'closed'])->name('rooms.closed');
    Route::middleware('can:manage-groups')->group(function () {
    Route::patch('/rooms/{room}/close', [RoomController::class, 'close'])->name('rooms.close');
    Route::patch('/rooms/{room}/reopen', [RoomController::class, 'reopen'])->name('rooms.reopen');
});
    Route::get('dashboard', CalendarController::class)->name('dashboard');

    Route::resource('courses', CourseController::class)->except(['index', 'show']);

    Route::middleware('can:manage-groups')->prefix('admin/groups')->name('admin.groups')->group(function () {
        Route::get('/', [GroupController::class, 'index']);
        Route::post('/', [GroupController::class, 'store'])->name('.store');
        Route::get('{group}/edit', [GroupController::class, 'edit'])->name('.edit');
        Route::put('{group}', [GroupController::class, 'update'])->name('.update');
        Route::delete('{group}', [GroupController::class, 'destroy'])->name('.destroy');
    });
});

require __DIR__.'/settings.php';
