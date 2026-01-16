<?php

namespace App\Http\Controllers\Api\Admin\Student;

use App\Models\User;
use App\Constants\Constants;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\StudentResource;
use App\Services\Admin\Student\StudentService;
use App\Http\Requests\Api\Admin\Student\StoreStudentRequest;
use App\Http\Requests\Api\Admin\Student\UpdateStudentRequest;
use App\Http\Requests\Api\Admin\Student\BulkDeleteStudentRequest;
use Illuminate\Support\Facades\Log;
class StudentController extends Controller
{
    public function __construct(protected StudentService $studentService)
    {
    }

    /**
     * @OA\Post(
     *     path="/admin/students",
     *     tags={"Admin", "Admin - Students"},
     *     summary="Store a new student",
     *     description="Create a new student record. Returns the created student resource.",
     *     security={{ "bearerAuth": {} ,"lmsAuth": {} }},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(ref="#/components/schemas/StoreStudentRequest")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Student created successfully",
     *         @OA\JsonContent(ref="#/components/schemas/StudentResource")
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Validation failed")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="An unexpected error occurred")
     *         )
     *     )
     * )
     */
    public function store(StoreStudentRequest $request): JsonResponse
    {
        try {
            $student = $this->studentService->store($request, Constants::STUDENT_ROLE);
            return success(StudentResource::make($student?->loadMissing(['images' , 'city', 'grade'])));
        } catch (\Throwable $th) {
            return error($th->getMessage(), [$th->getMessage()], $th->getCode());
        }
    }

    /**
     * @OA\Post(
     *     path="/admin/students/{user}",
     *     tags={"Admin", "Admin - Students"},
     *     summary="Update an existing student",
     *     description="Update details of an existing student. Returns the updated student resource.",
     *     security={{ "bearerAuth": {} ,"lmsAuth": {} }},
     *     @OA\Parameter(
     *         name="_method",
     *         in="query",
     *         required=true,
     *         description="Override HTTP method",
     *         @OA\Schema(type="string", example="PUT")
     *     ),
     *     @OA\Parameter(
     *         name="user",
     *         in="path",
     *         required=true,
     *         description="ID of the student to update",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(ref="#/components/schemas/UpdateStudentRequest")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Student updated successfully",
     *         @OA\JsonContent(ref="#/components/schemas/StudentResource")
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Validation failed")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Student not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Student not found")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="An unexpected error occurred")
     *         )
     *     )
     * )
     */
    public function update(User $student, UpdateStudentRequest $request): JsonResponse
    {
        try {
            $this->studentService->update($student, $request->validated());
            return success(StudentResource::make($student?->loadMissing(['images' , 'city', 'grade'])));
        } catch (\Throwable $th) {
            return error($th->getMessage(), [$th->getMessage()], $th->getCode());
        }
    }

    /**
     * @OA\Delete(
     *     path="admin/students/{student}",
     *     summary="Delete a student",
     *     description="Deletes a student. If `force` is specified, the student will be permanently deleted; otherwise, it will be soft deleted.",
     *     operationId="deleteStudent",
     *     tags={"Admin", "Admin - Students"},
     *     security={{ "bearerAuth": {} ,"lmsAuth": {} }},
     *     @OA\Parameter(
     *         name="student",
     *         in="path",
     *         required=true,
     *         description="ID of the student to delete",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="force",
     *         in="query",
     *         description="If true, performs a force delete; if not provided, performs a soft delete",
     *         required=false,
     *         @OA\Schema(
     *             type="integer",
     *             enum={0,1} ,
     *         )
     *     ),
     *     @OA\Response(
     *         response="200",
     *         description="Successfully deleted student",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response="400",
     *         description="Bad request, possibly due to invalid parameters",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Invalid request")
     *         )
     *     ),
     *     @OA\Response(
     *         response="404",
     *         description="Student not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Student not found")
     *         )
     *     ),
     *     @OA\Response(
     *         response="500",
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Server error")
     *         )
     *     )
     * )
     */
    public function delete(User $student, $force = null): JsonResponse
    {
        
        try {
            $this->studentService->delete($student, request()->boolean('force'));
            return success();
        } catch (\Throwable $th) {
            return error($th->getMessage(), [$th->getMessage()], $th->getCode());
        }
    }

    /**
     * @OA\Post(
     *     path="/admin/students/bulk-delete",
     *     tags={"Admin", "Admin - Students"},
     *     security={{ "bearerAuth": {} ,"lmsAuth": {} }},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(ref="#/components/schemas/BulkDeleteStudentRequest")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="An unexpected error occurred")
     *         )
     *     )
     * )
     */
    public function bulkDelete(BulkDeleteStudentRequest $request)
    {
        try {
            $this->studentService->bulkDelete($request);
            return success();
        } catch (\Throwable $th) {
            return error($th->getMessage(), [$th->getMessage()], $th->getCode());
        } 
    }

    public function restore()
    {
        
    }

/**
 * @OA\Get(
 *     path="/admin/students/search",
 *     tags={"Admin", "Admin - Students"},
 *     summary="Search students with filters and optional pagination",
 *     description="Search students by filters. Supports pagination with 'paginate' and 'limit' query parameters.",
 *     security={{ "bearerAuth": {} ,"lmsAuth": {} }},
 *
 *     @OA\Parameter(
 *         name="full_name",
 *         in="query",
 *         description="Filter by student's full name",
 *         required=false,
 *         @OA\Schema(type="string")
 *     ),
 *     @OA\Parameter(
 *         name="father_name",
 *         in="query",
 *         description="Filter by father's name",
 *         required=false,
 *         @OA\Schema(type="string")
 *     ),
 *     @OA\Parameter(
 *         name="mother_name",
 *         in="query",
 *         description="Filter by mother's name",
 *         required=false,
 *         @OA\Schema(type="string")
 *     ),
 *     @OA\Parameter(
 *         name="username",
 *         in="query",
 *         description="Filter by username",
 *         required=false,
 *         @OA\Schema(type="string")
 *     ),
 *     @OA\Parameter(
 *         name="city_id",
 *         in="query",
 *         description="Filter by city ID",
 *         required=false,
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Parameter(
 *         name="phone_number",
 *         in="query",
 *         description="Filter by phone number",
 *         required=false,
 *         @OA\Schema(type="string")
 *     ),
 *     @OA\Parameter(
 *         name="grade_id",
 *         in="query",
 *         description="Filter by grade ID",
 *         required=false,
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Parameter(
 *         name="gender",
 *         in="query",
 *         description="Filter by gender",
 *         required=false,
 *         @OA\Schema(type="string", enum={"MALE", "FEMALE"})
 *     ),
  *     @OA\Parameter(
 *         name="birth_day",
 *         in="query",
 *         description="Filter by birth day (1-31)",
 *         required=false,
 *         @OA\Schema(type="integer", minimum=1, maximum=31)
 *     ),
 *     @OA\Parameter(
 *         name="birth_month",
 *         in="query",
 *         description="Filter by birth month (1-12)",
 *         required=false,
 *         @OA\Schema(type="integer", minimum=1, maximum=12)
 *     ),
 *     @OA\Parameter(
 *         name="birth_year",
 *         in="query",
 *         description="Filter by birth year (e.g., 2005)",
 *         required=false,
 *         @OA\Schema(type="integer", example=2005)
 *     ),
 *     @OA\Parameter(
 *         name="paginate",
 *         in="query",
 *         description="Paginate results: 1 to paginate, 0 or omitted to get all results",
 *         required=false,
 *         @OA\Schema(type="integer", enum={0,1}, example=1)
 *     ),
 *     @OA\Parameter(
 *         name="limit",
 *         in="query",
 *         description="Number of results per page when paginating (default is 15)",
 *         required=false,
 *         @OA\Schema(type="integer", example=15)
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="List of students matching filters",
 *         @OA\JsonContent(
 *             type="object",
 *             @OA\Property(
 *                 property="data",
 *                 type="array",
 *                 @OA\Items(ref="#/components/schemas/StudentResource")
 *             ),
 *             @OA\Property(
 *                 property="meta",
 *                 type="object",
 *                 description="Pagination metadata, present only if paginated",
 *                 @OA\Property(property="current_page", type="integer"),
 *                 @OA\Property(property="last_page", type="integer"),
 *                 @OA\Property(property="per_page", type="integer"),
 *                 @OA\Property(property="total", type="integer")
 *             )
 *         )
 *     ),
 *     @OA\Response(
 *         response=500,
 *         description="Server error",
 *         @OA\JsonContent(
 *             @OA\Property(property="message", type="string", example="An unexpected error occurred")
 *         )
 *     )
 * )
 */
public function search(): JsonResponse
{
    try {
        $filters = [
            'full_name'    => request('full_name'),
            'father_name'  => request('father_name'),
            'mother_name'  => request('mother_name'),
            'username'     => request('username'),
            'city_id'      => request('city_id'),
            'gender' => request('gender'),
            'phone_number' => request('phone_number'),
            'grade_id'     => request('grade_id'),
            'birth_day'    => request('birth_day'),
            'birth_month'  => request('birth_month'),
            'birth_year'   => request('birth_year'),

        ];

        $query = User::query()
            ->filterStudents($filters)
            ->with(['city', 'grade']);

        $shouldPaginate = request()->boolean('paginate');
        $limit = request()->has('limit') ? (int) request('limit') : 15;

        // Log::info('Searching students', [
        //     'filters' => $filters,
        //     'paginate' => $shouldPaginate,
        //     'limit' => $limit,
        // ]);
        $students = $shouldPaginate
            ? $query->paginate($limit)
            : $query->get();

        return success(StudentResource::collection($students));
    } catch (\Throwable $th) {
        return error($th->getMessage(), [$th->getMessage()], $th->getCode());
    }
}



    /**
     * @OA\Post(
     *     path="/admin/students/{id}/activate",
     *     tags={"Admin", "Admin - Students"},
     *     summary="Activate student account",
     *     description="Activate a student account by user ID",
     *     security={{ "bearerAuth": {}, "lmsAuth": {} }},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="User ID of the student",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Account activated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="The account has been activated successfully.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Account not found or already active"
     *     )
     * )
     */
    public function activate($id)
    {
        try {
            return success($this->studentService->activateStudentAccountById($id));
        } catch (\Throwable $th) {
            return error($th->getMessage(), [$th->getMessage()], $th->getCode());
        }
    }

    /**
     * @OA\Post(
     *     path="/admin/students/{id}/deactivate",
     *     tags={"Admin", "Admin - Students"},
     *     summary="Deactivate student account",
     *     description="Deactivate a student account by user ID",
     *     security={{ "bearerAuth": {}, "lmsAuth": {} }},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="User ID of the student",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Account deactivated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="The account has been deactivated successfully.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Account not found or already deactivated"
     *     )
     * )
     */
    public function deactivate($id)
    {
        try {
            return success($this->studentService->deactivateStudentAccountById($id));
        } catch (\Throwable $th) {
            return error($th->getMessage(), [$th->getMessage()], $th->getCode());
        }
    }



}
