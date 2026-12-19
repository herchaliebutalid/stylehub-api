<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\ShopStaff
 */
class StaffResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'name' => $this->name,

            'position' => $this->position,

            'is_active' => $this->is_active,

            'service_ids' => $this->whenLoaded(
                'services',
                fn (): array => $this->services
                    ->pluck('id')
                    ->map(
                        fn ($id): int => (int) $id
                    )
                    ->values()
                    ->all()
            ),
        ];
    }
}