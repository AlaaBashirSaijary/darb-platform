<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\TrainerController;
use App\Http\Controllers\TrainerMaterialsController;
use App\Http\Controllers\TrainingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/offline', fn () => view('offline'))->name('offline');
Route::get('/trainings/{training}', [TrainingController::class, 'show'])->name('trainings.show');
Route::get('/trainings/{training}/calendar.ics', [TrainingController::class, 'calendar'])->name('trainings.calendar');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/my', [TrainingController::class, 'mine'])->name('mine');
    Route::post('/trainings/{training}/register', [TrainingController::class, 'register'])->name('trainings.register');
    Route::delete('/trainings/{training}/register', [TrainingController::class, 'cancel'])->name('trainings.cancel');

    Route::middleware('trainer')->prefix('trainer')->group(function () {
        Route::get('/', [TrainerController::class, 'index'])->name('trainer.index');
        Route::post('/trainings', [TrainerController::class, 'store'])->name('trainer.store');
        Route::delete('/trainings/{training}', [TrainerController::class, 'destroy'])->name('trainer.destroy');
        Route::get('/trainings/{training}/edit', [TrainerController::class, 'edit'])->name('trainer.edit');
        Route::put('/trainings/{training}', [TrainerController::class, 'update'])->name('trainer.update');
        Route::get('/trainings/{training}/attendees', [TrainerController::class, 'attendees'])->name('trainer.attendees');
        Route::get('/trainings/{training}/attendees.csv', [TrainerController::class, 'attendeesCsv'])->name('trainer.attendees.csv');

        Route::get('/trainings/{training}/materials', [TrainerMaterialsController::class, 'edit'])->name('trainer.materials');
        Route::put('/trainings/{training}/summary', [TrainerMaterialsController::class, 'updateSummary'])->name('trainer.summary');
        Route::post('/trainings/{training}/resources', [TrainerMaterialsController::class, 'storeResource'])->name('trainer.resources.store');
        Route::delete('/trainings/{training}/resources/{resource}', [TrainerMaterialsController::class, 'destroyResource'])->name('trainer.resources.destroy');
    });
});
