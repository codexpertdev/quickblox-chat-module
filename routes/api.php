<?php

use Illuminate\Support\Facades\Route;
use App\Models\User;
use Illuminate\Http\Request;

Route::post('/save-qb-id', function (Request $request) {
    $user = User::find($request->user_id);
    if ($user) {
        $user->qb_id = $request->qb_id;
        $user->save();
        return response()->json(['success' => true]);
    }
    return response()->json(['error' => 'User not found'], 404);
});

Route::get('/user/{id}/qb-id', function ($id) {
    $user = User::find($id);
    return response()->json(['qb_id' => $user->qb_id ?? null]);
});

Route::get('/user/{id}', function ($id) {
    $user = User::find($id);
    return response()->json([
        'id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'qb_id' => $user->qb_id,
        'qb_password' => $user->qb_password
    ]);
});

Route::post('/save-dialog', function (Request $request) {
    \App\Models\Dialog::create([
        'qb_dialog_id' => $request->dialog_id,
        'type' => $request->type,
        'occupants' => $request->occupants
    ]);
    return response()->json(['success' => true]);
});
