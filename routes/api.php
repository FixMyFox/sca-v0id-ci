<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AuthController;

// паблик
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout']);

Route::get('/email/verify/{id}/{hash}', function ($id, $hash, Request $request) {
    $user = User::find($id);

    if (!$user) {
        return redirect('https://project-v0id.ru/?verified=0');
    }

    if (!hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
        return redirect('https://project-v0id.ru/?verified=0');
    }

    if (!$user->hasVerifiedEmail()) {
        $user->markEmailAsVerified();
    }

    return redirect('https://project-v0id.ru/?verified=1');
})->middleware(['signed'])->name('verification.verify');


// приватка
Route::middleware(['auth:sanctum', 'verified', 'throttle:30,1'])->group(function () {
    
    // данные текущего юзера и его RSA ключ
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/user/profile', [UserController::class, 'updateProfile']);
    
    Route::post('/user/public-key', function (Request $request) {
        $request->validate(['public_key_jwk' => 'required|string']);
        $request->user()->update(['public_key_jwk' => $request->public_key_jwk]);
        return response()->json(['status' => 'ok']);
    });

    // Комнаты чата
    Route::get('/rooms', [RoomController::class, 'index']);
    Route::post('/rooms', [RoomController::class, 'store']);
    Route::get('/rooms/{room}', [RoomController::class, 'show']);
    Route::post('/rooms/{room}/messages', [MessageController::class, 'store']);
    
    Route::post('/rooms/{room}/save-my-key', function (Request $request, \App\Models\Room $room) {
        $request->validate(['encrypted_room_key' => 'required|string']);
        $room->users()->updateExistingPivot($request->user()->id, [
            'encrypted_room_key' => $request->encrypted_room_key
        ]);
        return response()->json(['status' => 'saved']);
    });
    
    // управление доступом
    Route::post('/rooms/join', [RoomController::class, 'joinByCode']);
    Route::post('/rooms/{room}/update', [RoomController::class, 'update']);
    Route::delete('/rooms/{room}', [RoomController::class, 'destroy']);
    Route::post('/rooms/{room}/regenerate-code', [RoomController::class, 'regenerateCode']);

    // Медиа-данные
    Route::get('/messages/{message}/file', [MessageController::class, 'downloadFile']);

    // папка хаоса
    Route::get('/ads/list', function () {
        $path = public_path('ads');

        if (!File::exists($path)) {
            return response()->json([]);
        }

        $files = File::files($path);
        $images = [];

        foreach ($files as $file) {
            $ext = strtolower($file->getExtension());
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                $images[] = '/ads/' . $file->getFilename();
            }
        }

        return response()->json($images);
    });
});

// мобила
Route::post('/mobile/login', function (Request $request) {
    $request->validate([
        'email' => 'required|email',
        'password' => 'required',
    ]);

    $user = User::where('email', $request->email)->first();
    if (!$user || !Hash::check($request->password, $user->password)) {
        return response()->json(['message' => 'Неверные данные для входа'], 401);
    }
    $user->tokens()->where('name', 'mobile-app')->delete();
    $token = $user->createToken('mobile-app')->plainTextToken;

    return response()->json([
        'user' => $user,
        'token' => $token
    ]);
});