<?php

declare(strict_types=1);

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Option;
use App\Models\User;
use Database\Seeders\OptionSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCasManager;

beforeEach(function (): void {
    $this->seed(OptionSeeder::class);
    $option = Option::where('name', 'first_run')->first();
    $option->value = 0;
    $option->save();

    $this->app->singleton('cas', fn (): TestCasManager => new TestCasManager);

    test_cas_null();

    // Προσωρινή διαδρομή για τον έλεγχο της υποδομής του Inertia, όσο καμία
    // πραγματική σελίδα δεν έχει μετατραπεί ακόμη.
    Route::middleware('web')->get(
        '/inertia-smoke',
        fn (): InertiaResponse => Inertia::render('Smoke')
    );
});

it('renders the inertia root template with the page data', function (): void {
    $this->get('/inertia-smoke')
        ->assertOk()
        ->assertSee('data-page', false)
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('Smoke', false));
});

it('exposes ziggy routes to the frontend', function (): void {
    $this->get('/inertia-smoke')->assertOk()->assertSee('Ziggy', false);
});

it('shares the authenticated user with inertia pages', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/inertia-smoke')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Smoke', false)
            ->where('auth.user.id', $admin->id)
            ->where('auth.user.name', $admin->name)
            ->has('auth.user.roles', 1)
            ->where('auth.user.roles.0', 'Administrator'));
});

it('shares no user with inertia pages for guests', function (): void {
    $this->get('/inertia-smoke')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Smoke', false)
            ->where('auth.user', null));
});

it('shares flash messages with inertia pages', function (): void {
    $this->withSession(['status' => 'Η φόρμα ενεργοποιήθηκε'])
        ->get('/inertia-smoke')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Smoke', false)
            ->where('flash.status', 'Η φόρμα ενεργοποιήθηκε')
            ->where('flash.success', null)
            ->where('flash.error', null));
});

it('shares the application name with inertia pages', function (): void {
    $this->get('/inertia-smoke')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Smoke', false)
            ->where('appName', config('app.name')));
});

it('keeps validation errors available for inertia pages', function (): void {
    $errors = (new ViewErrorBag)->put(
        'default',
        new MessageBag(['title' => ['Ο τίτλος είναι υποχρεωτικός']])
    );

    $this->withSession(['errors' => $errors])
        ->get('/inertia-smoke')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Smoke', false)
            // Το HandleInertiaRequests ορίζει $withAllErrors = true, οπότε κάθε
            // πεδίο παραδίδεται ως πίνακας μηνυμάτων (όπως το $errors->get()
            // του Blade) και όχι ως το πρώτο μήνυμα μεμονωμένα.
            ->where('errors.title', ['Ο τίτλος είναι υποχρεωτικός']));
});

it('answers inertia requests with the page props as json', function (): void {
    $admin = User::factory()->admin()->create();
    $version = (new HandleInertiaRequests)->version(Request::create('/inertia-smoke'));

    $this->actingAs($admin)
        ->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $version,
        ])
        ->get('/inertia-smoke')
        ->assertOk()
        ->assertJsonPath('component', 'Smoke')
        ->assertJsonPath('props.auth.user.id', $admin->id);
});
