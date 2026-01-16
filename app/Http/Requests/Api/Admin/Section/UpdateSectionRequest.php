<?php

namespace App\Http\Requests\Api\Admin\Section;

use App\Constants\Constants;
use App\Traits\HandlesValidationErrorsTrait;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSectionRequest extends FormRequest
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
        return Constants::SECTIONS_TYPES[$this->route('section')->type]['rules']['update'];
    }
}
