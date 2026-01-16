<?php

namespace App\Http\Requests\Api\Admin\Section;

use App\Constants\Constants;
use Illuminate\Foundation\Http\FormRequest;
use App\Traits\HandlesValidationErrorsTrait;
use Illuminate\Support\Facades\Log;

class StoreSectionRequest extends FormRequest
{
    // use HandlesValidationErrorsTrait;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation()
    {
        //trim(null) returns "" not null 
        // $this->merge([
        //     'type' => $this->route('type') ? trim($this->route('type')) : 'super',
        // ]);
        $fullUrl = $this->url(); 

        $type = $this->route('type');
        if (!$type) {
            if (str_contains($fullUrl, 'subjects')) {
                $type = 'subjects';
            } else {
                $type = 'super';
            }
        }
        $this->merge([
            'type' => trim($type),
        ]);

        if ($this->has('is_locked_by_admin')) {
            $this->merge([
                'is_locked_by_admin' => filter_var($this->input('is_locked_by_admin'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE),
            ]);
        }
    
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules()
    {
        \Log::info('Request Data:', $this->all());
        return array_merge(
            Constants::SECTIONS_TYPES[$this->type]['rules']['create'],
            ['type' => 'in:' . implode(',', array_keys(Constants::SECTIONS_TYPES))]
        );
    }
}