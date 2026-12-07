<?php

namespace App\Http\Controllers\Api\V1\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\CheckoutService;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    /**
     * Guests and signed-in customers can both check out; a session cookie,
     * when present, links the order to the account.
     */
    public function store(CheckoutRequest $request, CheckoutService $checkout): JsonResponse
    {
        $order = $checkout->place($request->validated(), $request->user('sanctum'));

        return (new OrderResource($order))->response()->setStatusCode(201);
    }

    /**
     * Current prices and delivery charges for the cart; the order itself is priced the same way.
     */
    public function quote(Request $request, OrderService $orders): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.variant_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        return response()->json(['data' => $orders->quote($data['items'])]);
    }

    /**
     * Guest order tracking: requires both the order number and the phone used.
     */
    public function track(Request $request, CheckoutService $checkout): OrderResource
    {
        $data = $request->validate(CheckoutService::trackingRules());

        $order = $checkout->track($data['order_number'], $data['phone'])
            ?? throw (new ModelNotFoundException)->setModel(Order::class);

        return new OrderResource($order);
    }
}
