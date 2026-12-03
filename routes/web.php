<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PagePermissionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Models\PagePermission;
use Illuminate\Support\Facades\Route;


Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});


Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [ProfileController::class, 'edit']);
    Route::patch('/profile/email', [ProfileController::class, 'updateEmail']);
    Route::patch('/profile/password', [ProfileController::class, 'updatePassword']);

    
    Route::get('/', function () {
        $user = auth()->user();
        $role = $user?->roles()->first();

        if ($role) {
            $firstAccessiblePage = PagePermission::query()
                ->where('role_id', $role->id)
                ->where('can_read', true)
                ->with('page')
                ->get()
                ->sortBy(fn ($perm) => $perm->page?->order ?? 999)
                ->first();

            if ($firstAccessiblePage?->page) {
                return redirect($firstAccessiblePage->page->route_path);
            }
        }

        return redirect('/messages');
    });

    
    Route::get('/users/export/pdf', [UserController::class, 'exportPdf'])->middleware('page:read');
    Route::get('/users', [UserController::class, 'index'])->middleware('page:read');
    Route::get('/users/create', [UserController::class, 'create'])->middleware('page:add');
    Route::post('/users', [UserController::class, 'store'])->middleware('page:add');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->middleware('page:update');
    Route::put('/users/{user}', [UserController::class, 'update'])->middleware('page:update');
    Route::patch('/users/{user}', [UserController::class, 'update'])->middleware('page:update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->middleware('page:remove');

    
    Route::get('/roles', [RoleController::class, 'index'])->middleware('page:read');
    Route::get('/roles/create', [RoleController::class, 'create'])->middleware('page:add');
    Route::post('/roles', [RoleController::class, 'store'])->middleware('page:add');
    Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->middleware('page:update');
    Route::put('/roles/{role}', [RoleController::class, 'update'])->middleware('page:update');
    Route::patch('/roles/{role}', [RoleController::class, 'update'])->middleware('page:update');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->middleware('page:remove');

    
    Route::get('/pages', [PageController::class, 'index'])->middleware('page:read');
    Route::get('/pages/create', [PageController::class, 'create'])->middleware('page:add');
    Route::post('/pages', [PageController::class, 'store'])->middleware('page:add');
    Route::get('/pages/{page}/edit', [PageController::class, 'edit'])->middleware('page:update');
    Route::put('/pages/{page}', [PageController::class, 'update'])->middleware('page:update');
    Route::patch('/pages/{page}', [PageController::class, 'update'])->middleware('page:update');
    Route::delete('/pages/{page}', [PageController::class, 'destroy'])->middleware('page:remove');

    
    Route::get('/page-permissions', [PagePermissionController::class, 'index'])->middleware('page:read');
    Route::put('/page-permissions', [PagePermissionController::class, 'update'])->middleware('page:update');

    
    Route::get('/activity', [ActivityController::class, 'index'])->middleware('page:read');

    
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/{user}', [MessageController::class, 'show'])->name('messages.show');
    Route::post('/messages/{user}/send', [MessageController::class, 'send'])->name('messages.send');
    Route::post('/messages/{user}/mark-read', [MessageController::class, 'markAsRead'])->name('messages.mark-read');
    Route::delete('/messages/{message}', [MessageController::class, 'destroy'])->name('messages.destroy');
    Route::delete('/messages/{user}/conversation', [MessageController::class, 'destroyConversation'])->name('messages.destroy-conversation');
});
