import { Tooltip } from "bootstrap";
import type { Directive } from "vue";

/**
 * Αρχικοποίηση των Bootstrap tooltips για στοιχεία που φτιάχνονται από τη Vue.
 *
 * Χρησιμοποιείται ως <div v-tooltip data-bs-toggle="tooltip" ...> και δεν
 * αλλάζει το render markup, ώστε η εμφάνιση να παραμένει ίδια με αυτή των
 * Blade templates. Η αρχικοποίηση είναι idempotent (getOrCreateInstance),
 * οπότε δεν δημιουργούνται διπλά tooltips.
 */
export const vTooltip: Directive<HTMLElement> = {
    mounted(el) {
        Tooltip.getOrCreateInstance(el);
    },
    unmounted(el) {
        Tooltip.getInstance(el)?.dispose();
    },
};
