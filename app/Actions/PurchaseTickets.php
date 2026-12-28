<?php

namespace App\Actions;

use App\Enums\EventStatus;
use App\Enums\OrderStatus;
use App\Exceptions\NotEnoughSeatsException;
use App\Models\Order;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseTickets
{
    /**
     * @param  list<string>  $holders
     */
    public function handle(User $user, int $categoryId, int $quantity, array $holders): Order
    {
        return DB::transaction(function () use ($user, $categoryId, $quantity, $holders) {
            $category = TicketCategory::query()->lockForUpdate()->findOrFail($categoryId);
            $event = $category->event()->firstOrFail();

            if ($event->status !== EventStatus::Published || Carbon::parse($event->starts_at)->isPast()) {
                throw ValidationException::withMessages([
                    'ticket_category_id' => 'Cet événement n\'est pas ouvert à la vente.',
                ]);
            }

            $remaining = $category->quota - $category->tickets()->count();

            if ($remaining < $quantity) {
                throw new NotEnoughSeatsException(max(0, $remaining));
            }

            $order = Order::create([
                'user_id' => $user->id,
                'event_id' => $event->id,
                'status' => OrderStatus::Pending,
                'total' => $this->calculateTotal((string) $category->price, $quantity),
                'currency' => $category->currency,
            ]);

            foreach ($holders as $holder) {
                $order->tickets()->create([
                    'ticket_category_id' => $category->id,
                    'code' => (string) Str::uuid(),
                    'holder_name' => $holder,
                ]);
            }

            return $order->load('tickets');
        });
    }

    private function calculateTotal(string $price, int $quantity): string
    {
        preg_match('/\A(\d+)\.(\d{2})\z/', $price, $matches);

        $unitMinor = ((int) $matches[1] * 100) + (int) $matches[2];
        $maximumTotalMinor = 999_999_999_999;

        if ($unitMinor > intdiv($maximumTotalMinor, $quantity)) {
            throw ValidationException::withMessages([
                'quantity' => 'Le montant total dépasse la limite autorisée.',
            ]);
        }

        $totalMinor = $unitMinor * $quantity;

        return intdiv($totalMinor, 100).'.'.str_pad((string) ($totalMinor % 100), 2, '0', STR_PAD_LEFT);
    }
}
