<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

function registerAdminTestRoute(): void
{
    Route::middleware(['web', 'auth', 'admin'])
        ->get('/_tests/admin-access', fn () => response('admin access granted'));
}

test('new users receive the standard user role by default', function () {
    $user = User::factory()->create();

    expect($user->role)->toBe(User::ROLE_USER)
        ->and($user->isUser())->toBeTrue()
        ->and($user->isAdmin())->toBeFalse();
});

test('the role migration assigns user to accounts that already existed', function () {
    $existingUser = User::factory()->create();

    Schema::table('users', function (Blueprint $table) {
        $table->dropIndex(['role']);
        $table->dropColumn('role');
    });

    $migration = require database_path('migrations/2026_12_19_000004_add_role_to_users_table.php');
    $migration->up();

    expect($existingUser->fresh()->role)->toBe(User::ROLE_USER);
});

test('registration cannot promote a new account by sending the admin role', function () {
    $this->post('/register', [
        'name' => 'Role Escalation Attempt',
        'email' => 'role-attempt@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => User::ROLE_ADMIN,
    ])->assertRedirect(route('dashboard', absolute: false));

    expect(User::where('email', 'role-attempt@example.com')->firstOrFail()->role)
        ->toBe(User::ROLE_USER);
});

test('profile update cannot promote an account by sending the admin role', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch('/profile', [
        'name' => 'Updated Name',
        'email' => $user->email,
        'role' => User::ROLE_ADMIN,
    ])->assertRedirect('/profile')->assertSessionHasNoErrors();

    expect($user->fresh()->role)->toBe(User::ROLE_USER);
});

test('visitors are redirected from routes protected by the admin middleware', function () {
    registerAdminTestRoute();

    $this->get('/_tests/admin-access')->assertRedirect(route('login'));
});

test('standard users receive forbidden from routes protected by the admin middleware', function () {
    registerAdminTestRoute();

    $this->actingAs(User::factory()->create())
        ->get('/_tests/admin-access')
        ->assertForbidden();
});

test('administrators can access routes protected by the admin middleware', function () {
    registerAdminTestRoute();
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $this->actingAs($admin)
        ->get('/_tests/admin-access')
        ->assertOk()
        ->assertSeeText('admin access granted');
});

test('the artisan command grants administrator role after explicit confirmation', function () {
    $user = User::factory()->create();

    $this->artisan('app:grant-admin', ['email' => $user->email])
        ->expectsOutputToContain($user->email)
        ->expectsConfirmation("Promote {$user->email} to administrator?", 'yes')
        ->expectsOutputToContain('Administrator role granted successfully.')
        ->assertExitCode(0);

    expect($user->fresh()->isAdmin())->toBeTrue();
});

test('the artisan command reports an email that does not match an account', function () {
    $this->artisan('app:grant-admin', ['email' => 'missing@example.com'])
        ->expectsOutputToContain('No user account was found for that email address.')
        ->assertExitCode(1);
});

test('the artisan command leaves an existing administrator unchanged', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $this->artisan('app:grant-admin', ['email' => $admin->email])
        ->expectsOutputToContain('This account is already an administrator. No changes were made.')
        ->assertExitCode(0);

    expect($admin->fresh()->isAdmin())->toBeTrue();
});

test('the last administrator cannot delete their account', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $this->actingAs($admin)
        ->from('/profile')
        ->delete('/profile', ['password' => 'password'])
        ->assertRedirect('/profile')
        ->assertSessionHasErrorsIn('userDeletion', 'password');

    expect($admin->fresh())->not->toBeNull()
        ->and(auth()->check())->toBeTrue();
});

test('an administrator can request deletion when another active administrator remains', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    User::factory()->create(['role' => User::ROLE_ADMIN]);

    $this->actingAs($admin)
        ->delete('/profile', ['password' => 'password'])
        ->assertRedirect('/profile');

    expect($admin->fresh()->account_status)->toBe(User::ACCOUNT_STATUS_PENDING_DELETION)
        ->and(auth()->check())->toBeTrue();
});

test('invalid role values are rejected by the user model', function () {
    $user = User::factory()->create();

    expect(fn () => $user->role = 'owner')
        ->toThrow(InvalidArgumentException::class);
});
