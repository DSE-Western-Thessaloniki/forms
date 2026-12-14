<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Επιβεβαίωση διαγραφής εκπαιδευτικού (προηγουμένως route closure στο web.php).
 */
final class TeacherConfirmDeleteController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, Teacher $teacher): InertiaResponse
    {
        $user = $request->user();
        $canDelete = $user !== null && $user->roles->where('name', 'Administrator')->count() > 0;

        return Inertia::render('Admin/ConfirmDelete', [
            'card_title' => 'Εκπαιδευτικοί',
            'confirm_title' => 'Επιβεβαίωση διαγραφής εκπαιδευτικού',
            'message_html' => 'Είστε σίγουροι ότι θέλετε να διαγράψετε τον εκπαιδευτικό "'
                .e($teacher->surname.' '.$teacher->name.' (AM:'.$teacher->am.')')
                .'"; Θα διαγραφούν μαζί και όλα τα δεδομένα που έχει καταχωρήσει ο εκπαιδευτικός.',
            'cancel_url' => route('admin.teacher.index'),
            'delete_url' => $canDelete ? route('admin.teacher.destroy', $teacher->id) : null,
            'actions_class' => 'd-flex justify-content-between',
        ]);
    }
}
