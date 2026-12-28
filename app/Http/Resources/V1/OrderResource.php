<?php

namespace App\Http\Resources\V1;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'total' => $this->total,
            'currency' => $this->currency,
            'tickets' => $this->tickets->map(fn ($ticket) => [
                'id' => $ticket->id,
                'code' => $ticket->code,
                'holder_name' => $ticket->holder_name,
            ]),
        ];
    }
}
