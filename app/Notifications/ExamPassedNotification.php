<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use App\Broadcasting\DatabaseChannel;
use App\Broadcasting\FirebaseChannel;

class ExamPassedNotification extends BaseNotification
{
    use Queueable;

    const STATE = 1; 

    protected $via = [
        FirebaseChannel::class,
        DatabaseChannel::class,
    ];

    public function __construct()
    {
        parent::__construct();
    }

    public function toDatabase()
    {
        return [
            'state' => $this->getAttribute('data')['state'] ?? self::STATE,
            'params' => json_encode($this->getAttribute('data')['params'] ?? []),
            'clickable' => $this->getAttribute('data')['clickable'] ?? false,
        ];
    }

    public function getTitle()
    {
        return __('messages.congratulations', ['name' => $this->getAttribute('user', 'default')->full_name]);
    }

    public function getBody()
    {
        return __('messages.exam_passed_successfully');
    }
}
