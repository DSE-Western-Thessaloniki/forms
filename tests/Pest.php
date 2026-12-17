<?php

use App\Models\Form;
use App\Models\FormField;
use App\Models\School;
use App\Models\SchoolCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Subfission\Cas\Facades\Cas;
use Symfony\Component\HttpFoundation\Response;
use Tests\DuskTestCase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "uses()" function to bind a different classes or traits.
|
*/

uses(TestCase::class, LazilyRefreshDatabase::class)->in('Feature');
uses(DuskTestCase::class, DatabaseMigrations::class)->in('Browser');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', fn () => $this->toBe(1));

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function test_cas_null(): void
{
    Cas::shouldReceive('isAuthenticated')
        ->andReturnNull();
    Cas::shouldReceive('user')
        ->andReturnNull();
    Cas::shouldReceive('logout')
        ->andReturnNull();
    Cas::shouldReceive('client')
        ->andReturnNull();
    Cas::shouldReceive('businesscategory')
        ->andReturnNull();
}

function test_cas_not_logged_in(): void
{
    Cas::shouldReceive('checkAuthentication')
        ->andReturnFalse();
    Cas::shouldReceive('authenticate')
        ->andThrow(Exception::class, 'Must authenticate with CAS');
}

function test_cas_logged_in(int $uid = 999, string $mail = 'tst@sch.gr', string $cn = 'Dokimastiki monada', string $businessCategory = ''): void
{
    Cas::shouldReceive('isAuthenticated')
        ->andReturnTrue();
    Cas::shouldReceive('checkAuthentication')
        ->andReturnTrue();
    Cas::shouldReceive('getAttribute')
        ->with('uid')
        ->andReturn("$uid");
    Cas::shouldReceive('getAttribute')
        ->with('mail')
        ->andReturn($mail);
    Cas::shouldReceive('getAttribute')
        ->with('cn')
        ->andReturn($cn);
    Cas::shouldReceive('getAttribute')
        ->with('employeenumber')
        ->andReturnNull();
    Cas::shouldReceive('getAttribute')
        ->with('businesscategory')
        ->andReturn($businessCategory);
}

function test_cas_logged_in_as_teacher(int $uid = 888, string $mail = 'tstteacher@sch.gr', string $cn = 'Dokimastikos ekpaideytikos', string $businessCategory = 'ΕΚΠΑΙΔΕΥΤΙΚΟΣ', string $employeeNumber = '123456'): void
{
    Cas::shouldReceive('isAuthenticated')
        ->andReturnTrue();
    Cas::shouldReceive('checkAuthentication')
        ->andReturnTrue();
    Cas::shouldReceive('getAttribute')
        ->with('uid')
        ->andReturn("$uid");
    Cas::shouldReceive('getAttribute')
        ->with('mail')
        ->andReturn($mail);
    Cas::shouldReceive('getAttribute')
        ->with('cn')
        ->andReturn($cn);
    Cas::shouldReceive('getAttribute')
        ->with('employeenumber')
        ->andReturn($employeeNumber);
    Cas::shouldReceive('getAttribute')
        ->with('businesscategory')
        ->andReturn($businessCategory);
}

function test_create_one_form_for_user(User $user): Form
{
    $form = Form::factory()
        ->for($user)
        ->has(
            FormField::factory()
                ->count(10)
                ->state(new Sequence(function ($sequence): array {
                    $type = $sequence->index;

                    // Αν ο τύπος του πεδίου χρειάζεται επιπλέον επιλογές
                    if (in_array($type, [2, 3, 4])) {
                        $listvalues = [];
                        for ($i = 0; $i < random_int(1, 10); $i++) {
                            $listvalues[] = [
                                'id' => $i,
                                'value' => 'Test',
                            ];
                        }

                        return [
                            'sort_id' => $sequence->index,
                            'type' => $type,
                            'listvalues' => json_encode($listvalues),
                        ];
                    }

                    return [
                        'sort_id' => $sequence->index,
                        'type' => $type,
                        'listvalues' => '',
                    ];
                })),
            'form_fields'
        )
        ->create();

    // Σύνδεση φόρμας με σχολική μονάδα και κατηγορία σχολείου
    $form->schools()->attach(School::inRandomOrder()->first()->id);
    $form->school_categories()->attach(SchoolCategory::inRandomOrder()->first()->id);

    return $form;
}

/*
|--------------------------------------------------------------------------
| Assertion helpers (σελίδες Inertia)
|--------------------------------------------------------------------------
|
| Οι σελίδες Inertia επιστρέφουν JSON: το κείμενο είναι escaped (τα Ελληνικά
| γίνονται \uXXXX), οπότε τα assertSee/assertDontSee με ελληνικό κείμενο δεν
| δουλεύουν. Αυτές οι συναρτήσεις ελέγχουν απευθείας τα Inertia props.
|
*/

/**
 * Απόδειξη ότι η σελίδα είναι η σελίδα άρνησης πρόσβασης (Inertia: DenyAccess).
 *
 * @param  TestResponse<Response>  $response
 */
function assertPageDenied(TestResponse $response): void
{
    $response->assertInertia(fn (AssertableInertia $page) => $page->component('DenyAccess'));
}

/**
 * Απόδειξη ότι η σελίδα ΔΕΝ είναι η σελίδα άρνησης πρόσβασης.
 *
 * @param  TestResponse<Response>  $response
 */
function assertPageNotDenied(TestResponse $response): void
{
    expect($response->inertiaPage()['component'])->not->toBe('DenyAccess');
}

/**
 * Η σελίδα αναφοράς δεν εμφανίζει καμία φόρμα (π.χ. κενή αναζήτηση).
 *
 * @param  TestResponse<Response>  $response
 */
function assertNoFormsFound(TestResponse $response): void
{
    expect($response->inertiaProps('forms.data'))->toBe([]);
}

/**
 * Οι τίτλοι των φορμών που εμφανίζονται στη σελίδα αναφοράς.
 *
 * @param  TestResponse<Response>  $response
 * @return array<int, string>
 */
function reportFormTitles(TestResponse $response): array
{
    return array_column($response->inertiaProps('forms.data') ?? [], 'title');
}

/**
 * Απόδειξη ότι οι δοσμένοι τίτλοι εμφανίζονται στη σελίδα αναφοράς.
 *
 * @param  TestResponse<Response>  $response
 */
function assertFormsFound(TestResponse $response, string ...$titles): void
{
    $found = reportFormTitles($response);

    foreach ($titles as $title) {
        expect($found)->toContain($title);
    }
}

/**
 * Απόδειξη ότι οι δοσμένοι τίτλοι ΔΕΝ εμφανίζονται στη σελίδα αναφοράς.
 *
 * @param  TestResponse<Response>  $response
 */
function assertFormsNotFound(TestResponse $response, string ...$titles): void
{
    $found = reportFormTitles($response);

    foreach ($titles as $title) {
        expect($found)->not->toContain($title);
    }
}

/**
 * Απόδειξη ότι η σελίδα αναφοράς (show ή edit) δείχνει τη συγκεκριμένη φόρμα:
 * τίτλο και σημειώσεις, όπως τα έδειχναν τα Blade templates.
 *
 * @param  TestResponse<Response>  $response
 */
function assertFormShown(TestResponse $response, Form $form): void
{
    $response->assertInertia(fn (AssertableInertia $page) => $page
        ->where('form.title', $form->title)
        ->where('form.notes', $form->notes));
}
