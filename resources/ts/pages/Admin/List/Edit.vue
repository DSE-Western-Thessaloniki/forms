<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import SelectionListData from "@/components/SelectionListData.vue";
import { csrfToken, useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο markup με το resources/views/admin/list/edit.blade.php (διαγράφηκε).
 * Οι τιμές προέρχονται από το μοντέλο (όπως το Blade).
 */
const props = defineProps<{
    selection_list: {
        id: number;
        name: string;
        active: boolean;
        /** Ίδιο με το htmlspecialchars($selectionList->data) του Blade */
        data: string;
    };
}>();

const shared = useSharedProps();

const token = csrfToken();
</script>

<template>
    <AdminLayout>
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-10">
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

                            <validation-errors />

                            <form
                                :action="
                                    route('admin.list.update', {
                                        selection_list: props.selection_list.id,
                                    })
                                "
                                method="post"
                            >
                                <div class="form-group row mb-3">
                                    <label
                                        for="name"
                                        class="col-md-2 col-form-label text-md-right"
                                        >Όνομα</label
                                    >

                                    <div class="col-md-10">
                                        <input
                                            id="name"
                                            type="text"
                                            class="form-control"
                                            :class="{
                                                'is-invalid':
                                                    shared.errors.name,
                                            }"
                                            name="name"
                                            :value="props.selection_list.name"
                                            required
                                            autocomplete="name"
                                            autofocus
                                        />

                                        <field-error field="name" />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label
                                        for="active"
                                        class="col-md-2 col-form-label text-md-right"
                                        >Ενεργή</label
                                    >
                                    <div class="col-md-10">
                                        <input
                                            id="active"
                                            type="checkbox"
                                            class="form-check-input"
                                            :class="{
                                                'is-invalid':
                                                    shared.errors.active,
                                            }"
                                            name="active"
                                            value="1"
                                            :checked="
                                                props.selection_list.active
                                            "
                                        />
                                    </div>
                                </div>

                                <SelectionListData
                                    :data="props.selection_list.data"
                                ></SelectionListData>

                                <div class="form-group row mb-3">
                                    <div class="col-2">
                                        <a
                                            class="btn btn-danger"
                                            :href="route('admin.list.index')"
                                            >Ακύρωση</a
                                        >
                                    </div>
                                    <div class="col d-flex justify-content-end">
                                        <input
                                            type="hidden"
                                            name="_method"
                                            value="PUT"
                                        />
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
