<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // 1. Создаем таблицу связей
        Schema::create('room_user', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('user_id')->constrained()->onDelete('cascade');
            $table->foreignUuid('room_id')->constrained()->onDelete('cascade');
            $table->boolean('is_admin')->default(false);
            $table->text('encrypted_room_key')->nullable(); // Сразу здесь
            $table->timestamps();
        });

        // 2. Модифицируем таблицу сообщений
        Schema::table('messages', function (Blueprint $table) {
            $table->text('ciphertext')->nullable();
            $table->string('iv')->nullable();
        });

        // 3. Добавляем ключ в таблицу пользователей
        Schema::table('users', function (Blueprint $table) {
            $table->text('public_key_jwk')->nullable();
        });
    }

    public function down()
    {
        Schema::dropIfExists('room_user');

        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn(['ciphertext', 'iv']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('public_key_jwk');
        });
    }
};