<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin array
 */
class ContactStatsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     */
    public function toArray($request): array
    {
        return [
            'total_contacts' => $this->resource['total_contacts'],
            'favorite_contacts' => $this->resource['favorite_contacts'],
            'contacts_with_notes' => $this->resource['contacts_with_notes'],
        ];
    }
}
