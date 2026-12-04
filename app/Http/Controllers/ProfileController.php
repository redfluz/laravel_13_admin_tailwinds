<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('Profile/Edit', [
            'user' => ['name' => $user->name, 'email' => $user->email],
        ]);
    }

    public function updateEmail(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
        ]);

        $previousEmail = $user->email;
        $user->email = $data['email'];
        $user->save();

        if ($previousEmail !== $user->email) {
            Audit::updated($user, $user, ['email' => ['old' => $previousEmail, 'new' => $user->email]]);
        }

        return back()->with('status', 'Email address updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'password.different' => 'The new password must be different from your current password.',
        ]);

        $user->password = Hash::make($data['password']);
        $user->save();
        Audit::updated($user, $user, ['password' => ['old' => '••••••••', 'new' => '••••••••']]);

        return back()->with('status', 'Password updated.');
    }
}
