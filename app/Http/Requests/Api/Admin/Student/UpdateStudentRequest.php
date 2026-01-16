<?php

namespace App\Http\Requests\Api\Admin\Student;
use App\Constants\Constants;

use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use App\Http\Requests\Api\Admin\User\UpdateUserRequest;

/**
 * @OA\Schema(
 *     schema="UpdateStudentRequest",
 *     type="object",
 *     @OA\Property(property="city_id", type="integer"),
 *     @OA\Property(property="grade_id", type="integer"),
 *     @OA\Property(property="username", type="string", example="johndoe"),
 *     @OA\Property(property="father_name", type="string", example="John"),
 *     @OA\Property(property="mother_name", type="string", example="Doe"),
 *     @OA\Property(property="family_phone_number", type="string", example="1234567890"),
 *     @OA\Property(property="phone_number", type="string", example="1234567890"),
 *     @OA\Property(property="password", type="string", example="password123"),
 *     @OA\Property(property="password_confirmation", type="string", example="password123"),
 *     @OA\Property(property="image", type="string", format="binary"),
 *     @OA\Property(property="full_name", type="string", example="John d d"),
 *     @OA\Property(property="birth_date", type="string", example="2000-02-02"),
 *    @OA\Property(property="location", type="string", example="Abed Street Damascus"),
 *     @OA\Property(property="is_banned", type="integer" , enum={1,0}),
 *     @OA\Property(property="is_active", type="integer" , enum={1,0}),
 * )
 */
class UpdateStudentRequest extends UpdateUserRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $parentRules = parent::rules();

        $studentRules = [
            'full_name' => ['nullable', 'string', 'max:255'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'mother_name' => ['nullable', 'string', 'max:255'],
            // 'username' => ['nullable', 'string', 'max:255'],
            'username' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('users')->whereNull('deleted_at'),
            ],
            'birth_date' => ['nullable', 'string', 'date_format:Y-m-d'],
            'city_id' => ['nullable', 'integer', Rule::exists('cities', 'id')->whereNull('deleted_at')],
            'grade_id' => ['nullable', 'integer', Rule::exists('cities', 'id')->whereNull('deleted_at')],
            'family_phone_number' => ['nullable', 'string', 'max:255'],
            'phone_number' => [
                'nullable',
                'string',
                Rule::unique('users')->whereNull('deleted_at'),
            ],
            'location' => ['nullable', 'string','max:255'],
            'password' => 'nullable|min:8|confirmed',
            'gender' => ['nullable', Rule::in([Constants::MALE_GENDER, Constants::FEMALE_GENDER])],
            'is_active' => ['boolean'],
            'is_banned' => ['boolean'],

        ];

        return array_merge($parentRules, $studentRules);
    }
}
