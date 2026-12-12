<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StaffController extends Controller
{
    private array $staffRoles = [
        'admin',
        'super_admin',
        'customer_service',
    ];

    public function index(Request $request)
    {
        $query = User::whereIn('role', $this->staffRoles);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $staff = $query->latest()->paginate(10)->withQueryString();

        return view('admin.staff.index', compact('staff'));
    }

    public function create()
    {
        return view('admin.staff.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'role' => ['required', Rule::in($this->staffRoles)],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = new User();
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'];
        $user->role = $validated['role'];
        $user->password = $validated['password'];
        $user->is_active = true;
        $user->save();

        return redirect()->route('admin.staff.index')
            ->with('success', 'Staff account created successfully.');
    }

    public function show(User $staff)
    {
        abort_unless(in_array($staff->role, $this->staffRoles), 404);

        return view('admin.staff.show', compact('staff'));
    }

    public function edit(User $staff)
    {
        abort_unless(in_array($staff->role, $this->staffRoles), 404);

        return view('admin.staff.edit', compact('staff'));
    }

    public function update(Request $request, User $staff)
    {
        abort_unless(in_array($staff->role, $this->staffRoles), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($staff->id),
            ],
            'phone' => ['required', 'string', 'max:30'],
            'role' => ['required', Rule::in($this->staffRoles)],
        ]);

        $staff->name = $validated['name'];
        $staff->email = $validated['email'];
        $staff->phone = $validated['phone'];
        $staff->role = $validated['role'];
        $staff->save();

        return redirect()->route('admin.staff.show', $staff)
            ->with('success', 'Staff details updated successfully.');
    }

    public function toggleStatus(User $staff)
    {
        abort_unless(in_array($staff->role, $this->staffRoles), 404);

        $staff->is_active = ! $staff->is_active;
        $staff->save();

        return redirect()->route('admin.staff.index')
            ->with('success', 'Staff account status updated successfully.');
    }

    public function destroy(User $staff)
    {
        abort_unless(in_array($staff->role, $this->staffRoles), 404);

        if ($staff->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $staff->delete();

        return redirect()->route('admin.staff.index')
            ->with('success', 'Staff account deleted successfully.');
    }
}
