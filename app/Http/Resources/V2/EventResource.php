<?php

namespace App\Http\Resources\V2;

use App\Http\Resources\V1\VenueResource;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @mixin Event
 *
 * @property-read int|float|string|null $ticket_categories_min_price
 */
class EventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'status' => $this->status,

            'starts_at' => Carbon::parse($this->starts_at)->toIso8601String(),
            'ends_at' => Carbon::parse($this->ends_at)->toIso8601String(),

            'venue' => VenueResource::make(
                $this->whenLoaded('venue')
            ),

            'price_from' => $this->when(
                array_key_exists(
                    'ticket_categories_min_price',
                    $this->resource->getAttributes()
                ),
                fn () => Money::from($this->ticket_categories_min_price),
            ),

            'ticket_categories' => TicketCategoryResource::collection(
                $this->whenLoaded('ticketCategories')
            ),
        ];
    }
}
