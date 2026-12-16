<?php

namespace App\Support\Tenancy;

use App\Models\Branch;

/** Sucursal operativa del usuario actual (MVP: una sola sucursal por tenant). */
class BranchContext
{
    public static function currentId(): int
    {
        $branchId = auth()->user()?->branch_id
            ?? Branch::query()->where('is_active', true)->orderBy('id')->value('id');

        abort_if($branchId === null, 422, 'El tenant no tiene una sucursal configurada.');

        return (int) $branchId;
    }
}
