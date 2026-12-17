<?php

declare(strict_types=1);

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Form;
use App\Models\FormField;
use App\Models\FormFieldData;
use App\Models\Option;
use App\Models\OtherTeacher;
use App\Models\School;
use App\Models\SchoolCategory;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\FormFieldDataSeeder;
use Database\Seeders\OptionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SchoolCategorySeeder;
use Database\Seeders\SchoolSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Subfission\Cas\Facades\Cas;
use Symfony\Component\VarDumper\VarDumper;
use Tests\TestCasManager;

beforeEach(function (): void {
    $this->seed(OptionSeeder::class);
    $option = Option::where('name', 'first_run')->first();
    $option->value = 0;
    $option->save();

    $this->app->singleton('cas', fn (): TestCasManager => new TestCasManager);

    Cas::shouldReceive('isAuthenticated')
        ->andReturn(false);
    Cas::shouldReceive('user')
        ->andReturn(null);
    Cas::shouldReceive('logout')
        ->andReturn(null);
    Cas::shouldReceive('client')
        ->andReturn(null);
});

it('can access the forms panel as user', function (): void {
    $user = User::factory()->user()->create();

    $this->actingAs($user)->get('/admin/form')->assertOk();
});

it('can access the forms panel as author', function (): void {
    $author = User::factory()->author()->create();

    $this->actingAs($author)->get('/admin/form')->assertOk();
});

it('can access the forms panel as admin', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin/form')->assertOk();
});

it('can access the forms panel as admin and filter list', function (): void {
    $admin = User::factory()->admin()->create();
    $testForms = Form::factory(2)->for($admin)->create(['active' => true]);

    $result = $this->actingAs($admin)->call('GET', '/admin/form', [
        'filter' => $testForms[0]->title,
    ])->assertOk();

    $result->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Admin/Form/Index')
        ->where('filter', $testForms[0]->title)
        ->has('forms.data', 1)
        ->where('forms.data.0.title', $testForms[0]->title));
});

it('can access a form\'s preview as user', function (): void {
    $user = User::factory()->user()->create();
    $testForm = Form::factory()->for($user)->create(['active' => true]);
    $this->assertInstanceOf(Form::class, $testForm);

    $this->actingAs($user)->get('/admin/form/'.$testForm->id)->assertOk();
});

it('can access a form\'s preview as author', function (): void {
    $author = User::factory()->author()->create();
    $testForm = Form::factory()->for($author)->create(['active' => true]);

    $this->actingAs($author)->get('/admin/form/'.$testForm->id)->assertOk();
});

it('can access a form\'s preview as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $testForm = Form::factory()->for($admin)->create(['active' => true]);

    $this->actingAs($admin)->get('/admin/form/'.$testForm->id)->assertOk();
});

it('cannot access form creation as user', function (): void {
    $user = User::factory()->user()->create();

    $this->actingAs($user)->get('/admin/form/create')->assertForbidden();
});

it('can access form creation as author', function (): void {
    $author = User::factory()->author()->create();

    $this->actingAs($author)->get('/admin/form/create')->assertOk();
});

it('can access form creation as admin', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin/form/create')->assertOk();
});

it('cannot create a form as user', function (): void {
    $user = User::factory()->user()->create();

    $this->actingAs($user)->post('/admin/form', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
        'field' => [['title' => 'Test field', 'type' => 0, 'values' => '']],
    ])->assertForbidden();
});

it('can create a form as author', function (): void {
    $author = User::factory()->author()->create();

    $response = $this->actingAs($author)->post('/admin/form', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
        'field' => [['title' => 'Test field', 'type' => 0, 'values' => '', 'sort_id' => 1, 'required' => 'true']],
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Η φόρμα δημιουργήθηκε');

    $this->assertDatabaseHas('forms', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
    ]);

    $this->assertDatabaseHas('form_fields', [
        'title' => 'Test field',
        'type' => 0,
        'listvalues' => '',
        'required' => 1,
    ]);
});

it('can create a form as admin', function (): void {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->post('/admin/form', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
        'field' => [['title' => 'Test field', 'type' => 0, 'values' => '', 'sort_id' => 1, 'required' => 'true']],
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Η φόρμα δημιουργήθηκε');

    $this->assertDatabaseHas('forms', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
    ]);

    $this->assertDatabaseHas('form_fields', [
        'title' => 'Test field',
        'type' => 0,
        'listvalues' => '',
        'required' => 1,
    ]);
});

it('keeps field order when adding a new field and reordering', function (): void {
    $admin = User::factory()->admin()->create();
    $form = Form::factory()->for($admin)->create();

    $field1 = FormField::factory()
        ->for($form)
        ->create(['id' => 1, 'title' => 'First', 'sort_id' => 1]);

    $field2 = FormField::factory()
        ->for($form)
        ->create(['id' => 2, 'title' => 'Second', 'sort_id' => 2]);

    $response = $this->actingAs($admin)->patch('/admin/form/'.$form->id, [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
        'field' => [
            $field1->id => [
                'title' => 'First',
                'type' => 0,
                'values' => '',
                'required' => 'true',
                'sort_id' => 2,
            ],
            $field2->id => [
                'title' => 'Second',
                'type' => 0,
                'values' => '',
                'required' => 'true',
                'sort_id' => 3,
            ],
            3 => [
                'title' => 'New field',
                'type' => 0,
                'values' => '',
                'required' => 'true',
                'sort_id' => 1,
            ],
        ],
    ]);

    $response->assertStatus(302);

    $order = FormField::where('form_id', $form->id)
        ->orderBy('sort_id')
        ->pluck('title')
        ->toArray();

    $sortIds = FormField::where('form_id', $form->id)
        ->orderBy('sort_id')
        ->pluck('sort_id')
        ->toArray();

    expect($order)->toEqual(['New field', 'First', 'Second']);
    expect($sortIds)->toEqual([1, 2, 3]);
});

it('can create a form with school categories as author', function (): void {
    $author = User::factory()->author()->create();

    $category1 = SchoolCategory::factory()->create(['name' => 'Test1']);
    $category2 = SchoolCategory::factory()->create(['name' => 'Test2']);

    $response = $this->actingAs($author)->post('/admin/form', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
        'field' => [['title' => 'Test field', 'type' => 0, 'values' => '', 'sort_id' => 1, 'required' => 'true']],
        'categories' => strval($category1->id).','.strval($category2->id),
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Η φόρμα δημιουργήθηκε');

    $this->assertDatabaseHas('forms', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
    ]);

    $this->assertDatabaseHas('form_fields', [
        'title' => 'Test field',
        'type' => 0,
        'listvalues' => '',
        'required' => 1,
    ]);

    $this->assertDatabaseHas('form_school_category', [
        'form_id' => Form::first()->id,
        'school_category_id' => $category1->id,
    ]);

    $this->assertDatabaseHas('form_school_category', [
        'form_id' => Form::first()->id,
        'school_category_id' => $category2->id,
    ]);
});

it('can create a form with school categories as admin', function (): void {
    $admin = User::factory()->admin()->create();

    $category1 = SchoolCategory::factory()->create(['name' => 'Test1']);
    $category2 = SchoolCategory::factory()->create(['name' => 'Test2']);

    $response = $this->actingAs($admin)->post('/admin/form', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
        'field' => [['title' => 'Test field', 'type' => 0, 'values' => '', 'sort_id' => 1, 'required' => 'true']],
        'categories' => strval($category1->id).','.strval($category2->id),
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Η φόρμα δημιουργήθηκε');

    $this->assertDatabaseHas('forms', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
    ]);

    $this->assertDatabaseHas('form_fields', [
        'title' => 'Test field',
        'type' => 0,
        'listvalues' => '',
        'required' => 1,
    ]);

    $this->assertDatabaseHas('form_school_category', [
        'form_id' => Form::first()->id,
        'school_category_id' => $category1->id,
    ]);

    $this->assertDatabaseHas('form_school_category', [
        'form_id' => Form::first()->id,
        'school_category_id' => $category2->id,
    ]);
});

it('can create a form with fake school categories as author', function (): void {
    $author = User::factory()->author()->create();

    $response = $this->actingAs($author)->post('/admin/form', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
        'field' => [['title' => 'Test field', 'type' => 0, 'values' => '', 'sort_id' => 1, 'required' => 'true']],
        'categories' => '0,1',
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Η φόρμα δημιουργήθηκε');

    $this->assertDatabaseHas('forms', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
    ]);

    $this->assertDatabaseHas('form_fields', [
        'title' => 'Test field',
        'type' => 0,
        'listvalues' => '',
        'required' => 1,
    ]);

    $this->assertDatabaseMissing('form_school_category', [
        'form_id' => Form::first()->id,
        'school_category_id' => 0,
    ]);

    $this->assertDatabaseMissing('form_school_category', [
        'form_id' => Form::first()->id,
        'school_category_id' => 1,
    ]);
});

it('can create a form with fake school categories as admin', function (): void {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->post('/admin/form', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
        'field' => [['title' => 'Test field', 'type' => 0, 'values' => '', 'sort_id' => 1, 'required' => 'true']],
        'categories' => '0,1',
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Η φόρμα δημιουργήθηκε');

    $this->assertDatabaseHas('forms', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
    ]);

    $this->assertDatabaseHas('form_fields', [
        'title' => 'Test field',
        'type' => 0,
        'listvalues' => '',
        'required' => 1,
    ]);

    $this->assertDatabaseMissing('form_school_category', [
        'form_id' => Form::first()->id,
        'school_category_id' => 0,
    ]);

    $this->assertDatabaseMissing('form_school_category', [
        'form_id' => Form::first()->id,
        'school_category_id' => 1,
    ]);
});

it('can create a form with schools as author', function (): void {
    $author = User::factory()->author()->create();

    $school1 = School::factory()->for($author)->create(['name' => 'Test School1']);
    $school2 = School::factory()->for($author)->create(['name' => 'Test School2']);

    $response = $this->actingAs($author)->post('/admin/form', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
        'field' => [['title' => 'Test field', 'type' => 0, 'values' => '', 'sort_id' => 1, 'required' => 'true']],
        'schools' => strval($school1->id).','.strval($school2->id),
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Η φόρμα δημιουργήθηκε');

    $this->assertDatabaseHas('forms', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
    ]);

    $this->assertDatabaseHas('form_fields', [
        'title' => 'Test field',
        'type' => 0,
        'listvalues' => '',
        'required' => 1,
    ]);

    $this->assertDatabaseHas('form_school', [
        'form_id' => Form::first()->id,
        'school_id' => $school1->id,
    ]);

    $this->assertDatabaseHas('form_school', [
        'form_id' => Form::first()->id,
        'school_id' => $school2->id,
    ]);
});

it('can create a form with schools as admin', function (): void {
    $admin = User::factory()->admin()->create();

    $school1 = School::factory()->for($admin)->create(['name' => 'Test School1']);
    $school2 = School::factory()->for($admin)->create(['name' => 'Test School2']);

    $response = $this->actingAs($admin)->post('/admin/form', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
        'field' => [['title' => 'Test field', 'type' => 0, 'values' => '', 'sort_id' => 1, 'required' => 'true']],
        'schools' => strval($school1->id).','.strval($school2->id),
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Η φόρμα δημιουργήθηκε');

    $this->assertDatabaseHas('forms', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
    ]);

    $this->assertDatabaseHas('form_fields', [
        'title' => 'Test field',
        'type' => 0,
        'listvalues' => '',
        'required' => 1,
    ]);

    $this->assertDatabaseHas('form_school', [
        'form_id' => Form::first()->id,
        'school_id' => $school1->id,
    ]);

    $this->assertDatabaseHas('form_school', [
        'form_id' => Form::first()->id,
        'school_id' => $school2->id,
    ]);
});

it('can create a form with fake schools as author', function (): void {
    $author = User::factory()->author()->create();

    $response = $this->actingAs($author)->post('/admin/form', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
        'field' => [['title' => 'Test field', 'type' => 0, 'values' => '', 'sort_id' => 1, 'required' => 'true']],
        'schools' => '0,1',
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Η φόρμα δημιουργήθηκε');

    $this->assertDatabaseHas('forms', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
    ]);

    $this->assertDatabaseHas('form_fields', [
        'title' => 'Test field',
        'type' => 0,
        'listvalues' => '',
        'required' => 1,
    ]);

    $this->assertDatabaseMissing('form_school', [
        'form_id' => Form::first()->id,
        'school_id' => 0,
    ]);

    $this->assertDatabaseMissing('form_school', [
        'form_id' => Form::first()->id,
        'school_id' => 1,
    ]);
});

it('can create a form with fake schools as admin', function (): void {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->post('/admin/form', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
        'field' => [['title' => 'Test field', 'type' => 0, 'values' => '', 'sort_id' => 1, 'required' => 'true']],
        'schools' => '0,1',
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Η φόρμα δημιουργήθηκε');

    $this->assertDatabaseHas('forms', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
    ]);

    $this->assertDatabaseHas('form_fields', [
        'title' => 'Test field',
        'type' => 0,
        'listvalues' => '',
        'required' => 1,
    ]);

    $this->assertDatabaseMissing('form_school', [
        'form_id' => Form::first()->id,
        'school_id' => 0,
    ]);

    $this->assertDatabaseMissing('form_school', [
        'form_id' => Form::first()->id,
        'school_id' => 0,
    ]);
});

it('can create a form with schools and school categories as author', function (): void {
    $author = User::factory()->author()->create();

    $category1 = SchoolCategory::factory()->create(['name' => 'Test1']);
    $category2 = SchoolCategory::factory()->create(['name' => 'Test2']);

    $school1 = School::factory()->for($author)->create(['name' => 'Test School1']);
    $school2 = School::factory()->for($author)->create(['name' => 'Test School2']);

    $response = $this->actingAs($author)->post('/admin/form', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
        'field' => [['title' => 'Test field', 'type' => 0, 'values' => '', 'sort_id' => 1, 'required' => 'true']],
        'categories' => strval($category1->id).','.strval($category2->id),
        'schools' => strval($school1->id).','.strval($school2->id),
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Η φόρμα δημιουργήθηκε');

    $this->assertDatabaseHas('forms', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
    ]);

    $this->assertDatabaseHas('form_fields', [
        'title' => 'Test field',
        'type' => 0,
        'listvalues' => '',
        'required' => 1,
    ]);

    $this->assertDatabaseHas('form_school_category', [
        'form_id' => Form::first()->id,
        'school_category_id' => $category1->id,
    ]);

    $this->assertDatabaseHas('form_school_category', [
        'form_id' => Form::first()->id,
        'school_category_id' => $category2->id,
    ]);

    $this->assertDatabaseHas('form_school', [
        'form_id' => Form::first()->id,
        'school_id' => $school1->id,
    ]);

    $this->assertDatabaseHas('form_school', [
        'form_id' => Form::first()->id,
        'school_id' => $school2->id,
    ]);
});

it('can create a form with schools and school categories as admin', function (): void {
    $admin = User::factory()->admin()->create();

    $category1 = SchoolCategory::factory()->create(['name' => 'Test1']);
    $category2 = SchoolCategory::factory()->create(['name' => 'Test2']);

    $school1 = School::factory()->for($admin)->create(['name' => 'Test School1']);
    $school2 = School::factory()->for($admin)->create(['name' => 'Test School2']);

    $response = $this->actingAs($admin)->post('/admin/form', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
        'field' => [['title' => 'Test field', 'type' => 0, 'values' => '', 'sort_id' => 1, 'required' => 'true']],
        'categories' => strval($category1->id).','.strval($category2->id),
        'schools' => strval($school1->id).','.strval($school2->id),
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Η φόρμα δημιουργήθηκε');

    $this->assertDatabaseHas('forms', [
        'title' => 'Test form',
        'notes' => 'This is a test',
        'active' => true,
        'multiple' => false,
    ]);

    $this->assertDatabaseHas('form_fields', [
        'title' => 'Test field',
        'type' => 0,
        'listvalues' => '',
        'required' => 1,
    ]);

    $this->assertDatabaseHas('form_school_category', [
        'form_id' => Form::first()->id,
        'school_category_id' => $category1->id,
    ]);

    $this->assertDatabaseHas('form_school_category', [
        'form_id' => Form::first()->id,
        'school_category_id' => $category2->id,
    ]);

    $this->assertDatabaseHas('form_school', [
        'form_id' => Form::first()->id,
        'school_id' => $school1->id,
    ]);

    $this->assertDatabaseHas('form_school', [
        'form_id' => Form::first()->id,
        'school_id' => $school2->id,
    ]);
});

it('cannot edit a form as user', function (): void {
    $user = User::factory()->user()->create();
    $testForm = Form::factory()->for($user)->create();

    $this->actingAs($user)->get('/admin/form/'.$testForm->id.'/edit')->assertForbidden();
});

it('can edit a form as author', function (): void {
    $author = User::factory()->author()->create();
    $testForm = Form::factory()->for($author)->create();

    $this->actingAs($author)->get('/admin/form/'.$testForm->id.'/edit')->assertOk();
});

it('can edit a form as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $testForm = Form::factory()->for($admin)->create();

    $this->actingAs($admin)->get('/admin/form/'.$testForm->id.'/edit')->assertOk();
});

it('can edit a form with associated schools as author', function (): void {
    $author = User::factory()->author()->create();
    $testForm = Form::factory()->for($author)->create();
    $testForm->schools()->attach(School::factory()->for($author)->state(['name' => 'Test School1'])->create());
    $testForm->schools()->attach(School::factory()->for($author)->state(['name' => 'Test School2'])->create());

    $this->actingAs($author)->get('/admin/form/'.$testForm->id.'/edit')->assertOk();
});

it('can edit a form with associated schools as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $testForm = Form::factory()->for($admin)->create();
    $testForm->schools()->attach(School::factory()->for($admin)->state(['name' => 'Test School1'])->create());
    $testForm->schools()->attach(School::factory()->for($admin)->state(['name' => 'Test School2'])->create());

    $this->actingAs($admin)->get('/admin/form/'.$testForm->id.'/edit')->assertOk();
});

it('can edit a form with associated school categories as author', function (): void {
    $author = User::factory()->author()->create();
    $testForm = Form::factory()->for($author)->create();
    $testForm->school_categories()->attach(SchoolCategory::factory()->state(['name' => 'Test Category1'])->create());
    $testForm->school_categories()->attach(SchoolCategory::factory()->state(['name' => 'Test Category2'])->create());

    $this->actingAs($author)->get('/admin/form/'.$testForm->id.'/edit')->assertOk();
});

it('can edit a form with associated school categories as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $testForm = Form::factory()->for($admin)->create();
    $testForm->school_categories()->attach(SchoolCategory::factory()->state(['name' => 'Test Category1'])->create());
    $testForm->school_categories()->attach(SchoolCategory::factory()->state(['name' => 'Test Category2'])->create());

    $this->actingAs($admin)->get('/admin/form/'.$testForm->id.'/edit')->assertOk();
});

it('cannot delete a form as user', function (): void {
    $user = User::factory()->user()->create();
    $testForm = Form::factory()->for($user)->create();

    $this->actingAs($user)->delete('/admin/form/'.$testForm->id)->assertForbidden();
});

it('can delete a form as author', function (): void {
    $author = User::factory()->author()->create();
    $testForm = Form::factory()->for($author)->create();

    $response = $this->actingAs($author)->delete('/admin/form/'.$testForm->id);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Η φόρμα διαγράφηκε');
});

it('can delete a form as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $testForm = Form::factory()->for($admin)->create();

    $response = $this->actingAs($admin)->delete('/admin/form/'.$testForm->id);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Η φόρμα διαγράφηκε');
});

it('cannot update a form as user', function (): void {
    $user = User::factory()->user()->create();
    $testForm = Form::factory()->for($user)->create();

    $response = $this->actingAs($user)->put('/admin/form/'.$testForm->id, [
        'title' => 'Test Form2',
        'field' => [
            [
                'title' => 'Test field',
                'type' => 0,
                'values' => '',
            ],
        ],
    ])->assertForbidden();
    $response->assertForbidden();
});

it('can update a form as author', function (): void {
    $author = User::factory()->author()->create();
    $testForm = Form::factory()->for($author)->create();

    $response = $this->actingAs($author)->put('/admin/form/'.$testForm->id, [
        'title' => 'Test Form2',
        'field' => [
            [
                'title' => 'Test field',
                'type' => 0,
                'values' => '',
                'required' => 'true',
            ],
        ],
        'schools' => strval(School::factory()->for($author)->create(['name' => 'Test School'])->id).','.
            strval(School::factory()->for($author)->create(['name' => 'Test School2'])->id),
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Η φόρμα ενημερώθηκε');
    expect(Form::find($testForm->id)->first()->title)->toBe('Test Form2');
    $this->assertDatabaseHas('form_fields', [
        'title' => 'Test field',
        'type' => 0,
        'listvalues' => '',
        'required' => 1,
    ]);
    expect(Form::find($testForm->id)->first()->schools()->count())->toBe(2);

    $response = $this->actingAs($author)->put('/admin/form/'.$testForm->id, [
        'title' => 'Test Form3',
        'field' => [
            [
                'title' => 'Test field2',
                'type' => 0,
                'values' => '',
                'required' => 'true',
            ],
            [
                'title' => 'Test field3',
                'type' => 1,
                'values' => '',
                'required' => 'false',
            ],
        ],
        'categories' => strval(SchoolCategory::factory()->create(['name' => 'Test Category'])->id).','.
            strval(SchoolCategory::factory()->create(['name' => 'Test Category2'])->id),
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Η φόρμα ενημερώθηκε');
    expect(Form::find($testForm->id)->first()->title)->toBe('Test Form3');
    expect(Form::find($testForm->id)->first()->school_categories()->count())->toBe(2);
    $this->assertDatabaseMissing('form_fields', [
        'title' => 'Test field',
        'type' => 0,
        'listvalues' => '',
        'required' => 1,
    ]);
    $this->assertDatabaseHas('form_fields', [
        'title' => 'Test field2',
        'type' => 0,
        'listvalues' => '',
        'required' => 1,
    ]);
    $this->assertDatabaseHas('form_fields', [
        'title' => 'Test field3',
        'type' => 1,
        'listvalues' => '',
        'required' => 0,
    ]);
});

it('can update a form as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $testForm = Form::factory()->for($admin)->create();

    $response = $this->actingAs($admin)->put('/admin/form/'.$testForm->id, [
        'title' => 'Test Form2',
        'field' => [
            [
                'title' => 'Test field',
                'type' => 0,
                'values' => '',
                'required' => 'true',
            ],
        ],
        'schools' => strval(School::factory()->for($admin)->create(['name' => 'Test School'])->id).','.
            strval(School::factory()->for($admin)->create(['name' => 'Test School2'])->id),
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Η φόρμα ενημερώθηκε');
    expect(Form::find($testForm->id)->first()->title)->toBe('Test Form2');
    $this->assertDatabaseHas('form_fields', [
        'title' => 'Test field',
        'type' => 0,
        'listvalues' => '',
        'required' => 1,
    ]);
    expect(Form::find($testForm->id)->first()->schools()->count())->toBe(2);

    $response = $this->actingAs($admin)->put('/admin/form/'.$testForm->id, [
        'title' => 'Test Form3',
        'field' => [
            [
                'title' => 'Test field2',
                'type' => 0,
                'values' => '',
                'required' => 'true',
            ],
            [
                'title' => 'Test field3',
                'type' => 1,
                'values' => '',
                'required' => 'false',
            ],
        ],
        'categories' => strval(SchoolCategory::factory()->create(['name' => 'Test Category'])->id).','.
            strval(SchoolCategory::factory()->create(['name' => 'Test Category2'])->id),
    ]);
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Η φόρμα ενημερώθηκε');
    expect(Form::find($testForm->id)->first()->title)->toBe('Test Form3');
    expect(Form::find($testForm->id)->first()->schools()->count())->toBe(0);
    expect(Form::find($testForm->id)->first()->school_categories()->count())->toBe(2);
    $this->assertDatabaseMissing('form_fields', [
        'title' => 'Test field',
        'type' => 0,
        'listvalues' => '',
    ]);
    $this->assertDatabaseHas('form_fields', [
        'title' => 'Test field2',
        'type' => 0,
        'listvalues' => '',
        'required' => 1,
    ]);
    $this->assertDatabaseHas('form_fields', [
        'title' => 'Test field3',
        'type' => 1,
        'listvalues' => '',
        'required' => 0,
    ]);
});

it('can access a form\'s data as user', function (): void {
    $user = User::factory()->user()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($user);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    $this->actingAs($user)->get('/admin/form/'.$testForm->id.'/data')->assertOk();
});

it('can access a form\'s data as author', function (): void {
    $author = User::factory()->author()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($author);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    $this->actingAs($author)->get('/admin/form/'.$testForm->id.'/data')->assertOk();
});

it('can access a form\'s data as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($admin);

    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    $response = $this->actingAs($admin)->call('GET', '/admin/form/'.$testForm->id.'/data', ['noPagination' => 1])->assertOk();
    $field_data = FormFieldData::all();

    // Η σελίδα είναι πλέον σελίδα Inertia (δεν είναι πια Blade view)
    $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('Admin/Form/Data'));

    // Ίδιο έλεγχο με το παλιό assertSeeText: η τιμή κάθε πεδίου πρέπει να
    // εμφανίζεται στο περιεχόμενο του πίνακα
    $cells = [];
    foreach ($response->viewData('page')['props']['dataTable'] as $row) {
        foreach ($row as $cell) {
            $cells[] = is_array($cell) ? (string) $cell['value'] : (string) $cell;
        }
    }
    foreach ($field_data as $data) {
        $this->assertContains($data->dataToString(), $cells);
    }
});

it('can access a form\'s data (csv) as user', function (): void {
    $user = User::factory()->user()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($user);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    $this->actingAs($user)->get('/admin/form/'.$testForm->id.'/data/csv')->assertOk()->assertDownload();
});

it('can access a form\'s data (csv) as author', function (): void {
    $author = User::factory()->author()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($author);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    $this->actingAs($author)->get('/admin/form/'.$testForm->id.'/data/csv')->assertOk()->assertDownload();
});

it('can access a form\'s data (csv) as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($admin);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    $this->actingAs($admin)->get('/admin/form/'.$testForm->id.'/data/csv')->assertOk()->assertDownload();
});

it('can access a form\'s data (xlsx) as user', function (): void {
    $user = User::factory()->user()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($user);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    $this->actingAs($user)->get('/admin/form/'.$testForm->id.'/data/xlsx')->assertOk()->assertDownload();
});

it('can access a form\'s data (xlsx) as author', function (): void {
    $author = User::factory()->author()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($author);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    $this->actingAs($author)->get('/admin/form/'.$testForm->id.'/data/xlsx')->assertOk()->assertDownload();
});

it('can access a form\'s data (xlsx) as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($admin);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    $this->actingAs($admin)->get('/admin/form/'.$testForm->id.'/data/xlsx')->assertOk()->assertDownload();
});

it('can access a form\'s missing data as user', function (): void {
    $user = User::factory()->user()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($user);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    $this->actingAs($user)->get('/admin/form/'.$testForm->id.'/missing')->assertOk();
});

it('can access a form\'s missing data as author', function (): void {
    $author = User::factory()->author()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($author);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    $this->actingAs($author)->get('/admin/form/'.$testForm->id.'/missing')->assertOk();
});

it('can access a form\'s data missing as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($admin);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    $this->actingAs($admin)->get('/admin/form/'.$testForm->id.'/missing')->assertOk();
});

it('can access a form\'s missing data (csv) as user', function (): void {
    $user = User::factory()->user()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($user);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    $this->actingAs($user)->get('/admin/form/'.$testForm->id.'/missing/csv')->assertOk()->assertDownload();
});

it('can access a form\'s missing data (csv) as author', function (): void {
    $author = User::factory()->author()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($author);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    $this->actingAs($author)->get('/admin/form/'.$testForm->id.'/missing/csv')->assertOk()->assertDownload();
});

it('can access a form\'s data missing (csv) as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($admin);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    $this->actingAs($admin)->get('/admin/form/'.$testForm->id.'/missing/csv')->assertOk()->assertDownload();
});

it('can access a form\'s missing data (xlsx) as user', function (): void {
    $user = User::factory()->user()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($user);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    $this->actingAs($user)->get('/admin/form/'.$testForm->id.'/missing/xlsx')->assertOk()->assertDownload();
});

it('can access a form\'s missing data (xlsx) as author', function (): void {
    $author = User::factory()->author()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($author);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    $this->actingAs($author)->get('/admin/form/'.$testForm->id.'/missing/xlsx')->assertOk()->assertDownload();
});

it('can access a form\'s data missing (xlsx) as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($admin);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    $this->actingAs($admin)->get('/admin/form/'.$testForm->id.'/missing/xlsx')->assertOk()->assertDownload();
});

it('cannot copy a form as user', function (): void {
    $user = User::factory()->user()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($user);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    $response = $this->actingAs($user)->get('/admin/form/'.$testForm->id.'/copy');
    $response->assertForbidden();
});

it('can copy a form as author', function (): void {
    $author = User::factory()->author()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($author);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    $response = $this->actingAs($author)->get('/admin/form/'.$testForm->id.'/copy');
    $response->assertRedirect(route('admin.form.index'));
    $response->assertSessionHas('status', 'Το αντίγραφο της φόρμας δημιουργήθηκε');
    $this->assertModelExists($testForm);
});

it('can copy a form as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($admin);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    $response = $this->actingAs($admin)->get('/admin/form/'.$testForm->id.'/copy');
    $response->assertRedirect(route('admin.form.index'));
    $response->assertSessionHas('status', 'Το αντίγραφο της φόρμας δημιουργήθηκε');
    $this->assertModelExists($testForm);
});

it('cannot change active state of a form as user', function (): void {
    $user = User::factory()->user()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($user);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);
    $testForm->active = true;
    $testForm->save();

    $response = $this->actingAs($user)->patch('/admin/form/'.$testForm->id.'/active');
    $response->assertForbidden();
});

it('can change active state of a form as author', function (): void {
    $author = User::factory()->author()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($author);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);
    $testForm->active = true;
    $testForm->save();
    $tmpForm = $testForm->toArray();
    unset($tmpForm['updated_at']);
    unset($tmpForm['created_at']);
    $tmpForm['multiple'] = $tmpForm['multiple'] ? 1 : 0;

    $tmpForm['active'] = 1;
    $this->assertDatabaseHas('forms', $tmpForm);

    $response = $this->actingAs($author)->from(route('admin.form.index'))->patch('/admin/form/'.$testForm->id.'/active');
    $response->assertRedirect(route('admin.form.index'));

    $response->assertSessionHas('status', 'Η φόρμα απενεργοποιήθηκε');
    $tmpForm['active'] = 0;
    $this->assertDatabaseHas('forms', $tmpForm);

    $response = $this->actingAs($author)->from(route('admin.form.index'))->patch('/admin/form/'.$testForm->id.'/active');
    $response->assertRedirect(route('admin.form.index'));

    $response->assertSessionHas('status', 'Η φόρμα ενεργοποιήθηκε');
    $tmpForm['active'] = 1;
    $this->assertDatabaseHas('forms', $tmpForm);
});

it('can change active state of a form as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($admin);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);
    $testForm->active = true;
    $testForm->save();
    $tmpForm = $testForm->toArray();
    unset($tmpForm['updated_at']);
    unset($tmpForm['created_at']);
    $tmpForm['multiple'] = $tmpForm['multiple'] ? 1 : 0;

    $tmpForm['active'] = 1;
    $this->assertDatabaseHas('forms', $tmpForm);

    $response = $this->actingAs($admin)->from(route('admin.form.index'))->patch('/admin/form/'.$testForm->id.'/active');
    $response->assertRedirect(route('admin.form.index'));

    $response->assertSessionHas('status', 'Η φόρμα απενεργοποιήθηκε');
    $tmpForm['active'] = 0;
    $this->assertDatabaseHas('forms', $tmpForm);

    $response = $this->actingAs($admin)->from(route('admin.form.index'))->patch('/admin/form/'.$testForm->id.'/active');
    $response->assertRedirect(route('admin.form.index'));

    $response->assertSessionHas('status', 'Η φόρμα ενεργοποιήθηκε');
    $tmpForm['active'] = 1;
    $this->assertDatabaseHas('forms', $tmpForm);
});

it('refreshes only the forms list when toggling from the inertia page', function (): void {
    $admin = User::factory()->admin()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($admin);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);
    $testForm->active = true;
    $testForm->save();

    // Οι κλήσεις της σελίδας Inertia γίνονται ως partial reload, δηλαδή
    // ζητούν μόνο τα props που αλλάζουν (forms + flash) χωρίς reload.
    $version = (new HandleInertiaRequests)->version(Request::create(route('admin.form.index')));
    $partialHeaders = [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => $version,
        'X-Inertia-Partial-Component' => 'Admin/Form/Index',
        'X-Inertia-Partial-Data' => 'forms,flash',
    ];

    $this->actingAs($admin)
        ->from(route('admin.form.index'))
        ->withHeaders($partialHeaders)
        ->patch('/admin/form/'.$testForm->id.'/active')
        ->assertRedirect(route('admin.form.index'));

    $this->actingAs($admin)
        ->withHeaders($partialHeaders)
        ->get(route('admin.form.index'))
        ->assertOk()
        // Η απάντηση είναι JSON του Inertia (X-Inertia), οπότε οι έλεγχοι
        // γίνονται πάνω στο page payload
        ->assertJsonPath('component', 'Admin/Form/Index')
        ->assertJsonPath('props.forms.data.0.active', false)
        ->assertJsonPath('props.forms.data.0.id', $testForm->id)
        ->assertJsonPath('props.flash.status', 'Η φόρμα απενεργοποιήθηκε')
        ->assertJsonMissingPath('props.filter')
        ->assertJsonMissingPath('props.can_create_form');
});

it('can download a file attached to an answer in a form as user', function (): void {
    $user = User::factory()->user()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($user);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    // Βρες το πεδίο με τον τύπο αρχείο
    $field = FormField::query()->where('type', FormField::TYPE_FILE)->first();
    expect($field)->not->toBeNull();

    // Βρες τα δεδομένα που αποθηκεύτηκαν στο συγκεκριμένο πεδίο
    $data = FormFieldData::query()
        ->where('form_field_id', $field->id)
        ->first();
    expect($data)->not->toBeNull();

    $subfolder = 'school';
    $subfolderId = $data->school_id;
    if ($data->teacher_id) {
        $subfolder = 'teacher';
        $subfolderId = $data->teacher_id;
    } elseif ($data->other_teacher_id) {
        $subfolder = 'other_teacher';
        $subfolderId = $data->other_teacher_id;
    }

    // Αποθηκεύεις το αρχείο που περιέχει τα δεδομένα
    Storage::fake('local');
    Storage::put("report/{$testForm->id}/{$subfolder}/{$subfolderId}/{$data->record}/{$field->id}", 'Test file content');

    $response = $this->actingAs($user)->get("/admin/download/{$testForm->id}/{$subfolder}/{$subfolderId}/{$data->record}/{$field->id}");
    $response->assertDownload();
    expect($response->streamedContent())->toBe('Test file content');
});

it('can download a file attached to an answer in a form as author', function (): void {
    $author = User::factory()->author()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($author);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    // Βρες το πεδίο με τον τύπο αρχείο
    $field = FormField::query()->where('type', FormField::TYPE_FILE)->first();
    expect($field)->not->toBeNull();

    // Βρες τα δεδομένα που αποθηκεύτηκαν στο συγκεκριμένο πεδίο
    $data = FormFieldData::query()
        ->where('form_field_id', $field->id)
        ->first();
    expect($data)->not->toBeNull();

    $subfolder = 'school';
    $subfolderId = $data->school_id;
    if ($data->teacher_id) {
        $subfolder = 'teacher';
        $subfolderId = $data->teacher_id;
    } elseif ($data->other_teacher_id) {
        $subfolder = 'other_teacher';
        $subfolderId = $data->other_teacher_id;
    }

    // Αποθηκεύεις το αρχείο που περιέχει τα δεδομένα
    Storage::fake('local');
    Storage::put("report/{$testForm->id}/{$subfolder}/{$subfolderId}/{$data->record}/{$field->id}", 'Test file content');

    $response = $this->actingAs($author)->get("/admin/download/{$testForm->id}/{$subfolder}/{$subfolderId}/{$data->record}/{$field->id}");
    $response->assertDownload();
    expect($response->streamedContent())->toBe('Test file content');
});

it('can download a file attached to an answer in a form as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($admin);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    // Βρες το πεδίο με τον τύπο αρχείο
    $field = FormField::query()->where('type', FormField::TYPE_FILE)->first();
    expect($field)->not->toBeNull();

    // Βρες τα δεδομένα που αποθηκεύτηκαν στο συγκεκριμένο πεδίο
    $data = FormFieldData::query()
        ->where('form_field_id', $field->id)
        ->first();
    expect($data)->not->toBeNull();

    $subfolder = 'school';
    $subfolderId = $data->school_id;
    if ($data->teacher_id) {
        $subfolder = 'teacher';
        $subfolderId = $data->teacher_id;
    } elseif ($data->other_teacher_id) {
        $subfolder = 'other_teacher';
        $subfolderId = $data->other_teacher_id;
    }

    // Αποθηκεύεις το αρχείο που περιέχει τα δεδομένα
    Storage::fake('local');
    Storage::put("report/{$testForm->id}/{$subfolder}/{$subfolderId}/{$data->record}/{$field->id}", 'Test file content');

    $response = $this->actingAs($admin)->get("/admin/download/{$testForm->id}/{$subfolder}/{$subfolderId}/{$data->record}/{$field->id}");
    $response->assertDownload();
    expect($response->streamedContent())->toBe('Test file content');
});

it('cannot download a file attached to an answer in a form as guest', function (): void {
    $admin = User::factory()->admin()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($admin);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    // Βρες το πεδίο με τον τύπο αρχείο
    $field = FormField::query()->where('type', FormField::TYPE_FILE)->first();
    expect($field)->not->toBeNull();

    // Βρες τα δεδομένα που αποθηκεύτηκαν στο συγκεκριμένο πεδίο
    $data = FormFieldData::query()
        ->where('form_field_id', $field->id)
        ->first();
    expect($data)->not->toBeNull();

    $subfolder = 'school';
    $subfolderId = $data->school_id;
    if ($data->teacher_id) {
        $subfolder = 'teacher';
        $subfolderId = $data->teacher_id;
    } elseif ($data->other_teacher_id) {
        $subfolder = 'other_teacher';
        $subfolderId = $data->other_teacher_id;
    }

    // Αποθηκεύεις το αρχείο που περιέχει τα δεδομένα
    Storage::fake('local');
    Storage::put("report/{$testForm->id}/{$subfolder}/{$subfolderId}/{$data->record}/{$field->id}", 'Test file content');

    $this->get("/admin/download/{$testForm->id}/{$subfolder}/{$subfolderId}/{$data->record}/{$field->id}")
        ->assertRedirect('/admin/login');
});

it('can download all files attached to a form as admin', function ($subfolder): void {
    $admin = User::factory()->admin()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($admin);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    // Βρες το πεδίο με τον τύπο αρχείο
    $field = FormField::query()->where('type', FormField::TYPE_FILE)->first();
    expect($field)->not->toBeNull();

    // Σε κάθε νέο αίτημα λήψης όλων των αρχείων γίνεται εκκαθάριση των παλαιότερων αρχείων
    $zip_path = "/tmp/{$admin->id}/";
    Storage::fake('local');
    Storage::makeDirectory($zip_path);
    Storage::put($zip_path.'all_files.zip', '');
    Storage::put($zip_path.'all_files2.zip', '');

    if ($subfolder === 'teacher') {
        $testForm->for_teachers = true;
        $testForm->save();
        $teacher = Teacher::factory()->create();
        FormFieldData::query()
            ->update([
                'school_id' => null,
                'teacher_id' => $teacher->id,
            ]);
    } elseif ($subfolder === 'other_teacher') {
        $testForm->for_teachers = true;
        $testForm->for_all_teachers = true;
        $testForm->save();
        $other_teacher = OtherTeacher::factory()->create([
            'employeenumber' => '9999999999999999',
            'email' => 'invalid@email.com',
        ]);
        FormFieldData::query()
            ->update([
                'school_id' => null,
                'other_teacher_id' => $other_teacher->id,
            ]);
    }

    // Βρες τα δεδομένα που αποθηκεύτηκαν στο συγκεκριμένο πεδίο
    $data = FormFieldData::query()
        ->where('form_field_id', $field->id)
        ->get();
    expect($data)->not->toBeNull();

    // Αποθηκεύεις το αρχείο που περιέχει τα δεδομένα
    foreach ($data as $item) {
        $subfolderId = $item->school_id;
        // Αλλάζουμε τον ιδιοκτήτη των δεδομένων αν χρειαστεί
        if ($subfolder === 'teacher') {
            $subfolderId = $item->teacher_id;
        } elseif ($subfolder === 'other_teacher') {
            $subfolderId = $item->other_teacher_id;
        }

        Storage::put("report/{$testForm->id}/{$subfolder}/{$subfolderId}/{$item->record}/{$field->id}", 'Test file content');
    }

    $response = $this->actingAs($admin)->get("/admin/download_all/{$testForm->id}");
    if ($subfolder === 'teacher') {
        // dd($testForm->form_fields->map(function ($field) {
        //     return VarDumper::dump($field->field_data);
        // }));
        // dd($response);
    }
    $response->assertDownload();

    // Κάνε έλεγχο ότι έσβησε τα παλιά αρχεία
    expect(Storage::exists($zip_path.'all_files.zip'))->toBeFalse();
    expect(Storage::exists($zip_path.'all_files2.zip'))->toBeFalse();

    // Έλεγξε ότι έχουμε τόσα αρχεία όσα δημιουργήσαμε
    $tmp_filename = tempnam(sys_get_temp_dir(), 'zip');
    $tmp = fopen($tmp_filename, 'w');
    fwrite($tmp, $response->streamedContent());
    fclose($tmp);
    $archive = new ZipArchive;
    $archive->open($tmp_filename);
    expect($archive->count())->toBe(count($data));
    $archive->close();

    // Εκκαθάριση προσωρινών αρχείων και φακέλων
    unlink($tmp_filename);
    Storage::deleteDirectory("report/{$testForm->id}");
    Storage::deleteDirectory("tmp/{$admin->id}");
})->with(['school', 'teacher', 'other_teacher']);

it('validates download links', function ($subfolder): void {
    $admin = User::factory()->admin()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($admin);
    $this->seed(FormFieldDataSeeder::class);
    $this->assertInstanceOf(Form::class, $testForm);

    // Βρες το πεδίο με τον τύπο αρχείο
    $field = FormField::query()->where('type', FormField::TYPE_FILE)->first();
    expect($field)->not->toBeNull();

    // Βρες τα δεδομένα που αποθηκεύτηκαν στο συγκεκριμένο πεδίο
    $data = FormFieldData::query()
        ->where('form_field_id', $field->id)
        ->first();
    expect($data)->not->toBeNull();

    Storage::fake('local');

    $subfolderId = $data->school_id;
    if ($subfolder === 'teacher') {
        $teacher = Teacher::factory()->create();
        $data->teacher_id = $teacher->id;
        $data->save();
        $subfolderId = $data->teacher_id;
    }
    if ($subfolder === 'other_teacher') {
        $other_teacher = OtherTeacher::factory()->create([
            'employeenumber' => '9999999999999999',
            'email' => 'invalid@email.com',
        ]);
        $data->other_teacher_id = $other_teacher->id;
        $data->save();
        $subfolderId = $data->other_teacher_id;
    }

    // Έλεγχος αν λείπει το αρχείο πρώτα από το server
    $response = $this->actingAs($admin)->get("/admin/download/{$testForm->id}/{$subfolder}/{$subfolderId}/{$data->record}/{$field->id}")
        ->assertRedirect(route('admin.form.index'));
    $response->assertSessionHas('error', 'Το αρχείο δεν βρέθηκε');

    // Αποθηκεύεις το αρχείο που περιέχει τα δεδομένα
    Storage::put("report/{$testForm->id}/{$subfolder}/{$subfolderId}/{$data->record}/{$field->id}", 'Test file content');

    $response = $this->actingAs($admin)->get("/admin/download/{$testForm->id}/notvalid/{$subfolderId}/{$data->record}/{$field->id}")
        ->assertNotFound();

    $response = $this->actingAs($admin)->get("/admin/download/{$testForm->id}/{$subfolder}/notvalid/{$data->record}/{$field->id}")
        ->assertNotFound();

    $response = $this->actingAs($admin)->get("/admin/download/{$testForm->id}/{$subfolder}/555/{$data->record}/{$field->id}")
        ->assertNotFound();

    $response = $this->actingAs($admin)->get("/admin/download/{$testForm->id}/{$subfolder}/{$subfolderId}/invalid/{$field->id}")
        ->assertNotFound();

    $response = $this->actingAs($admin)->get("/admin/download/{$testForm->id}/{$subfolder}/{$subfolderId}/555/{$field->id}")
        ->assertNotFound();

    $response = $this->actingAs($admin)->get("/admin/download/{$testForm->id}/{$subfolder}/{$subfolderId}/{$data->record}/invalid")
        ->assertNotFound();

    $response = $this->actingAs($admin)->get("/admin/download/{$testForm->id}/{$subfolder}/{$subfolderId}/{$data->record}/555")
        ->assertNotFound();

    $response = $this->actingAs($admin)->get("/admin/download/{$testForm->id}/{$subfolder}/{$subfolderId}/{$data->record}/{$field->id}");
    $response->assertDownload();
    expect($response->streamedContent())->toBe('Test file content');
})->with(['school', 'teacher', 'other_teacher']);

it('filters invalid characters from school names in zip subfolders', function (): void {
    $admin = User::factory()->admin()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($admin);
    $this->seed(FormFieldDataSeeder::class);

    $field = FormField::query()->where('type', FormField::TYPE_FILE)->first();
    expect($field)->not->toBeNull();

    // Use a school already attached to the form and set a name with a slash
    $school = $testForm->schools()->first();
    $school->update(['name' => '1ο Γ/Σ Σταυρούπολης']);

    // Make sure all field data for this field points to this school
    FormFieldData::query()
        ->where('form_field_id', $field->id)
        ->update([
            'school_id' => $school->id,
        ]);

    // Βρες τα δεδομένα που αποθηκεύτηκαν στο συγκεκριμένο πεδίο
    $data = FormFieldData::query()
        ->where('form_field_id', $field->id)
        ->get();
    expect($data)->not->toBeEmpty();

    // Store test files
    foreach ($data as $item) {
        Storage::put("report/{$testForm->id}/school/{$item->school_id}/{$item->record}/{$field->id}", 'Test file content');
    }

    $response = $this->actingAs($admin)->get("/admin/download_all/{$testForm->id}");
    $response->assertDownload();

    $tmp_filename = tempnam(sys_get_temp_dir(), 'zip');
    $tmp = fopen($tmp_filename, 'w');
    fwrite($tmp, $response->streamedContent());
    fclose($tmp);
    $archive = new ZipArchive;
    $archive->open($tmp_filename);

    // Check that no zip entry contains the unfiltered school name with a slash in it
    for ($i = 0; $i < $archive->count(); $i++) {
        $name = $archive->getNameIndex($i);
        expect($name)->not->toContain('1ο Γ/Σ Σταυρούπολης');
    }

    $archive->close();
    unlink($tmp_filename);
    Storage::deleteDirectory("report/{$testForm->id}");
});

it('filters invalid characters from teacher names in zip subfolders', function (): void {
    $admin = User::factory()->admin()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($admin);
    $this->seed(FormFieldDataSeeder::class);

    $field = FormField::query()->where('type', FormField::TYPE_FILE)->first();
    expect($field)->not->toBeNull();

    $testForm->for_teachers = true;
    $testForm->save();

    $teacher = Teacher::factory()->create([
        'surname' => 'Παπαδόπουλος/α',
        'name' => 'Νίκος',
        'am' => '123456',
    ]);

    // Update all field data for this field to point to this teacher
    FormFieldData::query()
        ->where('form_field_id', $field->id)
        ->update([
            'school_id' => null,
            'teacher_id' => $teacher->id,
        ]);

    // Βρες τα δεδομένα που αποθηκεύτηκαν στο συγκεκριμένο πεδίο
    $data = FormFieldData::query()
        ->where('form_field_id', $field->id)
        ->get();
    expect($data)->not->toBeEmpty();

    // Store test files
    foreach ($data as $item) {
        Storage::put("report/{$testForm->id}/teacher/{$item->teacher_id}/{$item->record}/{$field->id}", 'Test file content');
    }

    $response = $this->actingAs($admin)->get("/admin/download_all/{$testForm->id}");
    $response->assertDownload();

    $tmp_filename = tempnam(sys_get_temp_dir(), 'zip');
    $tmp = fopen($tmp_filename, 'w');
    fwrite($tmp, $response->streamedContent());
    fclose($tmp);
    $archive = new ZipArchive;
    $archive->open($tmp_filename);

    // Check that no zip entry contains the unfiltered teacher name with a slash
    for ($i = 0; $i < $archive->count(); $i++) {
        $name = $archive->getNameIndex($i);
        expect($name)->not->toContain('Παπαδόπουλος/α');
    }

    $archive->close();
    unlink($tmp_filename);
    Storage::deleteDirectory("report/{$testForm->id}");
});

it('filters invalid characters from other teacher names in zip subfolders', function (): void {
    $admin = User::factory()->admin()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($admin);
    $this->seed(FormFieldDataSeeder::class);

    $field = FormField::query()->where('type', FormField::TYPE_FILE)->first();
    expect($field)->not->toBeNull();

    $testForm->for_teachers = true;
    $testForm->for_all_teachers = true;
    $testForm->save();

    $other_teacher = OtherTeacher::factory()->create([
        'employeenumber' => '9999999999999999',
        'email' => 'invalid@email.com',
        'name' => 'Τσιρ/ίδης Γιώργος',
    ]);

    // Update all field data for this field to point to this other_teacher
    FormFieldData::query()
        ->where('form_field_id', $field->id)
        ->update([
            'school_id' => null,
            'other_teacher_id' => $other_teacher->id,
        ]);

    // Βρες ����α δεδο��ένα που αποθηκε��τηκαν στο συγκεκριμένο πεδίο
    $data = FormFieldData::query()
        ->where('form_field_id', $field->id)
        ->get();
    expect($data)->not->toBeEmpty();

    // Store test files
    foreach ($data as $item) {
        Storage::put("report/{$testForm->id}/other_teacher/{$item->other_teacher_id}/{$item->record}/{$field->id}", 'Test file content');
    }

    $response = $this->actingAs($admin)->get("/admin/download_all/{$testForm->id}");
    $response->assertDownload();

    $tmp_filename = tempnam(sys_get_temp_dir(), 'zip');
    $tmp = fopen($tmp_filename, 'w');
    fwrite($tmp, $response->streamedContent());
    fclose($tmp);
    $archive = new ZipArchive;
    $archive->open($tmp_filename);

    // Check that no zip entry contains the unfiltered other teacher name with a slash
    for ($i = 0; $i < $archive->count(); $i++) {
        $name = $archive->getNameIndex($i);
        expect($name)->not->toContain('Τσιρ/ίδης');
    }

    $archive->close();
    unlink($tmp_filename);
    Storage::deleteDirectory("report/{$testForm->id}");
});

it('filters backslashes and colons from school names in zip subfolders', function (): void {
    $admin = User::factory()->admin()->create();
    $this->seed([RoleSeeder::class, UserSeeder::class, SchoolCategorySeeder::class, SchoolSeeder::class]);
    $testForm = test_create_one_form_for_user($admin);
    $this->seed(FormFieldDataSeeder::class);

    $field = FormField::query()->where('type', FormField::TYPE_FILE)->first();
    expect($field)->not->toBeNull();

    // Use a school already attached to the form and set a name with various invalid characters
    $school = $testForm->schools()->first();
    $school->update(['name' => 'Σχολείο: "Τεστ"\Νέο']);

    // Make sure all field data for this field points to this school
    FormFieldData::query()
        ->where('form_field_id', $field->id)
        ->update([
            'school_id' => $school->id,
        ]);

    // Βρες τα δεδομένα που αποθηκεύτηκαν στο συγκεκριμένο πεδίο
    $data = FormFieldData::query()
        ->where('form_field_id', $field->id)
        ->get();
    expect($data)->not->toBeEmpty();

    // Store test files
    foreach ($data as $item) {
        Storage::put("report/{$testForm->id}/school/{$item->school_id}/{$item->record}/{$field->id}", 'Test file content');
    }

    $response = $this->actingAs($admin)->get("/admin/download_all/{$testForm->id}");
    $response->assertDownload();

    $tmp_filename = tempnam(sys_get_temp_dir(), 'zip');
    $tmp = fopen($tmp_filename, 'w');
    fwrite($tmp, $response->streamedContent());
    fclose($tmp);
    $archive = new ZipArchive;
    $archive->open($tmp_filename);

    for ($i = 0; $i < $archive->count(); $i++) {
        $name = $archive->getNameIndex($i);
        expect($name)->not->toContain(':');
        expect($name)->not->toContain('"');
        expect($name)->not->toContain('\\');
    }

    $archive->close();
    unlink($tmp_filename);
    Storage::deleteDirectory("report/{$testForm->id}");
});

it('can see a form\'s deletion confirmation as admin', function (): void {
    $admin = User::factory()->admin()->create();
    $testForm = Form::factory()->for($admin)->create(['active' => true]);

    $response = $this->actingAs($admin)->get('/admin/form/'.$testForm->id.'/confirmDelete')->assertOk();

    $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Admin/ConfirmDelete')
        ->where('card_title', 'Φόρμες')
        ->where('confirm_title', 'Επιβεβαίωση διαγραφής φόρμας')
        ->where('message_html', 'Είστε σίγουροι ότι θέλετε να διαγράψετε την φόρμα με τίτλο "'.$testForm->title.'"; Θα διαγραφούν μαζί και όλα τα δεδομένα της φόρμας.')
        ->where('cancel_url', route('admin.form.index'))
        ->where('delete_url', route('admin.form.destroy', $testForm->id))
        ->where('actions_class', 'd-flex justify-content-between'));
});

it('hides the delete button on a form\'s deletion confirmation for a plain user', function (): void {
    $user = User::factory()->user()->create();
    $testForm = Form::factory()->for($user)->create(['active' => true]);

    $response = $this->actingAs($user)->get('/admin/form/'.$testForm->id.'/confirmDelete')->assertOk();

    $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Admin/ConfirmDelete')
        ->where('delete_url', null));
});
