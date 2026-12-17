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
