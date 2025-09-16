<?php

use App\Models\User;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

Route::post('/register', function (Request $r) {
    $user = User::create([
        'name' => $r->name,
        'email' => $r->email,
        'password' => Hash::make($r->password)
    ]);
    return $user;
});

Route::post('/login', function (Request $r) {
    $user = User::where('email', $r->email)->first();
    if (!$user || !Hash::check($r->password, $user->password)) {
        return response()->json(['error' => 'Invalid'], 401);
    }
    return [
        'token' => $user->createToken('api')->plainTextToken,
        'user' => $user
    ];
});

Route::middleware('auth:sanctum')->group(function () {

    // ambil daftar user lain
    Route::get('/users', fn () => User::where('id', '!=', auth()->id())->get());

    // ambil semua pesan antara user login dan user {id}
    Route::get('/messages/{id}', function ($id) {
        return Message::where(function ($q) use ($id) {
            $q->where('sender_id', auth()->id())
              ->where('receiver_id', $id);
        })->orWhere(function ($q) use ($id) {
            $q->where('sender_id', $id)
              ->where('receiver_id', auth()->id());
        })->orderBy('created_at')->get();
    });

    // kirim pesan
    Route::post('/messages', function (Request $r) {
        $msg = Message::create([
            'sender_id' => auth()->id(),
            'receiver_id' => $r->to,       // <- disamakan dengan Flutter
            'content' => $r->message       // <- disamakan dengan Flutter
        ]);
        return $msg;
    });
});