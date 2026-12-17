<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

/**
 * Shares the data that every Inertia page needs (auth user, flash messages,
 * validation errors) with the frontend.
 */
final class HandleInertiaRequests extends Middleware
{
    /**
     * Κάθε πεδίο μοιράζεται με όλα τα μηνύματά του (όπως το $errors->all()
     * του Blade) και όχι μόνο με το πρώτο.
     *
     * @var bool
     */
    protected $withAllErrors = true;

    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user === null ? null : [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'roles' => $user->roles->pluck('name')->values()->all(),
                ],
            ],
            'flash' => [
                'status' => $request->session()->get('status'),
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            // Ισοδύναμο με το old() του Blade: οι τιμές που επέστρεψε ο
            // έλεγχος εγκυρότητας με redirect, ώστε τα φόρμα να
            // ξανασυμπληρώνονται όπως πριν τη μετατροπή.
            'old' => $request->session()->get('_old_input', []),
            'appName' => config('app.name'),
        ];
    }
}
