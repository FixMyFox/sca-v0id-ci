<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Room;
use App\Events\MessageSent;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class MessageController extends Controller
{
    public function store(Request $request, Room $room)
{
    $hasAccess = $room->type === 'public' || $room->users()->where('users.id', $request->user()->id)->exists();
    if (!$hasAccess) {
        return response()->json(['error' => 'Нет доступа к комнате'], 403);
    }
    $request->validate([
        'body' => 'nullable|string',
        'ciphertext' => 'nullable|string',
        'iv' => 'nullable|string',
        'file' => 'nullable|file|max:102400',
    ]);

    if (!$request->filled('body') && !$request->filled('ciphertext') && !$request->hasFile('file')) {
        return response()->json(['error' => 'Сообщение пустое'], 422);
    }

    $filePath = null;
    if ($request->hasFile('file')) {
        $file = $request->file('file');
        $fileName = time() . '_' . $file->getClientOriginalName();
        $filePath = $file->storeAs('files', $fileName, 'private');
    }

    $message = $room->messages()->create([
        'user_id' => $request->user()->id,
        'body' => $request->body,
        'ciphertext' => $request->ciphertext,
        'iv' => $request->iv,
        'file_path' => $filePath,
    ]);

    $message->load('user'); 
    $room->update(['last_activity_at' => now()]);
    broadcast(new MessageSent($message))->toOthers();

    return response()->json($message, 201);
}

    public function downloadFile(Request $request, Message $message)
    {
        $room = $message->room;
        $hasAccess = $room->type === 'public' || $room->users()->where('users.id', $request->user()->id)->exists();
        
        if (!$hasAccess) {
            return response()->json(['error' => 'Нет доступа к этому файлу'], 403);
        }

        if (!$message->file_path || !Storage::disk('private')->exists($message->file_path)) {
            return response()->json(['error' => 'Файл не найден'], 404);
        }
        $fileName = basename($message->file_path);

        return Storage::disk('private')->response($message->file_path, $fileName, [
        'Access-Control-Allow-Origin' => '*', 
        'Access-Control-Allow-Methods' => 'GET',
        'Access-Control-Allow-Headers' => 'Range',
        'Access-Control-Expose-Headers' => 'Content-Length, Content-Range',
        ]);
    }
}