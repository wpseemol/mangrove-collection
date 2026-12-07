<?php

namespace App\Http\Controllers\Api\V1\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddressRequest;
use App\Http\Resources\AddressResource;
use App\Models\Address;
use App\Services\AccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AddressController extends Controller
{
    public function __construct(protected AccountService $account) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return AddressResource::collection(
            $request->user()->addresses()->orderByDesc('is_default')->latest()->get()
        );
    }

    public function store(AddressRequest $request): JsonResponse
    {
        $address = $this->account->createAddress($request->user(), $request->validated());

        return (new AddressResource($address))->response()->setStatusCode(201);
    }

    public function show(Request $request, int $address): AddressResource
    {
        return new AddressResource($this->find($request, $address));
    }

    public function update(AddressRequest $request, int $address): AddressResource
    {
        $model = $this->account->updateAddress($request->user(), $this->find($request, $address), $request->validated());

        return new AddressResource($model);
    }

    public function destroy(Request $request, int $address): JsonResponse
    {
        $this->account->deleteAddress($request->user(), $this->find($request, $address));

        return response()->json(null, 204);
    }

    protected function find(Request $request, int $id): Address
    {
        return $request->user()->addresses()->findOrFail($id);
    }
}
