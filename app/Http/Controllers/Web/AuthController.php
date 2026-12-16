<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('sabora.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();

        if (! Auth::attempt($credentials)) {
            return back()->withErrors([
                'email' => 'Credenciales invalidas.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        $user = Auth::user();

        if ($user->isSuperAdmin()) {
            $defaultTenantId = Tenant::query()->where('is_active', true)->value('id');
            if ($defaultTenantId) {
                $request->session()->put('tenant_id', $defaultTenantId);
            }
        }

        return redirect()->intended(route($user->homeRoute()));
    }

    public function switchTenant(Request $request): RedirectResponse
    {
        $user = Auth::user();

        abort_unless($user && $user->isSuperAdmin(), 403);

        $validated = $request->validate([
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
        ]);

        $request->session()->put('tenant_id', (int) $validated['tenant_id']);

        return back()->with('status', 'Tenant activo actualizado.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('web.login');
    }
}
