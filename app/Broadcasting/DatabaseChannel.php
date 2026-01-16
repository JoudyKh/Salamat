<?php

namespace App\Broadcasting;

use App\Models\User;
use App\Notifications\BaseNotification;
use App\Notifications\MultiChannelNotification;
use App\Services\General\Notification\NotificationService;

class DatabaseChannel
{
    /**
     * Create a new channel instance.
     */

    public function __construct()
    {
        //
    }

    public function send(BaseNotification $notification, User|string $user)
    {
        
        if (is_string($user)) {
            return null;
        }
        $data = $notification->toDatabase();
        $data['type'] = $notification->getType();

        $notification = $user->notifications()->create($data);
                
        return $notification;
    }


//     public function send(BaseNotification $notification, User|string|Collection $user)
// {
//     if (is_string($user)) {
//         return null;
//     }

//     if ($user instanceof Collection) {
//         foreach ($user as $u) {
//             $this->send($notification, $u);
//         }
//         return null;
//     }

//     $data = $notification->toDatabase();
//     $data['type'] = $notification->getType();
//     return $user->notifications()->create($data);
// }


    /**
     * Authenticate the user's access to the channel.
     */
    public function join(User $user): array|bool
    {
        return true ;
    }
}
