<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


Route::middleware('throttle:5,1')->group(function () {
    Route::get('/expenses', [App\Http\Controllers\Api\ExpensesController::class, 'list']);

    //same using Spatie Query Builder
    Route::get('/expensesSpatiesQueryBuilder', [App\Http\Controllers\Api\ExpensesController::class, 'listSpatiesQueryBuilder']);
});