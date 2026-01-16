<?php

namespace App\Http\Resources;

use App\Constants\Constants;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *     schema="OptionResource",
 *     type="object",
 *     @OA\Property(property="id", type="integer", description="Unique identifier for the option"),
 *     @OA\Property(property="name", type="string", description="Text of the option"),
 *     @OA\Property(property="is_true", type="boolean", description="Indicates if the option is the correct answer"),
 *     @OA\Property(property="is_chosen", type="boolean", description="Indicates if the option is the chosen by your answer"),
 * )
 */

class OptionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return \Illuminate\Http\Resources\Json\AnonymousResourceCollection|\Illuminate\Pagination\AbstractPaginator
     */
    public static function collection($data)
    {
        /*
        This simply checks if the given data is and instance of Laravel's paginator classes
         and if it is,
        it just modifies the underlying collection and returns the same paginator instance
        */
        if (is_a($data, \Illuminate\Pagination\AbstractPaginator::class)) {
            $data->setCollection(
                $data->getCollection()->map(function ($listing) {
                    return new static($listing);
                })
            );
            return $data;
        }

        return parent::collection($data);
    }
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this?->id,
            'name' => $this?->name,
        ];

        //i am admin
        if (request()->is('*admin*')) {
            $data['is_true'] = $this?->is_true;
            $data['is_chosen'] = null;

        }
        //i solved this exam ,, other wise no examResultDto would be found in the request
        // else if (request()->has('examResultDto')) {
        //     $examResultDto = request()->get('examResultDto', null);

        //     $data['is_chosen'] = in_array($this?->id, $examResultDto['chosenOptionsId'] ?? []);
        //     //i am no body , just give me null
        // } 
        else if (app()->bound('examResultDto') || app()->bound('last_student_exams_map')) {
            if (app()->bound('examResultDto')) {
                $examResultDto = app('examResultDto');
                $data['is_chosen'] = in_array($this?->id, $examResultDto['chosenOptionsId'] ?? []);
                $data['is_true'] = $this?->is_true;
        
            } 
            elseif (app()->bound('last_student_exams_map')) {
                // Log::info('[OptionResource] last_student_exams_map is bound ✅');
            
                $studentExamsMap = app('last_student_exams_map');
                // Log::info('[OptionResource] Loaded studentExamsMap keys: ', array_keys($studentExamsMap->toArray()));
            
                $studentExam = null;
            
                foreach ($studentExamsMap as $examItem) {
                    $questionIds = $examItem->exam?->questions->pluck('id')->toArray();
            
                    if (in_array($this->question_id, $questionIds)) {
                        $studentExam = $examItem;
                        // Log::info('[OptionResource] Found matching exam for question ID ' . $this->question_id);
                        break;
                    }
                }
            
                if ($studentExam) {
                    $studentAnswers = $studentExam->student_answers ?? collect();
                    // Log::info('[OptionResource] studentAnswers: ', $studentAnswers->toArray());
            
                    $chosenIds = $studentAnswers->pluck('option_id')->toArray();
                    // Log::info('[OptionResource] chosenIds: ', $chosenIds);
            
                    $data['is_chosen'] = in_array($this->id, $chosenIds);
                    $data['is_true'] = $this?->is_true;
                } else {
                    // Log::warning('[OptionResource] No matching studentExam found for question ID ' . $this->question_id);
                    $data['is_chosen'] = null;
                    $data['is_true'] = null;
                }
            }
        }            
        
        else {
            $data['is_true'] = null;
            $data['is_chosen'] = null;
        }

        return $data;
    }
}
