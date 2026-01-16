<?php

namespace App\Broadcasting;

use App\Models\User;
use App\Notifications\BaseNotification;
use Illuminate\Database\Eloquent\Collection;

class FirebaseChannel
{
    /**
     * Create a new channel instance.
     */
    public function __construct()
    {
        //
    }

    // public function send(BaseNotification $notification, User|Collection $user)
    // {
    //     pushFirebaseNotification($user->fcmTokens()->pluck('fcm_token')->toArray(), $notification->getTitle(), $notification->getBody(), $notification->getAttribute('data'));
    // }

    public function send(BaseNotification $notification, User|Collection|string $target)
    {
        if (is_string($target)) {
            $fcmTarget = "/topics/$target";
            pushFirebaseNotification(
                $fcmTarget,
                $notification->getTitle(),
                $notification->getBody(),
                $notification->getAttribute('data')
            );
            return;
        }

        $tokens = $target instanceof User ? $target->fcmTokens()->pluck('fcm_token')->toArray() 
                                        : $target->pluck('fcm_token')->toArray();

        pushFirebaseNotification(
            $tokens,
            $notification->getTitle(),
            $notification->getBody(),
            $notification->getAttribute('data')
        );
    }

    /**
     * Authenticate the user's access to the channel.
     */
    public function join(User $user): array|bool
    {
        return true ;
    }
}
