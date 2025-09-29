<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\TagRequest;
use App\Http\Resources\TagResource;
use App\Models\Tag;
use App\Traits\ApiResponse;

class TagController extends Controller
{
    use ApiResponse;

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

    public function store(TagRequest $request)
    {
        $tag = Tag::create($request->validated());
        return $this->successResponse(new TagResource($tag), 'Tag created successfully', 201);
    }

    public function show(Tag $tag)
    {
        return $this->successResponse(new TagResource($tag), 'Tag retrieved successfully');
    }

    public function update(TagRequest $request, Tag $tag)
    {
        $tag->update($request->validated());
        return $this->successResponse(new TagResource($tag), 'Tag updated successfully');
    }

    public function destroy(Tag $tag)
    {
        $tag->delete();
        return $this->successResponse(null, 'Tag deleted successfully');
    }
}
