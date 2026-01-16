<?php

namespace App\Http\Controllers\Api\Admin\Export;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Services\Admin\Export\StudentExportService;

/**
 * @OA\Tag(
 *     name="Admin - Export",
 *     description="Export student reports as PDF or Excel"
 * )
 */
class StudentExportController extends Controller
{
    protected StudentExportService $exportService;

    public function __construct(StudentExportService $exportService)
    {
        $this->exportService = $exportService;
    }

    /**
     * @OA\Post(
     *     path="/admin/export/students",
     *     summary="Export students based on filters",
     *     tags={"Admin - Export"},
     *     security={{ "bearerAuth": {} }},
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="all_students", type="boolean", example=false),
     *             @OA\Property(property="grade_id", type="integer", example=3),
     *             @OA\Property(property="section_id", type="integer", example=8),
     *             @OA\Property(property="type", type="string", enum={"pdf", "excel"}, example="pdf"),
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Success",
     *         @OA\JsonContent(
     *             @OA\Property(property="url", type="string", example="/storage/reports/students_export_20250706_1400.pdf")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error"
     *     )
     * )
     */
    public function exportStudents(Request $request)
    {
        try {
            return $this->exportService->downloadStudents($request);
        } catch (\Throwable $th) {
            return error($th->getMessage(), [$th->getMessage()], $th->getCode());
        }
    }

    /**
     * @OA\Get(
     *     path="/admin/export/student-activity/{studentId}",
     *     summary="Export student activity report",
     *     tags={"Admin - Export"},
     *     security={{ "bearerAuth": {} }},
     *     @OA\Parameter(
     *         name="studentId",
     *         in="path",
     *         required=true,
     *         description="ID of the student",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="type",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="string", enum={"pdf", "excel"}, default="pdf")
     *     ),
     *     @OA\Response(response=200, description="Success"),
     *     @OA\Response(response=404, description="Student not found")
     * )
     */
    public function exportStudentActivity(Request $request, int $studentId)
    {
        try {
            $student = User::findOrFail($studentId);
            return $this->exportService->downloadStudentActivity($student, $request->input('type', 'pdf'));
        } catch (\Throwable $th) {
            return error($th->getMessage(), [$th->getMessage()], $th->getCode());
        }
    }
}
