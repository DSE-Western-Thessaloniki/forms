<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\School;

/**
 * Η ταυτότητα CAS που χρειάζεται η κοινή navbar των δημοσίων σελίδων —
 * ίδιος κώδικας με το `@php` block του παλιού `inc/navbar.blade.php`.
 *
 * Καλείται μόνο από τους ελεγχτές/το middleware των σελίδων που
 * εμφανίζουν την κοινή navbar (Index, Setup, Report/*, DenyAccess), ώστε
 * οι υπόλοιπες σελίδες (π.χ. το admin layout, που δεν είχε την κοινή navbar
 * ούτε πριν από τη μετατροπή σε Inertia) να μην ανοίγουν πελάτη CAS.
 */
final class CasIdentityService
{
    /**
     * @return array{authenticated: bool, has_identity: bool, name: string}
     */
    public static function get(): array
    {
        try {
            if (! cas()->isAuthenticated()) {
                return ['authenticated' => false, 'has_identity' => false, 'name' => ''];
            }

            $login_category = cas()->getAttribute('businesscategory');

            if ($login_category === 'ΕΚΠΑΙΔΕΥΤΙΚΟΣ' || $login_category === 'ΠΡΟΣΩΠΙΚΟ') {
                // Εκπαιδευτικός
                $school = null;
                $teacher_name = cas()->getAttribute('cn');
            } else {
                // Σχολείο
                $school = School::where('username', cas()->getAttribute('uid'))
                    ->orWhere('email', cas()->getAttribute('mail'))
                    ->first();
                $teacher_name = null;
            }

            return [
                'authenticated' => true,
                'has_identity' => $school || $teacher_name,
                'name' => trim(($school->name ?? '').' '.($teacher_name ?? '')),
            ];
        } catch (\Throwable) {
            // Π.χ. μοκ που δεν έχει στήσει όλες τις μεθόδους του CAS στα tests
            // (ίδια συμπεριφορά με το Blade: θεωρείται ένοχος επισκέπτης).
            return ['authenticated' => false, 'has_identity' => false, 'name' => ''];
        }
    }
}
