<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class PostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'title'      => $this->title,
            'slug'       => $this->slug,
            'excerpt'    => $this->excerpt,
            'summary'    => $this->summary,           
            'body' => $this->when(! $request->routeIs('api.*.posts.index', 'api.*.feed'), $this->body),
            'image_url' => $this->image ? $this->imageUrl() : null,
            'featured'   => $this->featured,
            'author'     => new UserResource($this->whenLoaded('user')),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }

    private function imageUrl(): string
    {
        $disk = $this->image_disk ?? 'public';
        $storage = Storage::disk($disk);

        return $disk === 'public'
            ? $storage->url($this->image)
            : $storage->temporaryUrl(
                $this->image,
                now()->addMinutes(10)
            );
    }
}