<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\VoteController;

Route::post('/login', [UserController::class, 'login']);

Route::middleware(['auth:sanctum'])->group(function () {

    Route::middleware(['user.type:admin'])->group(function () {
        Route::apiResource('/companies', CompanyController::class);
    });

    Route::middleware(['user.type:manager,admin'])->group(function () {
        Route::apiResource('/users', UserController::class);
        Route::get('/users/export/csv', [UserController::class, 'exportCsv']);
    });

    Route::middleware(['user.type:teacher'])->group(function () {
        Route::post('/forums', [ForumController::class, 'store']);
        Route::put('/forums/{forum}', [ForumController::class, 'update']);
        Route::delete('/forums/{forum}', [ForumController::class, 'destroy']);
    });

    Route::middleware(['user.type:teacher,student'])->group(function () {
        Route::get('/forums', [ForumController::class, 'index']);
        Route::get('/forums/{forum}', [ForumController::class, 'show']);


        Route::get('/forums/{forum}/comments', [CommentController::class, 'index']);

        Route::post('/forums/{forum}/comments', [CommentController::class, 'store']);

        Route::put('/comments/{comment}', [CommentController::class, 'update']);

        Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);


        Route::post('/comments/{comment}/vote', [VoteController::class, 'store']);
        Route::delete('/comments/{comment}/vote', [VoteController::class, 'destroy']);
    });
});
