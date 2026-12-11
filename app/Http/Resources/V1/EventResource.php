<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\MissingValue;

class EventResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $minPrice = $this->whenAggregated('ticketCategories', 'price', 'min');

        return array_merge(parent::toArray($request), [
            // Omit when not aggregated; null means no ticket categories. Prices are integer FCFA.
            'price_from' => $minPrice instanceof MissingValue || $minPrice === null
                ? $minPrice
                : (int) $minPrice,
            'ticket_categories' => TicketCategoryResource::collection($this->whenLoaded('ticketCategories')),
        ]);
    }
}
