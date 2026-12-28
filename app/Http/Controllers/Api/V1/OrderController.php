<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\PurchaseTickets;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreOrderRequest;
use App\Http\Resources\V1\OrderResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request, PurchaseTickets $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        return OrderResource::make($action->handle(
            $user,
            $data['ticket_category_id'],
            $data['quantity'],
            $data['holders'],
        ))->response()->setStatusCode(201);
    }
}
