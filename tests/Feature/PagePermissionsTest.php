<?php

use App\Models\Page;
use App\Models\PagePermission;
use App\Models\User;

test('page access follows the assigned role page permissions', function () {
    $this->seed();

    $admin = User::where('email', 'admin@example.com')->firstOrFail();
    $viewer = User::where('email', 'viewer@example.com')->firstOrFail();
    $viewerRole = $viewer->roles()->firstOrFail();
    $usersPage = Page::where('route_path', '/users')->firstOrFail();

    $this->actingAs($admin)->get('/users')->assertOk();
    $this->actingAs($viewer)->get('/users')->assertForbidden();

    PagePermission::where('role_id', $viewerRole->id)
        ->where('page_id', $usersPage->id)
        ->update(['can_read' => true]);

    $this->actingAs($viewer)->get('/users')->assertOk();
    $this->from('/users')
        ->actingAs($viewer)
        ->get('/users/create')
        ->assertRedirect('/users')
        ->assertSessionHas('error');

    $this->from('/users')
        ->actingAs($viewer)
        ->post('/users', [
            'name' => 'Nobody',
            'email' => 'nobody@example.com',
            'password' => 'secret-password',
        ])
        ->assertForbidden();
    expect(User::where('email', 'nobody@example.com')->first())->toBeNull();

    $this->from('/activity')->actingAs($viewer)->get('/activity')->assertForbidden();
});

test('a manager without page permissions cannot open protected pages', function () {
    $this->seed();

    $manager = User::where('email', 'manager@example.com')->firstOrFail();

    $this->from('/users')
        ->actingAs($manager)
        ->get('/users')
        ->assertForbidden();
    $this->from('/activity')
        ->actingAs($manager)
        ->get('/activity')
        ->assertForbidden();

    $target = User::where('email', 'viewer@example.com')->firstOrFail();
    $this->from("/users/{$target->id}")
        ->actingAs($manager)
        ->delete("/users/{$target->id}")
        ->assertForbidden();
});

test('an account without a role is denied protected pages', function () {
    $this->seed();

    $roleless = User::factory()->create();

    $this->actingAs($roleless)->get('/users')->assertForbidden();
    $this->actingAs($roleless)->get('/activity')->assertForbidden();
    $this->actingAs($roleless)->get('/users/export/pdf')->assertForbidden();
});

test('the administrator can open protected pages and create users', function () {
    $this->seed();

    $admin = User::where('email', 'admin@example.com')->firstOrFail();

    $this->actingAs($admin)->get('/users')->assertOk();
    $this->actingAs($admin)->get('/users/create')->assertOk();
    $this->actingAs($admin)->get('/activity')->assertOk();
});
