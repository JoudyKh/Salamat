<?php

namespace App\Services\App\StudentPoint;
use App\Constants\Constants;
use App\Models\StudentPointHistory;
use Illuminate\Support\Facades\Auth;
use App\Http\Resources\StudentPointsHistoryResource;
//test
class PointService
{
    public function getStudentPoints()
    {
        $user = Auth::guard('sanctum')->user();

        if (!$user || !$user->hasRole(Constants::STUDENT_ROLE)) {
            return error(
                __('Can not access'),
                __('You cannot know your points if you are not logged in'),
                401
            );
        }
        

        $points = $user?->points;
        
        $history = StudentPointHistory::where('student_id', $user->id)
            ->orderByDesc('id')
            ->paginate(20);
        $data = [
            'points' => $points, 
            'history' => StudentPointsHistoryResource::collection($history),
        ];
        return success($data);

    }

    public function getStudentPointsHistory()
    {
        $user = Auth::guard('sanctum')->user();

        if (!$user || !$user->hasRole(Constants::STUDENT_ROLE)) {
            return error(('Not Found'), ('Student not found'), 404);
        }

        $history = StudentPointHistory::where('student_id', $user->id)
            ->orderByDesc('id')
            ->paginate(20);

        return success(StudentPointsHistoryResource::collection($history));
    }
}