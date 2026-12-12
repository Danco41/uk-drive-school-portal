<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class InstructorController extends Controller
{
    // Display all instructors
    public function index(Request $request)
    {
        $query = User::where('role', 'instructor');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('adi_registration_number', 'like', "%{$search}%");
            });
        }

        $instructors = $query->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.instructors.index', compact('instructors'));
    }

    // Show instructor creation form
    public function create()
    {
        return view('admin.instructors.create');
    }

    // Create instructor account
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'driving_licence_number' => ['nullable', 'string', 'max:100'],
            'adi_registration_number' => ['nullable', 'string', 'max:100'],
            'years_of_experience' => ['nullable', 'integer', 'min:0', 'max:60'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $instructor = new User();

        $instructor->name = $validated['name'];
        $instructor->email = $validated['email'];
        $instructor->phone = $validated['phone'];
        $instructor->driving_licence_number = $validated['driving_licence_number'] ?? null;
        $instructor->adi_registration_number = $validated['adi_registration_number'] ?? null;
        $instructor->years_of_experience = $validated['years_of_experience'] ?? null;
        $instructor->password = $validated['password'];
        $instructor->role = 'instructor';
        $instructor->is_active = true;

        $instructor->save();

        return redirect()->route('admin.instructors.index')
            ->with('success', 'Instructor account created successfully.');
    }

    // Display instructor profile
    public function show(User $instructor)
    {
        abort_unless($instructor->role === 'instructor', 404);

        return view('admin.instructors.show', compact('instructor'));
    }

    // Show instructor edit form
    public function edit(User $instructor)
    {
        abort_unless($instructor->role === 'instructor', 404);

        return view('admin.instructors.edit', compact('instructor'));
    }

    // Update instructor details
    public function update(Request $request, User $instructor)
    {
        abort_unless($instructor->role === 'instructor', 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($instructor->id),
            ],
            'phone' => ['required', 'string', 'max:30'],
            'driving_licence_number' => ['nullable', 'string', 'max:100'],
            'adi_registration_number' => ['nullable', 'string', 'max:100'],
            'years_of_experience' => ['nullable', 'integer', 'min:0', 'max:60'],
        ]);

        $instructor->name = $validated['name'];
        $instructor->email = $validated['email'];
        $instructor->phone = $validated['phone'];
        $instructor->driving_licence_number = $validated['driving_licence_number'] ?? null;
        $instructor->adi_registration_number = $validated['adi_registration_number'] ?? null;
        $instructor->years_of_experience = $validated['years_of_experience'] ?? null;

        $instructor->save();

        return redirect()->route('admin.instructors.show', $instructor)
            ->with('success', 'Instructor details updated successfully.');
    }

    // Activate or deactivate instructor
    public function toggleStatus(User $instructor)
    {
        abort_unless($instructor->role === 'instructor', 404);

        $instructor->is_active = ! $instructor->is_active;
        $instructor->save();

        return redirect()->route('admin.instructors.index')
            ->with('success', 'Instructor account status updated successfully.');
    }

    // Delete instructor account
    public function destroy(User $instructor)
    {
        abort_unless($instructor->role === 'instructor', 404);

        $instructor->delete();

        return redirect()->route('admin.instructors.index')
            ->with('success', 'Instructor account deleted successfully.');
    }
}
