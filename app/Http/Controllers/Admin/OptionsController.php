<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOptionRequest;
use App\Models\Option;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

final class OptionsController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Option::class, 'option');
    }

    /**
     * Display a listing of the resource.
     *
     * Οι επιλογές που εμφανίζονται στη φόρμα υπολογίζονται εδώ, αντί για ερωτήσεις
     * στη μέσα του Blade template.
     */
    public function index(): InertiaResponse
    {
        return Inertia::render('Admin/Option/Index', [
            'allow_teacher_login' => Option::where('name', 'allow_teacher_login')->first()?->value === '1',
            'allow_all_teachers' => Option::where('name', 'allow_all_teachers')->first()?->value === '1',
            // Το παλιό template έδειχνε παντού το upload_max_filesize (και στη
            // γραμμή του post_max_size) — κρατάμε ακριβώς την ίδια συμπεριφορά.
            'php_max_filesize' => ini_get('upload_max_filesize'),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreOptionRequest $request): RedirectResponse
    {
        $allow_teacher_login = $request->input('allow_teacher_login');
        $allow_all_teachers = $request->input('allow_all_teachers');
        if ($allow_teacher_login === '1') {
            $option = Option::where('name', 'allow_teacher_login')->first();
            if ($allow_teacher_login === '1') {
                $option->value = '1';
            } else {
                $option->value = '0';
            }
            $option->save();

            $option = Option::where('name', 'allow_all_teachers')->first();
            if ($allow_all_teachers === '1') {
                $option->value = '1';
            } else {
                $option->value = '0';
            }
            $option->save();
        } else {
            $option = Option::where('name', 'allow_teacher_login')->first();
            $option->value = '0';
            $option->save();
        }

        return to_route('admin.options.index')->with('status', 'Οι ρυθμίσεις αποθηκεύτηκαν!');
    }
}
