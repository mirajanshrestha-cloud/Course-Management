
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

            <p id="course-count">
                {{ $courses->count() }}
                course{{ $courses->count() == 1 ? '' : 's' }}
                available
            </p>
        </div>
    </div>

    <div class="form-group" style="padding: 20px;">
        <label for="course-search">Search Courses</label>

        <input
            type="search"
            id="course-search"
            placeholder="Search by course name..."
            class="form-control"
        >
    </div>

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

            <tbody id="course-results">

                @forelse($courses as $course)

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

                @empty

                    <tr>
                        <td colspan="{{ auth()->user()->role === 'admin' ? 8 : 7 }}">
                            No courses found.
                        </td>
                    </tr>

                @endforelse

            </tbody>
        </table>
    </div>

</div>

<script>

const searchInput = document.querySelector('#course-search');

const courseResults = document.querySelector('#course-results');

const courseCount = document.querySelector('#course-count');

const courseSearchUrl = @json(route('courses.search'));

const courseBaseUrl = @json(url('/courses'));

const isAdmin = @json(auth()->user()->role === 'admin');

let searchTimeout;

let courseController = null;

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, character => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[character]);
}

function buildTableRow(course) {

    const actions = isAdmin ? `
        <td>
            <div class="actions">

                <a href="${courseBaseUrl}/${course.id}"
                   class="btn btn-secondary btn-small">
                    View
                </a>

                <a href="${courseBaseUrl}/${course.id}/edit"
                   class="btn btn-primary btn-small">
                    Edit
                </a>

                <form action="${courseBaseUrl}/${course.id}"
                      method="POST"
                      onsubmit="return confirm('Are you sure you want to delete this course?');">

                    <input
                        type="hidden"
                        name="_token"
                        value="${document.querySelector('meta[name=csrf-token]')?.content ?? ''}"
                    >

                    <input type="hidden" name="_method" value="DELETE">

                    <button type="submit" class="btn btn-danger btn-small">
                        Delete
                    </button>

                </form>

            </div>
        </td>
    ` : '';

    return `
        <tr>

            <td>
                <span class="table-id">#${escapeHtml(course.id)}</span>
            </td>

            <td>
                <strong>${escapeHtml(course.name)}</strong>
            </td>

            <td>${escapeHtml(course.code)}</td>

            <td>${escapeHtml(course.duration)} months</td>

            <td>${Number(course.fee).toFixed(2)}</td>

            <td>
                <span class="badge">${escapeHtml(course.difficulty)}</span>
            </td>

            <td>
                ${course.is_active
                    ? '<span class="badge">Active</span>'
                    : '<span class="muted">Inactive</span>'}
            </td>

            ${actions}

        </tr>
    `;
}

async function searchCourses(search) {

    if (courseController) {
        courseController.abort();
    }

    courseController = new AbortController();

    const params = new URLSearchParams({
        search: search
    });

    const url = `${courseSearchUrl}?${params}`;

    try {

        const response = await fetch(url, {
            signal: courseController.signal,
            headers: {
                'Accept': 'application/json'
            }
        });

        if (!response.ok) {
            throw new Error('Unable to load courses.');
        }

        const courses = await response.json();

        courseCount.textContent =
            `${courses.length} course${courses.length === 1 ? '' : 's'} available`;

        if (courses.length === 0) {

            courseResults.innerHTML = `
                <tr>
                    <td colspan="${isAdmin ? 8 : 7}">
                        No courses found.
                    </td>
                </tr>
            `;

            return;
        }

        courseResults.innerHTML = courses
            .map(course => buildTableRow(course))
            .join('');

    } catch (error) {

        if (error.name === 'AbortError') {
            return;
        }

        console.error(error);

        courseResults.innerHTML = `
            <tr>
                <td colspan="${isAdmin ? 8 : 7}">
                    Something went wrong. Please try again.
                </td>
            </tr>
        `;
    }
}

searchInput.addEventListener('input', function () {

    clearTimeout(searchTimeout);

    searchTimeout = setTimeout(() => {

        searchCourses(this.value);

    }, 400);

});

</script>

@endsection
