<?php

namespace App\Http\Controllers\Web;

use App\Domain\Kitchen\KitchenService;
use App\Enums\KitchenStatus;
use App\Http\Controllers\Controller;
use App\Models\KitchenTicket;
use App\Support\Tenancy\BranchContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class KitchenController extends Controller
{
    public function __construct(private readonly KitchenService $kitchenService) {}

    public function index(): View
    {
        return view('sabora.kitchen', [
            'canUpdate' => auth()->user()->hasPermission('update_kitchen_status'),
        ]);
    }

    /** Polling liviano: si la version no cambio, no se reenvian las comandas. */
    public function feed(Request $request): JsonResponse
    {
        $feed = $this->kitchenService->feed(BranchContext::currentId());

        if ($request->query('v') === $feed['version']) {
            return response()->json(['changed' => false, 'version' => $feed['version'], 'now' => $feed['now']]);
        }

        return response()->json(['changed' => true] + $feed);
    }

    public function status(Request $request, int $ticketId): JsonResponse
    {
        $validated = $request->validate(['status' => ['required', Rule::enum(KitchenStatus::class)]]);

        $ticket = KitchenTicket::query()->where('branch_id', BranchContext::currentId())->findOrFail($ticketId);

        try {
            $ticket = $this->kitchenService->transition($ticket, KitchenStatus::from($validated['status']));
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['id' => $ticket->id, 'status' => $ticket->status->value]);
    }
}
