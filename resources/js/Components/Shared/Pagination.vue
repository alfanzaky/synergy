<script setup>
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    /**
     * Laravel paginator meta object:
     * { current_page, last_page, per_page, total, links: [...] }
     */
    meta: {
        type: Object,
        required: true,
    },
    /**
     * Extra query string params to preserve (e.g. active filters).
     */
    queryParams: {
        type: Object,
        default: () => ({}),
    },
});

/**
 * Build the href for a page number, merging queryParams with the page param.
 * We use the `url` already provided in `meta.links` by Laravel's paginator,
 * but we need to merge any extra queryParams that Inertia/router expects.
 */
const buildHref = (link) => {
    if (!link.url) return null;
    const url = new URL(link.url, window.location.origin);
    Object.entries(props.queryParams).forEach(([key, value]) => {
        if (value !== null && value !== undefined && value !== '') {
            url.searchParams.set(key, value);
        }
    });
    return url.toString();
};
</script>

<template>
    <!-- Only render if there is more than one page -->
    <nav
        v-if="meta.last_page > 1"
        aria-label="Pagination"
        class="mt-4 flex items-center justify-between"
    >
        <!-- Page info -->
        <p class="text-xs text-gray-500 dark:text-slate-400">
            Page
            <span class="font-bold text-gray-700 dark:text-slate-300">{{ meta.current_page }}</span>
            of
            <span class="font-bold text-gray-700 dark:text-slate-300">{{ meta.last_page }}</span>
            &nbsp;&middot;&nbsp;
            <span class="font-bold text-gray-700 dark:text-slate-300">{{ meta.total }}</span>
            entries
        </p>

        <!-- Links -->
        <div class="flex items-center gap-1">
            <template v-for="link in meta.links" :key="link.label">
                <!-- Skip the first "Previous" and last "Next" text links — we show arrow buttons instead -->
                <template v-if="link.label === '&laquo; Previous'">
                    <Link
                        v-if="link.url"
                        :href="buildHref(link)"
                        preserve-scroll
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-xs text-gray-500 transition-all hover:bg-gray-50 hover:text-gray-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400 dark:hover:bg-slate-800"
                        aria-label="Previous page"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </Link>
                    <span
                        v-else
                        class="inline-flex h-8 w-8 cursor-not-allowed items-center justify-center rounded-lg border border-gray-100 bg-white text-xs text-gray-300 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-600"
                        aria-disabled="true"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </span>
                </template>

                <template v-else-if="link.label === 'Next &raquo;'">
                    <Link
                        v-if="link.url"
                        :href="buildHref(link)"
                        preserve-scroll
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-xs text-gray-500 transition-all hover:bg-gray-50 hover:text-gray-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400 dark:hover:bg-slate-800"
                        aria-label="Next page"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </Link>
                    <span
                        v-else
                        class="inline-flex h-8 w-8 cursor-not-allowed items-center justify-center rounded-lg border border-gray-100 bg-white text-xs text-gray-300 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-600"
                        aria-disabled="true"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </span>
                </template>

                <!-- Numbered page buttons — skip ellipsis dots -->
                <template v-else-if="link.label !== '...'" >
                    <Link
                        v-if="link.url && !link.active"
                        :href="buildHref(link)"
                        preserve-scroll
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-xs font-bold text-gray-600 transition-all hover:bg-gray-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        {{ link.label }}
                    </Link>
                    <span
                        v-else-if="link.active"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-xs font-black text-white shadow-sm"
                        aria-current="page"
                    >
                        {{ link.label }}
                    </span>
                    <span
                        v-else
                        class="inline-flex h-8 w-8 cursor-not-allowed items-center justify-center rounded-lg border border-gray-100 bg-white text-xs font-bold text-gray-300 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-600"
                        aria-disabled="true"
                    >
                        {{ link.label }}
                    </span>
                </template>

                <!-- Ellipsis -->
                <template v-else>
                    <span class="inline-flex h-8 w-8 items-center justify-center text-xs text-gray-400 dark:text-slate-500">…</span>
                </template>
            </template>
        </div>
    </nav>
</template>
