<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Form;
use Illuminate\Http\RedirectResponse;

final class FormToggleActiveController extends Controller
{
    /**
     * Handle the incoming request.
     *
     * Η αλλαγή κατάστασης γίνεται με PATCH και επιστρέφει πίσω στη λίστα,
     * ώστε η σελίδα Inertia να ενημερωθεί με partial reload χωρίς reload.
     */
    public function __invoke(Form $form): RedirectResponse
    {
        $form->active = $form->active ? 0 : 1;
        $form->save();

        return back()->with('status', 'Η φόρμα '.($form->active ? 'ενεργοποιήθηκε' : 'απενεργοποιήθηκε'));
    }
}
