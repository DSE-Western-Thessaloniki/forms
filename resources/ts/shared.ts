import { usePage } from "@inertiajs/vue3";
import { computed, type ComputedRef } from "vue";

/**
 * Ο τύπος των shared props που περνάει το HandleInertiaRequests middleware
 * σε κάθε σελίδα Inertia.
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
    appName: string;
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
