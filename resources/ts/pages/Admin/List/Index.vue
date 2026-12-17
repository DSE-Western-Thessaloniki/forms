<script setup lang="ts">
import { computed } from "vue";
import { router } from "@inertiajs/vue3";
import AdminLayout from "@/components/AdminLayout.vue";
import Pagination, { type PaginationLink } from "@/components/Pagination.vue";
import { csrfToken, useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο markup με το resources/views/admin/list/index.blade.php.
 * Οι μετρήσεις, τα ονόματα και οι έλεγχοι δικαιωμάτων υπολογίζονται στον
 * controller, αντί για @php blocks μέσα στο Blade.
 */
type SelectionListItem = {
    id: number;
    name: string;
    active: boolean;
    items_count: number;
    created_by_name: string | null;
    updated_by_name: string | null;
    can_update: boolean;
    can_delete: boolean;
};

type Paginated<T> = {
    data: T[];
    links: PaginationLink[];
    last_page: number;
    from: number | null;
};

const props = defineProps<{
    lists: Paginated<SelectionListItem>;
    filter: string;
}>();

// Κοινά props (μηνύματα flash από το HandleInertiaRequests middleware)
const shared = useSharedProps();

// Το pagination::bootstrap-4 δεν τυπώνει τίποτα όταν υπάρχει μία μόνο σελίδα
const hasPages = computed(() => props.lists.last_page > 1);

/**
 * Ίδια κλάση με το Blade: `{{ $list->active ?: 'bg-danger text-white' }}`.
 * Όταν η λίστα είναι ενεργή η έκφραση επιστρέφει την τιμή true, την οποία το
 * Blade τυπώνει ως "1" — κρατάμε ακριβώς την ίδια συμπεριφορά.
 */
function headerClass(list: SelectionListItem): string {
    return list.active ? "card-header 1" : "card-header bg-danger text-white";
}

/**
 * Αναζήτηση με τα κριτήρια (ίδια παράμετρο με το Blade). Διαβάζει την τιμή
 * από το ίδιο το form ώστε να στέλνει ό,τι πληκτρολόγησε ο χρήστης.
 */
function search(event: SubmitEvent): void {
    const data = new FormData(event.currentTarget as HTMLFormElement);

    router.get(
        route("admin.list.index"),
        { filter: String(data.get("filter") ?? "") },
        {
            only: ["lists", "filter", "flash"],
            preserveState: true,
            preserveScroll: true,
        },
    );
}

/**
 * Μετάβαση σε άλλη σελίδα με partial reload: ζητά μόνο τη λίστα, το φίλτρο
 * και τα μηνύματα, χωρίς να ξαναφορτώνει τα κοινά props.
 */
function goToPage(url: string): void {
    router.get(
        url,
        {},
        {
            only: ["lists", "filter", "flash"],
            preserveState: true,
            preserveScroll: true,
        },
    );
}

/**
 * Αντιγραφή λίστας με Inertia: ζητά πίσω μόνο τη λίστα και τα μηνύματα.
 * Το form παραμένει κανονικό (ίδιο markup με Blade).
 */
function copy(list: SelectionListItem): void {
    router.post(
        route("admin.list.copy", list.id),
        {},
        {
            only: ["lists", "flash"],
            preserveState: true,
            preserveScroll: true,
        },
    );
}
</script>

<template>
    <AdminLayout>
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">Λίστες</div>

                        <div class="card-body">
                            <div
                                v-if="shared.flash.status"
                                class="alert alert-success"
                                role="alert"
                            >
                                {{ shared.flash.status }}
                            </div>

                            <div class="container-fluid">
                                <div
                                    class="btn-toolbar pb-2 justify-content-between"
                                    role="toolbar"
                                >
                                    <div class="btn-group me-2">
                                        <a
                                            class="btn btn-primary"
                                            :href="route('admin.list.create')"
                                            test-data-id="btn-school-create"
                                        >
                                            <i
                                                class="fas fa-fw fa-fas fa-plus"
                                            ></i>
                                            Δημιουργία λίστας
                                        </a>
                                        <a
                                            class="btn btn-secondary"
                                            :href="
                                                route('admin.list.show_import')
                                            "
                                        >
                                            <i
                                                class="fas fa-fw fa-fas fa-file-csv"
                                            ></i>
                                            Εισαγωγή δεδομένων λίστας
                                        </a>
                                    </div>
                                    <form
                                        id="search"
                                        class="form-horizontal"
                                        method="get"
                                        :action="route('admin.list.index')"
                                        @submit.prevent="search"
                                    >
                                        <div class="input-group" role="group">
                                            <input
                                                type="text"
                                                class="form-control"
                                                placeholder="Κριτήρια αναζήτησης..."
                                                name="filter"
                                                :value="props.filter"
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

                                <div class="row justify-content-md-center">
                                    <template
                                        v-if="props.lists.data.length > 0"
                                    >
                                        <div
                                            v-for="(list, index) in props.lists
                                                .data"
                                            :key="list.id"
                                            class="col-xl-6"
                                        >
                                            <div class="card my-2 shadow">
                                                <div :class="headerClass(list)">
                                                    <strong
                                                        >{{
                                                            (props.lists.from ??
                                                                1) + index
                                                        }}.
                                                        {{ list.name }}</strong
                                                    >
                                                    <em v-if="!list.active">
                                                        (Ανενεργή)</em
                                                    >
                                                </div>
                                                <div class="card-body">
                                                    <div class="row">
                                                        <div
                                                            class="col-lg-8 d-flex flex-column justify-content-between"
                                                        >
                                                            <div>
                                                                <i
                                                                    class="fas fa-fw fa-fas fa-hashtag"
                                                                ></i>
                                                                {{
                                                                    list.items_count
                                                                }}
                                                                στοιχεία
                                                            </div>
                                                            <div
                                                                class="flex-wrap fst-italic"
                                                            >
                                                                <small
                                                                    class="text-black-50"
                                                                    >Δημιουργήθηκε
                                                                    από:
                                                                    {{
                                                                        list.created_by_name
                                                                    }}</small
                                                                >
                                                            </div>
                                                            <div
                                                                v-if="
                                                                    list.updated_by_name
                                                                "
                                                                class="flex-wrap"
                                                            >
                                                                <small
                                                                    class="text-black-50"
                                                                    >Τροποποιήθηκε
                                                                    από:
                                                                    {{
                                                                        list.updated_by_name
                                                                    }}</small
                                                                >
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-4">
                                                            <form
                                                                method="post"
                                                                :action="
                                                                    route(
                                                                        'admin.list.copy',
                                                                        list.id,
                                                                    )
                                                                "
                                                                @submit.prevent="
                                                                    copy(list)
                                                                "
                                                            >
                                                                <input
                                                                    type="hidden"
                                                                    name="_token"
                                                                    :value="
                                                                        csrfToken()
                                                                    "
                                                                />
                                                                <button
                                                                    type="submit"
                                                                    class="btn btn-success m-1 w-100"
                                                                >
                                                                    <i
                                                                        class="fas fa-fw fa-fas fa-copy"
                                                                    ></i>
                                                                    Αντιγραφή
                                                                </button>
                                                                <br />
                                                            </form>
                                                            <a
                                                                v-if="
                                                                    list.can_update
                                                                "
                                                                :href="
                                                                    route(
                                                                        'admin.list.edit',
                                                                        list.id,
                                                                    )
                                                                "
                                                                class="btn btn-primary m-1 w-100"
                                                                ><i
                                                                    class="fas fa-fw fa-fas fa-edit"
                                                                ></i>
                                                                Επεξεργασία</a
                                                            ><br />
                                                            <a
                                                                v-if="
                                                                    list.can_delete
                                                                "
                                                                class="btn btn-danger m-1 w-100"
                                                                :href="
                                                                    route(
                                                                        'admin.list.confirmDelete',
                                                                        list.id,
                                                                    )
                                                                "
                                                                ><i
                                                                    class="fas fa-fw fa-fas fa-trash-alt"
                                                                ></i>
                                                                Διαγραφή</a
                                                            >
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                    <template v-else>
                                        Δεν βρέθηκαν λίστες
                                    </template>
                                </div>
                            </div>
                            <div class="row justify-content-md-center">
                                <Pagination
                                    :links="props.lists.links"
                                    :has-pages="hasPages"
                                    @navigate="goToPage"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
