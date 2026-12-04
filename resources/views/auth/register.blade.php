
@extends('layouts.app')

@section('title', 'Register')

@section('content')
    <div class="auth-container">
        <h1 class="auth-title">Register</h1>

        @if ($errors->any())
            <div class="auth-error">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('register.submit') }}" method="POST">
            @csrf

            <div class="mb-4">
                <label for="name" class="auth-label">Name</label>
                <input
                    type="text"
                    name="name"
                    id="name"
                    value="{{ old('name') }}"
                    class="auth-input"
                    required
                >
            </div>

            <div class="mb-4">
                <label for="email" class="auth-label">Email</label>
                <input
                    type="email"
                    name="email"
                    id="email"
                    value="{{ old('email') }}"
                    class="auth-input"
                    required
                >
            </div>

            <div class="mb-4">
                <label for="password" class="auth-label">Password</label>
                <input
                    type="password"
                    name="password"
                    id="password"
                    class="auth-input"
                    required
                >
            </div>

            <div class="mb-4">
                <label for="password_confirmation" class="auth-label">
                    Confirm Password
                </label>
                <input
                    type="password"
                    name="password_confirmation"
                    id="password_confirmation"
                    class="auth-input"
                    required
                >
            </div>

            <button type="submit" class="auth-button">
                Register
            </button>
        </form>

    </div>
@endsection
