<?php

namespace App\Http\Controllers\Api\General\Comment;

use App\Http\Requests\Api\General\Comment\StoreCommentRequest;
use App\Services\General\Comment\CommentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class CommentController extends Controller
{
    protected CommentService $commentService;

    public function __construct(CommentService $commentService)
    {
        $this->commentService = $commentService;
    }

    /**
     * @OA\Post(
     *     path="/comments/platform",
     *     summary="Create a general platform comment",
     *     tags={"Comments"},
     *     security={{ "bearerAuth": {} ,"lmsAuth": {}, "Accept": "application/json" }},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"body"},
     *             @OA\Property(property="body", type="string", example="This is a general platform comment")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Comment created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     */
    public function storePlatformComment(StoreCommentRequest $request): JsonResponse
    {
        $comment = $this->commentService->createPlatformComment($request->body);

        return response()->json([
            'data' => $comment
        ], 200);
    }

    /**
     * @OA\Post(
     *     path="/comments/{type}/{id}",
     *     summary="Create a comment for a model using type and ID",
     *     tags={"Comments"},
     *     security={{ "bearerAuth": {} ,"lmsAuth": {}, "Accept": "application/json" }},
     *     @OA\Parameter(
     *         name="type",
     *         in="path",
     *         required=true,
     *         description="Model type in lowercase (e.g., section)",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Model ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"body"},
     *             @OA\Property(property="body", type="string", example="This is a comment")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Comment created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Model not found"
     *     )
     * )
     */
    public function storeModelComment(StoreCommentRequest $request, string $type, int $id): JsonResponse
    {
        $modelClass = $this->resolveModelClass($type);

        if (!class_exists($modelClass)) {
            return response()->json([], 404);
        }

        $model = $modelClass::find($id);

        if (!$model) {
            return response()->json([], 404);
        }

        $comment = $this->commentService->createModelComment(
            $request->body,
            $model
        );
        

        return response()->json([
            'data' => $comment
        ], 200);
    }

    private function resolveModelClass(string $type): ?string
    {
        $map = [
            'section' => \App\Models\Section::class,
        ];

        return $map[$type] ?? null;
    }



    /**
     * @OA\Get(
     *     path="/admin/comments/platform",
     *     summary="Get all platform comments",
     *     tags={"Admin - Comments"},
     *     security={{ "bearerAuth": {} ,"lmsAuth": {}, "Accept": "application/json" }},
     *     @OA\Response(
     *         response=200,
     *         description="List of platform comments",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="array", @OA\Items(type="object"))
     *         )
     *     )
     * )
     *
     * @OA\Get(
     *     path="/comments/platform",
     *     summary="Get all platform comments",
     *     tags={"Comments"},
     *     @OA\Response(
     *         response=200,
     *         description="List of platform comments",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="array", @OA\Items(type="object"))
     *         )
     *     )
     * )
     */
    public function getPlatformComments(): JsonResponse
    {
        $comments = $this->commentService->getPlatformComments();

        return response()->json([
            'data' => $comments
        ], 200);
    }

    /**
     * @OA\Get(
     *     path="/admin/comments/{type}/{id}",
     *     summary="Get comments for a model using type and ID",
     *     tags={"Admin - Comments"},
     *     security={{ "bearerAuth": {} ,"lmsAuth": {}, "Accept": "application/json" }},
     *     @OA\Parameter(
     *         name="type",
     *         in="path",
     *         required=true,
     *         description="Model type in lowercase (e.g., section)",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Model ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="List of model comments",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="array", @OA\Items(type="object"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Model not found"
     *     )
     * )
     * @OA\Get(
     *     path="/comments/{type}/{id}",
     *     summary="Get comments for a model using type and ID",
     *     tags={"Comments"},
     *     @OA\Parameter(
     *         name="type",
     *         in="path",
     *         required=true,
     *         description="Model type in lowercase (e.g., section)",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Model ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="List of model comments",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="array", @OA\Items(type="object"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Model not found"
     *     )
     * )
     */
    public function getModelComments(string $type, int $id): JsonResponse
    {
        $modelClass = $this->resolveModelClass($type);

        if (!class_exists($modelClass)) {
            return response()->json([], 404);
        }

        $model = $modelClass::find($id);

        if (!$model) {
            return response()->json([], 404);
        }

        $comments = $this->commentService->getModelComments($model);

        return response()->json([
            'data' => $comments
        ], 200);
    }


    /**
     * @OA\Delete(
     *     path="/admin/comments/{id}",
     *     summary="Delete a comment by the owner",
     *     tags={"Admin - Comments"},
     *     security={{ "bearerAuth": {} ,"lmsAuth": {}, "Accept": "application/json" }},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID of the comment",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Comment deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Not authorized to delete this comment"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Comment not found"
     *     )
     * )
     * @OA\Delete(
     *     path="/comments/{id}",
     *     summary="Delete a comment by the owner",
     *     tags={"Comments"},
     *     security={{ "bearerAuth": {} ,"lmsAuth": {}, "Accept": "application/json" }},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID of the comment",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Comment deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Not authorized to delete this comment"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Comment not found"
     *     )
     * )
     */
    public function delete($id)
    {
        try {
            $deleted = $this->commentService->deleteComment($id);

            if (!$deleted) {
                return error('Unauthorized or not found', ['You are not allowed to delete this comment'], 403);
            }

            return success();
        } catch (\Throwable $th) {
            return error($th->getMessage(), [$th->getMessage()], $th->getCode());
        }
    }


}
