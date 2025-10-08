<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\TagRequest;
use App\Http\Resources\TagResource;
use App\Models\Tag;
use App\Traits\ApiResponse;
/**
 * @OA\Tag(
 *     name="Tags",
 *     description="API Endpoints for managing tags"
 * )
 */
class TagController extends Controller
{
    use ApiResponse;

/**
 * @OA\Get(
 *     path="/api/tags",
 *     summary="Get all tags",
 *     tags={"Tags"},
 *     @OA\Response(
 *         response=200,
 *         description="List of tags",
 *         @OA\JsonContent(
 *             type="array",
 *             @OA\Items(
 *                 @OA\Property(property="id", type="integer", example=1),
 *                 @OA\Property(property="name", type="string", example="Education"),
 *                 @OA\Property(property="created_at", type="string", example="2025-10-07T10:00:00Z"),
 *                 @OA\Property(property="updated_at", type="string", example="2025-10-07T10:00:00Z")
 *             )
 *         )
 *     )
 * )
 */
    public function index()
    {
        $tags = Tag::paginate(10);
        return $this->successResponse([
            'data' => TagResource::collection($tags),
            'meta' => [
                'current_page' => $tags->currentPage(),
                'per_page' => $tags->perPage(),
                'total' => $tags->total(),
                'last_page' => $tags->lastPage(),
            ]
        ], 'Tags retrieved successfully');
    }

    /**
 * @OA\Post(
 *     path="/api/tags",
 *     summary="Create a new tag",
 *     tags={"Tags"},
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"name"},
 *             @OA\Property(property="name", type="string", example="Education")
 *         )
 *     ),
 *     @OA\Response(
 *         response=201,
 *         description="Tag created successfully",
 *         @OA\JsonContent(
 *             @OA\Property(property="id", type="integer", example=1),
 *             @OA\Property(property="name", type="string", example="Education"),
 *             @OA\Property(property="created_at", type="string", example="2025-10-07T10:00:00Z"),
 *             @OA\Property(property="updated_at", type="string", example="2025-10-07T10:00:00Z")
 *         )
 *     )
 * )
 */
    public function store(TagRequest $request)
    {
        $tag = Tag::create($request->validated());
        return $this->successResponse(new TagResource($tag), 'Tag created successfully', 201);
    }


    /**
 * @OA\Get(
 *     path="/api/tags/{id}",
 *     summary="Get a single tag",
 *     tags={"Tags"},
 *     @OA\Parameter(
 *         name="id",
 *         in="path",
 *         required=true,
 *         description="Tag ID",
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Tag retrieved successfully",
 *         @OA\JsonContent(
 *             @OA\Property(property="id", type="integer", example=1),
 *             @OA\Property(property="name", type="string", example="Education"),
 *             @OA\Property(property="created_at", type="string", example="2025-10-07T10:00:00Z"),
 *             @OA\Property(property="updated_at", type="string", example="2025-10-07T10:00:00Z")
 *         )
 *     )
 * )
 */
    public function show(Tag $tag)
    {
        return $this->successResponse(new TagResource($tag), 'Tag retrieved successfully');
    }


    /**
 * @OA\Put(
 *     path="/api/tags/{id}",
 *     summary="Update an existing tag",
 *     tags={"Tags"},
 *     @OA\Parameter(
 *         name="id",
 *         in="path",
 *         required=true,
 *         description="Tag ID",
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             @OA\Property(property="name", type="string", example="Science")
 *         )
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Tag updated successfully",
 *         @OA\JsonContent(
 *             @OA\Property(property="id", type="integer", example=1),
 *             @OA\Property(property="name", type="string", example="Science"),
 *             @OA\Property(property="created_at", type="string", example="2025-10-07T10:00:00Z"),
 *             @OA\Property(property="updated_at", type="string", example="2025-10-07T10:30:00Z")
 *         )
 *     )
 * )
 */
    public function update(TagRequest $request, Tag $tag)
    {
        $tag->update($request->validated());
        return $this->successResponse(new TagResource($tag), 'Tag updated successfully');
    }


    /**
 * @OA\Delete(
 *     path="/api/tags/{id}",
 *     summary="Delete a tag",
 *     tags={"Tags"},
 *     @OA\Parameter(
 *         name="id",
 *         in="path",
 *         required=true,
 *         description="Tag ID",
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Tag deleted successfully",
 *         @OA\JsonContent(
 *             @OA\Property(property="message", type="string", example="Tag deleted successfully")
 *         )
 *     )
 * )
 */
    public function destroy(Tag $tag)
    {
        $tag->delete();
        return $this->successResponse(null, 'Tag deleted successfully');
    }
}
