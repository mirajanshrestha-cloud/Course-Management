<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $courses = $request->user()->role === 'admin'
            ? Course::latest()->get()
            : $request->user()->courses()->latest()->get();

        return view('courses.index', compact('courses'));
    }

    public function search(Request $request)
    {
        $search = $request->input('search', '');

        $user = $request->user();

        $query = $user->role === 'admin'
            ? Course::query()
            : $user->courses();

        $courses = $query
            ->where('name', 'like', '%' . $search . '%')
            ->select([
                'id',
                'user_id',
                'name',
                'code',
                'duration',
                'fee',
                'difficulty',
                'is_active'
            ])
            ->latest()
            ->get();

        return response()->json($courses);
    }

    public function create(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);

        return view('courses.create');
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);

        $validated = $request->validate($this->rules());

        $validated['is_active'] = $request->boolean('is_active');

        $course = Course::create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]);

        return redirect()
            ->route('courses.index')
            ->with('success', "Course {$course->name} created successfully!");
    }

    public function show(Request $request, Course $course)
    {
        $this->authorizeCourseAccess($request, $course);

        return view('courses.show', compact('course'));
    }

    public function edit(Request $request, Course $course)
    {
        abort_unless($request->user()->role === 'admin', 403);

        return view('courses.edit', compact('course'));
    }

    public function update(Request $request, Course $course)
    {
        abort_unless($request->user()->role === 'admin', 403);

        $validated = $request->validate($this->rules($course));

        $validated['is_active'] = $request->boolean('is_active');

        $course->update($validated);

        return redirect()
            ->route('courses.show', $course)
            ->with('success', 'Course updated successfully!');
    }

    public function destroy(Request $request, Course $course)
    {
        abort_unless($request->user()->role === 'admin', 403);

        $course->delete();

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course deleted successfully!');
    }

    private function authorizeCourseAccess(Request $request, Course $course): void
    {
        abort_unless(
            $request->user()->role === 'admin' ||
            $course->user_id === $request->user()->id,
            403
        );
    }

    private function rules(?Course $course = null): array
    {
        return [
            'name' => 'required|string|max:255',

            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('courses', 'code')->ignore($course?->id),
            ],

            'description' => 'nullable|string',
            'duration' => 'required|integer|min:1',
            'fee' => 'required|numeric|min:0',

            'difficulty' => [
                'required',
                Rule::in(['Easy', 'Medium', 'Hard']),
            ],

            'is_active' => 'nullable|boolean',
        ];
    }
}
