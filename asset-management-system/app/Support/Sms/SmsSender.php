<?php

namespace App\Support\Sms;

/**
 * Sends one text message. Each SMS gateway gets its own class that implements
 * this; config('services.sms.driver') picks which one is used.
 */
interface SmsSender
{
    /**
     * @param  string  $to  A phone number in +959… form.
     */
    public function send(string $to, string $message): void;
}
