<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Staff sign-in. Login is rate limited per email + IP (see AppServiceProvider), and the session
 * id is regenerated on login (prevents session fixation) and invalidated on logout.
 */
class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login', ['demo' => config('clinicos.demo')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->onlyInput('email')->withErrors(['email' => 'These credentials do not match our records.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('app.dashboard'));
    }

    /**
     * Demo mode only: sign in as the demo clinic's admin, doctor or receptionist in one click.
     */
    public function demo(Request $request): RedirectResponse
    {
        abort_unless(config('clinicos.demo'), 404);
        $role = Role::from($request->validate(['role' => ['required', Rule::enum(Role::class)]])['role']);

        $user = User::query()
            ->whereRelation('clinic', 'slug', config('clinicos.demo_clinic'))
            ->where('role', $role)
            ->orderBy('id')
            ->firstOrFail();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('app.dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
