<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index()
    {
        return view('students.index');
    }

    public function data(Request $request)
    {
        $search = $request->input('search', '');

        $page = max(1, (int) $request->input('page', 1));

        $perPage = 10;

        $user = $request->user();

        $query = $user->role === 'admin'
            ? Student::query()
            : $user->students();

        $query->with([
            'course:id,name',
            'user:id,name'
        ]);

        if ($search !== '') {

            $query->where(function ($builder) use ($search) {

                $builder->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('phone', 'like', '%' . $search . '%');

            });

        }

        $totalStudents = $query->count();

        $lastPage = max(1, (int) ceil($totalStudents / $perPage));

        $page = min($page, $lastPage);

        $students = $query
            ->select([
                'id',
                'user_id',
                'name',
                'email',
                'phone',
                'date_of_birth',
                'course_id'
            ])
            ->latest()
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        return response()->json([
            'students' => $students,
            'current_page' => $page,
            'last_page' => $lastPage,
            'total' => $totalStudents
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
