<?php

namespace App\Services\Admin;

use App\Jobs\BroadcastFirebaseMessagesJob;
use App\Jobs\BroadcastFirebaseTopicJob;

use App\Models\User;
use App\Jobs\WhatsAppMessageJob;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\Api\Admin\Firebase\BroadcastFirebaseRequest;
use App\Constants\Constants;
use Illuminate\Support\Facades\Log;
use App\Notifications\BroadCastNotification;
class FirebaseService
{
    // public function broadcast(BroadcastFirebaseRequest &$request)
    // {
      
    //     $users = User::whereHas('roles', function ($role) {
    //         $role->where('name', Constants::STUDENT_ROLE);
    //     })->with(['fcmTokens']);

    //     if ($request->has('users') && !empty($request->validated('users'))) {
    //         $users->whereIn('id', $request->validated('users'));
    //     }

    //     // Count total before chunk
    //     $total = $users->count();
     
    //     $users->chunk(100, function ($usersChunk) use (&$request) {

    //         // dispatch(new BroadcastFirebaseMessagesJob(
    //         //     $usersChunk,
    //         //     $request->validated('title'),
    //         //     $request->validated('body')
    //         // ));

    //         if (env('APP_DEBUG') === true || env('APP_DEBUG') === "true") {
    //             (new BroadcastFirebaseMessagesJob(
    //                 $usersChunk,
    //                 $request->validated('title'),
    //                 $request->validated('body')
    //             ))->handle();
    //         } else {
    //             dispatch(new BroadcastFirebaseMessagesJob(
    //                 $usersChunk,
    //                 $request->validated('title'),
    //                 $request->validated('body')
    //             ));
    //         }


          
    //     });

    // if ($request->boolean('send_to_guests')) {
    //         if (env('APP_DEBUG') === true || env('APP_DEBUG') === "true") {
    //             $notification->notify('guests'); // topic للضيوف
    //         } else {
    //             dispatch(function() use ($notification) {
    //                 $notification->notify('guests');
    //             })->onQueue('default');
    //         }
    //     }
    //     return success();
    // }


    public function broadcast(BroadcastFirebaseRequest &$request)
    {
        $usersQuery = User::whereHas('roles', function ($role) {
            $role->where('name', Constants::STUDENT_ROLE);
        })->with(['fcmTokens']);

        if ($request->has('users') && !empty($request->validated('users'))) {
            $usersQuery->whereIn('id', $request->validated('users'));
        }

        $usersQuery->chunk(100, function ($usersChunk) use ($request) {

            if (env('APP_DEBUG') === true || env('APP_DEBUG') === "true") {
                (new BroadcastFirebaseMessagesJob(
                    $usersChunk,
                    $request->validated('title'),
                    $request->validated('body')
                ))->handle();
            } else {
                dispatch(new BroadcastFirebaseMessagesJob(
                    $usersChunk,
                    $request->validated('title'),
                    $request->validated('body')
                ));
            }
        });

        if ($request->boolean('send_to_guests')) {
    //   log :: info("hi log");
            if (env('APP_DEBUG') === true || env('APP_DEBUG') === "true") {
                (new BroadcastFirebaseTopicJob(
                    'guests',
                    $request->validated('title'),
                    $request->validated('body')
                ))->handle();
            } else {
                // Queue
                dispatch(new BroadcastFirebaseTopicJob(
                    'guests',
                    $request->validated('title'),
                    $request->validated('body')
                ));
            }
        }

        return success();
    }


}
