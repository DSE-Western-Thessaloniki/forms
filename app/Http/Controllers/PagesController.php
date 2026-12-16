<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\CasIdentityService;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

final class PagesController extends Controller
{
    /**
     * Home page
     */
    public function index(): InertiaResponse
    {
        return Inertia::render('Index', [
            'service_name' => config('app.service_name'),
            // Η κοινή navbar (PublicNavbar) — ίδιος κώδικας με το @php
            // block του παλιού inc/navbar.blade.php.
            'cas' => CasIdentityService::get(),
        ]);
    }
}
