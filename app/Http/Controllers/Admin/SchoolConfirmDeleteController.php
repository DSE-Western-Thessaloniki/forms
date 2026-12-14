<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\School;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Επιβεβαίωση διαγραφής σχολείου (προηγουμένως route closure στο web.php).
 * Το δικαίωμα ελέγχεται από το group middleware `can:delete,school`.
 */
final class SchoolConfirmDeleteController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, School $school): InertiaResponse
    {
        $user = $request->user();
        $canDelete = $user !== null && $user->roles->where('name', 'Administrator')->count() > 0;

        return Inertia::render('Admin/ConfirmDelete', [
            'card_title' => 'Σχολεία',
            'confirm_title' => 'Επιβεβαίωση διαγραφής σχολείου',
            'message_html' => 'Είστε σίγουροι ότι θέλετε να διαγράψετε την σχολική μονάδα "'
                .e($school->name)
                .'"; Θα διαγραφούν μαζί και όλα τα δεδομένα της σχολικής μονάδας.',
            'cancel_url' => route('admin.school.index'),
            'delete_url' => $canDelete ? route('admin.school.destroy', $school->id) : null,
            'actions_class' => 'd-flex justify-content-between',
        ]);
    }
}
