<?php

namespace App\Http\Requests\Api\Admin\SubscriptionRequest;

use Illuminate\Foundation\Http\FormRequest;

/**
 * @OA\Schema(
 *     schema="EnrollStudentRequest",
 *     type="object",
 *     required={"section_id", "student_id"},
 *     @OA\Property(
 *         property="section_id",
 *         type="integer",
 *         example=5,
 *         description="ID of the section to enroll the student into"
 *     ),
 *     @OA\Property(
 *         property="student_id",
 *         type="integer",
 *         example=12,
 *         description="ID of the student to enroll"
 *     )
 * )
 */
class EnrollStudentRequest extends FormRequest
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
    public function rules(): array
    {
        return [
            'section_id' => 'required|exists:sections,id',
            'student_id' => 'required|exists:users,id',
                ];
    }
}
