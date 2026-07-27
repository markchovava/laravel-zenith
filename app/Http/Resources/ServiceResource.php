<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     * 
     * 
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'userId'      => $this->userId,
            'priority'    => (int) $this->priority,
            'name'        => $this->name,
            // Returns the full URL for the image
            'image'       => $this->image ?? null,
            'description' => $this->description,
            'status'      => $this->status,
            'createdAt'  => $this->created_at,
            'updatedAt'  => $this->updated_at,
            // Only include user if loaded via Service::with('user')
            'user'        => new UserResource($this->whenLoaded('user')),
        ];
    }
}
