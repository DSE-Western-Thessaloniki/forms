<script lang="ts">
export type PaginationLink = {
    url: string | null;
    label: string;
    page?: number | null;
    active: boolean;
};
</script>

<script setup lang="ts">
/**
 * Σελιδοποίηση με το ίδιο markup με το pagination::bootstrap-4 που
 * χρησιμοποιούσε το Blade (Paginator::useBootstrap()).
 */
const props = defineProps<{
    links: PaginationLink[];
    hasPages: boolean;
}>();

const emit = defineEmits<{
    navigate: [url: string];
}>();

/**
 * Το href μένει ώστε τα links να παραμένουν κανονικά (δεξί κλικ, αντιγραφή),
 * αλλά το κλικ κάνει Inertia visit με partial reload αντί για πλήρες reload.
 */
function go(event: MouseEvent, url: string | null | undefined): void {
    if (!url) {
        return;
    }

    event.preventDefault();
    emit("navigate", url);
}

// Πρώτο στοιχείο = προηγούμενη, τελευταίο = επόμενη, τα υπόλοιπα = σελίδες
const previous = () => props.links[0];
const next = () => props.links[props.links.length - 1];
const pages = () => props.links.slice(1, -1);
</script>

<template>
    <nav v-if="hasPages">
        <ul class="pagination">
            <!-- Previous Page Link -->
            <li v-if="previous()?.url" class="page-item">
                <a
                    class="page-link"
                    :href="previous()?.url ?? ''"
                    rel="prev"
                    :aria-label="previous()?.label"
                    @click="go($event, previous()?.url)"
                    >&lsaquo;</a
                >
            </li>
            <li
                v-else
                class="page-item disabled"
                aria-disabled="true"
                :aria-label="previous()?.label"
            >
                <span class="page-link" aria-hidden="true">&lsaquo;</span>
            </li>

            <!-- Pagination Elements -->
            <template v-for="(item, index) in pages()" :key="index">
                <!-- Three Dots Separator -->
                <li
                    v-if="item.url === null"
                    class="page-item disabled"
                    aria-disabled="true"
                >
                    <span class="page-link">{{ item.label }}</span>
                </li>
                <!-- Array Of Links -->
                <li
                    v-else-if="item.active"
                    class="page-item active"
                    aria-current="page"
                >
                    <span class="page-link">{{ item.label }}</span>
                </li>
                <li v-else class="page-item">
                    <a
                        class="page-link"
                        :href="item.url"
                        @click="go($event, item.url)"
                        >{{ item.label }}</a
                    >
                </li>
            </template>

            <!-- Next Page Link -->
            <li v-if="next()?.url" class="page-item">
                <a
                    class="page-link"
                    :href="next()?.url ?? ''"
                    rel="next"
                    :aria-label="next()?.label"
                    @click="go($event, next()?.url)"
                    >&rsaquo;</a
                >
            </li>
            <li
                v-else
                class="page-item disabled"
                aria-disabled="true"
                :aria-label="next()?.label"
            >
                <span class="page-link" aria-hidden="true">&rsaquo;</span>
            </li>
        </ul>
    </nav>
</template>
