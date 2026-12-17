<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SelectionList;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Επιβεβαίωση διαγραφής λίστας (προηγουμένως route closure στο web.php).
 */
final class SelectionListConfirmDeleteController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, SelectionList $selectionList): InertiaResponse
    {
        $user = $request->user();
        $canDelete = $user !== null && (
            $user->roles->where('name', 'Administrator')->count() > 0
            || $user->roles->where('name', 'Author')->count() > 0
        );

        return Inertia::render('Admin/ConfirmDelete', [
            'card_title' => 'Λίστες',
            'confirm_title' => 'Επιβεβαίωση διαγραφής λίστας',
            'message_html' => 'Είστε σίγουροι ότι θέλετε να διαγράψετε τη λίστα "'
                .e($selectionList->name)
                .'";',
            'cancel_url' => route('admin.list.index'),
            'delete_url' => $canDelete ? route('admin.list.destroy', $selectionList->id) : null,
            'actions_class' => 'd-flex justify-content-between',
        ]);
    }
}
