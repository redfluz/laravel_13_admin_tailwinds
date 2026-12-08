<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Audit;
use App\Support\Authorization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Browsershot\Browsershot;
use Spatie\LaravelPdf\Facades\Pdf;

class UserController extends Controller
{
    public function index(): Response
    {
        $users = User::query()->latest()->get();

        return Inertia::render('Users/Index', ['users' => $users]);
    }

    public function create(): Response
    {
        return Inertia::render('Users/Create', ['roles' => Authorization::roleNames()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['nullable', 'string'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => bcrypt($data['password']),
            'email_verified_at' => now(),
        ]);

        Authorization::syncRole($user, $data['role'] ?? null);

        Audit::created($request->user(), $user); /** @phpstan-ignore-line */

        return redirect('/users');
    }

    public function edit(User $user): Response
    {
        return Inertia::render('Users/Edit', [
            'user' => $user,
            'roles' => Authorization::roleNames(),
            'current_role' => $user->role?->name,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['nullable', 'string'],
        ]);

        $previousName = $user->name;
        $previousEmail = $user->email;
        $passwordChanged = filled($data['password'] ?? null);

        $user->name = $data['name'];
        $user->email = $data['email'];
        if ($passwordChanged) {
            $user->password = bcrypt($data['password']);
        }
        $user->save();

        Authorization::syncRole($user, $data['role'] ?? null);

        $changes = [];
        if ($user->name !== $previousName) {
            $changes['name'] = ['old' => $previousName, 'new' => $user->name];
        }
        if ($user->email !== $previousEmail) {
            $changes['email'] = ['old' => $previousEmail, 'new' => $user->email];
        }
        if ($passwordChanged) {
            $changes['password'] = ['old' => '••••••••', 'new' => '••••••••'];
        }

        Audit::updated($request->user(), $user, $changes); /** @phpstan-ignore-line */

        return redirect('/users');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return redirect('/users')->with('error', 'You cannot delete your own account.');
        }

        Audit::deleted($request->user(), $user); /** @phpstan-ignore-line */
        $user->delete();

        return redirect('/users');
    }

    public function exportPdf(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $users = User::query()->orderBy('name')->get();

        Audit::exported($request->user(), $users->count()); /** @phpstan-ignore-line */

        return Pdf::view('pdfs.users', [
            'users' => $users,
            'total' => $users->count(),
            'generated_at' => now()->toDateTimeString(),
        ])
            ->format('a4')
            ->margins(18, 14, 18, 14)
            ->withBrowsershot(fn (Browsershot $b) => $b
                ->setChromePath((string) env('CHROME_PATH', '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'))
                ->noSandbox()
            )
            ->download('users.pdf')
            ->toResponse($request);
    }
}
