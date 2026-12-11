```php
@extends('layouts.app')

@section('title', 'Students')

@section('content')

<div class="page-header">
    <div>
        <h1>{{ auth()->user()->role === 'admin' ? 'Students' : 'My Students' }}</h1>

        <p>
            @if(auth()->user()->role === 'admin')
                Viewing all students from every user.
            @else
                Manage your registered students.
            @endif
        </p>
    </div>

    <a href="{{ route('students.create') }}" class="btn btn-primary">
        + Add Student
    </a>
</div>

<div class="card">

    <div class="card-header">
        <div>
            <h2>{{ auth()->user()->role === 'admin' ? 'All Students' : 'My Students' }}</h2>

            <p id="student-count">
                Loading students...
            </p>
        </div>
    </div>

    <div class="form-group" style="padding: 20px;">

        <label for="student-search">
            Search Students
        </label>

        <input
            type="search"
            id="student-search"
            placeholder="Search by name, email or phone..."
            class="form-control"
        >

    </div>

    <div class="table-wrapper">

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Date of Birth</th>
                    <th>Course</th>

                    @if(auth()->user()->role === 'admin')
                        <th>Owner</th>
                    @endif

                    <th>Actions</th>
                </tr>
            </thead>

            <tbody id="student-table-body">

                <tr>
                    <td colspan="{{ auth()->user()->role === 'admin' ? 8 : 7 }}">
                        Loading students...
                    </td>
                </tr>

            </tbody>

        </table>

    </div>

    <div id="student-pagination" style="padding: 20px; display: flex; align-items: center; justify-content: center; gap: 15px;">

        <button
            type="button"
            id="student-previous"
            class="btn btn-secondary"
            disabled
        >
            Previous
        </button>

        <span id="student-page">
            Page 1
        </span>

        <button
            type="button"
            id="student-next"
            class="btn btn-primary"
            disabled
        >
            Next
        </button>

    </div>

</div>

<script>

const studentSearch = document.querySelector('#student-search');

const studentTableBody = document.querySelector('#student-table-body');

const studentCount = document.querySelector('#student-count');

const studentDataUrl = @json(route('students.data'));

const studentBaseUrl = @json(url('/students'));

const isAdmin = @json(auth()->user()->role === 'admin');

const csrfToken = document.querySelector(
    'meta[name="csrf-token"]'
)?.content ?? '';

let currentStudentPage = 1;

let lastStudentPage = 1;

let studentController = null;

let studentSearchTimeout;

function escapeHtml(value) {

    return String(value ?? '').replace(/[&<>"']/g, character => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[character]);

}

function formatDate(date) {

    if (!date) {
        return 'Not provided';
    }

    const parsedDate = new Date(date);

    if (Number.isNaN(parsedDate.getTime())) {
        return 'Not provided';
    }

    const day = String(parsedDate.getUTCDate()).padStart(2, '0');

    const month = String(parsedDate.getUTCMonth() + 1).padStart(2, '0');

    const year = parsedDate.getUTCFullYear();

    return `${day}-${month}-${year}`;

}

function renderStudents(data) {

    if (data.students.length === 0) {

        return `
            <tr>
                <td colspan="${isAdmin ? 8 : 7}">
                    No students found.
                </td>
            </tr>
        `;

    }

    let studentTableRows = '';

    data.students.forEach(student => {

        const ownerColumn = isAdmin ? `
            <td>
                ${escapeHtml(student.user?.name ?? 'Unknown')}
            </td>
        ` : '';

        studentTableRows += `
            <tr>

                <td>
                    <span class="table-id">#${escapeHtml(student.id)}</span>
                </td>

                <td>
                    <strong>${escapeHtml(student.name)}</strong>
                </td>

                <td>${escapeHtml(student.email)}</td>

                <td>${escapeHtml(student.phone ?? 'Not provided')}</td>

                <td>${formatDate(student.date_of_birth)}</td>

                <td>
                    ${student.course
                        ? `<span class="badge">${escapeHtml(student.course.name)}</span>`
                        : '<span class="muted">No course</span>'}
                </td>

                ${ownerColumn}

                <td>
                    <div class="actions">

                        <a href="${studentBaseUrl}/${student.id}"
                           class="btn btn-secondary btn-small">
                            View
                        </a>

                        <a href="${studentBaseUrl}/${student.id}/edit"
                           class="btn btn-primary btn-small">
                            Edit
                        </a>

                        <form action="${studentBaseUrl}/${student.id}"
                              method="POST"
                              onsubmit="return confirm('Are you sure you want to delete this student?');">

                            <input
                                type="hidden"
                                name="_token"
                                value="${csrfToken}"
                            >

                            <input
                                type="hidden"
                                name="_method"
                                value="DELETE"
                            >

                            <button type="submit" class="btn btn-danger btn-small">
                                Delete
                            </button>

                        </form>

                    </div>
                </td>

            </tr>
        `;

    });

    return studentTableRows;

}

function updateStudentPagination(currentPage, lastPage) {

    const previousButton = document.querySelector(
        '#student-previous'
    );

    const nextButton = document.querySelector(
        '#student-next'
    );

    const pageLabel = document.querySelector(
        '#student-page'
    );

    previousButton.disabled = currentPage === 1;

    nextButton.disabled = currentPage === lastPage;

    pageLabel.textContent = `Page ${currentPage} of ${lastPage}`;

}

async function loadStudents(page = 1) {

    if (studentController) {

        studentController.abort();

    }

    studentController = new AbortController();

    const search = studentSearch.value;

    const params = new URLSearchParams({
        search: search,
        page: page
    });

    const url = `${studentDataUrl}?${params}`;

    try {

        const response = await fetch(url, {

            signal: studentController.signal,

            headers: {
                'Accept': 'application/json'
            }

        });

        if (!response.ok) {

            throw new Error('Unable to load students.');

        }

        const data = await response.json();

        studentTableBody.innerHTML = renderStudents(data);

        currentStudentPage = data.current_page;

        lastStudentPage = data.last_page;

        studentCount.textContent =
            `${data.total} student${data.total === 1 ? '' : 's'} registered`;

        updateStudentPagination(
            currentStudentPage,
            lastStudentPage
        );

    } catch (error) {

        if (error.name === 'AbortError') {

            return;

        }

        console.error(error);

        studentTableBody.innerHTML = `
            <tr>
                <td colspan="${isAdmin ? 8 : 7}">
                    Something went wrong. Please try again.
                </td>
            </tr>
        `;

    }

}

document.addEventListener('DOMContentLoaded', function () {

    loadStudents(1);

});

document.querySelector('#student-next').addEventListener(
    'click',
    function () {

        if (currentStudentPage < lastStudentPage) {

            loadStudents(currentStudentPage + 1);

        }

    }
);

document.querySelector('#student-previous').addEventListener(
    'click',
    function () {

        if (currentStudentPage > 1) {

            loadStudents(currentStudentPage - 1);

        }

    }
);

studentSearch.addEventListener('input', function () {

    clearTimeout(studentSearchTimeout);

    studentSearchTimeout = setTimeout(() => {

        loadStudents(1);

    }, 400);

});

</script>

@endsection
```