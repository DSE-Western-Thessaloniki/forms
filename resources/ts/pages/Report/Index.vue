<script setup lang="ts">
import PublicLayout from "@/components/PublicLayout.vue";
import Pagination from "@/components/Pagination.vue";
import type { PaginationLink } from "@/components/Pagination.vue";
import { router } from "@inertiajs/vue3";
import { route } from "ziggy-js";

/**
 * Ίδιο με το resources/views/report/index.blade.php (διαγράφηκε).
 *
 * Οι μεταβάσεις σελίδας γίνονται με Inertia partial reload (μόνο τα forms)
 * αντί για πλήρες φόρτωση, όπως στη λίστα φορμών του admin.
 */
type ReportForm = {
    id: string;
    title: string;
    /** Ίδιο με το {!! $notes !!} του Blade (markdown) */
    notes: string;
    notes_html: string;
    created_at: string | null;
};

const props = defineProps<{
    forms: {
        data: ReportForm[];
        from: number | null;
        current_page: number;
        last_page: number;
        total: number;
        per_page: number;
        has_pages: boolean;
        links: PaginationLink[];
    };
}>();

function navigate(url: string): void {
    router.get(
        url,
        {},
        {
            only: ["forms"],
            preserveState: true,
            preserveScroll: true,
        },
    );
}
</script>

<template>
    <PublicLayout>
        <h1>Φόρμες</h1>

        <template v-if="props.forms.data.length > 0">
            <div
                v-for="form in props.forms.data"
                :key="form.id"
                class="card card-body bg-light"
            >
                <h3>
                    <a :href="route('report.edit', form.id)">{{
                        form.title
                    }}</a>
                </h3>
                <div v-html="form.notes_html"></div>
                <small>Δημιουργήθηκε στις {{ form.created_at }}</small>

                <div class="row align-items-center justify-content-start pt-4">
                    <div class="col">
                        <a
                            :href="route('report.edit', form.id)"
                            class="btn btn-primary"
                            >Συμπλήρωση</a
                        >
                    </div>

                    <div class="col"></div>
                </div>
            </div>

            <Pagination
                :links="props.forms.links"
                :has-pages="props.forms.has_pages"
                @navigate="navigate"
            />
        </template>
        <p v-else>Δεν βρέθηκαν φόρμες</p>
    </PublicLayout>
</template>
