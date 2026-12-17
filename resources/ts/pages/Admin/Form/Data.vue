<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import { useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο markup με το resources/views/admin/form/data.blade.php (διαγράφηκε).
 * Ο πίνακας και οι σύνδεσμοι σελιδοποίησης προέρχονται από τον ελεγχτή,
 * όπως και στο Blade.
 */
type Cell =
    | string
    | number
    | null
    | { value: string; file?: boolean; link?: string };

const props = defineProps<{
    form: {
        id: string;
        /** Ίδιο με το `$form->form_fields->where(...) !== null` του Blade */
        has_field_with_files: boolean;
    };
    dataTableColumns: string[];
    dataTable: Cell[][];
    /** Ίδιο με το {!! $links !!} του Blade: HTML σελιδοποίησης ή null */
    links: string | null;
}>();

const shared = useSharedProps();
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
                                            route('admin.form.data.csv', {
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
                                            route('admin.form.data.xlsx', {
                                                form: props.form.id,
                                            })
                                        "
                                    >
                                        <i
                                            class="fas fa-fw fa-fas fa-file-excel"
                                        ></i>
                                        Λήψη αρχείου excel
                                    </a>

                                    <a
                                        v-if="props.form.has_field_with_files"
                                        class="btn btn-primary"
                                        :href="
                                            route(
                                                'admin.report.downloadAllFiles',
                                                { form: props.form.id },
                                            )
                                        "
                                    >
                                        <i
                                            class="fas fa-fw fa-fas fa-file-zipper"
                                        ></i>
                                        Λήψη αρχείων πεδίων
                                    </a>
                                </div>
                            </div>

                            <div class="table-responsive d-flex max-600">
                                <table
                                    class="table table-striped table-bordered table-hover"
                                >
                                    <thead class="fixed-header">
                                        <tr>
                                            <th
                                                v-for="(
                                                    column, index
                                                ) in props.dataTableColumns"
                                                :key="index"
                                            >
                                                {{ column }}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr
                                            v-for="(
                                                row, rowIndex
                                            ) in props.dataTable"
                                            :key="rowIndex"
                                        >
                                            <td
                                                v-for="(item, cellIndex) in row"
                                                :key="cellIndex"
                                            >
                                                <template
                                                    v-if="
                                                        item === null ||
                                                        typeof item !== 'object'
                                                    "
                                                >
                                                    {{ item }}
                                                </template>
                                                <a
                                                    v-else-if="
                                                        item.file === true
                                                    "
                                                    :href="item.link"
                                                    >{{ item.value }}</a
                                                >
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div v-if="props.links" v-html="props.links"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
