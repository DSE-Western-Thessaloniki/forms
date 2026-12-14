<?php

declare(strict_types=1);

use App\Models\Option;
use App\Models\User;
use Database\Seeders\OptionSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->seed(OptionSeeder::class);
    $option = Option::where('name', 'first_run')->first();
    $option->value = 0;
    $option->save();
});

it('cannot access the users panel as user', function (): void {
    $user = User::factory()->user()->create();

    $this->actingAs($user)->get('/admin/user')->assertForbidden();
});

it('cannot access the users panel as author', function (): void {
    $author = User::factory()->author()->create();

    $this->actingAs($author)->get('/admin/user')->assertForbidden();
});

it('can access the users panel as admin', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin/user')->assertOk();
});

it('cannot access another user\'s info as user', function (): void {
    $user = User::factory()->user()->create();
    $testUser = User::factory()->create();

    $this->actingAs($user)->get('/admin/user/'.$testUser->id)->assertForbidden();
});

it('cannot access another user\'s info as author', function (): void {
    $author = User::factory()->author()->create();
    $testUser = User::factory()->create();

    $this->actingAs($author)->get('/admin/user/'.$testUser->id)->assertForbidden();
});

it('can access another user\'s info as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $testUser = User::factory()->create();

    $this->actingAs($admin)->get('/admin/user/'.$testUser->id)->assertOk();
});

it('can access it\'s own user info as user', function (): void {
    $user = User::factory()->user()->create();

    $this->actingAs($user)->get('/admin/user/'.$user->id)->assertOk();
});

it('can access it\'s own user info as author', function (): void {
    $author = User::factory()->author()->create();

    $this->actingAs($author)->get('/admin/user/'.$author->id)->assertOk();
});

it('can access it\'s own user info as admin', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin/user/'.$admin->id)->assertOk();
});

it('cannot create another user as user', function (): void {
    $user = User::factory()->user()->create();

    $this->actingAs($user)->get('/admin/user/create')->assertForbidden();
    $this->actingAs($user)->post('/admin/user', [
        'name' => 'Test User',
        'email' => 'test@test.com',
        'username' => 'testUser',
        'password' => 'mySecretPassword',
        'password_confirmation' => 'mySecretPassword',
    ])->assertForbidden();
});

it('cannot create another user as author', function (): void {
    $author = User::factory()->author()->create();

    $this->actingAs($author)->get('/admin/user/create')->assertForbidden();
    $this->actingAs($author)->post('/admin/user', [
        'name' => 'Test User',
        'email' => 'test@test.com',
        'username' => 'testUser',
        'password' => 'mySecretPassword',
        'password_confirmation' => 'mySecretPassword',
    ])->assertForbidden();
});

it('can create another user as admin', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin/user/create')->assertOk();
    $response = $this->actingAs($admin)->post('/admin/user', [
        'name' => 'Test User',
        'email' => 'test@test.com',
        'username' => 'testUser',
        'password' => 'mySecretPassword',
        'password_confirmation' => 'mySecretPassword',
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Ο χρήστης αποθηκεύτηκε!');
});

it('cannot edit another user\'s info as user', function (): void {
    $user = User::factory()->user()->create();
    $testUser = User::factory()->create();

    $this->actingAs($user)->get('/admin/user/'.$testUser->id.'/edit')->assertForbidden();
});

it('cannot edit another user\'s info as author', function (): void {
    $author = User::factory()->author()->create();
    $testUser = User::factory()->create();

    $this->actingAs($author)->get('/admin/user/'.$testUser->id.'/edit')->assertForbidden();
});

it('can edit another user\'s info as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $testUser = User::factory()->create();

    $this->actingAs($admin)->get('/admin/user/'.$testUser->id.'/edit')->assertOk();
});

it('can edit it\'s own user info as user', function (): void {
    $user = User::factory()->user()->create();

    $this->actingAs($user)->get('/admin/user/'.$user->id.'/edit')->assertOk();
});

it('can edit it\'s own user info as author', function (): void {
    $author = User::factory()->author()->create();

    $this->actingAs($author)->get('/admin/user/'.$author->id.'/edit')->assertOk();
});

it('can edit it\'s own user info as admin', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin/user/'.$admin->id.'/edit')->assertOk();
});

it('cannot edit another user\'s password as user', function (): void {
    $user = User::factory()->user()->create();
    $testUser = User::factory()->create();

    $this->actingAs($user)->get('/admin/user/'.$testUser->id.'/password')->assertForbidden();
});

it('cannot edit another user\'s password as author', function (): void {
    $author = User::factory()->author()->create();
    $testUser = User::factory()->create();

    $this->actingAs($author)->get('/admin/user/'.$testUser->id.'/password')->assertForbidden();
});

it('can edit another user\'s password as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $testUser = User::factory()->create();

    $this->actingAs($admin)->get('/admin/user/'.$testUser->id.'/password')->assertOk();
});

it('can edit it\'s own password as user', function (): void {
    $user = User::factory()->user()->create();

    $this->actingAs($user)->get('/admin/user/'.$user->id.'/password')->assertOk();
});

it('can edit it\'s own password as author', function (): void {
    $author = User::factory()->author()->create();

    $this->actingAs($author)->get('/admin/user/'.$author->id.'/password')->assertOk();
});

it('can edit it\'s own password as admin', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin/user/'.$admin->id.'/password')->assertOk();
});

it('cannot delete another user as user', function (): void {
    $user = User::factory()->user()->create();
    $testUser = User::factory()->create();

    $this->actingAs($user)->delete('/admin/user/'.$testUser->id)->assertForbidden();
});

it('cannot delete another user as author', function (): void {
    $author = User::factory()->author()->create();
    $testUser = User::factory()->create();

    $this->actingAs($author)->delete('/admin/user/'.$testUser->id)->assertForbidden();
});

it('can delete another user as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $testUser = User::factory()->create();

    $response = $this->actingAs($admin)->delete('/admin/user/'.$testUser->id);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Ο χρήστης διαγράφηκε!');
});

it('cannot delete it\'s own user as user', function (): void {
    $user = User::factory()->user()->create();

    $this->actingAs($user)->delete('/admin/user/'.$user->id)->assertForbidden();
});

it('cannot delete it\'s own user as author', function (): void {
    $author = User::factory()->author()->create();

    $this->actingAs($author)->delete('/admin/user/'.$author->id)->assertForbidden();
});

it('can delete it\'s own user as admin', function (): void {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->delete('/admin/user/'.$admin->id);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Ο χρήστης διαγράφηκε!');
});

it('cannot update another user\'s data as user', function (): void {
    $user = User::factory()->user()->create();
    $testUser = User::factory()->create();

    $this->actingAs($user)->put('/admin/user/'.$testUser->id, [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'username' => 'testUser',
    ])->assertForbidden();
});

it('cannot update another user\'s data as author', function (): void {
    $author = User::factory()->author()->create();
    $testUser = User::factory()->create();

    $this->actingAs($author)->put('/admin/user/'.$testUser->id, [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'username' => 'testUser',
    ])->assertForbidden();
});

it('can update another user\'s data as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $testUser = User::factory()->create();

    $response = $this->actingAs($admin)->put('/admin/user/'.$testUser->id, [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'username' => 'testUser',
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Τα στοιχεία του χρήστη ενημερώθηκαν!');
});

it('can update it\'s own user data as user', function (): void {
    $user = User::factory()->user()->create();

    $response = $this->actingAs($user)->put('/admin/user/'.$user->id, [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'username' => 'testUser',
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Τα στοιχεία του χρήστη ενημερώθηκαν!');
});

it('can update it\'s own user data as author', function (): void {
    $author = User::factory()->author()->create();

    $response = $this->actingAs($author)->put('/admin/user/'.$author->id, [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'username' => 'testUser',
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Τα στοιχεία του χρήστη ενημερώθηκαν!');
});

it('can update it\'s own user data data as admin', function (): void {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->put('/admin/user/'.$admin->id, [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'username' => 'testUser',
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Τα στοιχεία του χρήστη ενημερώθηκαν!');
});

it('can change a user\'s password as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->user()->create();

    $response = $this->actingAs($admin)->put('/admin/user/'.$user->id.'/password', [
        'password' => 'test_password',
        'password_confirmation' => 'test_password',
    ]);
    $response->assertRedirect(route('admin.user.index'))
        ->assertSessionHas('status', 'Ο κωδικός άλλαξε!');
});

it('cannot change a user\'s password as user', function (): void {
    $user = User::factory()->user()->create();
    $user2 = User::factory()->user()->create();

    $response = $this->actingAs($user2)->put('/admin/user/'.$user->id.'/password', [
        'password' => 'test_password',
        'password_confirmation' => 'test_password',
    ]);
    $response->assertForbidden();
});

it('cannot change a user\'s password as author', function (): void {
    $user = User::factory()->user()->create();
    $author = User::factory()->author()->create();

    $response = $this->actingAs($author)->put('/admin/user/'.$user->id.'/password', [
        'password' => 'test_password',
        'password_confirmation' => 'test_password',
    ]);
    $response->assertForbidden();
});

it('can change it\'s own password as user', function (): void {
    $user = User::factory()->user()->create();

    $response = $this->actingAs($user)->put('/admin/user/'.$user->id.'/password', [
        'password' => 'test_password',
        'password_confirmation' => 'test_password',
    ]);
    $response->assertRedirect(route('admin.index'))
        ->assertSessionHas('status', 'Ο κωδικός άλλαξε!');
});

it('can change it\'s own password as author', function (): void {
    $author = User::factory()->author()->create();

    $response = $this->actingAs($author)->put('/admin/user/'.$author->id.'/password', [
        'password' => 'test_password',
        'password_confirmation' => 'test_password',
    ]);
    $response->assertRedirect(route('admin.index'))
        ->assertSessionHas('status', 'Ο κωδικός άλλαξε!');
});

it('can change it\'s own password as admin', function (): void {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->put('/admin/user/'.$admin->id.'/password', [
        'password' => 'test_password',
        'password_confirmation' => 'test_password',
    ]);
    $response->assertRedirect(route('admin.user.index'))
        ->assertSessionHas('status', 'Ο κωδικός άλλαξε!');
});

it('cannot update it\'s own role as user', function (): void {
    $this->seed(RoleSeeder::class);
    $user = User::factory()->user()->create();

    $response = $this->actingAs($user)->put('/admin/user/'.$user->id, [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'username' => 'testUser',
        'Administrator' => 1,
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Τα στοιχεία του χρήστη ενημερώθηκαν!');
    $this->assertEquals($user->roles()->where('name', 'Administrator')->count(), 0);
});

it('cannot update it\'s own role as author', function (): void {
    $this->seed(RoleSeeder::class);
    $author = User::factory()->author()->create();

    $response = $this->actingAs($author)->put('/admin/user/'.$author->id, [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'username' => 'testUser',
        'Administrator' => 1,
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Τα στοιχεία του χρήστη ενημερώθηκαν!');
    $this->assertEquals($author->roles()->where('name', 'Administrator')->count(), 0);
});

it('can update it\'s own role as admin', function (): void {
    $this->seed(RoleSeeder::class);
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->put('/admin/user/'.$admin->id, [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'username' => 'testUser',
        'Author' => 1,
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Τα στοιχεία του χρήστη ενημερώθηκαν!');
    $admin->refresh();
    $this->assertEquals($admin->roles()->where('name', 'Author')->count(), 1);
});

it('cannot login with deactivated account', function (): void {
    $this->seed(RoleSeeder::class);
    $user = User::factory()->user()->create();
    $user->active = false;
    $user->save();

    $response = $this->post('/admin/login', [
        'username' => $user->username,
        'password' => 'password',
    ]);
    $response->assertStatus(302)->assertRedirect(route('admin.login'));
    $response->assertSessionHas('error', 'Ο λογαριασμός σας είναι απενεργοποιημένος.');
});

test('logout from admin redirects to admin login', function (): void {
    $this->seed(RoleSeeder::class);
    $user = User::factory()->user()->create();
    $user->active = true;
    $user->save();

    $response = $this->post('/admin/login', [
        'username' => $user->username,
        'password' => 'password',
    ]);
    $response->assertRedirect(route('home'));
    $response = $this->post('/admin/logout');
    $response->assertStatus(302)->assertRedirect(route('admin.login'));
});

it('redirects user to password reset if set', function (): void {
    $this->seed(RoleSeeder::class);
    $user = User::factory()->user()->create(['password_reset' => 1]);

    $response = $this->actingAs($user)->get(route('admin.index'));
    $response->assertStatus(302)->assertRedirect(route('admin.user.change_password', $user));

    $response = $this->actingAs($user)->put('/admin/user/'.$user->id.'/password', [
        'password' => 'test_password',
        'password_confirmation' => 'test_password',
    ]);
    $response->assertRedirect(route('admin.index'));
});

it('can see a user\'s deletion confirmation as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $testUser = User::factory()->create(['name' => 'Test User']);

    $response = $this->actingAs($admin)->get('/admin/user/'.$testUser->id.'/confirmDelete')->assertOk();

    $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Admin/ConfirmDelete')
        ->where('card_title', 'Χρήστες')
        ->where('confirm_title', 'Επιβεβαίωση διαγραφής χρήστη')
        ->where('message_html', 'Είστε σίγουροι ότι θέλετε να διαγράψετε τον χρήστη Test User; <b>Προσοχή! Αν ο χρήστης έχει δημιουργήσει φόρμες αυτές θα διαγραφούν μαζί με όλα τα δεδομένα τους!</b>')
        ->where('cancel_url', route('admin.user.index'))
        ->where('delete_url', route('admin.user.destroy', $testUser->id))
        ->where('actions_class', 'mt-4 d-flex justify-content-between'));
});
