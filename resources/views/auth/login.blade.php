
@extends('layouts.app')

@section('title', 'Login')

@section('content')
    <div class="auth-container">
        <h1 class="auth-title">Login</h1>

        @if ($errors->any())
            <div class="auth-error">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('login.submit') }}" method="POST">
            @csrf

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

            <button type="submit" class="auth-button">
                Login
            </button>
        </form>

    </div>
@endsection
