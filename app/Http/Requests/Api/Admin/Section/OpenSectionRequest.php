<?php

namespace App\Http\Requests\Api\Admin\Section;

use App\Models\Exam;
use App\Models\User;
use App\Models\Lesson;
use App\Models\Section;
use App\Constants\Constants;
use App\Models\SectionStudent;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class OpenSectionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
   
    
    function hasLessonsDeep($section)
    {
        if ($section->lessons->isNotEmpty()) {
            return true;
        }
    
        if ($section->children->isEmpty()) {
            return false;
        }
    
        foreach ($section->children as $child) {
            if ($this->hasLessonsDeep($child)) {
                return true;
            }
        }
    
        return false;
    }
    
    public function rules()
    {
        return [
            'section_id' => [
                'required',
                'array',
                'min:1',
            ],
    
            'section_id.*' => [
                'bail',
                'required',
                'integer',
                Rule::exists('sections', 'id')->whereNull('deleted_at'),
    
                function ($attribute, $value, $fail) {
                    $section = \App\Models\Section::with('children.children.lessons', 'lessons')->find($value);
    
                    if (!$section) {
                        $fail(__('messages.section_not_found'));
                        return;
                    }
    
                    if (!$this->hasLessonsDeep($section)) {
                        $fail(__('messages.section_has_no_lessons'));
                    }
                }
            ],
    
            'student_id' => [
                'required',
                'integer',
                function ($attribute, $value, $fail) {
                    $student = \App\Models\User::with('roles')->find($value);
    
                    if (!$student) {
                        $fail('User with id ' . $value . ' not found');
                        return;
                    }
    
                    $sectionIds = request()->input('section_id', []);
    
                    foreach ($sectionIds as $sectionId) {
                        $sectionStudent = \App\Models\SectionStudent::where([
                            'student_id' => $value,
                            'section_id' => $sectionId,
                        ]);
    
                        if ($sectionStudent->exists()) {
                            $fail(__('messages.student_already_own_the_section') . " (section_id: {$sectionId})");
                            return;
                        }
                    }
    
                    // if(!$student->is_active){
                    //     $fail(__('messages.student_is_not_active'));
                    //     return;
                    // }
    
                    if (!$student->hasRole(\App\Constants\Constants::STUDENT_ROLE)) {
                        $fail('User is not a student');
                        return;
                    }
                }
            ],
        ];
    }
    
}
