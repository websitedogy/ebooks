@extends('portal.layout')

@section('title', 'Admin Sign in | RASA Ebooks')

@section('content')
<section class="login-layout">
    <aside class="login-aside">
        <span class="login-kicker">RASA BOOKS · PUBLISHING</span>
        <div class="login-art" aria-hidden="true">
            <svg viewBox="0 0 160 140" fill="none">
                <path d="M22 30c22-8 43-4 58 10v76c-15-14-36-18-58-10V30Z" fill="#fff" fill-opacity=".12" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/>
                <path d="M138 30c-22-8-43-4-58 10v76c15-14 36-18 58-10V30Z" fill="#fff" fill-opacity=".12" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/>
                <path d="M37 50c12-3 23-1 32 5M37 64c12-3 23-1 32 5m54-19c-12-3-23-1-32 5m32 9c-12-3-23-1-32 5" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                <path d="M80 21v95" stroke="#f4d78c" stroke-width="3" stroke-linecap="round"/>
            </svg>
        </div>
        <h1>Publishing Workspace</h1>
        <p>Sign in with your administrator credentials to manage books, chapters, and open-access releases.</p>
        <div class="login-trust"><span aria-hidden="true">✓</span> Authorized editorial access only</div>
    </aside>
    <div class="login-content">
        <div class="login-form-heading">
            <span class="login-form-kicker">PUBLISHING ADMIN ACCESS</span>
            <h2>Administrator Sign In</h2>
            <p>Enter your admin username or email to continue.</p>
        </div>
        <form class="login-form" method="post" action="{{ url('/login') }}">
            @csrf
            <label for="login">Username or email</label>
            <input id="login" name="login" value="{{ old('login') }}" autocomplete="username" placeholder="Enter your admin username" required>
            @error('login')<p class="error" role="alert">{{ $message }}</p>@enderror
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required>
            @error('password')<p class="error" role="alert">{{ $message }}</p>@enderror
            <label class="login-remember"><input type="checkbox" name="remember" value="1"> <span>Keep me signed in</span></label>
            <button class="login-submit" type="submit">Sign in <span aria-hidden="true">→</span></button>
        </form>
    </div>
</section>
@endsection
