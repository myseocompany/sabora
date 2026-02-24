<?php

namespace App\Http\Controllers;

use App\Domain\Table\TableService;
use App\Http\Requests\StoreTableRequest;
use App\Models\DiningTable;
use Illuminate\Http\JsonResponse;

class TableController extends Controller
{
    public function __construct(private readonly TableService $tableService)
    {
    }

    public function index(): JsonResponse
    {
        return response()->json(
            DiningTable::query()->orderBy('name')->paginate(20)
        );
    }

    public function store(StoreTableRequest $request): JsonResponse
    {
        $table = $this->tableService->create($request->validated());

        return response()->json($table, 201);
    }

    public function update(StoreTableRequest $request, DiningTable $table): JsonResponse
    {
        $this->ensureTenantAccess($table);

        $table = $this->tableService->update($table, $request->validated());

        return response()->json($table);
    }

    public function free(DiningTable $table): JsonResponse
    {
        $this->ensureTenantAccess($table);

        $this->tableService->markFree($table);

        return response()->json($table->refresh());
    }
}
