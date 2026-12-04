<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->user()->role === 'admin'
            ? Student::query()
            : $request->user()->students();

        return view('students.index', [
            'students' => $query->with(['course', 'user'])->latest()->get(),
        ]);
    }

    public function create(Request $request)
    {
        return view('students.create', [
            'courses' => $this->availableCourses($request),
        ]);
    }

    public function store(Request $request)
    {
        $student = $request->user()->students()->create(
            $request->validate($this->rules($request))
        );

        return redirect()
            ->route('students.index')
            ->with('success', "Student {$student->name} created successfully!");
    }

    public function show(Student $student)
    {
        Gate::authorize('manage-student', $student);

        return view('students.show', [
            'student' => $student->load('course'),
        ]);
    }

    public function edit(Request $request, Student $student)
    {
        Gate::authorize('manage-student', $student);

        return view('students.edit', [
            'student' => $student,
            'courses' => $this->availableCourses($request),
        ]);
    }

    public function update(Request $request, Student $student)
    {
        Gate::authorize('manage-student', $student);

        $student->update(
            $request->validate($this->rules($request, $student))
        );

        return redirect()
            ->route('students.show', $student)
            ->with('success', 'Student updated successfully!');
    }

    public function destroy(Student $student)
    {
        Gate::authorize('manage-student', $student);

        $student->delete();

        return redirect()
            ->route('students.index')
            ->with('success', 'Student deleted successfully!');
    }

    private function availableCourses(Request $request)
    {
        return $request->user()->role === 'admin'
            ? Course::orderBy('name')->get()
            : $request->user()->courses()->orderBy('name')->get();
    }

    private function rules(Request $request, ?Student $student = null): array
    {
        $courseExists = Rule::exists('courses', 'id');

        if ($request->user()->role !== 'admin') {
            $courseExists = $courseExists->where('user_id', $request->user()->id);
        }

        return [
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('students', 'email')->ignore($student?->id),
            ],
            'phone' => 'required|string|max:20',
            'address' => 'nullable|string|max:500',
            'date_of_birth' => 'nullable|date',
            'course_id' => ['required', 'integer', $courseExists],
        ];
    }
}