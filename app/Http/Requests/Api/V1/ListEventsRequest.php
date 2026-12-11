<?php

namespace App\Http\Requests\Api\V1;

use App\DataTransferObjects\EventFilters;
use App\Enums\EventCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListEventsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'filter' => ['sometimes', 'array:city,category,starts_after,starts_before,price_max,available'],
            'filter.city' => ['sometimes', 'string', 'max:100'],
            'filter.category' => ['sometimes', Rule::enum(EventCategory::class)],
            'filter.starts_after' => ['sometimes', 'date'],
            'filter.starts_before' => ['sometimes', 'date', 'after_or_equal:filter.starts_after'],
            'filter.price_max' => ['sometimes', 'integer', 'min:0'],
            'filter.available' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
            'sort' => ['sometimes', 'string', Rule::in(['starts_at', '-starts_at', 'title', '-title', 'price', '-price'])],
            'q' => ['sometimes', 'string', 'min:3', 'max:100'],
        ];
    }

    public function filters(): EventFilters
    {
        /** @var array<string, mixed> $filter */
        $filter = $this->validated('filter', []);
        /** @var string|null $sort */
        $sort = $this->validated('sort');
        /** @var string|null $search */
        $search = $this->validated('q');

        return EventFilters::fromArray($filter, $this->integer('per_page', 15), $sort, $search);
    }
}
