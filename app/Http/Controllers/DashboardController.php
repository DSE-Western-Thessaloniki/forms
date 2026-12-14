<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

final class DashboardController extends Controller
{
    /**
     * Show the application home.
     */
    public function index(): InertiaResponse
    {
        return Inertia::render('Home');
    }
}
