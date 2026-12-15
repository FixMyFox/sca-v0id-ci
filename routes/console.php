<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use App\Models\Message;
use Carbon\Carbon;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    User::whereNull('email_verified_at')
        ->where('created_at', '<', now()->subHours(1))
        ->delete();
})->hourly();

Schedule::call(function () {
    $oldMessages = Message::whereNotNull('file_path')
        ->where('created_at', '<', Carbon::now()->subDays(30))
        ->get();

    foreach ($oldMessages as $message) {
        Storage::disk('private')->delete($message->file_path);
        $message->update(['file_path' => null]);
    }
})->dailyAt('03:00');