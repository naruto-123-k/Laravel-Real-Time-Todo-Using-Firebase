<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TodoController;

// Route::get('/', function () {
//     return view('welcome');
// });


Route::controller(TodoController::class)->group(function(){
    Route::get('/','index');
    Route::post('/create','createTodo');
    Route::put('/status/{todo}','statusUpdate');
    Route::put('/update/{todo}','update');
    Route::delete('/delete/{todoId}','destroy');
});
