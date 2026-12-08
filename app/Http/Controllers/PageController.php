<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Support\Authorization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function index(): Response
    {
        $pages = Page::query()->orderBy('order')->get();

        return Inertia::render('Pages/Index', [
            'pages' => $pages,
            'status' => session('status'),
            'error' => session('error'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Pages/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:100'],
            'route_path' => ['required', 'string', 'min:1', 'max:200', 'starts_with:/', 'unique:pages,route_path'],
            'icon' => ['nullable', 'string', 'max:100'],
            'order' => ['nullable', 'integer'],
        ]);

        $page = Page::create([
            'name' => $data['name'],
            'route_path' => $data['route_path'],
            'icon' => filled($data['icon'] ?? null) ? $data['icon'] : 'layout-list',
            'order' => $data['order'] ?? 0,
        ]);

        Authorization::seedPermissionsForPage($page);

        return redirect('/pages')->with('status', 'Page added. Go to Page Permissions to open access for each role.');
    }

    public function edit(Page $page): Response
    {
        return Inertia::render('Pages/Edit', ['page' => $page]);
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:100'],
            'route_path' => ['required', 'string', 'min:1', 'max:200', 'starts_with:/', Rule::unique('pages', 'route_path')->ignore($page->id)],
            'icon' => ['nullable', 'string', 'max:100'],
            'order' => ['nullable', 'integer'],
        ]);

        $page->update($data);

        return redirect('/pages')->with('status', 'Page saved.');
    }

    public function destroy(Page $page): RedirectResponse
    {
        $page->delete();

        return redirect('/pages')->with('status', 'Page removed.');
    }
}
