<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import AdminLayout from "@/components/AdminLayout.vue";
import Pagination, { type PaginationLink } from "@/components/Pagination.vue";
import { useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδια δομή με το resources/views/admin/form/index.blade.php, αλλά με τα
 * δεδομένα να έρχονται από τον FormsController αντί για υπολογισμούς μέσα
 * στο template.
 */
type FormStats = {
    answered: number;
    shouldHave: number | string;
    percent: number;
    missingFields: boolean;
};

type FormItem = {
    id: string;
    title: string;
    active: boolean;
    for_teachers: boolean;
    for_all_teachers: boolean;
    notes_html: string;
    user: { id: string | null; name: string | null };
    created_at: string | null;
    updated_at: string | null;
    stats: FormStats;
    can_manage: boolean;
};

type FormsPaginator = {
    data: FormItem[];
    from: number | null;
    current_page: number;
    last_page: number;
    total: number;
    per_page: number;
    has_pages: boolean;
    links: PaginationLink[];
};

const props = defineProps<{
    forms: FormsPaginator;
    filter: string | null;
    only_active: boolean;
    can_create_form: boolean;
}>();

// Κοινά props (μηνύματα flash από το HandleInertiaRequests middleware)
const shared = useSharedProps();

/**
 * Αλλαγή κατάστασης φόρμας χωρίς reload (#135): ΣΤΕΛΝΕΙ μόνο PATCH και
 * ζητά πίσω μόνο τα props που αλλάζουν, κρατώντας τη θέση και την κατάσταση.
 */
function toggleActive(form: FormItem): void {
    router.patch(
        route("admin.form.active.toggle", form.id),
        {},
        {
            only: ["forms", "flash"],
            preserveState: true,
            preserveScroll: true,
        },
    );
}

/**
 * Αναζήτηση με τα κριτήρια της φόρμας (ίδια παράμετρα με το Blade).
 * Διαβάζει τις τιμές από το ίδιο το form ώστε να στέλνει ό,τι πληκτρολόγησε
 * ο χρήστης και όχι τα props της προηγούμενης φόρτωσης.
 */
function search(event: SubmitEvent): void {
    const data = new FormData(event.currentTarget as HTMLFormElement);
    // Το checked checkbox στέλνει ΔΕΥΤΕΡΗ τιμή (μετά το hidden 0), όπως και το
    // PHP όταν παραλαμβάνει διπλά ονόματα — άρα παίρνουμε την τελευταία.
    const onlyActive = data.getAll("only_active").pop();

    router.get(
        route("admin.form.index"),
        {
            filter: String(data.get("filter") ?? ""),
            only_active: onlyActive === "1" ? 1 : 0,
        },
        { preserveState: true },
    );
}

/**
 * Μετάβαση σε άλλη σελίδα της λίστας με partial reload: ζητά μόνο τα props
 * που αλλάζουν (λίστα + φίλτρα + μηνύματα) χωρίς να ξαναφορτώνει τα κοινά
 * και καθαρίζει τα παλιά flash μηνύματα.
 */
function goToPage(url: string): void {
    router.get(
        url,
        {},
        {
            only: [
                "forms",
                "filter",
                "only_active",
                "can_create_form",
                "flash",
            ],
            preserveState: true,
        },
    );
}

/** Αντιγραφή του συνδέσμου συμπλήρωσης στο πρόχειρο. */
function copyLink(form: FormItem): void {
    void navigator.clipboard.writeText(route("report.edit", form.id));
}
</script>

<template>
    <AdminLayout>
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">Φόρμες</div>
                        <div class="card-body">
                            <div
                                v-if="shared.flash.status"
                                class="alert alert-success"
                                role="alert"
                            >
                                {{ shared.flash.status }}
                            </div>
                            <div
                                class="btn-toolbar pb-2 justify-content-between"
                                role="toolbar"
                            >
                                <div class="btn-group me-2">
                                    <a
                                        v-if="props.can_create_form"
                                        class="btn btn-primary"
                                        :href="route('admin.form.create')"
                                        test-data-id="btn-create-form"
                                    >
                                        <i class="fas fa-fw fa-fas fa-plus"></i>
                                        Δημιουργία φόρμας
                                    </a>
                                </div>
                                <form
                                    id="search"
                                    method="GET"
                                    :action="route('admin.form.index')"
                                    @submit.prevent="search"
                                >
                                    <div
                                        class="input-group align-items-center"
                                        role="group"
                                    >
                                        <div class="form-check me-2">
                                            <input
                                                type="hidden"
                                                name="only_active"
                                                value="0"
                                            />
                                            <input
                                                class="form-check-input"
                                                type="checkbox"
                                                id="only_active"
                                                name="only_active"
                                                value="1"
                                                :checked="props.only_active"
                                            />
                                            <label
                                                class="form-check-label"
                                                for="only_active"
                                            >
                                                Εμφάνιση μόνο ενεργών φορμών
                                            </label>
                                        </div>
                                        <input
                                            type="search"
                                            class="form-control"
                                            placeholder="Κριτήρια αναζήτησης..."
                                            name="filter"
                                            :value="props.filter ?? ''"
                                        />
                                        <button
                                            type="submit"
                                            class="btn btn-primary ms-2"
                                            form="search"
                                        >
                                            Αναζήτηση
                                        </button>
                                    </div>
                                </form>
                            </div>

                            <div class="container">
                                <template v-if="props.forms.data.length > 0">
                                    <div
                                        v-for="(form, index) in props.forms
                                            .data"
                                        :key="form.id"
                                        class="card my-2 shadow-sm"
                                        :id="'form-' + form.id"
                                    >
                                        <div
                                            class="card-header"
                                            :class="
                                                form.active
                                                    ? 'card-header-active'
                                                    : 'card-header-inactive'
                                            "
                                        >
                                            <div class="container p-0">
                                                <div
                                                    class="d-flex align-items-center"
                                                >
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-primary me-2"
                                                        v-tooltip
                                                        data-bs-toggle="tooltip"
                                                        data-bs-placement="top"
                                                        data-bs-title="Αντιγραφή συνδέσμου φόρμας προς συμπλήρωση"
                                                        @click="copyLink(form)"
                                                    >
                                                        <i
                                                            class="fas fa-fw fa-fas fa-link"
                                                        ></i>
                                                    </button>
                                                    <div class="me-3 mb-0 h4">
                                                        <i
                                                            v-if="
                                                                form.for_teachers
                                                            "
                                                            class="fas fa-fw fa-chalkboard-user"
                                                        ></i>
                                                        <i
                                                            v-else
                                                            class="fas fa-fw fa-school"
                                                        ></i>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <a
                                                            :href="
                                                                route(
                                                                    'admin.form.show',
                                                                    form.id,
                                                                )
                                                            "
                                                            >{{
                                                                (props.forms
                                                                    .from ??
                                                                    1) + index
                                                            }}.
                                                            {{ form.title }}</a
                                                        >
                                                    </div>
                                                    <div>
                                                        <a
                                                            class="btn btn-sm btn-primary mx-1"
                                                            :href="
                                                                route(
                                                                    'admin.form.copy',
                                                                    form.id,
                                                                )
                                                            "
                                                            v-tooltip
                                                            data-bs-toggle="tooltip"
                                                            data-placement="top"
                                                            title="Δημιουργία αντιγράφου"
                                                            ><i
                                                                class="fas fa-fw fa-fas fa-copy"
                                                            ></i
                                                        ></a>
                                                        <a
                                                            v-if="
                                                                form.can_manage
                                                            "
                                                            class="btn btn-sm btn-danger mx-1"
                                                            :href="
                                                                route(
                                                                    'admin.form.confirmDelete',
                                                                    form.id,
                                                                )
                                                            "
                                                            v-tooltip
                                                            data-bs-toggle="tooltip"
                                                            data-placement="top"
                                                            title="Διαγραφή"
                                                            ><i
                                                                class="fas fa-fw fa-fas fa-trash-alt"
                                                            ></i
                                                        ></a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div
                                                    class="col d-flex flex-column"
                                                >
                                                    <div class="flex-grow-1">
                                                        <span
                                                            class="pre-wrap"
                                                            v-html="
                                                                form.notes_html
                                                            "
                                                        ></span>
                                                    </div>
                                                    <div class="pt-4">
                                                        <div class="row">
                                                            <div class="col-10">
                                                                <div
                                                                    class="row"
                                                                >
                                                                    <div
                                                                        class="col-2 small"
                                                                    >
                                                                        Απάντησαν:
                                                                        {{
                                                                            form
                                                                                .stats
                                                                                .answered
                                                                        }}/{{
                                                                            form
                                                                                .stats
                                                                                .shouldHave
                                                                        }}
                                                                        <abbr
                                                                            v-if="
                                                                                form
                                                                                    .stats
                                                                                    .missingFields &&
                                                                                !form.for_teachers
                                                                            "
                                                                            title="Κάποια σχολεία δεν έχουν συμπληρώσει όλα τα πεδία"
                                                                            >*</abbr
                                                                        >
                                                                        <abbr
                                                                            v-if="
                                                                                form
                                                                                    .stats
                                                                                    .missingFields &&
                                                                                form.for_teachers
                                                                            "
                                                                            title="Κάποιοι εκπαιδευτικοί δεν έχουν συμπληρώσει όλα τα πεδία"
                                                                            >*</abbr
                                                                        >
                                                                    </div>
                                                                    <div
                                                                        class="col-10"
                                                                    >
                                                                        <div
                                                                            class="progress"
                                                                        >
                                                                            <div
                                                                                class="progress-bar"
                                                                                role="progressbar"
                                                                                :style="
                                                                                    'width: ' +
                                                                                    form
                                                                                        .stats
                                                                                        .percent +
                                                                                    '%'
                                                                                "
                                                                                :aria-valuenow="
                                                                                    form
                                                                                        .stats
                                                                                        .percent
                                                                                "
                                                                                aria-valuemin="0"
                                                                                aria-valuemax="100"
                                                                            >
                                                                                {{
                                                                                    form
                                                                                        .stats
                                                                                        .percent
                                                                                }}%
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <div
                                                                    class="small pt-2"
                                                                >
                                                                    Ημερομηνία
                                                                    δημιουργίας:
                                                                    {{
                                                                        form.created_at
                                                                    }}
                                                                </div>
                                                                <div
                                                                    v-if="
                                                                        form.created_at !==
                                                                        form.updated_at
                                                                    "
                                                                    class="small"
                                                                >
                                                                    Ημερομηνία
                                                                    τροποποίησης:
                                                                    {{
                                                                        form.updated_at
                                                                    }}
                                                                </div>
                                                                <div
                                                                    class="small pt-2"
                                                                >
                                                                    Δημιουργήθηκε
                                                                    από:
                                                                    {{
                                                                        form
                                                                            .user
                                                                            .name
                                                                    }}
                                                                </div>
                                                            </div>
                                                            <div class="col-2">
                                                                Ενεργή:
                                                                <a
                                                                    class="btn btn-light m-1"
                                                                    :href="
                                                                        route(
                                                                            'admin.form.active.toggle',
                                                                            form.id,
                                                                        )
                                                                    "
                                                                    test-data-id="btn-toggle-active"
                                                                    @click.prevent="
                                                                        toggleActive(
                                                                            form,
                                                                        )
                                                                    "
                                                                    ><span
                                                                        v-if="
                                                                            form.active
                                                                        "
                                                                        class="text-success"
                                                                        ><i
                                                                            class="fas fa-fw fa-fas fa-check"
                                                                        ></i></span
                                                                    ><span
                                                                        v-else
                                                                        class="text-danger"
                                                                        ><i
                                                                            class="fas fa-fw fa-fas fa-times"
                                                                        ></i></span
                                                                ></a>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-2">
                                                    <a
                                                        v-if="form.can_manage"
                                                        :href="
                                                            route(
                                                                'admin.form.edit',
                                                                form.id,
                                                            )
                                                        "
                                                        class="btn btn-primary m-1 float-right"
                                                        ><i
                                                            class="fas fa-fw fa-fas fa-edit"
                                                        ></i>
                                                        Επεξεργασία</a
                                                    >
                                                    <a
                                                        :href="
                                                            route(
                                                                'admin.form.data',
                                                                form.id,
                                                            )
                                                        "
                                                        class="btn btn-success m-1 float-right"
                                                        ><i
                                                            class="fas fa-fw fa-fas fa-table"
                                                        ></i>
                                                        Δεδομένα</a
                                                    >
                                                    <a
                                                        v-if="
                                                            !form.for_all_teachers
                                                        "
                                                        :href="
                                                            route(
                                                                'admin.form.missing',
                                                                form.id,
                                                            )
                                                        "
                                                        class="btn btn-secondary m-1 float-right"
                                                        ><i
                                                            class="fas fa-fw fa-fas fa-exclamation"
                                                        ></i>
                                                        Απομένουν</a
                                                    >
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                                <template v-else>
                                    Δεν βρέθηκαν φόρμες
                                </template>
                                <div class="row justify-content-md-center">
                                    <Pagination
                                        :links="props.forms.links"
                                        :has-pages="props.forms.has_pages"
                                        @navigate="goToPage"
                                    />
                                    <!-- Σελιδοποίηση -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
