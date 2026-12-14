<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import { csrfToken, useSharedProps } from "@/shared";

/**
 * Κοινή σελίδα επιβεβαίωσης διαγραφής (φόρμα, λίστα, σχολείο, εκπαιδευτικός,
 * χρήστης). Ίδιο markup με τα admin/{entity}/confirm_delete.blade.php — τα
 * μόνα που αλλάζουν είναι τα κείμενα και το αν εμφανίζεται το κουμπί διαγραφής.
 */
const props = defineProps<{
    /** Τίτλος της εξωτερικής κάρτας (π.χ. "Φόρμες") */
    card_title: string;
    /** Τίτλος της κάρτας επιβεβαίωσης */
    confirm_title: string;
    /**
     * Το μήνυμα ως HTML. Ο controller το χτίζει με escape (ίδιο με το {{ }} του
     * Blade), οπότε το v-html είναι ασφαλές.
     */
    message_html: string;
    cancel_url: string;
    /** null όταν ο χρήστης δεν έχει δικαίωμα διαγραφής (όπως το @if του Blade) */
    delete_url: string | null;
    /** Οι κλάσεις της γραμμής ενεργειών (π.χ. με/χωρίς mt-4) */
    actions_class: string;
}>();

// Κοινά props (μηνύματα flash από το HandleInertiaRequests middleware)
const shared = useSharedProps();

const token = csrfToken();
</script>

<template>
    <AdminLayout>
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            {{ props.card_title }}
                        </div>
                        <div class="card-body">
                            <div
                                v-if="shared.flash.status"
                                class="alert alert-success"
                                role="alert"
                            >
                                {{ shared.flash.status }}
                            </div>

                            <div class="container">
                                <div class="card my-2 shadow-sm">
                                    <div class="card-header">
                                        {{ props.confirm_title }}
                                    </div>
                                    <div class="card-body">
                                        <p
                                            class="h3 text-danger"
                                            v-html="props.message_html"
                                        ></p>
                                        <div :class="props.actions_class">
                                            <a
                                                :href="props.cancel_url"
                                                class="btn btn-secondary"
                                                >Άκυρο</a
                                            >
                                            <form
                                                v-if="props.delete_url"
                                                :action="props.delete_url"
                                                method="post"
                                                class="float-right"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="_token"
                                                    :value="token"
                                                />
                                                <input
                                                    type="hidden"
                                                    name="_method"
                                                    value="DELETE"
                                                />
                                                <button
                                                    class="btn btn-danger"
                                                    type="submit"
                                                    data-bs-toggle="tooltip"
                                                    data-placement="top"
                                                    title="Διαγραφή"
                                                >
                                                    <i
                                                        class="fas fa-fw fa-fas fa-trash-alt"
                                                    ></i>
                                                    Διαγραφή
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
