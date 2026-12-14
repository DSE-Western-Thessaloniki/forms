/**
 * Σημείο εισόδου του JavaScript/της Vue εφαρμογής.
 *
 * Υποστηρίζει ταυτόχρονα δύο τρόπους λειτουργίας:
 *
 *  1. Σελίδες Inertia (το root template περιέχει <script data-page="...">)
 *     → δημιουργείται εφαρμογή με το createInertiaApp και οι σελίδες
 *       φορτώνονται από το resources/ts/pages.
 *  2. Παλιές σελίδες Blade (κανονικό <div id="app">)
 *     → παραμένει η προηγούμενη συμπεριφορά, ώστε η μετατροπή να γίνεται
 *       σταδιακά, σελίδα-σελίδα.
 */

import {
    createApp,
    defineAsyncComponent,
    h,
    nextTick,
    type App as VueApp,
} from "vue";
import { createInertiaApp } from "@inertiajs/vue3";
import { resolvePageComponent } from "laravel-vite-plugin/inertia-helpers";
import { ZiggyVue } from "ziggy-js";
import { createPinia } from "pinia";
import "./bootstrap";

// Font Awesome
import "@fortawesome/fontawesome-free/scss/regular.scss";
import "@fortawesome/fontawesome-free/scss/solid.scss";
import "@fortawesome/fontawesome-free/scss/brands.scss";
import "@fortawesome/fontawesome-free/scss/fontawesome.scss";
import "@fortawesome/fontawesome-free/scss/v4-shims.scss";

import { vTooltip } from "./directives/tooltip";

const pinia = createPinia();

/**
 * Εγγραφή των κοινών συστατικών που χρησιμοποιούνται και στις Blade σελίδες
 * και στις σελίδες Inertia.
 */
function registerGlobalComponents(app: VueApp): void {
    app.component(
        "vform-component",
        defineAsyncComponent(() => import("./components/VFormComponent.vue")),
    );
    app.component(
        "editable-text",
        defineAsyncComponent(
            () => import("./components/VEditableTextComponent.vue"),
        ),
    );
    app.component(
        "vform-field-component",
        defineAsyncComponent(
            () => import("./components/VFormFieldComponent.vue"),
        ),
    );
    app.component(
        "editable-list",
        defineAsyncComponent(
            () => import("./components/VEditableListComponent.vue"),
        ),
    );
    app.component(
        "rolecomponent",
        defineAsyncComponent(() => import("./components/RoleComponent.vue")),
    );
    app.component(
        "pillbox",
        defineAsyncComponent(
            () => import("./components/VPillBoxComponent.vue"),
        ),
    );
    app.component(
        "vdatatable-component",
        defineAsyncComponent(
            () => import("./components/VDataTableComponent.vue"),
        ),
    );

    app.component(
        "selectionlistdata",
        defineAsyncComponent(
            () => import("./components/SelectionListData.vue"),
        ),
    );

    app.component(
        "v-form",
        defineAsyncComponent(
            () => import("./components/frontend/form/VForm.vue"),
        ),
    );

    app.component(
        "field-group",
        defineAsyncComponent(
            () => import("./components/frontend/form/FieldGroup.vue"),
        ),
    );

    // Έλεγχος εγκυρότητας των φορμών (ισοδύναμο με τα @error / $errors του Blade)
    app.component(
        "validation-errors",
        defineAsyncComponent(() => import("./components/ValidationErrors.vue")),
    );
    app.component(
        "field-error",
        defineAsyncComponent(() => import("./components/FieldError.vue")),
    );
}

/**
 * Απενεργοποίησε την αλλαγή αριθμού με χρήση της ροδέλας του ποντικιού.
 * Πρέπει να ξαναεκτελείται μετά κάθε πλοήγηση, γιατί τα στοιχεία δημιουργούνται
 * ξανά από τη Vue.
 */
function disableNumberWheelScroll(root: ParentNode = document): void {
    const inputTypeNumbers = root.querySelectorAll("input[type=number]");

    for (let i = 0; i < inputTypeNumbers.length; i++) {
        const input = inputTypeNumbers[i];

        input.onwheel = (event) => {
            event.target instanceof HTMLElement && event.target.blur();
        };
    }
}

/**
 * Οι σελίδες Inertia παρουσιάζονται από το root template ως
 * <script data-page="..." type="application/json">.
 */
const isInertiaPage = document.querySelector("script[data-page]") !== null;

const pages = import.meta.glob("./pages/**/*.vue");

if (isInertiaPage) {
    // Μετά από κάθε πλοήγηση τα στοιχεία δημιουργούνται ξανά από τη Vue, οπότε
    // ο έλεγχος της ροδέλας στα number inputs πρέπει να επανεκτελείται.
    const reapplyWheelLock = (): void => {
        void nextTick(() => disableNumberWheelScroll());
    };

    document.addEventListener("inertia:success", reapplyWheelLock);
    document.addEventListener("inertia:navigate", reapplyWheelLock);

    void createInertiaApp({
        resolve: (name) => resolvePageComponent(`./pages/${name}.vue`, pages),
        setup({ el, App, props, plugin }) {
            const app = createApp({ render: () => h(App, props) });

            app.use(plugin);
            app.use(ZiggyVue);
            app.use(pinia);
            app.directive("tooltip", vTooltip);
            registerGlobalComponents(app);

            app.mount(el);

            disableNumberWheelScroll(el);
        },
    });
} else {
    const app = createApp({});

    app.use(ZiggyVue);
    app.use(pinia);
    app.directive("tooltip", vTooltip);
    registerGlobalComponents(app);

    app.mount("#app");

    disableNumberWheelScroll();
}
