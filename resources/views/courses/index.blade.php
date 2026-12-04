
@extends('layouts.app')

@section('title', 'Courses')

@section('content')

<div class="page-header">
    <div>
        <h1>{{ auth()->user()->role === 'admin' ? 'Courses' : 'My Courses' }}</h1>
        <p>
            @if(auth()->user()->role === 'admin')
                Manage all courses in the training institute.
            @else
                View the courses assigned to you.
            @endif
        </p>
    </div>

    @if(auth()->user()->role === 'admin')
        <a href="{{ route('courses.create') }}" class="btn btn-primary">
            + Add Course
        </a>
    @endif
</div>

<div class="card">

    <div class="card-header">
        <div>
            <h2>{{ auth()->user()->role === 'admin' ? 'All Courses' : 'My Assigned Courses' }}</h2>
            <p>
                {{ $courses->count() }}
                course{{ $courses->count() == 1 ? '' : 's' }}
                available
            </p>
        </div>
    </div>

    @if($courses->count() > 0)

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Course Name</th>
                        <th>Course Code</th>
                        <th>Duration</th>
                        <th>Fee</th>
                        <th>Difficulty</th>
                        <th>Status</th>

                        @if(auth()->user()->role === 'admin')
                            <th>Actions</th>
                        @endif
                    </tr>
                </thead>

                <tbody>
                    @foreach($courses as $course)
                        <tr>
                            <td>
                                <span class="table-id">#{{ $course->id }}</span>
                            </td>

                            <td>
                                <strong>{{ $course->name }}</strong>
                            </td>

                            <td>{{ $course->code }}</td>

                            <td>{{ $course->duration }} months</td>

                            <td>{{ number_format($course->fee, 2) }}</td>

                            <td>
                                <span class="badge">{{ $course->difficulty }}</span>
                            </td>

                            <td>
                                @if($course->is_active)
                                    <span class="badge">Active</span>
                                @else
                                    <span class="muted">Inactive</span>
                                @endif
                            </td>

                            @if(auth()->user()->role === 'admin')
                                <td>
                                    <div class="actions">

                                        <a href="{{ route('courses.show', $course) }}"
                                           class="btn btn-secondary btn-small">
                                            View
                                        </a>

                                        <a href="{{ route('courses.edit', $course) }}"
                                           class="btn btn-primary btn-small">
                                            Edit
                                        </a>

                                        <form action="{{ route('courses.destroy', $course) }}"
                                              method="POST"
                                              onsubmit="return confirm('Are you sure you want to delete this course?');">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="btn btn-danger btn-small">
                                                Delete
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            @endif

                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

    @else

        <div class="empty-state">
            <h3>No Courses Available</h3>

            <p>
                @if(auth()->user()->role === 'admin')
                    No courses have been created yet.
                @else
                    You currently have no courses assigned to you.
                @endif
            </p>

            @if(auth()->user()->role === 'admin')
                <a href="{{ route('courses.create') }}" class="btn btn-primary">
                    Add Your First Course
                </a>
            @endif
        </div>

    @endif

</div>

@endsection
