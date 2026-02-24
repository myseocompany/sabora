<?php

namespace App\Domain\Table;

use App\Enums\TableStatus;
use App\Models\DiningTable;

class TableService
{
    public function create(array $attributes): DiningTable
    {
        $attributes['status'] = $attributes['status'] ?? TableStatus::Free;

        return DiningTable::query()->create($attributes);
    }

    public function update(DiningTable $table, array $attributes): DiningTable
    {
        $table->fill($attributes);
        $table->save();

        return $table->refresh();
    }

    public function markOccupied(DiningTable $table): DiningTable
    {
        $table->update([
            'status' => TableStatus::Occupied,
            'occupied_since' => now(),
        ]);

        return $table;
    }

    public function markCleaning(DiningTable $table): DiningTable
    {
        $table->update([
            'status' => TableStatus::Cleaning,
        ]);

        return $table;
    }

    public function markFree(DiningTable $table): DiningTable
    {
        $table->update([
            'status' => TableStatus::Free,
            'occupied_since' => null,
        ]);

        return $table;
    }
}
