<?php

namespace App\Http\Controllers;

use App\Domain\Campaign\CampaignService;
use App\Models\Campaign;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CampaignController extends Controller
{
    public function __construct(private readonly CampaignService $campaignService) {}

    public function index(): JsonResponse
    {
        return response()->json(Campaign::query()->orderByDesc('id')->paginate(20));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', \App\Support\Tenancy\TenantRules::exists('branches')],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:'.implode(',', $this->campaignService->automationTypes())],
            'status' => ['nullable', 'string', 'max:30'],
        ]);

        $campaign = $this->campaignService->create($validated);

        return response()->json($campaign, 201);
    }

    public function runAutomations(): JsonResponse
    {
        $this->campaignService->dispatchMvpAutomations(auth()->user()?->tenant_id);

        return response()->json(['message' => 'Automatizaciones encoladas.']);
    }
}
