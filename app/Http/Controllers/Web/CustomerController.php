<?php

namespace App\Http\Controllers\Web;

use App\Domain\Customer\CustomerService;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(private readonly CustomerService $customerService)
    {
    }

    public function index(Request $request): View
    {
        $customers = Customer::query()
            ->when($request->filled('search'), function ($query) use ($request): void {
                $query->where('name', 'like', '%'.$request->string('search').'%');
            })
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('sabora.customers', [
            'customers' => $customers,
            'search' => $request->string('search')->toString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'favorite_items' => ['nullable', 'string', 'max:255'],
            'allergies' => ['nullable', 'string', 'max:255'],
            'birthday' => ['nullable', 'date'],
            'zone' => ['nullable', 'string', 'max:100'],
            'first_touch' => ['nullable', 'string', 'max:50'],
            'last_touch' => ['nullable', 'string', 'max:50'],
        ]);

        $validated['branch_id'] = auth()->user()->branch_id ?? Branch::query()->value('id');
        $validated['phone'] = trim((string) ($validated['phone'] ?? ''));

        if ($validated['phone'] === '') {
            $validated['phone'] = '555-'.strtoupper(substr((string) Str::uuid(), 0, 8));
        }

        $this->customerService->create($validated);

        return back()->with('status', 'Cliente creado.');
    }
}
