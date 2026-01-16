<?php

namespace App\Http\Resources;

use App\Constants\Constants;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

use Illuminate\Support\Facades\Storage;


/**
 * @OA\Schema(
 *     schema="LessonResource",
 *     type="object",
 *     @OA\Property(property="id", type="integer", description="ID of the lesson"),
 *     @OA\Property(property="name", type="string", description="Name of the lesson"),
 *     @OA\Property(property="description", type="string", description="Description of the lesson"),
 *     @OA\Property(property="video_url", type="string", description="URL of the lesson video"),
 *     @OA\Property(property="video_file", type="string", format="uri", description="URL of the lesson video", example="https://example.com/video.mp4"),
 *     @OA\Property(property="time", type="string", description="Time associated with the lesson"),
 *     @OA\Property(property="cover_image", type="string", description="URL of the cover image"),
 *     @OA\Property(
 *         property="files",
 *         type="array",
 *         @OA\Items(ref="#/components/schemas/FileResource")
 *     ),
 *     @OA\Property(
 *         property="exam",
 *         ref="#/components/schemas/ExamResource"
 *     ),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", description="Timestamp when the lesson was deleted"),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="Timestamp when the lesson was created"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="Timestamp when the lesson was last updated")
 * )
 */
class LessonResource extends JsonResource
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
        // $exam = $this->whenLoaded('exam', fn() => $this->exam, null);

        $user = auth('sanctum')->user();
        $isStudent = $user && $user->hasRole(Constants::STUDENT_ROLE);
        $examData = null;
        
        // if ($isStudent) {
        
        //     if (!$this->relationLoaded('exam')) {
        //         $this->load('exam');
        //     }
            
        //     $exam = $this->exam;
            
        //     if ($exam) {
        //         $examResponse = app(ExamService::class)->getExam($exam);
        //         $examData = $examResponse->getData(true)['data'] ?? null;
        //     } else {
        //         $examData = null; 
        //     }
            
        // } else {
            
            // if (!$this->relationLoaded('exam')) {
            //     $this->load('exam');
            // }
            
            $examData = $this->exam
                ? new ExamResource($this->exam)
                : null;
            
        // }
        
        if ($user?->hasRole(Constants::ADMIN_ROLE) or $user?->hasRole(Constants::SUPER_ADMIN_ROLE)) {
            app()->instance('allow_video_and_files', 1);

        }
        $parentSection = $request->route('parentSection');

        //you have to put parent_section_id first ,,, parentSection could be course
        $parentSectionId = ($this->parent_section_id ?? $parentSection?->id ?? $parentSection);

        $videos = [];
        if(!empty($this->resolutions)){
        foreach (explode(',',$this->resolutions) as $res) {

            if (Storage::exists("public/lessons/videos/{$this->id}/{$res}")) {
                Storage::move("public/lessons/videos/{$this->id}/{$res}", "public/lessons/videos/{$this->id}/{$res}.mp4");
            }
            $videos[] = 
                [
                    // 'qulaity' => $res,
                    // 'url' => "https://salamat.b-cdn.net/lessons/videos/{$this->id}/{$res}.mp4"


                    'qulaity' => $res,
                    'url' => "https://salamatstorage.b-cdn.net/storage/lessons/videos/{$this->id}/{$res}.mp4"
                ];
        }
    }
        $response = [
            'lesson_order' => $this->lesson_order,
            'section_id' => $this->section_id,
            'parent_section_id' => $this->parentSectionId,
            'previous_lesson_id' => (app()->bound('previous_lesson_id') ? app('previous_lesson_id') : null),
            'resolutions'=> $this->resolutions,
            'next_lesson_id' => (app()->bound('next_lesson_id') ? app('next_lesson_id') : null),
            'next_section_id' => (app()->bound('next_section_id') ? app('next_section_id') : null),
            'subscribed' => (app()->bound('subscribed') ? app('subscribed') : null),

            'id' => $this->id,
            'name' => $this->name,

            // 'exam_id' => $exam?->id,
            'exam_id' => optional($this->exam)->id,
            'exam' => $examData,
            // 'exam' => app(ExamService::class)->get($lesson->exam, $user),
            
          

            // 'exam' => $exam ? ExamResource::make($exam) : null,

            'is_free' => $this->is_free,
            'description' => $this->description,
            'video_url' => $this->video_url,
            'video_file' => $this->video_file,
            'time' => $this->time,
            'cover_image' => $this->cover_image,
            
            'files' => (
                app()->bound('allow_video_and_files')
                    ? FileResource::collection($this->files)
                    : null
            ),
            'videos' => $videos,

            //new
            'attachment' => $this->files ? $this->files->count() : 0,
            'quiz' => $this->exam ? true : false,


            'deleted_at' => $this->deleted_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
        //i could just join it from the service
        // $response['is_open'] = ($this->is_open ?? (app()->bound('first_lesson_id') ? app('first_lesson_id') : null) == $this->id);

        // if (app()->bound('examResultDto')) {
        //     $response['is_open'] = 1;
        // }

         $response['is_open'] = false; 
        // if (/*!$response['is_open'] and*/ auth('sanctum')->check() and app()->bound('first_lesson_id')) {

        //     if (app()->bound('lessonStudentArray')) {
        //         $response['is_open'] = in_array(
        //             $this->id,
        //             app('lessonStudentArray')
        //         );
        //     }
        // }
        if ($this->section?->is_free || (app()->bound('subscribed')&&app('subscribed')) == true) {
            $response['is_open'] = true;
        } elseif (auth('sanctum')->check()/* && app()->bound('first_lesson_id')*/) {
            if (app()->bound('lessonStudentArray')) {
                $response['is_open'] = in_array(
                    $this->id,
                    app('lessonStudentArray')
                );
            }
        }

        $response['video_streams'] = $this->video_streams;
        
        $response['is_locked'] = $this->is_locked;

        return $response;
    }
}
