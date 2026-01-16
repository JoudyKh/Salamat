<?php

namespace App\Http\Resources\Section;

use App\Constants\Constants;
use Illuminate\Http\Request;
use App\Http\Resources\BookResource;
use App\Http\Resources\ExamResource;
use App\Http\Resources\LessonResource;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Log;

class SectionResource extends JsonResource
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
        $data = parent::toArray($request);

        // $attributes = array_keys(config('lms_systems')[strtolower(config('app.name'))]['features']['sections']['layers'][$this->type]['attributes']) ;

        // $data = array_intersect_key($data , array_flip($attributes)) ;
        

        //todo make the relations based on the lms file and type
        $data = array_merge($data , [

            'sub_sections' => $this->whenLoaded('subSections', fn() => SectionResource::collection($this->subSections), null),
            'lessons' => $this->whenLoaded('lessons', fn() => LessonResource::collection($this->lessons), null),
            'books' => $this->whenLoaded('books', fn() => BookResource::collection($this->books), null),
            'exams' => $this->whenLoaded('exams', fn() => ExamResource::collection($this->exams), null),
            'subscribed' => $this->isSubscribed($this->id),
            'created_at' => $this->created_at ,

            'parent_section' => $this->whenLoaded('parentSection' , function(){
                $parentSection = $this->parentSection ;

                if($parentSection and $parentSection?->id)
                {
                    if($parentSection->type == Constants::SECTION_TYPE_COURSES)
                    {
                        return CourseResource::make($parentSection) ;
                    }else{
                        return SectionResource::make($parentSection);
                    }
                }

                return [] ;

            } , null) ,
        ]) ;
       
       


        //$data['subscribed'] = $this->subscribed;
        
        // Log::debug('Subscribed from accessor:', ['value' => $data['subscribed']]);
        
        //if (!$data['subscribed']) {
            $studentSectionIds = app()->bound('student_courses_ids') ? app('student_courses_ids') : null;
        
            // Log::debug('student_courses_ids from app():', ['ids' => $studentSectionIds]);
            // Log::debug('auth user:', ['user_id' => auth('sanctum')->id()]);
        
            if (auth('sanctum')->check()) {
                $data['subscribed'] = in_array($this->id, $studentSectionIds ?? []);
                // Log::debug('Subscribed after fallback check:', [
                //     'section_id' => $this->id,
                //     'final_subscribed' => $data['subscribed']
                // ]);
            } else {
                $data['subscribed'] = null;
                // Log::debug('No auth, setting subscribed to null');
            }
    //    }
        

        if ($this->type === Constants::SECTION_TYPE_COURSE_SECTIONS) {
            $data['is_locked'] = $this->isLocked();

            if ($this->is_locked_by_admin) {
                $data['lock_reason'] = $data['subscribed']
                    ? 'مشترك ولكن مغلق من قبل الإدارة'
                    : 'غير مشترك ';
            }
        }
        if ($this->type === 'subjects') {
            $subSections = $this->relationLoaded('subSections')
                ? $this->subSections
                : $this->subSections()->get(); 
    
            $data['courses_count'] = $subSections->where('type', Constants::SECTION_TYPE_COURSES)->count();
        }

        return $data;
    }
}