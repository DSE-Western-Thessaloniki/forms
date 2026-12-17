<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import { useSharedProps } from "@/shared";
import { route } from "ziggy-js";
import { computed } from "vue";

/**
 * Ίδιο markup με το resources/views/admin/form/missing.blade.php (διαγράφηκε).
 * Η πρώτη γραμμή του missing_data είναι οι επικεφαλίδες, όπως στο Blade
 * (εκεί αφαιρούνταν με unset($missing_data[0])).
 */
const props = defineProps<{
    form: {
        id: string;
        title: string;
        for_teachers: boolean;
    };
    missing_data: string[][];
}>();

const shared = useSharedProps();

/** Ίδιο με το $missing_data[0] του Blade */
const headers = computed(() => props.missing_data[0] ?? []);

/** Ίδιο με το unset($missing_data[0]) του Blade: οι υπόλοιπες γραμμές */
const rows = computed(() => props.missing_data.slice(1));

/** Ίδιο με το `count($missing_data[0]) + 1` του Blade (στήλη Α/Α) */
const columns = computed(() => headers.value.length + 1);
</script>

<template>
    <AdminLayout>
        <div class="container">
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

                            <div class="btn-toolbar pb-2" role="toolbar">
                                <div class="btn-group me-2">
                                    <a
                                        type="button"
                                        class="btn btn-primary"
                                        :href="
                                            route('admin.form.index', {
                                                back: true,
                                            }) +
                                            '#form-' +
                                            props.form.id
                                        "
                                    >
                                        <i
                                            class="fas fa-fw fa-fas fa-long-arrow-alt-left"
                                        ></i>
                                        Πίσω
                                    </a>
                                    <a
                                        class="btn btn-danger"
                                        :href="
                                            route('admin.form.missing.csv', {
                                                form: props.form.id,
                                            })
                                        "
                                    >
                                        <i
                                            class="fas fa-fw fa-fas fa-file-csv"
                                        ></i>
                                        Λήψη αρχείου csv
                                    </a>
                                    <a
                                        class="btn btn-success"
                                        :href="
                                            route('admin.form.missing.xlsx', {
                                                form: props.form.id,
                                            })
                                        "
                                    >
                                        <i
                                            class="fas fa-fw fa-fas fa-file-excel"
                                        ></i>
                                        Λήψη αρχείου excel
                                    </a>
                                </div>
                            </div>
                            <h1>{{ props.form.title }}</h1>
                            <h3 v-if="props.form.for_teachers">
                                Εκπαιδευτικοί που δεν απάντησαν:
                            </h3>
                            <h3 v-else>Σχολικές μονάδες που δεν απάντησαν:</h3>
                            <hr />
                            <div class="table-responsive">
                                <table
                                    class="table table-striped table-bordered table-hover"
                                >
                                    <thead>
                                        <tr>
                                            <th>Α/Α</th>
                                            <th
                                                v-for="(
                                                    header, index
                                                ) in headers"
                                                :key="index"
                                            >
                                                {{ header }}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template v-if="rows.length > 0">
                                            <tr
                                                v-for="(row, rowIndex) in rows"
                                                :key="rowIndex"
                                            >
                                                <td>
                                                    {{ rowIndex + 1 }}
                                                </td>
                                                <td
                                                    v-for="(
                                                        data, cellIndex
                                                    ) in row"
                                                    :key="cellIndex"
                                                >
                                                    {{ data }}
                                                </td>
                                            </tr>
                                        </template>

                                        <template v-else>
                                            <tr v-if="props.form.for_teachers">
                                                <td
                                                    class="text-center"
                                                    :colspan="columns"
                                                >
                                                    Δεν υπάρχει κανένας
                                                    εκπαιδευτικός που να μην
                                                    απάντησε!!!
                                                </td>
                                            </tr>
                                            <tr v-else>
                                                <td
                                                    class="text-center"
                                                    :colspan="columns"
                                                >
                                                    Δεν υπάρχει καμία σχολική
                                                    μονάδα που να μην
                                                    απάντησε!!!
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                            <hr />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
