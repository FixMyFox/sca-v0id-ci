<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Делаем класс именованным вместо анонимного
class ChangeCryptoKeysToText extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('public_key_jwk')->nullable()->change();
        });

        Schema::table('room_user', function (Blueprint $table) {
            $table->text('encrypted_room_key')->nullable()->change();
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('public_key_jwk', 255)->nullable()->change();
        });

        Schema::table('room_user', function (Blueprint $table) {
            $table->string('encrypted_room_key', 255)->nullable()->change();
        });
    }
}
