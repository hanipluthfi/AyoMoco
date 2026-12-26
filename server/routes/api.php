<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\BookApiController;
use App\Http\Controllers\Api\CategoryApiController;
use App\Http\Controllers\Api\MemberApiController;
use App\Http\Controllers\Api\LoanApiController;
use App\Http\Controllers\Api\LoanReturnApiController;

Route::apiResource('books', BookApiController::class);
Route::apiResource('categories', CategoryApiController::class);
Route::apiResource('members', MemberApiController::class);

Route::apiResource('loans', LoanApiController::class)->except(['update']);
Route::post('loans/{loan}/return', [LoanApiController::class, 'returnBook']);

Route::get('loan-returns', [LoanReturnApiController::class, 'index']);
Route::get('returns', [LoanReturnApiController::class, 'index']);
