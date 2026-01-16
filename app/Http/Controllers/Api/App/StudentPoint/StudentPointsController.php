<?php

namespace App\Http\Controllers\Api\App\StudentPoint;

use App\Http\Controllers\Controller;
use App\Services\App\StudentPoint\PointService;
use Illuminate\Http\Request;
use App\Services\General\Info\InfoService;

class StudentPointsController extends Controller
{
    protected $studentPointService;

    public function __construct(PointService $studentPointService, protected InfoService $infoService)
    {
        $this->studentPointService = $studentPointService;
        $this->infoService = $infoService;


    }

    /**
     * @OA\Get(
     *     path="/points",
     *     summary="Get current student points",
     *     description="Return the current total points of the authenticated student",
     *     tags={"App", "App - Points"},
     *     security={{ "bearerAuth": {}, "lmsAuth": {} }},
     *     @OA\Response(
     *         response=200,
     *         description="Successful response with current points",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="points", type="integer", example=150)
     *             ),
     *             @OA\Property(property="message", type="string", example="Success"),
     *             @OA\Property(property="code", type="integer", example=200)
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Can not access"),
     *             @OA\Property(property="errors", type="string", example="You cannot know your points if you are not logged in"),
     *             @OA\Property(property="code", type="integer", example=401)
     *         )
     *     )
     * )
     */
    public function getPoints()
    {
        $points = $this->studentPointService->getStudentPoints();
        $allInfo = $this->infoService->getAll();
        $extraData['info_points'] = $allInfo['info_points'] ?? [];
   
        return success($points , 200 , $extraData);
    }

    /**
     * @OA\Get(
     *     path="/points/history",
     *     summary="Get student points history",
     *     description="Return paginated history of student points transactions",
     *     tags={"App", "App - Points"},
     *     security={{ "bearerAuth": {}, "lmsAuth": {} }},
     *     @OA\Response(
     *         response=200,
     *         description="Successful response with paginated points history",
     *             @OA\Property(property="message", type="string", example="Success"),
     *             @OA\Property(property="code", type="integer", example=200)
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Student not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Not Found"),
     *             @OA\Property(property="errors", type="string", example="Student not found"),
     *             @OA\Property(property="code", type="integer", example=404)
     *         )
     *     )
     * )
     */
    public function getPointsHistory()
    {
        return $this->studentPointService->getStudentPointsHistory();
    }
}
