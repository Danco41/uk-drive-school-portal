<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class StudentController extends Controller
{
    // Display all students
    public function index(Request $request)
    {
        $query = User::where('role', 'student');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $students = $query->latest()->paginate(10)->withQueryString();

        return view('admin.students.index', compact('students'));
    }

    // Show registration form
    public function create()
    {
        return view('admin.students.create');
    }

    // Save new student
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => $validated['password'],
            'role' => 'student',
        ]);

        return redirect()->route('admin.students.index')
            ->with('success', 'Student account created successfully.');
    }

    // Display student profile
    public function show(User $student)
    {
        abort_unless($student->role === 'student', 404);

        return view('admin.students.show', compact('student'));
    }

    // Show edit form
    public function edit(User $student)
    {
        abort_unless($student->role === 'student', 404);

        return view('admin.students.edit', compact('student'));
    }

    // Update student details
    public function update(Request $request, User $student)
    {
        abort_unless($student->role === 'student', 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email,' . $student->id,
            ],
            'phone' => ['required', 'string', 'max:30'],
        ]);

        $student->update($validated);

        return redirect()->route('admin.students.show', $student)
            ->with('success', 'Student details updated successfully.');
    }

    // Delete student account
    public function destroy(User $student)
    {
        abort_unless($student->role === 'student', 404);

        $student->delete();

        return redirect()->route('admin.students.index')
            ->with('success', 'Student account deleted successfully.');
    }
}
