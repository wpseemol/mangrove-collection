<?php

namespace App\Http\Controllers\Api\V1\Storefront;

use App\Http\Controllers\Controller;
use App\Services\NewsletterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    /**
     * Newsletter sign-up. The reply is the same whether the address is new, already subscribed or
     * coming back after unsubscribing, so the form can't be used to find out who is on the list.
     */
    public function store(Request $request, NewsletterService $newsletter): JsonResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => NewsletterService::normalizeEmail($request->input('email'))]);
        }

        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'source' => ['nullable', 'string', 'max:50', 'alpha_dash'],
        ]);

        $newsletter->subscribe($data['email'], $data['source'] ?? null, $request->ip());

        return response()->json(['message' => NewsletterService::SUCCESS_MESSAGE]);
    }
}
