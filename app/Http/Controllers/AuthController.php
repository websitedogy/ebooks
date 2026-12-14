<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\BookReadingProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function loginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);
        $login = $validated['login'];
        $user = User::query()
            ->where(fn ($query) => $query->where('username', $login)->orWhere('email', $login))
            ->first();

        if (! $user || ! $user->is_admin || ! Hash::check($validated['password'], $user->password)) {
            return back()->withErrors(['login' => 'The supplied administrator credentials could not be verified.'])->onlyInput('login');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('admin.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function account(): View
    {
        $progress = BookReadingProgress::with(['book', 'node'])
            ->where('user_id', auth()->id())
            ->whereHas('book', fn ($query) => $query->where('publication_status', 'published'))
            ->orderByDesc('last_read_at')
            ->get();
        $bookmarks = auth()->user()->bookmarks()
            ->with(['book', 'node'])
            ->whereHas('book', fn ($query) => $query->where('publication_status', 'published'))
            ->latest()
            ->get();

        return view('account.index', compact('progress', 'bookmarks'));
    }

    public function updateAdminPassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->is_admin, 403);

        $validated = $request->validateWithBag('passwordUpdate', [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'The current password you entered is incorrect.',
            'password.different' => 'The new password must be different from your current password.',
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        $request->session()->regenerate();

        return back()->with('status', 'Administrator password updated successfully.');
    }
}
