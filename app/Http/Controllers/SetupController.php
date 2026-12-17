<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Constants\AppConstants;
use App\Http\Requests\SetupRequest;
use App\Models\Option;
use App\Models\Role;
use App\Models\User;
use App\Services\CasIdentityService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

final class SetupController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    /**
     * Where to redirect users after registration.
     *
     * @var string
     */
    protected $redirectTo = AppConstants::HOME;

    /**
     * Create a new controller instance.
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Create a new user instance after a valid registration.
     */
    protected function store(SetupRequest $request): RedirectResponse
    {
        $data = $request->validated();

        event(new Registered($user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'username' => $data['username'],
            'password' => Hash::make($data['password']),
            'active' => 1,
            'updated_by' => 1,
        ])));

        $adminRole = Role::where('name', 'Administrator')->get();
        $user->roles()->attach($adminRole);

        $first_run = Option::where('name', 'first_run')->first();
        $first_run->value = 0;
        $first_run->save();

        Auth::login($user);

        return to_route('home');
    }

    /**
     * Setup page
     */
    public function index(): InertiaResponse
    {
        return Inertia::render('Setup', [
            'service_name' => config('app.service_name'),
            // Η κοινή navbar — ίδιος κώδικας με το @php block του παλιού
            // inc/navbar.blade.php (το setup είχε το layouts.app).
            'cas' => CasIdentityService::get(),
        ]);
    }
}
