<?php

declare(strict_types=1);

use App\Models\Option;
use App\Models\SelectionList;
use App\Models\User;
use Database\Seeders\OptionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

beforeEach(function (): void {
    $this->seed(OptionSeeder::class);
    $option = Option::where('name', 'first_run')->first();
    $option->value = 0;
    $option->save();
});

it('cannot access the lists panel as user', function (): void {
    $user = User::factory()->user()->create();

    $this->actingAs($user)->get('/admin/selection_list')->assertForbidden();
});

it('can access the lists panel as author', function (): void {
    $author = User::factory()->author()->create();

    $this->actingAs($author)->get('/admin/selection_list')->assertOk();
});

it('can access the lists panel as admin', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin/selection_list')->assertOk();
});

it('can access the lists panel as admin with filter', function (): void {
    $admin = User::factory()->admin()->create();
    $lists = SelectionList::factory(2, [
        'active' => 1,
        'data' => '[]',
        'created_by' => $admin->id,
    ])->create();

    $response = $this->actingAs($admin)->call('GET', '/admin/selection_list', [
        'filter' => $lists[0]->name,
    ])->assertOk();

    $response->assertSee($lists[0]->name);
    $response->assertDontSee($lists[1]->name);
});

it('cannot access the list creation as user', function (): void {
    $user = User::factory()->user()->create();

    $this->actingAs($user)->get('/admin/selection_list/create')->assertForbidden();
});

it('cannot access the list creation as author', function (): void {
    $author = User::factory()->author()->create();

    $this->actingAs($author)->get('/admin/selection_list/create')->assertOk();
});

it('can access the list creation as admin', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin/selection_list/create')->assertOk();
});

it('cannot access a list\'s info as user', function (): void {
    $user = User::factory()->user()->create();
    $testList = SelectionList::factory()->create([
        'name' => 'Test List',
        'active' => true,
        'data' => '[]',
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)->get('/admin/selection_list/'.$testList->id)->assertStatus(405);
});

it('cannot access a list\'s info as author', function (): void {
    $author = User::factory()->author()->create();
    $testList = SelectionList::factory()->create([
        'name' => 'Test List',
        'active' => true,
        'data' => '[]',
        'created_by' => $author->id,
    ]);

    $this->actingAs($author)->get('/admin/selection_list/'.$testList->id)->assertStatus(405);
});

it('cannot access a list\'s info as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $testList = SelectionList::factory()->create([
        'name' => 'Test List',
        'active' => true,
        'data' => '[]',
        'created_by' => $admin->id,
    ]);

    $this->actingAs($admin)->get('/admin/selection_list/'.$testList->id)->assertStatus(405);
});

it('cannot create a list as user', function (): void {
    $user = User::factory()->user()->create();

    $this->actingAs($user)->post('/admin/selection_list', [
        'name' => 'Test List',
        'id' => ['0'],
        'value' => ['Test'],
        'active' => true,
        'created_by' => $user->id,
    ])->assertForbidden();
});

it('can create a list as author', function (): void {
    $author = User::factory()->author()->create();

    $response = $this->actingAs($author)->post('/admin/selection_list', [
        'name' => 'Test List',
        'id' => ['0'],
        'value' => ['Test'],
        'active' => true,
        'created_by' => $author->id,
    ])->assertRedirect('/admin/selection_list');

    $response->assertSessionHas('status', 'Η λίστα αποθηκεύτηκε!');

    assertDatabaseCount('selection_lists', 1);
    assertDatabaseHas('selection_lists', [
        'name' => 'Test List',
        'data' => '[{"id":0,"value":"Test"}]',
        'active' => true,
        'created_by' => $author->id,
    ]);
});

it('can create a list as admin', function (): void {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->post('/admin/selection_list', [
        'name' => 'Test List',
        'id' => ['0'],
        'value' => ['Test'],
        'active' => true,
        'created_by' => $admin->id,
    ])->assertRedirect('/admin/selection_list');

    $response->assertSessionHas('status', 'Η λίστα αποθηκεύτηκε!');

    assertDatabaseCount('selection_lists', 1);
    assertDatabaseHas('selection_lists', [
        'name' => 'Test List',
        'data' => '[{"id":0,"value":"Test"}]',
        'active' => true,
        'created_by' => $admin->id,
    ]);
});

it('cannot edit a list as user', function (): void {
    $user = User::factory()->user()->create();
    $testList = SelectionList::factory()->create([
        'name' => 'Test List',
        'active' => true,
        'data' => '[]',
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)->get('/admin/selection_list/'.$testList->id.'/edit')->assertForbidden();
});

it('can edit a list as author', function (): void {
    $author = User::factory()->author()->create();
    $testList = SelectionList::factory()->create([
        'name' => 'Test List',
        'active' => true,
        'data' => '[]',
        'created_by' => $author->id,
    ]);

    $this->actingAs($author)->get('/admin/selection_list/'.$testList->id.'/edit')->assertOk();
});

it('can edit a list as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $testList = SelectionList::factory()->create([
        'name' => 'Test List',
        'active' => true,
        'data' => '[]',
        'created_by' => $admin->id,
    ]);

    $this->actingAs($admin)->get('/admin/selection_list/'.$testList->id.'/edit')->assertOk();
});

it('cannot delete a list as user', function (): void {
    $user = User::factory()->user()->create();
    $testList = SelectionList::factory()->create([
        'name' => 'Test List',
        'active' => true,
        'data' => '[]',
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)->delete('/admin/selection_list/'.$testList->id)->assertForbidden();

    assertDatabaseCount('selection_lists', 1);
});

it('cannot delete a list as author with no ownership', function (): void {
    $admin = User::factory()->admin()->create();
    $author = User::factory()->author()->create();
    $testList = SelectionList::factory()->create([
        'name' => 'Test List',
        'active' => true,
        'data' => '[]',
        'created_by' => $admin->id,
    ]);

    $this->actingAs($author)->delete('/admin/selection_list/'.$testList->id)->assertForbidden();

    assertDatabaseCount('selection_lists', 1);
});

it('can delete a list as author with ownership', function (): void {
    $author = User::factory()->author()->create();
    $testList = SelectionList::factory()->create([
        'name' => 'Test List',
        'active' => true,
        'data' => '[]',
        'created_by' => $author->id,
    ]);

    $response = $this
        ->actingAs($author)->delete('/admin/selection_list/'.$testList->id)
        ->assertRedirect('/admin/selection_list');
    $response->assertSessionHas('status', 'Η λίστα διαγράφηκε!');

    assertDatabaseCount('selection_lists', 0);
});

it('can delete a list as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $testList = SelectionList::factory()->create([
        'name' => 'Test List',
        'active' => true,
        'data' => '[]',
        'created_by' => $admin->id,
    ]);

    $response = $this
        ->actingAs($admin)->delete('/admin/selection_list/'.$testList->id)
        ->assertRedirect('/admin/selection_list');
    $response->assertSessionHas('status', 'Η λίστα διαγράφηκε!');
});

it('cannot update a list as user', function (): void {
    $user = User::factory()->user()->create();
    $testList = SelectionList::factory()->create([
        'name' => 'Test List',
        'active' => true,
        'data' => '[]',
        'created_by' => $user->id,
    ]);

    $response = $this->actingAs($user)->put('/admin/selection_list/'.$testList->id, [
        'name' => 'Test List2',
        'active' => false,
        'data' => '["id":0,"value":"Test"]',
    ])->assertForbidden();
});

it('cannot update a list as author with no ownership', function (): void {
    $author = User::factory()->author()->create();
    $author2 = User::factory()->author()->create();
    $testList = SelectionList::factory()->create([
        'name' => 'Test List',
        'active' => true,
        'data' => '[]',
        'created_by' => $author2->id,
    ]);

    $response = $this->actingAs($author)->put('/admin/selection_list/'.$testList->id, [
        'name' => 'Test List2',
        'active' => false,
        'data' => '["id":0,"value":"Test"]',
    ])->assertForbidden();
});

it('can update a list as author with ownership', function (): void {
    $author = User::factory()->author()->create();
    $testList = SelectionList::factory()->create([
        'name' => 'Test List',
        'active' => true,
        'data' => '[]',
        'created_by' => $author->id,
    ]);

    $response = $this->actingAs($author)->put('/admin/selection_list/'.$testList->id, [
        'name' => 'Test List2',
        'active' => false,
        'id' => ['0'],
        'value' => ['Test'],
    ])->assertRedirect('/admin/selection_list');
    assertDatabaseHas('selection_lists', [
        'name' => 'Test List2',
        'active' => false,
        'data' => '[{"id":0,"value":"Test"}]',
        'created_by' => $author->id,
    ]);
    $response->assertSessionHas('status', 'Η λίστα ενημερώθηκε επιτυχώς!');
});

it('can update a list as admin without ownership', function (): void {
    $admin = User::factory()->admin()->create();
    $author = User::factory()->author()->create();
    $testList = SelectionList::factory()->create([
        'name' => 'Test List',
        'active' => true,
        'data' => '[]',
        'created_by' => $author->id,
    ]);

    $response = $this->actingAs($admin)->put('/admin/selection_list/'.$testList->id, [
        'name' => 'Test List2',
        'active' => false,
        'id' => ['0'],
        'value' => ['Test'],
    ])->assertRedirect('/admin/selection_list');
    assertDatabaseHas('selection_lists', [
        'name' => 'Test List2',
        'active' => false,
        'data' => '[{"id":0,"value":"Test"}]',
        'created_by' => $author->id,
    ]);
    $response->assertSessionHas('status', 'Η λίστα ενημερώθηκε επιτυχώς!');
});

it('can update a list as admin with ownership', function (): void {
    $admin = User::factory()->admin()->create();
    $testList = SelectionList::factory()->create([
        'name' => 'Test List',
        'active' => true,
        'data' => '[]',
        'created_by' => $admin->id,
    ]);

    $response = $this->actingAs($admin)->put('/admin/selection_list/'.$testList->id, [
        'name' => 'Test List2',
        'active' => false,
        'id' => ['0'],
        'value' => ['Test'],
    ])->assertRedirect('/admin/selection_list');
    assertDatabaseHas('selection_lists', [
        'name' => 'Test List2',
        'active' => false,
        'data' => '[{"id":0,"value":"Test"}]',
        'created_by' => $admin->id,
    ]);
    $response->assertSessionHas('status', 'Η λίστα ενημερώθηκε επιτυχώς!');
});

it('cannot import a list as user', function (): void {
    $user = User::factory()->user()->create();

    Storage::fake('uploads');

    $file = UploadedFile::fake()->createWithContent('import_test.csv',
        "Test List\ntestUser\n9999999");

    $response = $this->actingAs($user)->put('/admin/selection_list/import', [
        'csvfile' => $file,
    ]);
    $response->assertForbidden();
});

it('can import a list as author', function (): void {
    $author = User::factory()->author()->create();

    Storage::fake('uploads');

    $file = UploadedFile::fake()->createWithContent('import_test.csv',
        "Test List\ntestUser\n9999999");

    $response = $this->actingAs($author)->put('/admin/selection_list/import', [
        'csvfile' => $file,
    ]);
    $response->assertRedirect('/admin/selection_list');
    $response->assertSessionHas('status', 'Έγινε εισαγωγή νέας λίστας');
    assertDatabaseCount('selection_lists', 1);
    assertDatabaseHas('selection_lists', [
        'name' => 'Test List',
        'data' => '[{"id":0,"value":"testUser"},{"id":1,"value":"9999999"}]',
    ]);
});

it('can import a list as admin (with ; as delimiter)', function (): void {
    $admin = User::factory()->admin()->create();

    Storage::fake('uploads');

    $file = UploadedFile::fake()->createWithContent('import_test.csv',
        "\"Test List\";\"indiff\"\n\"testUser\";\"indiff\"\n\"9999999\";\"indiff\"");

    $response = $this->actingAs($admin)->put('/admin/selection_list/import', [
        'csvfile' => $file,
    ]);
    $response->assertRedirect(route('admin.list.index'));
    $response->assertSessionHas('status', 'Έγινε εισαγωγή νέας λίστας');
    assertDatabaseCount('selection_lists', 1);
    assertDatabaseHas('selection_lists', [
        'name' => 'Test List',
        'data' => '[{"id":0,"value":"testUser"},{"id":1,"value":"9999999"}]',
    ]);
});

it('cannot create a copy of a list as user', function (): void {
    $user = User::factory()->user()->create();
    $list = SelectionList::factory()->create([
        'active' => 1,
        'data' => '[]',
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)->post("/admin/selection_list/{$list->id}/copy")->assertForbidden();
    $this->assertDatabaseMissing('selection_lists', [
        'name' => $list->name.' (Αντίγραφο)',
        'active' => 1,
        'data' => '[]',
        'created_by' => $user->id,
    ]);
});

it('can create a copy of a list as author', function (): void {
    $author = User::factory()->author()->create();
    $list = SelectionList::factory()->create([
        'active' => 1,
        'data' => '[]',
        'created_by' => $author->id,
    ]);

    $this->actingAs($author)->post("/admin/selection_list/{$list->id}/copy")->assertRedirect('/admin/selection_list');
    $this->assertDatabaseHas('selection_lists', [
        'name' => $list->name.' (Αντίγραφο)',
        'active' => 1,
        'data' => '[]',
        'created_by' => $author->id,
    ]);
});

it('can create a copy of a list as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $list = SelectionList::factory()->create([
        'active' => 1,
        'data' => '[]',
        'created_by' => $admin->id,
    ]);

    $this->actingAs($admin)->post("/admin/selection_list/{$list->id}/copy")->assertRedirect('/admin/selection_list');
    $this->assertDatabaseHas('selection_lists', [
        'name' => $list->name.' (Αντίγραφο)',
        'active' => 1,
        'data' => '[]',
        'created_by' => $admin->id,
    ]);
});

it('can see a list\'s deletion confirmation as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $testList = SelectionList::factory()->create([
        'name' => 'Test List',
        'active' => true,
        'data' => '[]',
        'created_by' => $admin->id,
    ]);

    $response = $this->actingAs($admin)->get('/admin/selection_list/'.$testList->id.'/confirmDelete')->assertOk();

    $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Admin/ConfirmDelete')
        ->where('card_title', 'Λίστες')
        ->where('confirm_title', 'Επιβεβαίωση διαγραφής λίστας')
        ->where('message_html', 'Είστε σίγουροι ότι θέλετε να διαγράψετε τη λίστα "'.$testList->name.'";')
        ->where('cancel_url', route('admin.list.index'))
        ->where('delete_url', route('admin.list.destroy', $testList->id)));
});
