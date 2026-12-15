<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Message extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = ['user_id', 'room_id', 'body', 'ciphertext', 'iv', 'file_path'];



    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    // Связь с автором
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
