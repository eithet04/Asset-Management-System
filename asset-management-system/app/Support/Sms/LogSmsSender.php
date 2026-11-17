<?php

namespace App\Support\Sms;

use Illuminate\Support\Facades\Log;

/**
 * Doesn't send anything: writes the message to storage/logs/laravel.log.
 * Used until a real SMS gateway is chosen, and for local testing.
 */
class LogSmsSender implements SmsSender
{
    public function send(string $to, string $message): void
    {
        Log::info("SMS to {$to}: {$message}");
    }
}
