<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;

// Authentication routes
Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Chat routes (protected by auth middleware)
Route::middleware('auth')->group(function () {
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('/chat/dialog/private', [ChatController::class, 'createPrivateDialog'])->name('chat.private');
    Route::post('/chat/dialog/group', [ChatController::class, 'createGroupDialog'])->name('chat.group');
    Route::get('/chat/dialog/{dialogId}', [ChatController::class, 'showDialog'])->name('chat.dialog');
    Route::post('/chat/dialog/{dialogId}/message', [ChatController::class, 'sendMessage'])->name('chat.send');
    Route::get('/chat/dialog/{dialogId}/messages', [ChatController::class, 'getMessages'])->name('chat.messages');
});