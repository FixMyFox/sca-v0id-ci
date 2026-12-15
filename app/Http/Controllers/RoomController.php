<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;

class RoomController extends Controller
{
    // получение списка доступных комнат (публичные + те, где юзер состоит)
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        return Room::where('type', 'public')
            ->orWhereHas('users', function($q) use ($userId) {

                $q->where('users.id', $userId); 
            })
            ->orderBy('last_activity_at', 'desc')
            ->get();
    }

    // cоздание комнаты
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'in:public,private',
            'encrypted_room_key' => 'required_if:type,private|string|nullable',
        ]);

        $room = Room::create([
            'name' => $request->name,
            'creator_id' => $request->user()->id,
            'type' => $request->type ?? 'public',
            'invite_code' => ($request->type === 'private') ? Str::upper(Str::random(8)) : null,
            'last_activity_at' => now(),
        ]);

        $room->users()->attach($request->user()->id, [
            'is_admin' => true,
            'encrypted_room_key' => $request->encrypted_room_key,
        ]);

        return response()->json($room, 201);
    }

    // обновление настроек комнаты (только для админов)
    public function update(Request $request, Room $room)
    {
        $isAdmin = $room->users()
            ->where('users.id', $request->user()->id)
            ->wherePivot('is_admin', true)
            ->exists();

        if (!$isAdmin) {
            return response()->json(['error' => 'Нет прав'], 403);
        }

        $request->validate([
            'name' => 'string|max:255',
            'description' => 'nullable|string|max:1000',
            'avatar' => 'nullable|image|max:10240', // Лимит 10 МБ остается
        ]);

        $data = $request->only(['name', 'description']);

        if ($request->hasFile('avatar')) {
            // Удаляем старый файл, если он был
            if ($room->avatar_path) {
                Storage::disk('public')->delete($room->avatar_path);
            }
            $path = $request->file('avatar')->store('avatars/rooms', 'public');
            
            $data['avatar_path'] = $path;
        }

        $room->update($data);
        return response()->json($room);
    }

    // регенерация инвайт-кода
    public function regenerateCode(Request $request, Room $room)
    {
        $isAdmin = $room->users()->where('user_id', $request->user()->id)->wherePivot('is_admin', true)->exists();
        if (!$isAdmin || $room->type !== 'private') return response()->json(['error' => 'Нет прав'], 403);

        $room->update(['invite_code' => Str::upper(Str::random(8))]);
        return response()->json(['invite_code' => $room->invite_code]);
    }

    // вход в приватную комнату по коду
    public function joinByCode(Request $request) {
    $request->validate(['invite_data' => 'required|string']);
    
    try {
        $decoded = base64_decode($request->invite_data);
        list($code, $rawBase64Key) = explode(':', $decoded);
    } catch (\Exception $e) {
        return response()->json(['message' => 'Неверный формат инвайт-пакета'], 422);
    }

    $room = Room::where('invite_code', $code)->first();
    if (!$room) return response()->json(['message' => 'Комната не найдена'], 404);

    $user = $request->user();

    if (!$user->public_key_jwk) {
        return response()->json(['message' => 'У вас не сгенерированы ключи шифрования на сервере.'], 400);
    }

    // сервер просто привяжет пользователя к комнате, а фронтенд сам зашифрует ключ для себя и обновит pivot
    
    $room->users()->syncWithoutDetaching([$user->id]);
    return response()->json([
        'room' => $room->load('users'),
        'temporary_raw_aes_key' => $rawBase64Key
    ]);
}

    // удаление комнаты (только для админов)
    public function destroy(Request $request, Room $room)
    {
        $isAdmin = $room->users()
            ->where('users.id', $request->user()->id)
            ->wherePivot('is_admin', true)
            ->exists();

        if (!$isAdmin) {
            return response()->json(['error' => 'Нет прав'], 403);
        }
        if ($room->avatar_path) {
            Storage::disk('public')->delete($room->avatar_path);
        }
        $messagesWithFiles = $room->messages()->whereNotNull('file_path')->get();
        foreach ($messagesWithFiles as $message) {
            Storage::disk('private')->delete($message->file_path);
        }
        $room->delete();

        return response()->json(['message' => 'Комната и все ее файлы успешно удалены']);
    }

    public function show(Room $room)
    {
        return $room->load(['messages.user', 'users']);
    }
}