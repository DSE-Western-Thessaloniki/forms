<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Επιβεβαίωση διαγραφής χρήστη (προηγουμένως route closure στο web.php).
 * Το δικαίωμα ελέγχεται από το group middleware `can:delete,user`.
 */
final class UserConfirmDeleteController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(User $user): InertiaResponse
    {
        return Inertia::render('Admin/ConfirmDelete', [
            'card_title' => 'Χρήστες',
            'confirm_title' => 'Επιβεβαίωση διαγραφής χρήστη',
            'message_html' => 'Είστε σίγουροι ότι θέλετε να διαγράψετε τον χρήστη '
                .e($user->name)
                .'; <b>Προσοχή! Αν ο χρήστης έχει δημιουργήσει φόρμες αυτές θα διαγραφούν μαζί με όλα τα δεδομένα τους!</b>',
            'cancel_url' => route('admin.user.index'),
            'delete_url' => route('admin.user.destroy', $user->id),
            'actions_class' => 'mt-4 d-flex justify-content-between',
        ]);
    }
}
