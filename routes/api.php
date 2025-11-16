<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\VoteController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\CommentModerationController;

Route::post('/login', [UserController::class, 'login']);

Route::middleware(['auth:sanctum'])->group(function () {

    Route::middleware(['user.type:admin'])->group(function () {
        Route::apiResource('/companies', CompanyController::class);
    });

    Route::middleware(['user.type:manager,admin'])->group(function () {
        Route::apiResource('/users', UserController::class);
        Route::get('/users/export/csv', [UserController::class, 'exportCsv']);
    });

    Route::get('/chats/{chat}/messages', [MessageController::class, 'index']);
    Route::post('/chats/{chat}/messages', [MessageController::class, 'store']);
    Route::put('/messages/{message}', [MessageController::class, 'update']);
    Route::delete('/messages/{message}', [MessageController::class, 'destroy']);

    Route::middleware(['user.type:teacher'])->group(function () {
        Route::post('/forums', [ForumController::class, 'store']);
        Route::put('/forums/{forum}', [ForumController::class, 'update']);
        Route::delete('/forums/{forum}', [ForumController::class, 'destroy']);

        Route::post('/forum/messages/{comment}/hide', [CommentModerationController::class, 'hide']);
    });

    Route::middleware(['user.type:teacher,student'])->group(function () {

        Route::get('/forums', [ForumController::class, 'index']);
        Route::get('/forums/{forum}', [ForumController::class, 'show']);

        Route::get('/forums/{forum}/comments', [CommentController::class, 'index']);
        Route::post('/forums/{forum}/comments', [CommentController::class, 'store']);
        Route::put('/comments/{comment}', [CommentController::class, 'update']);
        Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);

        Route::post('/votes', [VoteController::class, 'store']);
        Route::delete('/votes/{vote}', [VoteController::class, 'destroy']);
        Route::get('/forum/messages/{comment}/votes', [VoteController::class, 'index']);
    });
});
