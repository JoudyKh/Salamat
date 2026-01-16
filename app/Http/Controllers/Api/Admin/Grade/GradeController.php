<?php

namespace App\Http\Controllers\Api\Admin\Grade;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Admin\Grade\StoreGradeRequest;
use App\Http\Resources\GradeResource;
use App\Models\Grade;
use App\Services\Admin\Grade\GradeService;
use Illuminate\Http\Request;

class GradeController extends Controller
{
    public function __construct(protected GradeService $gradeService)
    {
    }

    /**
     * @OA\Get(
     *     path="/admin/grades",
     *     tags={"Admin", "Admin - Grade"},
     *     summary="Retrieve a list of grades",
     *     security={{ "bearerAuth": {} ,"lmsAuth": {} }},
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/GradeResource")
     *             ),
     *             @OA\Property(property="links", type="object"),
     *             @OA\Property(property="meta", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid request parameters"
     *     )
     * )
     */
    public function index(Request $request)
    {
        return $this->gradeService->getAll($request->trash);
    }

    /**
     * @OA\Get(
     *     path="/admin/grades/{grade}",
     *     summary="Get details of a specific grade (Admin)",
     *     tags={"Admin", "Admin - Grade"},
     *     security={{ "bearerAuth": {} ,"lmsAuth": {} }},
     *     @OA\Parameter(
     *         name="grade",
     *         in="path",
     *         required=true,
     *         description="ID of the grade to retrieve",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successfully retrieved exam details",
     *         @OA\JsonContent(ref="#/components/schemas/GradeResource")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Exam not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Exam not found."),
     *             @OA\Property(property="errors", type="array", @OA\Items(type="string")),
     *             @OA\Property(property="code", type="integer", example=404)
     *         )
     *     ),
     * )
     * 
     */
    public function show(Grade $grade)
    {
        return success(GradeResource::make(
            $grade->loadCount(['students'])
        ) , 200);
    }

    /**
     * @OA\Post(
     *     path="/admin/grades",
     *     tags={"Admin" , "Admin - Grade"},
     *     summary="Create a new grade",
     *     security={{ "bearerAuth": {} ,"lmsAuth": {} }},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(ref="#/components/schemas/StoreGradeRequest") ,
     *         )
     *      ),
     *     @OA\Response(
     *         response=201,
     *         description="Successful operation",
     *         @OA\JsonContent(ref="#/components/schemas/GradeResource")
     *     )
     * )
     */
    public function store(StoreGradeRequest $request)
    {
        try {
            $grade = $this->gradeService->store($request->validated());
            return success(GradeResource::make($grade), 201);
        } catch (\Throwable $th) {
            return error($th->getMessage(), [$th->getMessage()], $th->getCode());
        }
    }

    /**
     * @OA\Post(
     *     path="/admin/grades/{grade_id}",
     *     tags={"Admin", "Admin - Grade"},
     *     summary="Update an existing grade (simulated PUT request)",
     *     security={{ "bearerAuth": {} ,"lmsAuth": {} }},
     *     @OA\Parameter(
     *         name="grade_id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="_method",
     *         in="query",
     *         required=true,
     *         @OA\Schema(type="string", enum={"PUT"}, default="PUT")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(ref="#/components/schemas/StoreGradeRequest") 
     *         )
     *      ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(ref="#/components/schemas/GradeResource")
     *     )
     * )
     */
    public function update( Grade $grade, StoreGradeRequest $request)
    {
        try {
            $this->gradeService->update($grade, $request->validated());
            return success(GradeResource::make($grade));
        } catch (\Throwable $th) {
            return error($th->getMessage(), [$th->getMessage()], $th->getCode());
        }
    }

    /**
     * @OA\Delete(
     *     path="/admin/grades/{grade_id}",
     *     tags={"Admin", "Admin - Grade"},
     *     summary="Delete an grade",
     *     @OA\Parameter(
     *         name="grade_id",
     *         in="path",
     *         description="ID of the grade to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     security={{ "bearerAuth": {} ,"lmsAuth": {} }},
     *     @OA\Parameter(
     *         name="force",
     *         in="query",
     *         required=false,
     *         @OA\Schema(
     *             type="integer",
     *             enum={0,1} ,
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string")
     *         )
     *     )
     * )
     */
    public function delete( Grade $grade, $force = null)
    {
        try {
            return $this->gradeService->delete($grade, request()->boolean('force'));
        } catch (\Throwable $th) {
            return error($th->getMessage(), [$th->getMessage()], $th->getCode());
        }
    }
    /**
     * @OA\Patch(
     *     path="/admin/grades/{grade_id}/restore",
     *     tags={"Admin", "Admin - Grade"},
     *     summary="Restore a soft-deleted grade",
     *     security={{ "bearerAuth": {} ,"lmsAuth": {} }},
     *     @OA\Parameter(
     *         name="grade_id",
     *         in="path",
     *         required=true,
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
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string")
     *         )
     *     )
     * )
     */

    public function restore(Grade $grade)
    {
        if (!$grade->trashed()) {
            return error('not deleted', 'not deleted', 422);
        }
        $grade->restore();
        return success(GradeResource::make($grade));
    }
}
