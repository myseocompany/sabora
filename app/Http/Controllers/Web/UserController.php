<?php

namespace App\Http\Controllers\Web;

use App\Enums\RoleSlug;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Support\Tenancy\BranchContext;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $tenantId = TenantContext::tenantId() ?? auth()->user()?->tenant_id;

        $users = User::query()
            ->with('roles')
            ->when($tenantId !== null, function ($query) use ($tenantId): void {
                $query->where('tenant_id', $tenantId);
            })
            ->orderBy('name')
            ->get();

        return view('sabora.users', [
            'users' => $users,
            'roleOptions' => collect(RoleSlug::assignable())
                ->mapWithKeys(fn (RoleSlug $role): array => [$role->value => $role->label()])
                ->all(),
            'activeTenantId' => $tenantId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenantId = TenantContext::tenantId() ?? auth()->user()?->tenant_id;

        if ($tenantId === null) {
            return back()->withErrors([
                'tenant' => 'Selecciona un tenant activo antes de crear usuarios.',
            ])->withInput();
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:120'],
            'role' => ['required', Rule::in(array_map(fn (RoleSlug $role) => $role->value, RoleSlug::assignable()))],
        ]);

        $branchId = BranchContext::currentId();
        $role = Role::query()->where('slug', $validated['role'])->firstOrFail();

        $user = User::query()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'password' => $validated['password'],
        ]);

        $user->roles()->sync([
            $role->id => ['tenant_id' => $tenantId],
        ]);

        return back()->with('status', 'Usuario creado.');
    }
}
