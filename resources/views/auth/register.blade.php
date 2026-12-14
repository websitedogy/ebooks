@extends('portal.layout')

@section('title', 'Create reader account | RASA Ebooks')

@section('content')
<section class="card" style="max-width:560px;margin:30px auto">
    <h1>Create a reader account</h1>
    <p class="muted">Reader accounts save your place and bookmarks across devices. Administrator accounts are created only from the command line.</p>
    <form method="post" action="{{ url('/register') }}">
        @csrf
        <label for="name">Name</label>
        <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" required>
        @error('name')<p class="error">{{ $message }}</p>@enderror
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
        @error('email')<p class="error">{{ $message }}</p>@enderror
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required>
        @error('password')<p class="error">{{ $message }}</p>@enderror
        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        <div class="actions"><button type="submit">Create account</button><a href="{{ route('login') }}">Already registered?</a></div>
    </form>
</section>
@endsection
