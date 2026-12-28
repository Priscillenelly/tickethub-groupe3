<?php

namespace App\Models;

use App\Enums\EventCategory;
use App\Enums\EventStatus;
use Database\Factories\EventFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/** @property EventStatus $status */
#[Fillable(['organizer_id', 'venue_id', 'title', 'description', 'category', 'status', 'starts_at', 'ends_at'])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => EventCategory::class,
            'status' => EventStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', EventStatus::Published);
    }

    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->where('starts_at', '>', now());
    }

    #[Scope]
    protected function inCity(Builder $query, string $city): void
    {
        $query->whereHas('venue', fn (Builder $venue) => $venue->where('city', $city));
    }

    #[Scope]
    protected function inCategory(Builder $query, string $category): void
    {
        $query->where('category', $category);
    }

    #[Scope]
    protected function startsAfter(Builder $query, DateTimeInterface $date): void
    {
        $query->where('starts_at', '>=', $date);
    }

    #[Scope]
    protected function startsBefore(Builder $query, DateTimeInterface $date): void
    {
        $query->where('starts_at', '<=', $date);
    }

    #[Scope]
    protected function withTicketCategory(Builder $query, ?int $priceMax = null, bool $available = false): void
    {
        if ($priceMax === null && ! $available) {
            return;
        }

        $query->whereHas('ticketCategories', function (Builder $category) use ($priceMax, $available) {
            if ($priceMax !== null) {
                $category->where('price', '<=', $priceMax);
            }

            if ($available) {
                $category->whereRaw(
                    'ticket_categories.quota > (select count(*) from tickets where tickets.ticket_category_id = ticket_categories.id)'
                );
            }
        });
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function ticketCategories(): HasMany
    {
        return $this->hasMany(TicketCategory::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function tickets(): HasManyThrough
    {
        return $this->hasManyThrough(Ticket::class, TicketCategory::class);
    }
}
