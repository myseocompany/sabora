<?php

namespace App\Http\Controllers;

use App\Domain\Consent\ConsentService;
use App\Http\Requests\StoreConsentRequest;
use App\Models\Consent;
use Illuminate\Http\JsonResponse;

class ConsentController extends Controller
{
    public function __construct(private readonly ConsentService $consentService)
    {
    }

    public function store(StoreConsentRequest $request): JsonResponse
    {
        $consent = $this->consentService->grant(
            customerId: $request->integer('customer_id'),
            channel: $request->string('channel')->toString(),
            purpose: $request->string('purpose')->toString(),
        );

        return response()->json($consent, 201);
    }

    public function revoke(Consent $consent): JsonResponse
    {
        $this->ensureTenantAccess($consent);

        $consent = $this->consentService->revoke($consent);

        return response()->json($consent);
    }
}
