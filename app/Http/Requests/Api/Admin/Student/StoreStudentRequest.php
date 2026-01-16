<?php

namespace App\Http\Requests\Api\Admin\Student;
use App\Constants\Constants;

use Illuminate\Validation\Rule;
use App\Http\Requests\Api\Admin\User\StoreUserRequest;

/**
 * @OA\Schema(
 *     schema="StoreStudentRequest",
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
 *     @OA\Property(property="location", type="string", example="Abed Street"),
 *     @OA\Property(property="gender", type="string", enum={"MALE", "FEMALE"}, example="male"),
 * )
 */
class StoreStudentRequest extends StoreUserRequest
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
        $parentRules = parent::rules();

        $studentRules = [
            // 'phone_number_country_code' => ['string', 'min:1', 'max:255'],
            // 'family_phone_number_country_code' => ['string', 'min:1', 'max:255'],
            'full_name' => ['required', 'string', 'max:255'],
            'father_name' => ['required', 'string', 'max:255'],
            'mother_name' => ['required', 'string', 'max:255'],
            // 'username' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users')->whereNull('deleted_at'),
            ],
            'birth_date' => ['required', 'string', 'date_format:Y-m-d'],
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')->whereNull('deleted_at')],
            'grade_id' => ['required', 'integer', Rule::exists('grades', 'id')->whereNull('deleted_at')],
            'family_phone_number' => ['required', 'string', 'max:255'],
            // 'phone_number' => ['required', 'string', 'max:255'],
            'phone_number' => [
                'nullable',
                'string',
                Rule::unique('users')->whereNull('deleted_at'),
            ],
            // 'description' => ['string', 'max:40000'],
            'location' => ['required', 'string','max:255'],
            'password' => 'required|min:8|confirmed',
            'gender' => ['required', Rule::in([Constants::MALE_GENDER, Constants::FEMALE_GENDER])],


        ];

        return array_merge($parentRules, $studentRules);
    }
}
