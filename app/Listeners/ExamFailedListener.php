<?php

namespace App\Listeners;

use App\Events\ExamFailedEvent;
use App\Notifications\ExamFailedNotification;

class ExamFailedListener
{

    public function __construct()
    {
        //
    }
    public function handle(ExamFailedEvent $event): void
    {

        $data = $event->data;
        $to = $event->user;
        
        
        if ($to) {
            $notification = new ExamFailedNotification();
            $notification->setAttribute('data', $data);
            $notification->setAttribute('user', $to);
            $notification->notify($to);
        }
    }
}
