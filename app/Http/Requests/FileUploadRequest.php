<?php

namespace App\Http\Requests;

use App\Models\Info;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class FileUploadRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request-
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
    public function rules(): array
    {
        return [
            "chunk"=>['required','file'],
            "chunk_index"=>['required',"integer"],
            "total_chunks"=>['required',"integer"],
            "file_index" => ['required','integer']
        ];
    }
}