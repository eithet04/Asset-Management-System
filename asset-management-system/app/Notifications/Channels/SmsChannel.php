<?php

namespace App\Notifications\Channels;

use App\Support\Sms\SmsSender;
use Illuminate\Notifications\Notification;

/**
 * Notification channel for text messages. A notification that uses it needs a
 * toSms($notifiable) method; the number comes from routeNotificationFor('sms').
 */
class SmsChannel
{
    public function __construct(private SmsSender $sender) {}

    public function send(object $notifiable, Notification $notification): void
    {
        $to = $notifiable->routeNotificationFor('sms', $notification);
        if (blank($to) || ! method_exists($notification, 'toSms')) {
            return;
        }

        $this->sender->send($to, $notification->toSms($notifiable));
    }
}
