
<nav class="navbar">
    <div class="navbar-container">

        <div class="navbar-brand">
            <a href="{{ url('/') }}" class="navbar-logo">Course Management System</a>
        </div>

        <div class="navbar-links">
            @guest
                <a href="{{ route('register') }}" class="navbar-link">Register</a>
                <a href="{{ route('login') }}" class="navbar-link">Login</a>
            @endguest

            @auth
                @if(auth()->user()->role === 'admin')
                    <a href="{{ route('courses.index') }}" class="navbar-link">Courses</a>
                    <a href="{{ route('students.index') }}" class="navbar-link">Students</a>
                @else
                    <a href="{{ route('courses.index') }}" class="navbar-link">My Courses</a>
                @endif
            @endauth
        </div>

        @auth
            <div class="navbar-actions">
                <span class="navbar-user">
                    {{ auth()->user()->name }}
                    <span class="role-badge">{{ auth()->user()->role }}</span>
                </span>

                <form action="{{ route('logout') }}" method="POST" class="inline-form">
                    @csrf
                    <button type="submit" class="navbar-logout">Log Out</button>
                </form>
            </div>
        @endauth

    </div>
</nav>
