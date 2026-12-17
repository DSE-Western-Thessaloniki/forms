<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Form;
use App\Services\FormAccessService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Επιβεβαίωση διαγραφής φόρμας (προηγουμένως route closure στο web.php).
 */
final class FormConfirmDeleteController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, Form $form, FormAccessService $formAccess): InertiaResponse
    {
        return Inertia::render('Admin/ConfirmDelete', [
            'card_title' => 'Φόρμες',
            'confirm_title' => 'Επιβεβαίωση διαγραφής φόρμας',
            'message_html' => 'Είστε σίγουροι ότι θέλετε να διαγράψετε την φόρμα με τίτλο "'
                .e($form->title)
                .'"; Θα διαγραφούν μαζί και όλα τα δεδομένα της φόρμας.',
            'cancel_url' => route('admin.form.index'),
            'delete_url' => $formAccess->canManage($request->user(), $form)
                ? route('admin.form.destroy', $form->id)
                : null,
            'actions_class' => 'd-flex justify-content-between',
        ]);
    }
}
