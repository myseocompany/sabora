<?php

namespace App\Http\Controllers\Web;

use App\Domain\Table\TableService;
use App\Enums\TableStatus;
use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Support\Tenancy\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TableController extends Controller
{
    public function __construct(private readonly TableService $tableService) {}

    public function index(): View
    {
        $tables = DiningTable::query()->orderBy('name')->get();

        return view('sabora.tables', [
            'tables' => $tables,
            'statuses' => TableStatus::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'capacity' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $validated['branch_id'] = BranchContext::currentId();
        $validated['status'] = TableStatus::Free;

        $this->tableService->create($validated);

        return back()->with('status', 'Mesa creada.');
    }

    public function updateStatus(Request $request, int $tableId): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(TableStatus::class)],
        ]);

        $table = DiningTable::query()->findOrFail($tableId);

        $attributes = ['status' => $validated['status']];

        if ($validated['status'] === TableStatus::Occupied->value && ! $table->occupied_since) {
            $attributes['occupied_since'] = now();
        }

        if ($validated['status'] === TableStatus::Free->value) {
            $attributes['occupied_since'] = null;
        }

        $this->tableService->update($table, $attributes);

        return back()->with('status', 'Estado de mesa actualizado.');
    }
}
