<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Support\Facades\Storage;

class Room extends Model
{
    use HasFactory, HasUuids, Prunable;

    protected $fillable = ['name', 'creator_id', 'last_activity_at', 'type', 'invite_code', 'description', 'avatar_path'];

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class)
                    ->withPivot('is_admin','encrypted_room_key')
                    ->withTimestamps();
    }

    public function prunable()
    {
        return static::where('last_activity_at', '<=', now()->subHours(48));
    }

    // стереть файлы, относящиеся к комнате
    protected function pruning()
    {
        $this->messages()->whereNotNull('file_path')->get()->each(function ($message) {
            Storage::disk('private')->delete($message->file_path);
        });
    }
}
