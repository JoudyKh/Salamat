<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use App\Notifications\BroadCastNotification;

class BroadcastFirebaseTopicJob implements ShouldQueue
{
    use Queueable;

    public $topic;
    public $title;
    public $body;

    public function __construct($topic, $title, $body)
    {
        $this->topic = $topic;
        $this->title = $title;
        $this->body  = $body;
    }

    public function handle()
    {
       $notification = (new BroadCastNotification())
            ->setAttribute('data', [
                'state' => BroadCastNotification::STATE,
                'params' => [
                    'title' => $this->title,
                    'body' => $this->body,
                ],
            ]);

        $notification->notify($this->topic);
    }


}
