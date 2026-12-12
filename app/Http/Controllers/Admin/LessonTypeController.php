<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LessonType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LessonTypeController extends Controller
{
    public function index()
    {
        $lessons = LessonType::latest()->paginate(10);

        return view('admin.lessons.index', compact('lessons'));
    }

    public function create()
    {
        return view('admin.lessons.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:lesson_types,name'],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:600'],
            'price_gbp' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
        ]);

        $lesson = new LessonType();
        $lesson->name = $validated['name'];
        $lesson->description = $validated['description'] ?? null;
        $lesson->duration_minutes = $validated['duration_minutes'];
        $lesson->price_gbp = $validated['price_gbp'];
        $lesson->is_active = true;
        $lesson->save();

        return redirect()->route('admin.lessons.index')
            ->with('success', 'Lesson type created successfully.');
    }

    public function edit(LessonType $lesson)
    {
        return view('admin.lessons.edit', compact('lesson'));
    }

    public function update(Request $request, LessonType $lesson)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('lesson_types', 'name')->ignore($lesson->id),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:600'],
            'price_gbp' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
        ]);

        $lesson->name = $validated['name'];
        $lesson->description = $validated['description'] ?? null;
        $lesson->duration_minutes = $validated['duration_minutes'];
        $lesson->price_gbp = $validated['price_gbp'];
        $lesson->save();

        return redirect()->route('admin.lessons.index')
            ->with('success', 'Lesson type updated successfully.');
    }

    public function toggleStatus(LessonType $lesson)
    {
        $lesson->is_active = ! $lesson->is_active;
        $lesson->save();

        return redirect()->route('admin.lessons.index')
            ->with('success', 'Lesson status updated successfully.');
    }
}
