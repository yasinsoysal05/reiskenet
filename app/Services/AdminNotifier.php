<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\AdminActivityAlert;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as NotificationFacade;

class AdminNotifier
{
    public static function send(Notification $notification): void
    {
        try {
            NotificationFacade::send(User::GetNotificationRules(), $notification);
        } catch (\Throwable $e) {
            Log::error('Admin notification failed: '.$e->getMessage(), [
                'notification' => $notification::class,
            ]);
        }
    }

    /**
     * @param  array<string, string|null>  $rows
     * @param  array<string, mixed>  $database
     */
    public static function alert(
        string $subject,
        string $heading,
        array $rows,
        ?string $actionUrl = null,
        ?string $actionLabel = null,
        array $database = [],
    ): void {
        self::send(new AdminActivityAlert($subject, $heading, $rows, $actionUrl, $actionLabel, $database));
    }
}
