<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import { csrfToken, useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο markup με το resources/views/admin/teacher/edit.blade.php (διαγράφηκε).
 */
const props = defineProps<{
    teacher: {
        id: number;
        surname: string;
        name: string;
        am: string;
        afm: string;
        active: boolean;
    };
}>();

const shared = useSharedProps();

const token = csrfToken();

/**
 * Ίδιο με το `old('...', $teacher->...)` του Blade: προτιμά την παλιά τιμή
 * αν υπάρχει, αλλιώς χρησιμοποιεί την τιμή του μοντέλου.
 */
function value(key: string, fallback: string): string {
    const old = shared.value.old[key];

    return old === undefined || old === null ? fallback : String(old);
}
</script>

<template>
    <AdminLayout>
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-10">
                    <div class="card">
                        <div class="card-header">Εκπαιδευτικοί</div>

                        <div class="card-body">
                            <div
                                v-if="shared.flash.status"
                                class="alert alert-success"
                                role="alert"
                            >
                                {{ shared.flash.status }}
                            </div>

                            <validation-errors />

                            <form
                                :action="
                                    route('admin.teacher.update', {
                                        teacher: props.teacher.id,
                                    })
                                "
                                method="post"
                            >
                                <input
                                    type="hidden"
                                    name="_method"
                                    value="PUT"
                                />

                                <div class="form-group row mb-3">
                                    <label
                                        for="surname"
                                        class="col-md-4 col-form-label text-md-right"
                                        >Επώνυμο</label
                                    >

                                    <div class="col-md-6">
                                        <input
                                            id="surname"
                                            type="text"
                                            class="form-control"
                                            :class="{
                                                'is-invalid':
                                                    shared.errors.surname,
                                            }"
                                            name="surname"
                                            :value="
                                                value(
                                                    'surname',
                                                    props.teacher.surname,
                                                )
                                            "
                                            required
                                            autocomplete="surname"
                                            autofocus
                                        />

                                        <field-error field="surname" />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label
                                        for="name"
                                        class="col-md-4 col-form-label text-md-right"
                                        >Όνομα</label
                                    >

                                    <div class="col-md-6">
                                        <input
                                            id="name"
                                            type="text"
                                            class="form-control"
                                            :class="{
                                                'is-invalid':
                                                    shared.errors.name,
                                            }"
                                            name="name"
                                            :value="
                                                value(
                                                    'name',
                                                    props.teacher.name,
                                                )
                                            "
                                            required
                                            autocomplete="name"
                                            autofocus
                                        />

                                        <field-error field="name" />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label
                                        for="am"
                                        class="col-md-4 col-form-label text-md-right"
                                        >ΑΜ</label
                                    >

                                    <div class="col-md-6">
                                        <input
                                            id="am"
                                            type="text"
                                            class="form-control"
                                            :class="{
                                                'is-invalid': shared.errors.am,
                                            }"
                                            name="am"
                                            :value="
                                                value('am', props.teacher.am)
                                            "
                                            required
                                            autocomplete="am"
                                        />

                                        <field-error field="am" />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label
                                        for="afm"
                                        class="col-md-4 col-form-label text-md-right"
                                        >ΑΦΜ</label
                                    >

                                    <div class="col-md-6">
                                        <input
                                            id="afm"
                                            type="text"
                                            class="form-control"
                                            :class="{
                                                'is-invalid': shared.errors.afm,
                                            }"
                                            name="afm"
                                            :value="
                                                value('afm', props.teacher.afm)
                                            "
                                            required
                                            autocomplete="afm"
                                        />

                                        <field-error field="afm" />
                                    </div>
                                </div>

                                <div class="form-group row align-items-center">
                                    <div class="col-md-4 col-form-label"></div>

                                    <div class="col-md-6">
                                        <div class="form-check">
                                            <input
                                                id="active"
                                                type="checkbox"
                                                class="form-check-input"
                                                name="active"
                                                value="1"
                                                :checked="props.teacher.active"
                                            />
                                            <label
                                                class="form-check-label"
                                                for="active"
                                                >Ενεργός</label
                                            >
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <div class="col-2">
                                        <a
                                            class="btn btn-danger"
                                            :href="route('admin.teacher.index')"
                                            >Ακύρωση</a
                                        >
                                    </div>
                                    <div class="col d-flex justify-content-end">
                                        <button
                                            class="btn btn-primary"
                                            type="submit"
                                        >
                                            Αποθήκευση
                                        </button>
                                    </div>
                                </div>

                                <input
                                    type="hidden"
                                    name="_token"
                                    :value="token"
                                />
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
