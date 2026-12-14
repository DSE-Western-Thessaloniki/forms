<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Form;
use App\Models\User;

/**
 * Κανόνες πρόσβασης στις φόρμες. Χρησιμοποιούνται από τον FormsController
 * (λίστα φορμών) και από τον FormConfirmDeleteController (επιβεβαίωση
 * διαγραφής), ώστε ο έλεγχος να υπάρχει σε μία μόνο πηγή.
 */
final class FormAccessService
{
    /**
     * Μπορεί ο χρήστης να δημιουργήσει φόρμα (όχι χρήστης τύπου User).
     */
    public function canCreate(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $user->roles->whereNotIn('name', ['User'])->count() > 0;
    }

    /**
     * Μπορεί ο χρήστης να επεξεργαστεί ή να διαγράψει τη φόρμα: όχι χρήστης
     * τύπου User και, αν είναι Author, μόνο οι δικές του φόρμες.
     */
    public function canManage(?User $user, Form $form): bool
    {
        if ($user === null || ! $this->canCreate($user)) {
            return false;
        }

        $isAuthor = $user->roles->where('name', 'Author')->count() > 0;

        return ! $isAuthor || $user->id === $form->user?->id;
    }
}
