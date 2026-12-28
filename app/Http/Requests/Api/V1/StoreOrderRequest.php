<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'ticket_category_id' => ['required', 'integer', 'exists:ticket_categories,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'holders' => ['required', 'array', 'min:1'],
            'holders.*' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $quantity = $this->input('quantity');
                $holders = $this->input('holders');

                if (is_numeric($quantity) && is_array($holders) && count($holders) !== (int) $quantity) {
                    $validator->errors()->add('holders', 'Le nombre de titulaires doit correspondre à la quantité.');
                }
            },
        ];
    }
}
