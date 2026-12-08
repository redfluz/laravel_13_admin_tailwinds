<?php

namespace App\Http\Controllers;

use App\Events\SessionRevoked;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function showLogin(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $remember = (bool) $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            Audit::failedLogin($request->string('email')->toString());

            return back()->withErrors(['email' => 'These credentials do not match our records.']);
        }

        $user = Auth::user();
        Auth::guard('web')->logout();
        $user = Auth::loginUsingId($user->getAuthIdentifier(), $remember);
        $request->session()->regenerate();
        DB::table(config('session.table'))
            ->where('user_id', $user->getAuthIdentifier())
            ->where('id', '!=', $request->session()->getId())
            ->delete();
        broadcast(new SessionRevoked((string) $user->getAuthIdentifier()));

        Audit::signedIn($user, $remember); /** @phpstan-ignore-line */

        return redirect('/dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user) {
            DB::table(config('session.table'))
                ->where('user_id', $user->getAuthIdentifier())
                ->delete();
            broadcast(new SessionRevoked((string) $user->getAuthIdentifier()));
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($user) {
            Audit::signedOut($user); /** @phpstan-ignore-line */
        }

        return redirect('/login');
    }
}
