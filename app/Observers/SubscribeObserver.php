<?php

namespace App\Observers;

use App\Models\Subscribe;
use App\Services\AdminNotifier;

class SubscribeObserver
{
    public function created(Subscribe $subscribe): void
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return;
        }

        AdminNotifier::alert(
            __('admin.email_subscribe_subject'),
            __('admin.email_subscribe_heading'),
            [
                __('admin.Email') => $subscribe->email,
            ],
            route('admin'),
            __('admin.NewContactEmailOpenAdmin'),
            ['type' => 'subscribe', 'subscribe_id' => $subscribe->id],
        );
    }
}
