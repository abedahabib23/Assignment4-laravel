<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
       return [
            'id'          => $this->id,
            'title'       => $this->title,
            'description' => $this->description,
            'is_completed'=> (bool) $this->is_completed,
            'created_at'  => $this->created_at->format('Y-m-d H:i'),
            'updated_at'  => $this->updated_at->format('Y-m-d H:i'),




            'notes_count' => $this->notes->count(),
            'tags_count' => $this->tags->count(),

            // العلاقات
            'notes' => NoteResource::collection($this->whenLoaded('notes')),
            'tags'  => TagResource::collection($this->whenLoaded('tags')),
        ];
    }
}
