import { usePage } from "@inertiajs/vue3";
import { computed, type ComputedRef } from "vue";

/**
 * Ο τύπος των props που διαβάζει το `useSharedProps` — τα shared props που
 * περνάει το HandleInertiaRequests middleware σε κάθε σελίδα Inertia, μαζί
 * με τα page props της συγκεκριμένης σελίδας (π.χ. το `cas`).
 */
export type AuthUser = {
    id: string;
    name: string;
    username: string;
    roles: string[];
};

export type Flash = {
    status: string | null;
    success: string | null;
    error: string | null;
};

export type SharedProps = {
    auth: { user: AuthUser | null };
    flash: Flash;
    /**
     * Σφάλματα εγκυρότητας ανά πεδίο (ίδιο περιεχόμενο με το $errors του
     * Blade) — μοιράζεται πάντα, άδειο όταν δεν υπάρχουν σφάλματα.
     */
    errors: Record<string, string[]>;
    /**
     * Οι τιμές που επέστρεψε ο έλεγχος εγκυρότητας (ίδιο με το old() του
     * Blade) — άδειο αντικείμενο όταν δεν υπάρχει.
     */
    old: Record<string, unknown>;
    /**
     * Η ταυτότητα CAS που χρειάζεται η κοινή navbar των δημοσίων σελίδων
     * (ίδιο με το `@php` block του παλιού `inc/navbar.blade.php`).
     *
     * Δεν μοιράζεται πια από το middleware: το περνάνε ρητά ως page prop οι
     * σελίδες που εμφανίζουν την κοινή navbar (Index, Setup, Report/*,
     * DenyAccess), ώστε το admin —που δεν είχε ποτέ την κοινή navbar— να
     * μην ανοίγει πελάτη CAS, ακριβώς όπως πριν από τη μετατροπή.
     */
    cas?: CasIdentity;
    appName: string;
};

/**
 * Ταυτότητα CAS που περνάνε οι δημόσιες σελίδες (δες `cas` στο SharedProps).
 */
export type CasIdentity = {
    authenticated: boolean;
    /** Αν υπάρχει σχολείο ή εκπαιδευτικός που να εμφανιστεί στο dropdown */
    has_identity: boolean;
    name: string;
};

/**
 * Πρόσβαση στα κοινά props (χρήστης, μηνύματα, όνομα εφαρμογής) από τα
 * Inertia components.
 */
export function useSharedProps(): ComputedRef<SharedProps> {
    const page = usePage<SharedProps>();

    return computed(() => page.props);
}

/**
 * Το CSRF token από το meta tag του root template — ισοδύναμο με το @csrf
 * του Blade, για τα κανονικά forms που υποβάλλονται ως φυσική αίτηση.
 */
export function csrfToken(): string {
    return (
        document
            .querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
            ?.getAttribute("content") ?? ""
    );
}
